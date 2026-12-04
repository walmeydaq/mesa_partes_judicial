(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

const API_SESIONES = 'models/sesiones_model.php';

document.addEventListener('DOMContentLoaded', () => {
    const idAtencion = document.getElementById('id_atencion_url').value;
    const contenedor = document.getElementById('contenedor-servicios-sesiones');

    const gestionarSesion = async (id) => {
        try {
            const resp = await fetch(`${API_SESIONES}?action=get_sesion&id=${id}`);
            const res = await resp.json();
            if (res.ok) {
                const s = res.data;
                document.getElementById('id_sesion_hidden').value = s.id_sesion;
                document.getElementById('edit-fecha').value = s.fecha_programada ? s.fecha_programada.replace(' ', 'T').substring(0,16) : '';
                document.getElementById('edit-estado').value = s.estado;
                document.getElementById('edit-indicaciones').value = s.indicaciones || '';
                document.getElementById('modal-editar-sesion').style.display = 'flex';
            } else {
                alert("Error: " + res.msg);
            }
        } catch (e) {
            console.error(e);
            alert("Error al cargar datos de la sesión.");
        }
    };

    const agregarSesionExtra = async (idDetalle) => {
        if (!confirm("¿Desea agregar una sesión adicional a este servicio?")) return;
        try {
            const fd = new FormData();
            fd.append('id_detalle', idDetalle);
            const resp = await fetch(`${API_SESIONES}?action=add_extra_sesion`, { method: 'POST', body: fd });
            const res = await resp.json();
            if (res.ok) {
                alert(res.msg);
                location.reload();
            } else {
                alert("Error: " + res.msg);
            }
        } catch (e) {
            console.error(e);
        }
    };

    const abrirBulkSchedule = (idDetalle, totalSesiones) => {
        document.getElementById('bulk_id_detalle').value = idDetalle;
        const select = document.getElementById('bulk_desde_sesion');
        select.innerHTML = '';
        for(let i=1; i<=totalSesiones; i++) {
            select.innerHTML += `<option value="${i}">Sesión ${i}</option>`;
        }
        document.getElementById('modal-bulk-schedule').style.display = 'flex';
    };

    const cargarSesiones = async () => {
        try {
            const resp = await fetch(`${API_SESIONES}?action=list_by_atencion&id_atencion=${idAtencion}`);
            const res = await resp.json();
            if (res.ok) {
                contenedor.innerHTML = '';
                res.data.forEach(serv => {
                    let html = `
                        <div class="servicio-header">
                            <span>${serv.servicio_nombre} (${serv.cantidad_sesiones} Sesiones)</span>
                            <div class="header-actions">
                                <button type="button" class="btn small info" data-action="bulk-schedule" data-id="${serv.id_detalle}" data-total="${serv.cantidad_sesiones}">
                                    <i class="fas fa-calendar-alt"></i> Programar Fechas
                                </button>
                                <button type="button" class="btn small primary" data-action="add-extra" data-id="${serv.id_detalle}" title="Agregar Sesión Extra">
                                    <i class="fas fa-plus"></i> Agregar Sesión
                                </button>
                            </div>
                        </div>`;
                    
                    serv.sesiones_lista.forEach(ses => {
                        const fechaTxt = ses.fecha_programada ? ses.fecha_programada.substring(0,16) : '<i>No programada</i>';
                        const editorTxt = ses.editor_nombre ? `<br><small style="color:#666">Ed. por: ${ses.editor_nombre}</small>` : '';

                        html += `
                            <div class="sesion-card">
                                <div><strong>Sesión ${ses.numero_sesion}</strong></div>
                                <div><small>Indicaciones:</small><br>${ses.indicaciones || '<span style="color:#999">Sin indicaciones</span>'}</div>
                                <div><i class="fas fa-calendar-day"></i> ${fechaTxt}${editorTxt}</div>
                                <div class="estado-${ses.estado}">${ses.estado.toUpperCase()}</div>
                                <div style="text-align:right">
                                    <button type="button" class="btn small secondary" data-action="gestionar" data-id="${ses.id_sesion}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    contenedor.innerHTML += html;
                });
            }
        } catch (e) { console.error(e); }
    };

    contenedor.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;

        const action = btn.dataset.action;
        const id = parseInt(btn.dataset.id, 10);
        if (!id) return;

        if (action === 'bulk-schedule') {
            abrirBulkSchedule(id, parseInt(btn.dataset.total, 10));
        } else if (action === 'add-extra') {
            agregarSesionExtra(id);
        } else if (action === 'gestionar') {
            gestionarSesion(id);
        }
    });

    const formGestion = document.getElementById('form-gestion-sesion');
    if(formGestion){
        formGestion.onsubmit = async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            try {
                const resp = await fetch(`${API_SESIONES}?action=update_sesion`, { method: 'POST', body: fd });
                if (!resp.ok) throw new Error("Error servidor");
                const res = await resp.json();
                if (res.ok) {
                    alert(res.msg);
                    document.getElementById('modal-editar-sesion').style.display = 'none';
                    cargarSesiones();
                } else alert("Error: " + res.msg);
            } catch (e) { console.error(e); }
        };
    }

    const formBulk = document.getElementById('form-bulk-schedule');
    if(formBulk){
        formBulk.onsubmit = async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            try {
                const resp = await fetch(`${API_SESIONES}?action=bulk_schedule`, { method: 'POST', body: fd });
                const res = await resp.json();
                if (res.ok) {
                    alert(res.msg);
                    document.getElementById('modal-bulk-schedule').style.display = 'none';
                    cargarSesiones();
                } else alert("Error: " + res.msg);
            } catch (e) { console.error(e); }
        };
    }

    cargarSesiones();

    document.getElementById('btn-retornar-origen')?.addEventListener('click', retornarOrigen);
});

// Función para retornar dinámicamente según el origen
window.retornarOrigen = () => {
    const origen = document.referrer;
    if (origen.includes('lista_sesiones.php')) {
        window.location.href = '../sesiones/lista_sesiones.php';
    } else {
        window.location.href = '../atenciones/atenciones.php';
    }
};
})();
