<script>
let deferredPrompt;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    window.deferredPrompt = e;
    console.log('✅ PWA قابل نصب است');
    
    // دکمه را فعال کن
    const btn = document.getElementById('downloadBtn');
    if (btn) btn.classList.add('pwa-ready');
});

window.addEventListener('appinstalled', () => {
    console.log('✅ PWA نصب شد');
    window.deferredPrompt = null;
});
</script>