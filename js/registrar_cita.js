document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-registrar-publico');
    const selectTipo = document.getElementById('tipo_atencion_publico');
    const btnRefresh = document.getElementById('btn-refresh-captcha');
    const imgCaptcha = document.getElementById('captcha-img');
    const btnConsultar = document.getElementById('btn-consultar-dni');
    const inputDni = document.getElementById('dni_publico');
    const inputNombre = document.getElementById('nombre_publico');

    // Función para recargar el captcha
    const reloadCaptcha = () => {
        imgCaptcha.src = '../includes/captcha.php?' + Math.random();
        const inputC = form.querySelector('input[name="captcha_user"]');
        if(inputC) inputC.value = '';
    };

    if(btnRefresh) btnRefresh.onclick = reloadCaptcha;

    // Lógica para Consultar DNI
    btnConsultar.onclick = async () => {
        const dni = inputDni.value.trim();
        if (dni.length !== 8) {
            alert("Ingrese un DNI de 8 dígitos.");
            return;
        }

        btnConsultar.disabled = true;
        btnConsultar.innerText = '...';
        inputNombre.value = 'Consultando RENIEC...';

        try {
            const resp = await fetch(`../includes/api_dni.php?dni=${dni}`);
            const res = await resp.json();

            if (res.success && res.data) {
                // Se asume el formato de respuesta de apiperu.dev
                inputNombre.value = res.data.nombre_completo || `${res.data.nombres} ${res.data.apellido_paterno} ${res.data.apellido_materno}`;
            } else {
                alert(res.message || "DNI no encontrado.");
                inputNombre.value = '';
            }
        } catch (error) {
            alert("Error al consultar el DNI.");
            inputNombre.value = '';
        } finally {
            btnConsultar.disabled = false;
            btnConsultar.innerHTML = '<i class="fas fa-search"></i> Consultar DNI';
        }
    };

    // Cargar tipos de atención
    fetch('models/registrar_cita_model.php?action=get_tipos')
        .then(response => response.json())
        .then(res => {
            if (res.ok) {
                let options = '<option value="">Seleccione...</option>';
                res.data.forEach(t => {
                    options += `<option value="${t.id_tipo}">${t.descripcion}</option>`;
                });
                selectTipo.innerHTML = options;
            }
        });

    form.onsubmit = async (e) => {
        e.preventDefault();

        if (!inputNombre.value || inputNombre.value.includes('Buscando')) {
            alert("Debe consultar y validar un DNI primero.");
            return;
        }

        const btnSubmit = form.querySelector('button[type="submit"]');
        btnSubmit.disabled = true;
        btnSubmit.innerText = 'Procesando...';

        const fd = new FormData(form);
        
        try {
            const resp = await fetch('models/registrar_cita_model.php?action=public_save', {
                method: 'POST',
                body: fd
            });
            const res = await resp.json();

            if (res.ok) {
                document.getElementById('form-container').style.display = 'none';
                document.getElementById('msg-success').style.display = 'block';
            } else {
                alert(res.msg);
                btnSubmit.disabled = false;
                btnSubmit.innerText = 'GENERAR MI CITA';
                reloadCaptcha();
            }
        } catch (error) {
            alert("Error de conexión.");
            btnSubmit.disabled = false;
            btnSubmit.innerText = 'GENERAR MI CITA';
            reloadCaptcha();
        }
    };
});