document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('hamburger-btn');
    const sidebar = document.getElementById('admin-sidebar');
    
    if (!btn || !sidebar) return;

    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
    }

    const toggleMenu = () => {
        const isActive = sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
        
        const icon = btn.querySelector('i');
        if (isActive) {
            icon.classList.replace('fa-bars', 'fa-times');
        } else {
            icon.classList.replace('fa-times', 'fa-bars');
        }
    };

    btn.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleMenu();
    });

    overlay.addEventListener('click', toggleMenu);

    const links = sidebar.querySelectorAll('.menu-link');
    links.forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 960) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                const icon = btn.querySelector('i');
                icon.classList.replace('fa-times', 'fa-bars');
            }
        });
    });
});