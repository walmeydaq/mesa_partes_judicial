(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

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

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-recepcion');
    const idDesp = form.id_despacho.value;
    const tbody = document.getElementById('tbody-items-recepcion');
    const infoHeader = document.getElementById('info-manifiesto');
    const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
    let paginaActual = 1;
    let recepcionPerPage = 15;
    let cabeceraCargada = false;

    function paintRecepcionPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') return;
        AdminPagination.render(container, {
            currentPage: data.page ?? paginaActual,
            totalPages: data.total_pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? recepcionPerPage,
            allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
            onPageChange: (p) => { paginaActual = p; cargarDetalle(p); },
            onPerPageChange: (n) => { recepcionPerPage = n; paginaActual = 1; cargarDetalle(1); },
        });
    }

    const cargarDetalle = async (pagina = paginaActual) => {
        const pagBox = document.getElementById('pagination-container');
        if (!cabeceraCargada) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Buscando bultos vinculados...</td></tr>';
        }
        if (pagBox) pagBox.innerHTML = '';

        const params = new URLSearchParams({
            action: 'get_detalle',
            id: idDesp,
            page: String(pagina),
            per_page: String(recepcionPerPage),
        });

        try {
            const resp = await fetch('models/recepcion_model.php?' + params.toString());
            const res = await resp.json();

            if (res.ok) {
                recepcionPerPage = res.per_page ?? recepcionPerPage;
                paginaActual = res.page ?? pagina;

                if (!cabeceraCargada && res.cab) {
                    infoHeader.innerHTML = `
                    <div class="filter-group">
                        <label>Documento</label>
                        <input type="text" class="filter-input" value="${res.cab.serie_doc}-${res.cab.num_doc}" readonly>
                    </div>
                    <div class="filter-group">
                        <label>Origen</label>
                        <input type="text" class="filter-input" value="${res.cab.agencia_origen}" readonly>
                    </div>
                    <div class="filter-group">
                        <label>Placa Vehículo</label>
                        <input type="text" class="filter-input" value="${res.cab.vehiculo_placa}" readonly style="font-weight:bold; color:#0369a1;">
                    </div>
                    <div class="filter-group">
                        <label>Conductor</label>
                        <input type="text" class="filter-input" value="${res.cab.conductor_nombre}" readonly>
                    </div>
                `;
                    cabeceraCargada = true;
                }

                if (res.items.length === 0) {
                    tbody.innerHTML = adminEmptyRow(5, 'fas fa-layer-group', 'Todos los bultos ya han sido recepcionados.');
                    paintRecepcionPagination(res);
                    return;
                }

                tbody.innerHTML = res.items.map(i => `
                    <tr>
                        <td><input type="checkbox" name="items[]" value="${i.id_encomienda}" checked></td>
                        <td><strong>${i.serie_doc}-${i.num_doc}</strong></td>
                        <td>${i.remitente}</td>
                        <td>${i.destinatario}</td>
                        <td>${i.peso_kg} KG</td>
                    </tr>
                `).join('');
                paintRecepcionPagination(res);
            }
        } catch (e) {
            console.error(e);
            tbody.innerHTML = adminEmptyRow(5, 'fas fa-wifi', 'Error al conectar con el servidor.');
        }
    };

    cargarDetalle(1);

    document.getElementById('check-all').addEventListener('change', (e) => {
        document.querySelectorAll('input[name="items[]"]').forEach(c => c.checked = e.target.checked);
    });

    form.onsubmit = async (e) => {
        e.preventDefault();
        const seleccionados = document.querySelectorAll('input[name="items[]"]:checked');

        if (seleccionados.length === 0) {
            alert("Debe seleccionar al menos un bulto para confirmar su llegada.");
            return;
        }

        if(!confirm("¿Desea marcar los bultos seleccionados como 'Recibidos en Agencia'?")) return;

        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> PROCESANDO...';

        try {
            const resp = await fetch('models/recepcion_model.php?action=save_recepcion', {
                method: 'POST',
                body: new FormData(form)
            });
            const res = await resp.json();

            if (res.ok) {
                alert("La carga ha sido ingresada al almacén de destino con éxito.");
                location.href = "../transito/transito.php";
            } else {
                alert(res.msg);
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-double"></i> CONFIRMAR LLEGADA A ALMACÉN';
            }
        } catch (error) {
            console.error(error);
            btn.disabled = false;
        }
    };
});
})();
