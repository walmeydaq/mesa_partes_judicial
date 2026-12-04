// js/aperturar_atencion.js
const API_APERTURA = 'models/aperturar_atencion_model.php';

document.addEventListener('DOMContentLoaded', () => {
    const btnVerificar = document.getElementById('btn-verificar-pac');
    const btnCrear = document.getElementById('btn-crear-pac-link');
    const infoPanel = document.getElementById('info-paciente-container');
    const btnGuardar = document.getElementById('btn-guardar-apertura');
    const dniInput = document.getElementById('dni-busqueda');

    const verificarPaciente = async (dni, citaIdUrl = null) => {
        if (!dni) return;
        const fd = new FormData();
        fd.append('dni', dni);

        try {
            const resp = await fetch(`${API_APERTURA}?action=verify_full_paciente`, { method: 'POST', body: fd });
            const res = await resp.json();

            if (res.ok) {
                // Mostrar datos del paciente
                infoPanel.style.display = 'block';
                btnCrear.style.display = 'none';
                btnGuardar.disabled = false;

                document.getElementById('p-nombres').innerText = res.paciente.nombres;
                document.getElementById('p-apellidos').innerText = res.paciente.apellidos;
                document.getElementById('p-historia').innerText = res.paciente.codigo_historia;
                document.getElementById('p-celular').innerText = res.paciente.celular || 'No registrado';
                document.getElementById('p-email').innerText = res.paciente.email || 'No registrado';
                document.getElementById('p-direccion').innerText = res.paciente.direccion || 'No registrado';
                document.getElementById('id_paciente_hidden').value = res.paciente.id_paciente;

                // Poblar citas con formato exacto de hora y minutos
                const selectCitas = document.getElementById('select-citas-pendientes');
                let options = '<option value="">Atención Directa (Sin cita previa)</option>';
                
                res.citas.forEach(c => {
                    const selected = (citaIdUrl && parseInt(c.id_cita) === parseInt(citaIdUrl)) ? 'selected' : '';
                    options += `<option value="${c.id_cita}" ${selected}>Cita: ${c.fecha_cita_fmt}</option>`;
                });
                
                selectCitas.innerHTML = options;

            } else {
                infoPanel.style.display = 'none';
                btnCrear.style.display = 'flex';
                btnGuardar.disabled = true;
                alert(res.msg || 'Paciente no encontrado');
                
                const selectCitas = document.getElementById('select-citas-pendientes');
                if(res.citas && res.citas.length > 0) {
                    selectCitas.innerHTML = '<option value="">Atención Directa (Sin cita previa)</option>' + 
                        res.citas.map(c => `<option value="${c.id_cita}">Cita: ${c.fecha_cita_fmt} (Requiere registro)</option>`).join('');
                } else {
                    selectCitas.innerHTML = '<option value="">Atención Directa (Sin cita previa)</option>';
                }
            }
        } catch (e) { console.error(e); alert('Error al verificar paciente.'); }
    };

    // Auto-verificar si el DNI y el id_cita vienen en la URL
    const urlParams = new URLSearchParams(window.location.search);
    const dniUrl = urlParams.get('dni');
    const citaUrl = urlParams.get('id_cita'); // Capturamos el ID de la cita de la URL

    if (dniUrl) {
        dniInput.value = dniUrl;
        verificarPaciente(dniUrl, citaUrl);
    }

    btnVerificar.onclick = () => verificarPaciente(dniInput.value.trim());

    document.getElementById('form-apertura-atencion').onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        
        try {
            const resp = await fetch(`${API_APERTURA}?action=save_apertura`, { method: 'POST', body: fd });
            const res = await resp.json();
            if (res.ok) {
                alert(res.msg);
                window.location.href = 'atenciones.php';
            } else {
                alert('Error: ' + res.msg);
            }
        } catch (e) { alert('Error al procesar la apertura.'); }
    };
});