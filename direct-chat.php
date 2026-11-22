<?php
require_once __DIR__ . '/../init.php';
requireLogin();

$user = currentUser();
$otherId = (int)(isset($_GET['user']) ? $_GET['user'] : 0);

if (!$otherId || $otherId == $user['id']) redirect('./cargo-chats.php');

$stmt = $pdo->prepare("SELECT id, full_name, role, phone FROM users WHERE id = ?");
$stmt->execute(array($otherId));
$other = $stmt->fetch();
if (!$other) redirect('./cargo-chats.php');

// علامت خوانده‌شده
$pdo->prepare("UPDATE direct_messages SET is_read=1 WHERE sender_id=? AND receiver_id=?")
    ->execute(array($otherId, $user['id']));

// ارسال
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $msg = trim($_POST['message']);
    if ($msg !== '') {
        $pdo->prepare("INSERT INTO direct_messages (sender_id, receiver_id, message) VALUES (?,?,?)")
            ->execute(array($user['id'], $otherId, $msg));
        if (isset($_POST['ajax'])) { echo json_encode(array('status'=>'ok')); exit; }
        redirect('./direct-chat.php?user=' . $otherId);
    }
}

// API polling
if (isset($_GET['poll'])) {
    $lastId = (int)(isset($_GET['last']) ? $_GET['last'] : 0);
    $stmt = $pdo->prepare("SELECT * FROM direct_messages WHERE 
        ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) AND id > ?
        ORDER BY id ASC");
    $stmt->execute(array($user['id'], $otherId, $otherId, $user['id'], $lastId));
    $msgs = $stmt->fetchAll();
    $pdo->prepare("UPDATE direct_messages SET is_read=1 WHERE sender_id=? AND receiver_id=?")
        ->execute(array($otherId, $user['id']));
    header('Content-Type: application/json');
    echo json_encode($msgs);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM direct_messages WHERE 
    (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)
    ORDER BY id ASC");
$stmt->execute(array($user['id'], $otherId, $otherId, $user['id']));
$messages = $stmt->fetchAll();
$lastId = $messages ? (int)end($messages)['id'] : 0;

$pageTitle = 'چت';
include __DIR__ . '/../incloads/header.php';
?>

<div class="chat-wrapper">
    <div class="chat-header">
        <a href="cargo-chats.php" class="btn btn-sm btn-link text-dark"><i class="bi bi-arrow-right"></i></a>
        <div style="width:40px;height:40px;background:#0d6efd;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;">
            <i class="bi bi-person-fill"></i>
        </div>
        <div class="flex-grow-1">
            <strong><?= e($other['full_name']) ?></strong>
            <div class="small text-muted"><?= roleLabel($other['role']) ?> • <span dir="ltr"><?= e($other['phone']) ?></span></div>
        </div>
    </div>
    <div class="chat-body" id="chatBody">
        <?php foreach ($messages as $m): ?>
            <div class="chat-msg <?= $m['sender_id']==$user['id']?'sent':'received' ?>">
                <?= nl2br(e($m['message'])) ?>
                <span class="time"><?= date('H:i', strtotime($m['created_at'])) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <form method="post" class="chat-input" id="chatForm">
        <input type="text" name="message" id="msgInput" placeholder="پیام..." autocomplete="off" required>
        <button type="submit"><i class="bi bi-send-fill"></i></button>
    </form>
</div>

<script>
var chatBody = document.getElementById('chatBody');
var chatForm = document.getElementById('chatForm');
var input = document.getElementById('msgInput');
var lastId = <?= $lastId ?>;

function sb() { chatBody.scrollTop = chatBody.scrollHeight; }
sb();

chatForm.addEventListener('submit', function(e) {
    e.preventDefault();
    var msg = input.value.trim();
    if (!msg) return;
    var fd = new FormData();
    fd.append('message', msg);
    fd.append('ajax', '1');
    fetch('direct-chat.php?user=<?= $otherId ?>', {method:'POST', body:fd})
        .then(function() {
            var d = document.createElement('div');
            d.className = 'chat-msg sent';
            d.innerHTML = msg.replace(/\n/g,'<br>') + '<span class="time">' + new Date().toTimeString().slice(0,5) + '</span>';
            chatBody.appendChild(d);
            input.value = '';
            sb();
        });
});

setInterval(function() {
    fetch('direct-chat.php?user=<?= $otherId ?>&poll=1&last=' + lastId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.length) {
                data.forEach(function(m) {
                    var d = document.createElement('div');
                    d.className = 'chat-msg received';
                    d.innerHTML = m.message.replace(/\n/g,'<br>') + '<span class="time">' + m.created_at.slice(11,16) + '</span>';
                    chatBody.appendChild(d);
                    lastId = m.id;
                });
                sb();
            }
        });
}, 3000);
</script>

<?php include __DIR__ . '/../incloads/footer.php'; ?>