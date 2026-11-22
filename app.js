// Auto-dismiss alerts
setTimeout(function() {
    document.querySelectorAll('.alert-dismissible').forEach(function(el) {
        if (window.bootstrap) bootstrap.Alert.getOrCreateInstance(el).close();
    });
}, 5000);

// Confirm
document.querySelectorAll('[data-confirm]').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if (!confirm(this.dataset.confirm)) e.preventDefault();
    });
});

// Sidebar
(function() {
    var btn = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('overlay');
    if (!btn || !sidebar) return;
    
    function open() {
        sidebar.classList.add('active');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    function close() {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        if (sidebar.classList.contains('active')) close(); else open();
    });
    if (overlay) overlay.addEventListener('click', close);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') close();
    });
    sidebar.querySelectorAll('a').forEach(function(l) {
        l.addEventListener('click', function() {
            var h = this.getAttribute('href');
            if (h && !h.startsWith('javascript') && !h.startsWith('#')) close();
        });
    });
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 992) close();
    });
})();

// Photo preview
var photoInput = document.getElementById('photoInput');
if (photoInput) {
    photoInput.addEventListener('change', function(e) {
        var preview = document.getElementById('photoPreview');
        if (!preview) return;
        preview.innerHTML = '';
        var files = e.target.files;
        for (var i = 0; i < files.length && i < 10; i++) {
            (function(file) {
                var reader = new FileReader();
                reader.onload = function(ev) {
                    var div = document.createElement('div');
                    div.className = 'photo-item';
                    div.innerHTML = '<img src="' + ev.target.result + '">';
                    preview.appendChild(div);
                };
                reader.readAsDataURL(file);
            })(files[i]);
        }
    });
}