<?php
// functions.php — توابع کمکی

// ============ احراز هویت ============
function isLoggedIn() {
    return isset($_SESSION['user_id']) && $_SESSION['user_id'];
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/incloads/login.php');
        exit;
    }
}

function requireRole($roles) {
    requireLogin();
    if (!is_array($roles)) $roles = array($roles);
    if (!in_array($_SESSION['role'], $roles)) {
        flash('error', 'دسترسی غیرمجاز');
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}

function currentUser() {
    return array(
        'id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
        'username' => isset($_SESSION['username']) ? $_SESSION['username'] : null,
        'full_name' => isset($_SESSION['full_name']) ? $_SESSION['full_name'] : null,
        'role' => isset($_SESSION['role']) ? $_SESSION['role'] : null,
        'phone' => isset($_SESSION['phone']) ? $_SESSION['phone'] : null,
        'avatar' => isset($_SESSION['avatar']) ? $_SESSION['avatar'] : null,
    );
}

function loginUser($u) {
    $_SESSION['user_id'] = $u['id'];
    $_SESSION['username'] = $u['username'];
    $_SESSION['full_name'] = $u['full_name'];
    $_SESSION['role'] = $u['role'];
    $_SESSION['phone'] = $u['phone'];
    $_SESSION['avatar'] = $u['avatar'];
}

// ============ امنیت ============
function e($str) {
    if (is_array($str) || is_object($str)) return '';
    return htmlspecialchars((string)($str === null ? '' : $str), ENT_QUOTES, 'UTF-8');
}

function flash($key, $msg = null) {
    if ($msg !== null) {
        $_SESSION['flash'][$key] = $msg;
        return null;
    }
    $v = isset($_SESSION['flash'][$key]) ? $_SESSION['flash'][$key] : null;
    unset($_SESSION['flash'][$key]);
    return $v;
}

function redirect($url) {
    header('Location: ' . BASE_URL . $url);
    exit;
}

// ============ موبایل ============
function normalizePhone($phone) {
    $phone = preg_replace('/\D/', '', $phone);
    if (strpos($phone, '98') === 0) $phone = '0' . substr($phone, 2);
    if (strpos($phone, '9') === 0 && strlen($phone) === 10) $phone = '0' . $phone;
    return $phone;
}

function validateIranPhone($phone) {
    return preg_match('/^09[0-9]{9}$/', $phone);
}

// ============ برچسب‌ها ============
function roleLabel($r) {
    $m = array('Admin'=>'مدیر سیستم','Driver'=>'راننده','FreightCompany'=>'شرکت باربری','CargoOwner'=>'صاحب بار');
    return isset($m[$r]) ? $m[$r] : $r;
}

function statusLabel($s) {
    $m = array('Active'=>'فعال','InTransit'=>'در حال حمل','Delivered'=>'تحویل شده','Cancelled'=>'لغو شده');
    return isset($m[$s]) ? $m[$s] : $s;
}
function canedit($userId) {
    $user = currentUser();
$canEdit = $user['role'] === 'Admin' || $cargo['owner_id'] == $user['id'];
$canAssign = in_array($user['role'], array('Admin','FreightCompany'));
$isDriver = $user['role'] === 'Driver' && $cargo['assigned_driver_id'] == $user['id'];
}

function statusColor($s) {
    $m = array('Active'=>'success','InTransit'=>'warning','Delivered'=>'info','Cancelled'=>'danger');
    return isset($m[$s]) ? $m[$s] : 'secondary';
}

function numberFormat($n) {
    return number_format((float)$n, 0, '.', ',');
}

function waybillNumber($id) {
    return 'WB-' . date('Ymd') . '-' . str_pad($id, 5, '0', STR_PAD_LEFT);
}

// ============ آمار ============
function getUserStats($pdo, $userId, $role) {
    $stats = array('total'=>0, 'active'=>0, 'in_transit'=>0, 'delivered'=>0, 'offers'=>0);
    
    if ($role === 'Admin') {
        $stats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM cargos")->fetchColumn();
        $stats['active'] = (int)$pdo->query("SELECT COUNT(*) FROM cargos WHERE status='Active'")->fetchColumn();
        $stats['in_transit'] = (int)$pdo->query("SELECT COUNT(*) FROM cargos WHERE status='InTransit'")->fetchColumn();
        $stats['delivered'] = (int)$pdo->query("SELECT COUNT(*) FROM cargos WHERE status='Delivered'")->fetchColumn();
    } elseif ($role === 'Driver') {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS total,
            SUM(status='Active') AS active, SUM(status='InTransit') AS in_transit,
            SUM(status='Delivered') AS delivered
            FROM cargos WHERE assigned_driver_id = ?");
        $stmt->execute(array($userId));
        $r = $stmt->fetch();
        if ($r) {
            $stats['total'] = (int)$r['total'];
            $stats['active'] = (int)$r['active'];
            $stats['in_transit'] = (int)$r['in_transit'];
            $stats['delivered'] = (int)$r['delivered'];
        }
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM cargo_offers WHERE driver_id = ? AND status='accepted'");
        $stmt->execute(array($userId));
        $stats['offers'] = (int)$stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS total,
            SUM(status='Active') AS active, SUM(status='InTransit') AS in_transit,
            SUM(status='Delivered') AS delivered
            FROM cargos WHERE owner_id = ?");
        $stmt->execute(array($userId));
        $r = $stmt->fetch();
        if ($r) {
            $stats['total'] = (int)$r['total'];
            $stats['active'] = (int)$r['active'];
            $stats['in_transit'] = (int)$r['in_transit'];
            $stats['delivered'] = (int)$r['delivered'];
        }
    }
    return $stats;
}

function avatarUrl($avatar) {
    if (!empty($avatar) && file_exists(__DIR__ . '/uploads/avatars/' . $avatar)) {
        return BASE_URL . '/uploads/avatars/' . $avatar;
    }
    return BASE_URL . '/assets/default-avatar.svg';
}

function generateOTP() {
    return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}