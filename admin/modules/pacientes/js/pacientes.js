const API_PACIENTES = 'models/pacientes_model.php';

document.addEventListener('DOMContentLoaded', async () => {
    const form = document.getElementById('form-paciente-registro');
    const idHidden = document.getElementById('id_paciente_hidden').value;

    // Manejo de Pestañas
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            document.querySelectorAll('.tab-btn, .tab-content').forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
            const target = document.getElementById('tab-' + btn.dataset.tab);
            if (target) target.classList.add('active');
        });
    });

    // Cargar datos si es edición
    if (idHidden) {
        try {
            const resp = await fetch(`${API_PACIENTES}?action=get&id=${idHidden}`);
            const res = await resp.json();
            if (res.ok) {
                const p = res.data;
                form.dni.value = p.dni || '';
                form.nombres.value = p.nombres || '';
                form.apellidos.value = p.apellidos || '';
                form.fecha_nacimiento.value = p.fecha_nacimiento || '';
                form.sexo.value = p.sexo || '';
                form.celular.value = p.celular || '';
                form.email.value = p.email || '';
                form.estado_civil.value = p.estado_civil || 'Soltero';
                form.ocupacion.value = p.ocupacion || '';
                form.direccion.value = p.direccion || '';
                form.grupo_sanguineo.value = p.grupo_sanguineo || '';
                form.antecedentes_alergias.value = p.antecedentes_alergias || '';
                form.antecedentes_patologicos.value = p.antecedentes_patologicos || '';
                form.habitos_nocivos.value = p.habitos_nocivos || '';
                form.medicacion_actual.value = p.medicacion_actual || '';
                form.datos_adicionales.value = p.datos_adicionales || '';
                
                if(p.hc_formateada) console.log("Cargando Historia: " + p.hc_formateada);
            } else {
                alert(res.msg);
            }
        } catch (error) {
            console.error("Error al cargar datos:", error);
        }
    }

    // Guardar
    form.onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        try {
            const resp = await fetch(`${API_PACIENTES}?action=save`, { method: 'POST', body: fd });
            
            // Verificamos si la respuesta es un JSON válido
            const text = await resp.text();
            let res;
            try {
                res = JSON.parse(text);
            } catch (e) {
                console.error("Respuesta no JSON:", text);
                throw new Error("El servidor devolvió una respuesta inválida.");
            }

            if (res.ok) {
                alert(res.msg);
                window.location.href = '../historia_clinica/historia_clinica.php';
            } else {
                // Aquí ahora verás el mensaje real (ej: "No existe serie HC")
                alert('Atención: ' + res.msg);
            }
        } catch (error) {
            console.error(error);
            alert('Fallo en la solicitud: ' + error.message);
        }
    };
});