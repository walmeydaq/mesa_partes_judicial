(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-admision');

    // 1. CARGAR AGENCIAS DESDE LA BASE DE DATOS
    const cargarAgencias = async () => {
        const select = document.getElementById('id_agencia_destino');
        try {
            // Se llama a la acción definida arriba en el modelo
            const resp = await fetch('models/admision_model.php?action=list_agencias');
            const res = await resp.json();
            if (res.ok) {
                select.innerHTML = '<option value="">Seleccione Agencia...</option>';
                res.data.forEach(agencia => {
                    select.innerHTML += `<option value="${agencia.id_establecimiento}">${agencia.nombre}</option>`;
                });
            }
        } catch (error) {
            console.error("Error agencias:", error);
        }
    };
    cargarAgencias();

    // 2. CONSULTAR DNI / RUC
    const consultarIdentidad = async (tipo) => {
        const inputDoc = document.getElementById(`${tipo}_dni`);
        const inputNombre = document.getElementById(`${tipo}_nombre`);
        const btn = document.getElementById(`btn-buscar-${tipo}`);
        const dni = inputDoc.value.trim();

        if (dni.length !== 8 && dni.length !== 11) {
            alert("Ingrese un documento válido.");
            return;
        }

        btn.disabled = true;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        try {
            const resp = await fetch(`../../../includes/api_dni.php?dni=${dni}`);
            const res = await resp.json();

            if (res.success) {
                if(res.data) {
                    inputNombre.value = res.data.nombre_completo || 
                                        `${res.data.nombres} ${res.data.apellido_paterno} ${res.data.apellido_materno}`;
                } else {
                    inputNombre.value = res.nombres ? `${res.nombres} ${res.apellidoPaterno}` : "DOCUMENTO ENCONTRADO";
                }
            } else {
                alert(res.message || "No encontrado.");
                inputNombre.value = '';
            }
        } catch (error) {
            console.error("Error API:", error);
            alert("Error de conexión con la API.");
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    };

    document.getElementById('btn-buscar-remitente').onclick = () => consultarIdentidad('remitente');
    document.getElementById('btn-buscar-destinatario').onclick = () => consultarIdentidad('destinatario');

    // 3. GUARDAR ADMISIÓN
    form.onsubmit = async (e) => {
        e.preventDefault();
        
        if (!document.getElementById('remitente_nombre').value || !document.getElementById('destinatario_nombre').value) {
            alert("Debe validar los nombres de remitente y destinatario con la lupa.");
            return;
        }

        const btnSubmit = form.querySelector('button[type="submit"]');
        btnSubmit.disabled = true;

        try {
            const resp = await fetch('models/admision_model.php?action=save', {
                method: 'POST',
                body: new FormData(form)
            });
            const res = await resp.json();

            if (res.ok) {
                alert("Encomienda registrada exitosamente: " + res.codigo);
                window.open(`imprimir/ticket.php?id=${res.id_encomienda}`, '_blank');
                location.reload();
            } else {
                alert(res.msg);
                btnSubmit.disabled = false;
            }
        } catch (error) {
            console.error(error);
            alert("Error al procesar el registro.");
            btnSubmit.disabled = false;
        }
    };
});
})();
