document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('form-register-repartidor');
    const btnSubmit = document.getElementById('btn-submit-repartidor');
    const imgCaptcha = document.getElementById('captcha-img');
    const btnRefresh = document.getElementById('btn-refresh-captcha');
    const errorDiv = document.getElementById('register-error');

    if(btnRefresh && imgCaptcha) {
        btnRefresh.addEventListener('click', () => {
            imgCaptcha.src = 'includes/captcha.php?' + Date.now();
        });
    }

    if(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            errorDiv.style.display = 'none';
            btnSubmit.disabled = true;
            btnSubmit.innerText = 'Enviando postulación...';

            const formData = new FormData(form);

            fetch('models/registro_repartidores_model.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.ok) {
                    alert("¡Bienvenido! Su cuenta de repartidor ha sido creada.");
                    window.location.href = 'login.php';
                } else {
                    errorDiv.innerText = data.msg;
                    errorDiv.style.display = 'block';
                    errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    
                    btnSubmit.disabled = false;
                    btnSubmit.innerText = 'Postular como Repartidor';
                    if(btnRefresh) btnRefresh.click();
                }
            })
            .catch(err => {
                console.error("Error:", err);
                btnSubmit.disabled = false;
                btnSubmit.innerText = 'Postular como Repartidor';
                errorDiv.innerText = "Error de conexión con el servidor.";
                errorDiv.style.display = 'block';
            });
        });
    }
});