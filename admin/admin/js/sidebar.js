document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('admin-sidebar');
    const hamburgerBtn = document.getElementById('hamburger-btn');
    
    // --- 1. RECUPERACIÓN INSTANTÁNEA DEL SCROLL ---
    if (sidebar) {
        const storedScroll = localStorage.getItem('sidebar-scroll-pos');
        if (storedScroll !== null) {
            sidebar.scrollTop = parseInt(storedScroll, 10);
        } else {
            const activeLink = document.querySelector('.menu-link.active, .submenu-link.active');
            if (activeLink) {
                activeLink.scrollIntoView({ block: 'center', behavior: 'auto' });
            }
        }
    }

    // --- 2. LÓGICA DE SUBMENÚS (ACORDEÓN) ---
    const parentLinks = document.querySelectorAll('.toggle-parent');
    const menuItems = document.querySelectorAll('.menu-item-has-children');
    const simpleLinks = document.querySelectorAll('.menu-link:not(.toggle-parent)');
    
    menuItems.forEach(item => {
        if (item.querySelector('.submenu-link.active')) {
            item.classList.add('open');
        }
    });

    parentLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const parent = this.parentElement;
            const isOpen = parent.classList.contains('open');
            if (isOpen) {
                e.preventDefault(); 
                parent.classList.remove('open');
            } else {
                menuItems.forEach(item => item.classList.remove('open'));
                parent.classList.add('open');
            }
        });
    });

    simpleLinks.forEach(link => {
        link.addEventListener('click', () => {
            menuItems.forEach(item => item.classList.remove('open'));
        });
    });

    // --- 3. LÓGICA DE COLAPSO (ESCRITORIO) ---
    const btnToggleDesktop = document.getElementById('btn-toggle-desktop');
    if (localStorage.getItem('sidebar-collapsed') === 'true' && window.innerWidth > 960) {
        if (sidebar) sidebar.classList.add('collapsed');
    }

    if (btnToggleDesktop && sidebar) {
        btnToggleDesktop.addEventListener('click', () => {
            if (window.innerWidth > 960) {
                sidebar.classList.toggle('collapsed');
                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebar-collapsed', isCollapsed);
            }
        });
    }

    // --- 4. CAMBIO DE ESTABLECIMIENTO GLOBAL ---
    const selectorEst = document.getElementById('cambiar-establecimiento-global');
    if (selectorEst) {
        selectorEst.addEventListener('change', function() {
            const idLocal = this.value;
            if (!idLocal || idLocal === "0") return;

            const formData = new FormData();
            formData.append('id_establecimiento', idLocal);

            fetch(adminModuleUrl('models/cambiar_establecimiento.php'), {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.ok) {
                    location.reload(); 
                } else {
                    alert('Error al cambiar de local: ' + (data.msg || 'Desconocido'));
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('Error de conexión al cambiar establecimiento.');
            });
        });
    }

    // --- 5. GUARDAR POSICIÓN AL SALIR ---
    window.addEventListener('beforeunload', () => {
        if (sidebar) {
            localStorage.setItem('sidebar-scroll-pos', sidebar.scrollTop);
        }
    });

    // Limpieza visual resize
    window.addEventListener('resize', () => {
        if (window.innerWidth <= 960 && sidebar) {
            sidebar.classList.remove('collapsed');
        }
    });
});