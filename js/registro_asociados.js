document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('form-register-asociado');
    const btnSubmit = document.getElementById('btn-submit-asociado');
    const imgCaptcha = document.getElementById('captcha-img');
    const btnRefresh = document.getElementById('btn-refresh-captcha');
    const errorDiv = document.getElementById('register-error');

    if(btnRefresh) {
        btnRefresh.addEventListener('click', () => {
            imgCaptcha.src = 'includes/captcha.php?' + Date.now();
        });
    }

    if(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            errorDiv.style.display = 'none';
            btnSubmit.disabled = true;
            btnSubmit.innerText = 'Procesando registro...';

            const formData = new FormData(form);

            fetch('models/registro_asociados_model.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.ok) {
                    // Redirigir a una página de bienvenida o login
                    alert("Registro exitoso. Ahora puede iniciar sesión.");
                    window.location.href = 'login.php';
                } else {
                    errorDiv.innerText = data.msg;
                    errorDiv.style.display = 'block';
                    btnSubmit.disabled = false;
                    btnSubmit.innerText = 'Registrar Empresa';
                    if(btnRefresh) btnRefresh.click();
                }
            })
            .catch(err => {
                console.error(err);
                btnSubmit.disabled = false;
                btnSubmit.innerText = 'Registrar Empresa';
            });
        });
    }
});