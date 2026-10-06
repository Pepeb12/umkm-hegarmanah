document.addEventListener('DOMContentLoaded', function() {
    // Menghilangkan alert secara otomatis setelah 3 detik
    const alerts = document.querySelectorAll('.alert:not(.alert-danger)');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 3000);
    });

    // Zoomable Logo Logic
    const zoomableLogos = document.querySelectorAll('.zoomable-logo');
    zoomableLogos.forEach(logo => {
        logo.style.cursor = 'zoom-in';
        logo.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            let overlay = document.getElementById('logoZoomOverlay');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.id = 'logoZoomOverlay';
                overlay.innerHTML = '<img src="' + this.src + '" style="max-width: 90%; max-height: 90%; object-fit: contain; transform: scale(0.5); transition: transform 0.3s ease; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); background: white; padding: 20px;">';
                overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 99999; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s ease; cursor: zoom-out;';
                overlay.onclick = function() {
                    overlay.style.opacity = '0';
                    overlay.children[0].style.transform = 'scale(0.5)';
                    setTimeout(() => overlay.style.display = 'none', 300);
                };
                document.body.appendChild(overlay);
            } else {
                overlay.children[0].src = this.src;
            }
            overlay.style.display = 'flex';
            void overlay.offsetWidth; // trigger reflow
            overlay.style.opacity = '1';
            overlay.children[0].style.transform = 'scale(1)';
        });
    });
});
