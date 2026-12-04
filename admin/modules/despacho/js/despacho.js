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
    const form = document.getElementById('form-despacho');
    const tbody = document.getElementById('tbody-pendientes');
    const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
    let paginaActual = 1;
    let despachoPerPage = 15;

    function paintDespachoPagination(data) {
        const container = document.getElementById('pagination-container');
        if (!container || typeof AdminPagination === 'undefined') return;
        AdminPagination.render(container, {
            currentPage: data.page ?? paginaActual,
            totalPages: data.total_pages ?? 1,
            totalItems: data.total_items ?? 0,
            perPage: data.per_page ?? despachoPerPage,
            allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
            onPageChange: (p) => { paginaActual = p; cargarPendientes(p); },
            onPerPageChange: (n) => { despachoPerPage = n; paginaActual = 1; cargarPendientes(1); },
        });
    }

    const cargarAgencias = async () => {
        try {
            const resp = await fetch('../admision/models/admision_model.php?action=list_agencias');
            const res = await resp.json();
            if (res.ok) {
                const select = document.getElementById('id_agencia_destino');
                select.innerHTML = '<option value="">Seleccione Agencia Destino...</option>';
                res.data.forEach(ag => {
                    select.innerHTML += `<option value="${ag.id_establecimiento}">${ag.nombre}</option>`;
                });
            }
        } catch (error) {
            console.error("Error al cargar agencias:", error);
        }
    };

    const cargarPendientes = async (pagina = paginaActual) => {
        if (!tbody) return;
        const pagBox = document.getElementById('pagination-container');
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Buscando carga disponible...</td></tr>';
        if (pagBox) pagBox.innerHTML = '';

        const params = new URLSearchParams({
            action: 'list_pendientes',
            page: String(pagina),
            per_page: String(despachoPerPage),
        });

        try {
            const resp = await fetch('models/despacho_model.php?' + params.toString());
            const res = await resp.json();

            if (res.ok) {
                despachoPerPage = res.per_page ?? despachoPerPage;
                paginaActual = res.page ?? pagina;

                if (res.data.length === 0) {
                    tbody.innerHTML = adminEmptyRow(5, 'fas fa-layer-group', 'No hay bultos listos para despacho.');
                    paintDespachoPagination(res);
                    return;
                }

                tbody.innerHTML = res.data.map(item => `
                    <tr>
                        <td><input type="checkbox" name="paquetes[]" value="${item.id_encomienda}"></td>
                        <td><strong>${item.codigo_guia}</strong></td> 
                        <td>${item.des_nombre}</td>
                        <td>${item.agencia_destino}</td>
                        <td>${item.peso_kg} KG</td>
                    </tr>
                `).join('');
                paintDespachoPagination(res);
            }
        } catch (error) {
            console.error("Error:", error);
            tbody.innerHTML = adminEmptyRow(5, 'fas fa-circle-exclamation', 'Error al cargar datos.');
        }
    };

    cargarAgencias();
    cargarPendientes(1);

    const checkAll = document.getElementById('check-all');
    if (checkAll) {
        checkAll.addEventListener('change', (e) => {
            document.querySelectorAll('input[name="paquetes[]"]').forEach(chk => {
                chk.checked = e.target.checked;
            });
        });
    }

    form.onsubmit = async (e) => {
        e.preventDefault();
        const paquetes = document.querySelectorAll('input[name="paquetes[]"]:checked');

        if (paquetes.length === 0) {
            alert("Debe seleccionar al menos una encomienda para el despacho.");
            return;
        }

        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;

        try {
            const resp = await fetch('models/despacho_model.php?action=save_despacho', {
                method: 'POST',
                body: new FormData(form)
            });
            const res = await resp.json();

            if (res.ok) {
                alert("Despacho generado con éxito: " + res.documento);
                window.open(`imprimir/formato_despacho.php?id=${res.id_manifiesto}`, '_blank');
                location.reload();
            } else {
                alert("Error: " + res.msg);
                btn.disabled = false;
            }
        } catch (error) {
            console.error("Error:", error);
            btn.disabled = false;
        }
    };
});
})();
