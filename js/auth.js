// auth.js – manejo de login, registro y recuperación de clave

// URLs de los modelos
const API_LOGOUT       = '/models/usuario_logout.php';
const API_REGISTRO     = 'models/usuario_registrar.php';
const API_USUARIO_ACT  = 'models/usuario_actual.php';
const API_RESET        = 'models/usuario_reset_clave.php';
const API_SEXO_LISTAR  = 'models/sexo_listar.php';

function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.style.display = 'flex';
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.style.display = 'none';
}

async function performLogout() {
  try {
    await fetch(API_LOGOUT, { method: 'POST' });
  } catch (e) {
    console.error('Error al cerrar sesión', e);
  } finally {
    window.location.href = '/index.php';
  }
}
window.performLogout = performLogout;

// Opcional: sincronizar botones de invitado si la cabecera los tiene (p. ej. tras AJAX)
function setUserGreeting(data) {
  const btnLogin = document.getElementById('btn-login');
  const btnLogout = document.getElementById('btn-logout');
  const headerAuth = document.querySelector('.header-auth-buttons');

  if (btnLogin) {
    btnLogin.style.display = data && data.logged ? 'none' : 'inline-flex';
  }
  if (btnLogout) {
    btnLogout.style.display = data && data.logged ? 'inline-block' : 'none';
  }
  if (headerAuth) {
    headerAuth.style.display = data && data.logged ? 'none' : '';
  }
}

// Consultar si hay sesión al cargar la página
async function checkSession() {
  try {
    const res = await fetch(API_USUARIO_ACT);
    const json = await res.json();
    setUserGreeting(json);
  } catch (e) {
    console.error('Error al verificar sesión', e);
  }
}


// Cargar opciones de sexo para el registro
async function loadSexOptions() {
  const sel = document.getElementById('reg-id-sexo');
  if (!sel) return;

  try {
    const res = await fetch(API_SEXO_LISTAR);
    if (!res.ok) throw new Error('No se pudo cargar sexos');
    const data = await res.json();

    sel.innerHTML = '<option value="">Seleccione sexo</option>' +
      data.map(s => `<option value="${s.id_sexo}">${s.descripcion}</option>`).join('');
  } catch (e) {
    console.error('Error cargando sexos', e);
    sel.innerHTML = '<option value="">Error al cargar</option>';
  }
}

document.addEventListener('DOMContentLoaded', () => {

  // Botones cabecera
  const btnLogin = document.getElementById('btn-login');
  const btnLogout = document.getElementById('btn-logout');
  const linkToRegister = document.getElementById('link-to-register');
  const linkToLogin = document.getElementById('link-to-login');
  const linkToReset = document.getElementById('link-to-reset');

  // Formularios
  const formLogin = document.getElementById('form-login');
  const formRegister = document.getElementById('form-register');
  const formReset = document.getElementById('form-reset');

  // Cerrar modal al click en X
  document.querySelectorAll('.modal .close-modal').forEach(btn => {
    btn.addEventListener('click', () => {
      const modal = btn.closest('.modal');
      if (modal) modal.style.display = 'none';
    });
  });

  // Abrir login
  if (btnLogin) {
    btnLogin.addEventListener('click', (e) => {
      // Opcional: podrías quitar el preventDefault, porque es un <a>
      e.preventDefault();
      window.location.href = '/login.php';
    });
  }

  if (btnLogout) {
    btnLogout.addEventListener('click', (e) => {
      e.preventDefault();
      performLogout();
    });
  }

  const drawerLogout = document.getElementById('drawer-logout');
  if (drawerLogout) {
    drawerLogout.addEventListener('click', (e) => {
      e.preventDefault();
      performLogout();
    });
  }

  const headerLogout = document.getElementById('header-logout');
  if (headerLogout) {
    headerLogout.addEventListener('click', (e) => {
      e.preventDefault();
      performLogout();
    });
  }

  (function initHeaderUserMenu() {
    const menuRoot = document.querySelector('.header-user-menu');
    const menuBtn = document.getElementById('header-user-menu-btn');
    const menuPanel = document.getElementById('header-user-dropdown');
    if (!menuRoot || !menuBtn || !menuPanel) return;

    const setOpen = (open) => {
      menuRoot.classList.toggle('is-open', open);
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        menuPanel.hidden = false;
        menuPanel.removeAttribute('hidden');
      } else {
        menuPanel.hidden = true;
        menuPanel.setAttribute('hidden', '');
      }
    };

    const isOpen = () => !menuPanel.hidden && menuPanel.getAttribute('hidden') === null;

    menuBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      setOpen(!isOpen());
    });

    menuPanel.addEventListener('click', (e) => {
      e.stopPropagation();
    });

    document.addEventListener('click', (e) => {
      if (!isOpen()) return;
      if (menuRoot.contains(e.target)) return;
      setOpen(false);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isOpen()) {
        setOpen(false);
        menuBtn.focus();
      }
    });
  })();

  // Ir de login a registro
  if (linkToRegister) {
    linkToRegister.addEventListener('click', (e) => {
      e.preventDefault();
      closeModal('modal-login');
      openModal('modal-register');
    });
  }

  // Ir de registro a login
  if (linkToLogin) {
    linkToLogin.addEventListener('click', (e) => {
      e.preventDefault();
      closeModal('modal-register');
      openModal('modal-login');
    });
  }

  // Ir a recuperar clave desde login
  if (linkToReset) {
    linkToReset.addEventListener('click', (e) => {
      e.preventDefault();
      closeModal('modal-login');
      openModal('modal-reset');
    });
  }

  // Submit login
  if (formLogin) {
    formLogin.addEventListener('submit', async (e) => {
      e.preventDefault();
      const formData = new FormData(formLogin);

      try {
        const res = await fetch(API_LOGIN, {
          method: 'POST',
          body: formData
        });
        const json = await res.json();
        alert(json.msg || (json.ok ? 'Login correcto' : 'Error de login'));

        if (json.ok) {
          // Si el login fue exitoso, redirigimos al panel de usuario
          
          window.location.href = '/cuenta';
        }
      } catch (err) {
        console.error(err);
        alert('Error al iniciar sesión');
      }
    });
  }

  // Submit registro
  if (formRegister) {
    formRegister.addEventListener('submit', async (e) => {
      e.preventDefault();
      const formData = new FormData(formRegister);

      const pass = formData.get('password');
      const rep = formData.get('password2');
      if (pass !== rep) {
        alert('Las contraseñas no coinciden.');
        return;
      }

      try {
        const res = await fetch(API_REGISTRO, {
          method: 'POST',
          body: formData
        });
        const json = await res.json();
        alert(json.msg || (json.ok ? 'Registrado correctamente' : 'Error al registrar'));

        if (json.ok) {
          closeModal('modal-register');
          openModal('modal-login');
        }
      } catch (err) {
        console.error(err);
        alert('Error al registrar usuario');
      }
    });
  }

  // Submit reset
  if (formReset) {
    formReset.addEventListener('submit', async (e) => {
      e.preventDefault();
      const formData = new FormData(formReset);

      const pass = formData.get('new_password');
      const rep = formData.get('new_password2');
      if (pass !== rep) {
        alert('Las contraseñas no coinciden.');
        return;
      }

      try {
        const res = await fetch(API_RESET, {
          method: 'POST',
          body: formData
        });
        const json = await res.json();
        alert(json.msg || (json.ok ? 'Contraseña actualizada' : 'Error al actualizar'));

        if (json.ok) {
          closeModal('modal-reset');
          openModal('modal-login');
        }
      } catch (err) {
        console.error(err);
        alert('Error al recuperar contraseña');
      }
    });
  }

  function bootstrapAuthUi() {
    if (typeof window.userIsLoggedIn === 'boolean') {
      setUserGreeting({ logged: window.userIsLoggedIn });
      return;
    }
    if (document.getElementById('form-login') || document.getElementById('btn-login')) {
      checkSession();
    }
  }

  bootstrapAuthUi();
  loadSexOptions();
});

document.addEventListener('DOMContentLoaded', () => {
    const btnScroll = document.getElementById('btn-scroll-top');
    if (!btnScroll) return;

    window.addEventListener('scroll', () => {
        if (window.scrollY > 300) {
            btnScroll.classList.add('show');
        } else {
            btnScroll.classList.remove('show');
        }
    });

    btnScroll.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
});