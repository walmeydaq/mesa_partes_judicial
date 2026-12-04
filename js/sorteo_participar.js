// js/sorteo_participar.js

document.addEventListener('DOMContentLoaded', () => {
    iniciarContador();
    initFormularioParticipacion();
});

function iniciarContador() {
    const container = document.getElementById('countdown-timer');
    if (!container) return;

    const fechaFinStr = container.dataset.end;
    if (!fechaFinStr) return;

    const fechaFin = new Date(fechaFinStr.replace(' ', 'T')).getTime();
    if (isNaN(fechaFin)) return;

    const elDias = document.getElementById('dias');
    const elHoras = document.getElementById('horas');
    const elMinutos = document.getElementById('minutos');
    const elSegundos = document.getElementById('segundos');
    const avisoFinalizado = document.getElementById('countdown-finished');
    const btnSubmit = document.getElementById('btn-submit-sorteo');

    function update() {
        const ahora = new Date().getTime();
        const distancia = fechaFin - ahora;

        if (distancia < 0) {
            container.style.display = 'none';
            if (avisoFinalizado) avisoFinalizado.style.display = 'block';
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Sorteo Finalizado';
                btnSubmit.style.backgroundColor = '#ccc';
                btnSubmit.style.cursor = 'not-allowed';
            }
            return;
        }

        const dias = Math.floor(distancia / (1000 * 60 * 60 * 24));
        const horas = Math.floor((distancia % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutos = Math.floor((distancia % (1000 * 60 * 60)) / (1000 * 60));
        const segundos = Math.floor((distancia % (1000 * 60)) / 1000);

        if (elDias) elDias.innerText = dias < 10 ? '0' + dias : dias;
        if (elHoras) elHoras.innerText = horas < 10 ? '0' + horas : horas;
        if (elMinutos) elMinutos.innerText = minutos < 10 ? '0' + minutos : minutos;
        if (elSegundos) elSegundos.innerText = segundos < 10 ? '0' + segundos : segundos;

        requestAnimationFrame(update);
    }
    update();
}

function initFormularioParticipacion() {
    const form = document.getElementById('form-participacion');
    if (!form) return;

    const tabs = document.querySelectorAll('.tab-btn');
    const fieldBoleta = document.getElementById('fields-boleta');
    const fieldCompra = document.getElementById('fields-compra');
    const fieldGratis = document.getElementById('fields-gratis');
    const uploadWrap = document.getElementById('upload-evidencia-wrap');
    const inputEvidencia = document.getElementById('input-evidencia');
    const inputModalidad = document.getElementById('input-modalidad');

    const inputMontoBoleta = document.getElementById('input-monto-boleta');
    const inputCantCompra = document.getElementById('input-cantidad-compra');
    const displayTotal = document.getElementById('total-pagar');

    const precioTicket = parseFloat(document.getElementById('precio_ticket_base')?.value) || 0;
    const montoMinimo = parseFloat(document.getElementById('monto_minimo_base')?.value) || 0;
    const esAcumulable = parseInt(document.getElementById('es_acumulable_base')?.value, 10) || 0;

    function setMode(mode) {
        inputModalidad.value = mode;
        if (fieldBoleta) fieldBoleta.style.display = mode === 'boleta' ? 'block' : 'none';
        if (fieldCompra) fieldCompra.style.display = mode === 'compra' ? 'block' : 'none';
        if (fieldGratis) fieldGratis.style.display = mode === 'gratis' ? 'block' : 'none';
        if (uploadWrap) uploadWrap.style.display = mode === 'gratis' ? 'none' : 'block';
        if (inputEvidencia) {
            inputEvidencia.required = mode !== 'gratis';
            if (mode === 'gratis') inputEvidencia.value = '';
        }
        if (mode === 'gratis') {
            const inpCant = document.getElementById('input-cantidad-final');
            const inpMonto = document.getElementById('input-monto-final');
            if (inpCant) inpCant.value = '1';
            if (inpMonto) inpMonto.value = '0';
            if (displayTotal) displayTotal.innerText = 'S/ 0.00';
        } else {
            actualizarTotal(mode);
        }
    }

    tabs.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            tabs.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            setMode(btn.dataset.mode);
        });
    });

    const modoUrl = new URLSearchParams(window.location.search).get('modo');
    if (modoUrl === 'compra') {
        const tabCompra = document.querySelector('.tab-btn[data-mode="compra"]');
        if (tabCompra) tabCompra.click();
    }

    if (inputMontoBoleta) {
        inputMontoBoleta.addEventListener('input', () => actualizarTotal('boleta'));
    }
    if (inputCantCompra) {
        inputCantCompra.addEventListener('input', () => actualizarTotal('compra'));
    }

    function actualizarTotal(modo) {
        let total = 0;
        let tickets = 0;

        if (modo === 'boleta') {
            const monto = parseFloat(inputMontoBoleta?.value) || 0;
            total = monto;
            if (montoMinimo > 0 && monto >= montoMinimo) {
                tickets = esAcumulable === 1 ? Math.floor(monto / montoMinimo) : 1;
            }
            const info = document.getElementById('info-tickets-boleta');
            if (info) {
                if (tickets > 0) {
                    info.innerHTML = `Obtienes: <strong>${tickets}</strong> ticket(s)`;
                    info.style.color = '#065f46';
                } else {
                    info.innerHTML = `Monto insuficiente (Mín: S/ ${montoMinimo.toFixed(2)})`;
                    info.style.color = '#dc2626';
                }
            }
        } else if (modo === 'compra') {
            const cant = parseInt(inputCantCompra?.value, 10) || 1;
            total = cant * precioTicket;
            tickets = cant;
        }

        const inpCant = document.getElementById('input-cantidad-final');
        const inpMonto = document.getElementById('input-monto-final');
        if (inpCant) inpCant.value = String(tickets);
        if (inpMonto) inpMonto.value = total.toFixed(2);
        if (displayTotal) displayTotal.innerText = 'S/ ' + total.toFixed(2);
    }

    const modoInicial = inputModalidad?.value || 'boleta';
    setMode(modoInicial);

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const modo = inputModalidad.value;
        const tickets = parseInt(document.getElementById('input-cantidad-final')?.value, 10) || 0;

        if (modo !== 'gratis' && tickets < 1) {
            alert('El monto no es suficiente para obtener al menos 1 ticket.');
            return;
        }

        const btn = document.getElementById('btn-submit-sorteo');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

        const formData = new FormData(form);
        formData.append('csrf_token', window.CSRF_TOKEN || (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''));

        try {
            const res = await fetch('/models/sorteo_registro.php', { method: 'POST', body: formData, credentials: 'same-origin' });
            const text = await res.text();
            let json;
            try {
                json = JSON.parse(text);
            } catch (err) {
                console.error('Error parseando JSON:', text);
                throw new Error('Respuesta inválida del servidor');
            }

            if (json.ok) {
                window.location.href = `/sorteo_exito?token=${encodeURIComponent(json.token)}`;
            } else {
                alert(json.msg || 'No se pudo registrar la participación.');
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        } catch (error) {
            console.error(error);
            alert('Ocurrió un error al procesar la solicitud.');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });
}
