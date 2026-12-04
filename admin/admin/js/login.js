// admin/js/login.js
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-login');
    const btn = document.getElementById('btn-login');
    const msgDiv = document.getElementById('admin-login-message');
    const captchaContainer = document.getElementById('captcha-container');
    const captchaImg = document.getElementById('captcha-img');
    const btnRefreshCaptcha = document.getElementById('btn-refresh-captcha');

    const togglePassword = document.getElementById('toggle-password');
    const passwordInput = document.getElementById('password');

    const BTN_IDLE = 'Entrar al panel';

    function setMessage(visible, className, text) {
        if (!msgDiv) return;
        msgDiv.className = 'admin-login-message' + (className ? ' ' + className : '');
        msgDiv.textContent = text || '';
        msgDiv.style.display = visible ? 'block' : 'none';
    }

    if (btnRefreshCaptcha && captchaImg) {
        btnRefreshCaptcha.addEventListener('click', () => {
            captchaImg.src = '../includes/captcha.php?v=' + Math.random();
        });
    }

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', (e) => {
            e.preventDefault();
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePassword.textContent = isPassword ? 'Ocultar' : 'Mostrar';
            togglePassword.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            togglePassword.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
            passwordInput.focus();
        });
    }

    if (!form) return;

    form.onsubmit = async (e) => {
        e.preventDefault();

        btn.disabled = true;
        btn.textContent = 'Verificando…';
        setMessage(false, '', '');

        try {
            const resp = await fetch('models/login_model.php', {
                method: 'POST',
                body: new FormData(form)
            });

            const data = await resp.json();

            if (data.ok) {
                setMessage(true, 'success', data.msg);

                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1000);
            } else {
                setMessage(true, 'error', data.msg);

                if (data.show_captcha) {
                    if (captchaContainer) {
                        captchaContainer.classList.add('is-visible');
                        const captchaInput = document.getElementById('captcha');
                        if (captchaInput) captchaInput.required = true;
                    }
                    if (captchaImg) captchaImg.src = '../includes/captcha.php?v=' + Math.random();
                }

                btn.disabled = false;
                btn.textContent = BTN_IDLE;
            }
        } catch (err) {
            console.error(err);
            setMessage(true, 'error', 'Error crítico en el servidor.');
            btn.disabled = false;
            btn.textContent = BTN_IDLE;
        }
    };
});