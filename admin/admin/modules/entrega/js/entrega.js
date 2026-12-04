(function () {
'use strict';
function esc(s){return typeof escapeHtml==='function'?escapeHtml(s):String(s??'');}

document.addEventListener('DOMContentLoaded', () => {
    const btnGuia = document.getElementById('btn-buscar-guia');
    const btnDni = document.getElementById('btn-buscar-dni');
    const formEntrega = document.getElementById('form-entrega-final');
    const containerDni = document.getElementById('container-resultados-dni');
    let encomiendaCache = {};

    const mostrarDetalle = (data) => {
        containerDni.style.display = 'none';
        formEntrega.style.display = 'grid';
        document.getElementById('id_encomienda_ent').value = data.id_encomienda;
        document.getElementById('dni_receptor').value = data.destinatario_dni;
        
        document.getElementById('detalle-carga').innerHTML = `
            <div class="status-almacen">EN AGENCIA: ${esc(data.serie_doc)}-${esc(data.num_doc)}</div>
            <p><strong>Destinatario:</strong> ${esc(data.destinatario_nombre)}</p>
            <p><strong>Contenido:</strong> ${esc(data.descripcion_contenido)}</p>
            <p><strong>Peso:</strong> ${esc(data.peso_kg)} KG</p>
            <p><strong>Pago:</strong> <span class="badge-status">${esc(String(data.tipo_pago || '').toUpperCase())}</span></p>
        `;

        if (data.tipo_pago === 'destino') {
            document.getElementById('monto-pago-dest').style.display = 'block';
            document.getElementById('txt-monto-pagar').innerText = data.precio_flete;
        } else {
            document.getElementById('monto-pago-dest').style.display = 'none';
        }
        window.scrollTo({ top: formEntrega.offsetTop, behavior: 'smooth' });
    };

    // Búsqueda por Guía
    btnGuia.onclick = async () => {
        const serie = document.getElementById('busq_serie').value.trim();
        const num = document.getElementById('busq_numero').value.trim();
        if (!serie || !num) return;

        const resp = await fetch(`models/entrega_model.php?action=buscar_guia&serie=${serie}&num=${num}`);
        const res = await resp.json();
        if (res.ok) mostrarDetalle(res.data);
        else alert(res.msg);
    };

    // Búsqueda por DNI
    btnDni.onclick = async () => {
        const dni = document.getElementById('busq_dni').value.trim();
        if (!dni) return;

        const resp = await fetch(`models/entrega_model.php?action=buscar_dni&dni=${dni}`);
        const res = await resp.json();

        if (res.ok) {
            formEntrega.style.display = 'none';
            containerDni.style.display = 'block';
            const lista = document.getElementById('lista-encomiendas-dni');
            encomiendaCache = {};
            lista.innerHTML = res.data.map(item => {
                encomiendaCache[item.id_encomienda] = item;
                return `
                <div class="item-encomienda" data-action="select-encomienda" data-id="${esc(item.id_encomienda)}" role="button" tabindex="0">
                    <strong>${esc(item.serie_doc)}-${esc(item.num_doc)}</strong> | ${esc(item.descripcion_contenido)} | 
                    <span style="color:#0369a1; font-weight:bold;">${esc(String(item.tipo_pago || '').toUpperCase())}</span>
                </div>
            `;
            }).join('');
        } else {
            alert(res.msg);
        }
    };

    document.getElementById('lista-encomiendas-dni')?.addEventListener('click', (e) => {
        const el = e.target.closest('[data-action="select-encomienda"]');
        if (!el) return;
        const id = parseInt(el.dataset.id, 10);
        const data = encomiendaCache[id];
        if (data) mostrarDetalle(data);
    });

    // Guardar Entrega
    formEntrega.onsubmit = async (e) => {
        e.preventDefault();
        const btn = formEntrega.querySelector('button[type="submit"]');
        btn.disabled = true;

        const resp = await fetch('models/entrega_model.php?action=procesar_entrega', {
            method: 'POST',
            body: new FormData(formEntrega)
        });
        const res = await resp.json();

        if (res.ok) {
            alert("Entrega realizada con éxito.");
            location.reload();
        } else {
            alert(res.msg);
            btn.disabled = false;
        }
    };
});
})();
