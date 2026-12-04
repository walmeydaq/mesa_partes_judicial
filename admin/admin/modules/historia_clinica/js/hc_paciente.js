const API_HC_DETALLE = 'models/hc_paciente_model.php';

document.addEventListener('DOMContentLoaded', () => {
function adminEmptyHtml(icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.html({ icon: icon, message: message })
    : '<div style="text-align:center;">' + (typeof escapeHtml === 'function' ? escapeHtml(message) : String(message == null ? '' : message)) + '</div>';
}
function adminEmptyRow(cols, icon, message) {
  return (typeof AdminEmptyState !== 'undefined')
    ? AdminEmptyState.tableRow(cols, { icon: icon, message: message })
    : '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof escapeHtml === 'function' ? escapeHtml(message) : String(message == null ? '' : message)) + '</td></tr>';
}
function adminEmptyRender(el, icon, message) {
  if (!el) return;
  if (typeof AdminEmptyState !== 'undefined') AdminEmptyState.render(el, { icon: icon, message: message });
  else el.innerHTML = '<div style="text-align:center;">' + (typeof escapeHtml === 'function' ? escapeHtml(message) : String(message == null ? '' : message)) + '</div>';
}

    const idPaciente = document.getElementById('id_paciente_hc').value;
    const container = document.getElementById('historial-atenciones-container');

    // Esta es la función principal de carga
    const cargarHistorialCompleto = async () => {
        try {
            const resp = await fetch(`${API_HC_DETALLE}?action=get_full_hc&id_paciente=${idPaciente}`);
            const res = await resp.json();

            if (res.ok) {
                if (res.data.length === 0) {
                    adminEmptyRender(container, 'fas fa-stethoscope', 'No hay atenciones registradas para este paciente.');
                    return;
                }

                let html = '';
                res.data.forEach(at => {
                    html += `
                        <div class="timeline-atencion">
                            <div class="atencion-header">
                                <div>
                                    <strong style="color:var(--admin-primary); font-size:1.1rem;">Atención: ${at.codigo_atencion}</strong>
                                    <span style="margin-left:15px; color:#64748b;"><i class="far fa-calendar-alt"></i> ${at.fecha_fmt}</span>
                                </div>
                                <div>
                                    <span class="badge" style="background:#e2e8f0;">${at.estado_atencion.toUpperCase()}</span>
                                </div>
                            </div>
                    `;

                    at.servicios.forEach(serv => {
                        html += `
                            <div style="margin-bottom:15px; padding-left:10px;">
                                <h4 style="color:#334155; border-bottom:1px solid #e2e8f0; padding-bottom:5px;">
                                    <i class="fas fa-hand-holding-medical"></i> ${serv.servicio_nombre}
                                </h4>
                                <div class="sesiones-container" style="margin-top:10px;">
                        `;

                        serv.sesiones.forEach(ses => {
                            const fechaSes = ses.fecha_programada ? ses.fecha_programada.substring(0,16) : 'S/P';
                            html += `
                                <div class="sesion-row" style="position:relative;">
                                    <div style="display:flex; justify-content:space-between; font-size:0.85rem; padding-right: 40px;">
                                        <span><strong>Sesión ${ses.numero_sesion}</strong> (${fechaSes})</span>
                                        <span style="font-weight:bold; color:${ses.estado === 'realizado' ? '#10b981' : '#f59e0b'}">${ses.estado.toUpperCase()}</span>
                                    </div>
                                    
                                    <button type="button" class="btn small secondary"
                                            data-action="edit-sesion" data-id="${ses.id_sesion}"
                                            style="position:absolute; top:5px; right:5px; padding:2px 6px;" title="Editar">
                                        <i class="fas fa-edit" style="font-size: 0.8rem;"></i>
                                    </button>

                                    ${ses.indicaciones ? `
                                        <div class="indicacion-box">
                                            <strong>Indicaciones:</strong> ${ses.indicaciones}
                                            <div style="text-align:right; font-size:0.7rem; color:#94a3b8; margin-top:2px;">
                                                Registrado por: ${ses.editor || 'Sistema'}
                                            </div>
                                        </div>
                                    ` : '<div style="color:#94a3b8; font-size:0.8rem; margin-top:5px;">Sin indicaciones registradas.</div>'}
                                </div>
                            `;
                        });
                        html += `</div></div>`;
                    });
                    html += `</div>`;
                });
                container.innerHTML = html;
            } else {
                adminEmptyRender(container, 'fas fa-circle-exclamation', 'Error: ' + (res.msg || ''));
            }
        } catch (e) {
            console.error(e);
            adminEmptyRender(container, 'fas fa-circle-exclamation', 'Error al cargar el historial.');
        }
    };

    const abrirEditarSesionHC = async (id) => {
        try {
            const resp = await fetch(`${API_HC_DETALLE}?action=get_sesion&id=${id}`);
            const res = await resp.json();
            if (res.ok) {
                const s = res.data;
                document.getElementById('hc_id_sesion_hidden').value = s.id_sesion;
                document.getElementById('hc-edit-fecha').value = s.fecha_programada ? s.fecha_programada.replace(' ', 'T').substring(0,16) : '';
                document.getElementById('hc-edit-estado').value = s.estado;
                document.getElementById('hc-edit-indicaciones').value = s.indicaciones || '';
                document.getElementById('modal-editar-sesion-hc').style.display = 'flex';
            }
        } catch (e) { console.error(e); }
    };

    container.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        if (btn.dataset.action === 'edit-sesion') {
            abrirEditarSesionHC(parseInt(btn.dataset.id, 10));
        }
    });

    const formEditHC = document.getElementById('form-edit-sesion-hc');
    if(formEditHC){
        formEditHC.onsubmit = async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            try {
                const resp = await fetch(API_HC_DETALLE, { method: 'POST', body: fd });
                const res = await resp.json();
                if (res.ok) {
                    document.getElementById('modal-editar-sesion-hc').style.display = 'none';
                    cargarHistorialCompleto(); // Recarga después de editar
                } else {
                    alert("Error: " + res.msg);
                }
            } catch (e) { console.error(e); }
        };
    }

    // CORRECCIÓN AQUÍ: Se llama a la función correcta definida arriba[cite: 24]
    cargarHistorialCompleto();

    document.getElementById('btn-print-hc')?.addEventListener('click', () => {
        openPrintModalHC(parseInt(idPaciente, 10));
    });

    document.querySelectorAll('[data-print-format]').forEach((btn) => {
        btn.addEventListener('click', () => ejecutarImpresionHCFull(btn.getAttribute('data-print-format')));
    });
});

// Funciones de impresión (llamadas desde PHP)
window.openPrintModalHC = (id) => {
    document.getElementById('print_id_hc_full').value = id;
    document.getElementById('modal-impresion-hc').style.display = 'flex';
};

window.ejecutarImpresionHCFull = (formato) => {
    const id = document.getElementById('print_id_hc_full').value;
    if(id) {
        if (formato === 'ficha') {
            window.open(`imprimir/imprimir_ficha.php?id=${id}`, '_blank');
        } else {
            window.open(`imprimir/imprimir_hc.php?id=${id}&formato=${formato}`, '_blank');
        }
        document.getElementById('modal-impresion-hc').style.display = 'none';
    }
};