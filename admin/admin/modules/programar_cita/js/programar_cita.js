(function () {
'use strict';

const API_CITAS = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/programar_cita_model.php')
    : 'models/programar_cita_model.php';

function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s == null ? '' : s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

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

const PC_PER_PAGE_OPTIONS = [15, 25, 50, 100];

let currentPage = 1;
let pcPerPage = 15;
let currentSort = 'fecha_cita';
let currentOrder = 'DESC';
let citasWsCache = {};
let moduleFilters = null;

const paintPagination = (res) => {
    const container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') {
        return;
    }
    AdminPagination.render(container, {
        currentPage: res.page ?? res.current ?? 1,
        totalPages: res.total_pages ?? res.pages ?? 1,
        totalItems: res.total_items ?? 0,
        perPage: res.per_page ?? pcPerPage,
        allowedPerPage: PC_PER_PAGE_OPTIONS,
        onPageChange: (p) => {
            currentPage = p;
            cargarCitas(p);
        },
        onPerPageChange: (n) => {
            pcPerPage = n;
            currentPage = 1;
            cargarCitas(1);
        },
    });
};

const cargarCitas = async (page = 1) => {
    currentPage = page;
    const pagBox = document.getElementById('pagination-container');
    const fd = new FormData();
    fd.append('busqueda', document.getElementById('f-busqueda').value);
    fd.append('estado', document.getElementById('f-estado').value);
    fd.append('desde', document.getElementById('f-desde').value);
    fd.append('hasta', document.getElementById('f-hasta').value);
    fd.append('page', page);
    fd.append('per_page', String(pcPerPage));
    fd.append('sort_by', currentSort);
    fd.append('order', currentOrder);

    try {
        const tbody = document.getElementById('lista-citas-body');
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Cargando...</td></tr>';
        if (pagBox) pagBox.innerHTML = '';

        const resp = await fetch(`${API_CITAS}?action=list`, { method: 'POST', body: fd });
        const res = await resp.json();

        tbody.innerHTML = '';
        citasWsCache = {};

        if (!res.ok) {
            if (pagBox) pagBox.innerHTML = '';
            console.error(res.msg);
            tbody.innerHTML =
                adminEmptyRow(8, 'fas fa-circle-exclamation', 'Error al cargar las citas.')
            return;
        }

        pcPerPage = res.per_page ?? pcPerPage;
        actualizarIconosOrdenCitas();

        if (res.data.length === 0) {
            tbody.innerHTML =
                adminEmptyRow(8, 'fas fa-calendar-xmark', 'No se encontraron citas en este rango.')
            paintPagination(res);
            return;
        }

        res.data.forEach((c) => {
            const tipoDesc = c.tipo_atencion_desc || 'No definido';
            const badge = `badge-${c.estado.replace(/\s+/g, '')}`;

            let nombreAMostrar = c.consultante;
            let htmlPaciente = '';

            if (parseInt(c.es_paciente, 10) === 1) {
                nombreAMostrar = `${c.pac_nombres} ${c.pac_apellidos}`;
                htmlPaciente = `<br><small style="color: green; font-weight: bold;">Paciente</small>`;
            } else {
                htmlPaciente = `<br><small style="color: red;">No registrado como paciente</small>
                                   <br><a href="pacientes.php?dni_prefill=${c.dni}&nombre_prefill=${encodeURIComponent(c.consultante)}" 
                                      class="btn small" style="background: #28a745; color: white; padding: 2px 5px; font-size: 10px; text-decoration: none; border-radius: 3px;">
                                      <i class="fas fa-plus"></i> Crear Paciente</a>`;
            }

            citasWsCache[c.id_cita] = {
                celular: c.celular || '',
                nombre: nombreAMostrar,
                fecha: c.fecha_cita_fmt,
            };

            let accionesHtml = '';
            const btnAtender = `<button type="button" class="btn small primary" data-cita-action="atender" data-id="${c.id_cita}" data-dni="${escapeHtml(c.dni)}" title="Atender"><i class="fas fa-user-md"></i></button>`;
            const btnReprogramar = `<button type="button" class="btn small secondary" data-cita-action="reprogramar" data-id="${c.id_cita}" title="Reprogramar"><i class="fas fa-clock"></i></button>`;
            const btnAnular = `<button type="button" class="btn small danger" data-cita-action="anular" data-id="${c.id_cita}" title="Anular"><i class="fas fa-ban"></i></button>`;
            const btnWhatsapp = `<button type="button" class="btn small" style="background:#25D366; color:white;" data-cita-action="whatsapp" data-id="${c.id_cita}"><i class="fab fa-whatsapp"></i></button>`;

            if (c.estado === 'ASISTIO') {
                accionesHtml = btnWhatsapp;
            } else if (c.estado === 'PROGRAMADO' || c.estado === 'REPROGRAMADO') {
                accionesHtml = `<div style="display:flex; gap:4px;">${btnAtender}${btnReprogramar}${btnAnular}${btnWhatsapp}</div>`;
            } else if (c.estado === 'ANULADO') {
                accionesHtml = '---';
            } else if (c.estado === 'NO ASISTIO') {
                accionesHtml = `<div style="display:flex; gap:4px;">${btnReprogramar}${btnWhatsapp}</div>`;
            }

            tbody.innerHTML += `
                    <tr>
                        <td><strong>${c.fecha_cita_fmt}</strong></td>
                        <td>${c.dni}</td>
                        <td>${nombreAMostrar}${htmlPaciente}</td>
                        <td>${c.celular || '-'}</td>
                        <td><small>${c.fecha_reg_fmt}</small></td>
                        <td>${tipoDesc}</td>
                        <td><span class="badge-status ${badge}">${c.estado}</span></td>
                        <td>${accionesHtml}</td>
                    </tr>`;
        });
        paintPagination(res);
    } catch (error) {
        console.error('Error cargando citas:', error);
        const tbody = document.getElementById('lista-citas-body');
        if (tbody) {
            tbody.innerHTML =
                adminEmptyRow(8, 'fas fa-wifi', 'Error de conexión.')
        }
        if (pagBox) pagBox.innerHTML = '';
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
        ? filtersRoot._adminFiltersInstance
        : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    const cargarTiposAtencion = async () => {
        try {
            const resp = await fetch(`${API_CITAS}?action=get_tipos`);
            const res = await resp.json();
            const select = document.getElementById('tipo_atencion_select');

            if (res.ok && select) {
                select.innerHTML = res.data.map((t) => `<option value="${escapeHtml(t.id_tipo)}">${escapeHtml(t.descripcion)}</option>`).join('');
            }
        } catch (error) {
            console.error('Error cargando tipos de atención:', error);
        }
    };

    document.getElementById('f-busqueda').addEventListener('input', () => {
        cargarCitas(1);
    });

    ['f-desde', 'f-hasta', 'f-estado'].forEach((id) => {
        document.getElementById(id).addEventListener('change', () => {
            cargarCitas(1);
        });
    });

    document.getElementById('btn-buscar-paciente').onclick = async () => {
        const dni = document.getElementById('input_dni').value.trim();
        if (!dni) return alert('Por favor, ingrese un DNI.');

        const fd = new FormData();
        fd.append('dni', dni);

        try {
            const resp = await fetch(`${API_CITAS}?action=search_paciente`, { method: 'POST', body: fd });
            const res = await resp.json();

            if (res.ok) {
                document.getElementById('input_nombre').value = `${res.data.nombres} ${res.data.apellidos}`;
                document.getElementById('input_celular').value = res.data.celular || '';
            } else {
                alert(res.msg);
                document.getElementById('input_nombre').value = '';
                document.getElementById('input_celular').value = '';
            }
        } catch (error) {
            console.error(error);
            alert('Error al conectar con el servidor.');
        }
    };

    document.querySelectorAll('.admin-table th.sortable').forEach((th) => {
        th.addEventListener('click', () => {
            const sortField = th.dataset.sort;
            if (currentSort === sortField) {
                currentOrder = currentOrder === 'ASC' ? 'DESC' : 'ASC';
            } else {
                currentSort = sortField;
                currentOrder = 'ASC';
            }
            cargarCitas(1);
        });
    });

    document.getElementById('btn-nueva-cita').onclick = () => {
        const form = document.getElementById('form-nueva-cita');
        if (form) form.reset();
        document.getElementById('modal-cita').style.display = 'flex';
    };

    document.getElementById('btn-filtrar').onclick = () => {
        cargarCitas(1);
        moduleFilters?.refreshBadge();
    };

    document.getElementById('form-nueva-cita').onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const resp = await fetch(`${API_CITAS}?action=save`, { method: 'POST', body: fd });
        const res = await resp.json();
        if (res.ok) {
            cerrarModales();
            cargarCitas(1);
        } else {
            alert(res.msg);
        }
    };

    document.getElementById('form-reprogramar').onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('id_cita', document.getElementById('repro_id_cita').value);
        fd.append('nueva_fecha', document.getElementById('repro_nueva_fecha').value);

        const resp = await fetch(`${API_CITAS}?action=reprogramar`, { method: 'POST', body: fd });
        const res = await resp.json();
        if (res.ok) {
            cerrarModales();
            cargarCitas(currentPage);
        } else {
            alert(res.msg);
        }
    };

    document.querySelectorAll('[data-cerrar-modales]').forEach((btn) => {
        btn.addEventListener('click', cerrarModales);
    });

    document.getElementById('lista-citas-body')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-cita-action]');
        if (!btn) return;

        const action = btn.getAttribute('data-cita-action');
        const id = parseInt(btn.getAttribute('data-id') || '0', 10);
        if (!id) return;

        if (action === 'atender') {
            atenderCita(btn.getAttribute('data-dni') || '', id);
        } else if (action === 'reprogramar') {
            abrirReprogramar(id);
        } else if (action === 'anular') {
            anularCita(id);
        } else if (action === 'whatsapp') {
            const ws = citasWsCache[id];
            if (ws) enviarWS(ws.celular, ws.nombre, ws.fecha);
        }
    });

    cargarTiposAtencion();
    cargarCitas(1);
});

function cerrarModales() {
    document.querySelectorAll('.modal').forEach((m) => {
        m.style.display = 'none';
    });
}

function abrirReprogramar(id) {
    const form = document.getElementById('form-reprogramar');
    if (form) form.reset();
    document.getElementById('repro_id_cita').value = id;
    document.getElementById('modal-reprogramar').style.display = 'flex';
}

async function anularCita(id) {
    if (!confirm('¿Seguro que deseas ANULAR esta cita?')) return;
    const fd = new FormData();
    fd.append('id_cita', id);
    const resp = await fetch(`${API_CITAS}?action=anular`, { method: 'POST', body: fd });
    const res = await resp.json();
    if (res.ok) {
        cargarCitas(currentPage);
    }
}

function enviarWS(num, pac, fec) {
    if (!num || num === '-') return alert('No hay número de celular registrado');
    const msg = encodeURIComponent(`Hola ${pac}, tu cita ha sido registrada para el ${fec}. ¡Te esperamos!`);
    window.open(`https://api.whatsapp.com/send?phone=51${num}&text=${msg}`, '_blank');
}

function atenderCita(dni, id_cita) {
    window.location.href = `../atenciones/aperturar_atencion.php?dni=${dni}&id_cita=${id_cita}`;
}

function actualizarIconosOrdenCitas() {
    document.querySelectorAll('.admin-table th.sortable').forEach((th) => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === currentSort) {
            th.classList.add(currentOrder.toLowerCase());
        }
    });
}

})();
