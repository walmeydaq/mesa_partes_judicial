// js/eventos.js

const EVENTO_API_URL = '/models/evento.php';

let eventoActualId = null; 
let eventoActualObj = null; // Guardar datos para editar
let isEditing = false;      // Bandera para saber si editamos o creamos
let eventosPaginaActual = 1;
let eventosPerPage = 15;

const EVENTOS_PER_PAGE_OPTIONS = (typeof window !== 'undefined' && window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [15, 25, 50, 100];

function eventoEmptyHtml(message, icon) {
    if (typeof buildSectionEmptyBlock === 'function') {
        return buildSectionEmptyBlock(message, icon || 'fa-solid fa-gift');
    }
    return `<div class="section-empty-block" role="status"><p>${escapeHtml(message)}</p></div>`;
}

function renderPaginacionEventos(json) {
    const container = document.getElementById('pagination-eventos');
    if (!container || typeof window.AdminPagination === 'undefined') return;
    if (typeof window.AdminPagination.renderFromResponse === 'function') {
        const meta = window.AdminPagination.renderFromResponse(container, json, {
            fallbackPerPage: eventosPerPage,
            onPageChange: (p) => cargarMisEventos(p),
            onPerPageChange: (n) => {
                eventosPerPage = n;
                cargarMisEventos(1);
            },
        });
        if (meta) {
            eventosPaginaActual = meta.currentPage;
            eventosPerPage = meta.perPage;
        }
        return;
    }
    const totalItems = Number(json.total_items ?? 0);
    const perPage = Number(json.per_page ?? eventosPerPage);
    const totalPages = Number(json.total_pages ?? (Math.ceil(totalItems / perPage) || 1));
    eventosPaginaActual = Number(json.page ?? eventosPaginaActual);
    window.AdminPagination.render(container, {
        currentPage: eventosPaginaActual,
        totalPages,
        totalItems,
        perPage,
        allowedPerPage: EVENTOS_PER_PAGE_OPTIONS,
        onPageChange: (p) => cargarMisEventos(p),
        onPerPageChange: (n) => {
            eventosPerPage = n;
            cargarMisEventos(1);
        },
    });
}

function eventoAssetUrl(path) {
    if (!path) return '/img/eventos/default.jpg';
    const p = String(path).trim();
    if (p === '') return '/img/eventos/default.jpg';
    if (/^https?:\/\//i.test(p)) return p;
    return '/' + p.replace(/^\//, '');
}

function verEventoUrl(cod) {
    return `/ver_evento.php?cod=${encodeURIComponent(String(cod || ''))}`;
}

function eventoCsrfToken() {
    if (typeof window !== 'undefined' && window.CSRF_TOKEN) return window.CSRF_TOKEN;
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function eventoAppendCsrf(fd) {
    if (!fd) return fd;
    const t = eventoCsrfToken();
    if (t && !fd.has('csrf_token')) fd.append('csrf_token', t);
    return fd;
}

function celebracionId(obj) {
    if (!obj) return 0;
    return Number(obj.id_celebracion ?? obj.id_evento ?? 0);
}

function initEventosPanelBindings() {
    const section = document.getElementById('section-mis_celebraciones');
    if (section) {
        section.addEventListener('click', (e) => {
            const tabBtn = e.target.closest('[data-evt-tab]');
            if (tabBtn) {
                const tabName = tabBtn.getAttribute('data-evt-tab');
                if (tabName) switchEventTab(tabName, tabBtn);
                return;
            }

            const btn = e.target.closest('[data-evt-action]');
            if (!btn) return;

            const action = btn.getAttribute('data-evt-action');
            switch (action) {
                case 'crear':
                    mostrarCrearEvento();
                    break;
                case 'cancelar-crear':
                    cancelarCrearEvento();
                    break;
                case 'volver-lista':
                    volverListaEventos();
                    break;
                case 'editar':
                    mostrarEditarEvento();
                    break;
                case 'ver-evento':
                    verEventoActual();
                    break;
                case 'copiar-link':
                    copiarLinkEvento();
                    break;
                case 'agregar-invitado':
                    agregarInvitado();
                    break;
                case 'volver-pedidos':
                    if (typeof window.volverAPedidos === 'function') window.volverAPedidos();
                    break;
            }
        });
    }

    const listaContainer = document.getElementById('lista-eventos-container');
    if (listaContainer) {
        listaContainer.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-evt-action="gestionar"]');
            if (!btn) return;
            const id = parseInt(btn.getAttribute('data-id'), 10);
            if (id && !Number.isNaN(id)) gestionarEvento(id);
        });
    }

    const tablaRegalos = document.getElementById('tabla-lista-regalos');
    if (tablaRegalos) {
        tablaRegalos.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-evt-action]');
            if (!btn) return;
            const action = btn.getAttribute('data-evt-action');
            if (action === 'edit-cantidad') {
                abrirModalEditarCantidad(
                    parseInt(btn.getAttribute('data-id-evento'), 10),
                    parseInt(btn.getAttribute('data-id-producto'), 10),
                    parseInt(btn.getAttribute('data-cantidad'), 10)
                );
            } else if (action === 'eliminar-regalo') {
                const idProducto = parseInt(btn.getAttribute('data-id-producto'), 10);
                if (idProducto && !Number.isNaN(idProducto)) eliminarRegalo(idProducto);
            }
        });
    }

    const ulInvitados = document.getElementById('lista-invitados-ul');
    if (ulInvitados) {
        ulInvitados.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-evt-action="eliminar-invitado"]');
            if (!btn) return;
            const email = btn.getAttribute('data-email');
            if (email) eliminarInvitado(email);
        });
    }

    const resultsRegalos = document.getElementById('results-regalos');
    if (resultsRegalos) {
        resultsRegalos.addEventListener('click', (e) => {
            const item = e.target.closest('.search-item[data-id-producto]');
            if (!item) return;
            const idProd = parseInt(item.getAttribute('data-id-producto'), 10);
            if (idProd && !Number.isNaN(idProd)) agregarProductoALista(idProd);
        });
    }

    const filterCat = document.getElementById('filter-categoria');
    if (filterCat) {
        filterCat.addEventListener('change', () => {
            const searchInput = document.getElementById('search-regalo');
            buscarProductosRegalo(searchInput ? searchInput.value : '');
        });
    }

    const searchRegalo = document.getElementById('search-regalo');
    if (searchRegalo) {
        searchRegalo.addEventListener('input', (ev) => buscarProductosRegalo(ev.target.value));
    }

    const linkCompartir = document.getElementById('link-compartir');
    if (linkCompartir) {
        linkCompartir.addEventListener('focus', () => linkCompartir.select());
    }

    const modalEditCant = document.getElementById('modal-edit-cantidad');
    if (modalEditCant) {
        const closeBtn = modalEditCant.querySelector('.close-modal');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                modalEditCant.style.display = 'none';
            });
        }
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-evt-action="volver-pedidos"]');
        if (!btn) return;
        if (typeof window.volverAPedidos === 'function') window.volverAPedidos();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initEventosPanelBindings();

    const listaEventosContainer = document.getElementById('lista-eventos-container');
    if (listaEventosContainer && (window.CUENTA_SECTION === 'mis_celebraciones' || window.location.pathname.includes('mis_celebraciones'))) {
        cancelarCrearEvento();
        cargarMisEventos();
    }

    // Listener Form Crear/Editar Evento (REUTILIZADO)
    const formCrear = document.getElementById('form-crear-evento');
    if(formCrear) {
        formCrear.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = formCrear.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';

            const fd = new FormData(e.target);
            
            // Determinar acción dinámica
            if(isEditing) {
                fd.append('accion', 'editar_evento');
                fd.append('id_evento', celebracionId(eventoActualObj));
            } else {
                fd.append('accion', 'crear_evento');
            }
            eventoAppendCsrf(fd);

            try {
                const res = await fetch(EVENTO_API_URL, { method:'POST', body:fd });
                const json = await res.json();
                if(json.ok) {
                    alert(json.msg);
                    
                    if(isEditing) {
                        // Si editamos, volvemos al detalle actualizado
                        const id = celebracionId(eventoActualObj);
                        cancelarCrearEvento(); // Limpia form y bandera
                        gestionarEvento(id);   // Recarga detalle
                    } else {
                        // Si creamos, volvemos a la lista
                        formCrear.reset();
                        cancelarCrearEvento();
                        cargarMisEventos();
                    }
                } else { alert(json.msg); }
            } catch(error) { console.error(error); alert("Error de red"); }
            
            btn.disabled = false; btn.innerHTML = originalText;
        });
    }

    // Listener Form Editar Cantidad
    const formEditCant = document.getElementById('form-edit-cantidad');
    if(formEditCant) {
        formEditCant.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = formEditCant.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
            
            const fd = new FormData(formEditCant);
            fd.append('accion', 'editar_cantidad_solicitada');
            eventoAppendCsrf(fd);
            
            try {
                const res = await fetch(EVENTO_API_URL, { method:'POST', body:fd });
                const json = await res.json();
                if(json.ok) {
                    document.getElementById('modal-edit-cantidad').style.display = 'none';
                    // Recargar la tabla
                    gestionarEvento(eventoActualId);
                } else {
                    alert("Error: " + json.msg);
                }
            } catch(e) { console.error(e); }
            
            btn.disabled = false; btn.innerHTML = originalText;
        });
    }

    const gridRecientes = document.getElementById('grid-eventos-recientes');
    if (gridRecientes) {
        cargarEventosRecientes();
    }
});

function mostrarCrearEvento() {
    isEditing = false;
    document.getElementById('view-lista-eventos').style.display = 'none';
    document.getElementById('view-crear-evento').style.display = 'block';
    document.getElementById('gestion-evento-detalle').style.display = 'none';
    
    // Resetear UI a modo "Crear"
    document.querySelector('#view-crear-evento h2').textContent = 'Crear Nuevo Evento';
    document.querySelector('#form-crear-evento button[type="submit"]').textContent = 'Crear Evento';
    document.getElementById('form-crear-evento').reset();
    
    cargarTiposEvento();
}

function mostrarEditarEvento() {
    if(!eventoActualObj) return;
    isEditing = true;

    // Cambiar vista (reutiliza el contenedor de crear)
    document.getElementById('gestion-evento-detalle').style.display = 'none';
    document.getElementById('view-crear-evento').style.display = 'block';

    // UI a modo "Editar"
    document.querySelector('#view-crear-evento h2').textContent = 'Editar Evento';
    const form = document.getElementById('form-crear-evento');
    const btn = form.querySelector('button[type="submit"]');
    btn.textContent = 'Guardar Cambios';

    // Rellenar datos
    cargarTiposEvento().then(() => {
        // Esperamos a cargar tipos para setear el value
        form.id_tipo.value = eventoActualObj.id_tipo;
    });

    form.titulo.value = eventoActualObj.titulo;
    form.id_sexo.value = eventoActualObj.id_sexo;
    form.fecha.value = eventoActualObj.fecha_evento;
    form.fecha_entrega.value = eventoActualObj.fecha_entrega || '';
    form.descripcion.value = eventoActualObj.descripcion || '';
    form.privacidad.value = eventoActualObj.privacidad || 'publico';
    // Nota: El input file no se rellena por seguridad del navegador
}

function cancelarCrearEvento() {
    // Si estábamos editando, al cancelar volvemos al detalle, no a la lista
    if(isEditing) {
        isEditing = false;
        document.getElementById('view-crear-evento').style.display = 'none';
        document.getElementById('gestion-evento-detalle').style.display = 'block';
        
        // Reset visual del formulario
        const form = document.getElementById('form-crear-evento');
        form.reset();
        document.querySelector('#view-crear-evento h2').textContent = 'Crear Nuevo Evento';
        form.querySelector('button[type="submit"]').textContent = 'Crear Evento';
        return;
    }

    // Comportamiento normal (Crear -> Lista)
    document.getElementById('view-crear-evento').style.display = 'none';
    document.getElementById('gestion-evento-detalle').style.display = 'none';
    document.getElementById('view-lista-eventos').style.display = 'block';
}

async function cargarTiposEvento() {
    const select = document.querySelector('select[name="id_tipo"]');
    // Permitimos recargar si estamos editando para asegurar que el value se setee bien
    if(!select) return; 
    try {
        const fd = new FormData(); fd.append('accion', 'obtener_tipos_evento');
        const res = await fetch(EVENTO_API_URL, { method:'POST', body:fd });
        const json = await res.json();
        if(json.ok && json.data) {
            select.innerHTML = '';
            json.data.forEach(t => {
                const opt = document.createElement('option');
                opt.value = t.id_tipo; opt.textContent = t.nombre;
                select.appendChild(opt);
            });
        }
    } catch(e) {}
}

async function cargarCategoriasFiltro() {
    const select = document.getElementById('filter-categoria');
    if(!select || select.options.length > 1) return;
    try {
        const fd = new FormData(); fd.append('accion', 'obtener_categorias');
        const res = await fetch(EVENTO_API_URL, { method:'POST', body:fd });
        const json = await res.json();
        if(json.ok && json.data) {
            json.data.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id_categoria; opt.textContent = c.nombre;
                select.appendChild(opt);
            });
        }
    } catch(e) {}
}

async function cargarMisEventos(pagina = eventosPaginaActual) {
    const container = document.getElementById('lista-eventos-container');
    if (!container) return;

    container.innerHTML = `
        <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; padding:50px 20px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 2.5rem; color: var(--evt-primary); margin-bottom: 15px;"></i>
            <p style="color: #666; font-weight: 500; font-size:1rem;">Cargando tus eventos...</p>
        </div>
    `;

    const fd = new FormData();
    fd.append('accion', 'obtener_mis_celebraciones');
    fd.append('page', String(pagina));
    fd.append('per_page', String(eventosPerPage));

    try {
        const res = await fetch(EVENTO_API_URL, { method:'POST', body:fd });
        const json = await res.json();
        if(json.ok) {
            eventosPaginaActual = Number(json.page ?? pagina);
            eventosPerPage = Number(json.per_page ?? eventosPerPage);
            if(!json.data || json.data.length === 0) {
                container.innerHTML = eventoEmptyHtml('No tienes celebraciones creadas.', 'fa-solid fa-gift');
                renderPaginacionEventos(json);
                return;
            }
            container.innerHTML = '';
            json.data.forEach(evt => {
                    const div = document.createElement('div');
                    div.className = 'event-card';
                    
                    // LÓGICA DE IMAGEN
                    let img = eventoAssetUrl(evt.url_imagen_portada);
                    if (!evt.url_imagen_portada || evt.url_imagen_portada === '') {
                        if (evt.id_sexo === 'M' && evt.url_imagen_m) {
                            img = eventoAssetUrl(evt.url_imagen_m);
                        } else if (evt.id_sexo === 'F' && evt.url_imagen_f) {
                            img = eventoAssetUrl(evt.url_imagen_f);
                        } else {
                            img = '/img/eventos/default.jpg';
                        }
                    }

                    const linkVer = verEventoUrl(evt.codigo_corto);
                    
                    div.innerHTML = `
                        <div class="card-img" style="background-image:url('${escapeHtml(img)}')"></div>
                        <div class="card-body">
                            <h4>${escapeHtml(evt.titulo || '')}</h4>
                            <span class="badge" style="background:#555555; color:#fff; font-size:0.8rem; padding:2px 8px; border-radius:10px;">${escapeHtml(evt.nombre_tipo || 'Celebración')}</span>
                            
                            <p style="margin-top:5px; font-size:0.9rem; color:#666;">
                                <i class="far fa-calendar-alt"></i> ${evt.fecha_evento.split('-').reverse().join('/')}
                            </p>
                            
                            <div class="event-actions">
                                <button type="button" class="btn panel-btn-primary btn-sm" data-evt-action="gestionar" data-id="${celebracionId(evt)}">
                                    <i class="fas fa-cog"></i> Gestionar
                                </button>
                                <a href="${linkVer}" target="_blank" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-eye"></i> Ver
                                </a>
                            </div>
                        </div>
                    `;
                    container.appendChild(div);
                });
            renderPaginacionEventos(json);
        } else {
            container.innerHTML = eventoEmptyHtml(json.msg || 'No tienes celebraciones registradas.', 'fa-solid fa-gift');
            const pagBox = document.getElementById('pagination-eventos');
            if (pagBox) pagBox.innerHTML = '';
        }
    } catch(e) {
        console.error(e);
        container.innerHTML = eventoEmptyHtml('Error al cargar tus eventos.', 'fa-solid fa-wifi');
        const pagBox = document.getElementById('pagination-eventos');
        if (pagBox) pagBox.innerHTML = '';
    }
}

async function gestionarEvento(idEvento) {
    eventoActualId = idEvento;
    // Cambiar vistas
    document.getElementById('view-lista-eventos').style.display = 'none';
    document.getElementById('view-crear-evento').style.display = 'none';
    document.getElementById('gestion-evento-detalle').style.display = 'block';
    
    // Resetear pestañas visualmente (volver a la primera por defecto)
    const firstTabBtn = document.querySelector('.event-tabs .tab-btn');
    if(firstTabBtn) switchEventTab('regalos', firstTabBtn);
    
    cargarCategoriasFiltro();

    const fd = new FormData(); fd.append('accion', 'obtener_detalle_evento'); fd.append('id_evento', idEvento);

    try {
        const res = await fetch(EVENTO_API_URL, { method: 'POST', body: fd });
        const data = await res.json();

        if (data.ok) {
            eventoActualObj = data.evento; // GUARDAR DATOS EN VARIABLE GLOBAL

            // --- DATOS BÁSICOS ---
            document.getElementById('gestion-titulo').textContent = data.evento.titulo;
            
            // ACTUALIZAR LINK VER EVENTO
            const btnVerTop = document.getElementById('btn-ver-evento-top');
            if(btnVerTop) btnVerTop.setAttribute('data-event-url', verEventoUrl(data.evento.codigo_corto));

            // FECHA EVENTO
            let fechaEventoFmt = data.evento.fecha_evento ? data.evento.fecha_evento.split('-').reverse().join('/') : 'No definida';
            document.getElementById('gestion-fecha-evento').textContent = fechaEventoFmt;

            let fechaEntregaFmt = 'No definida';
            if (data.evento.fecha_entrega) {
                fechaEntregaFmt = data.evento.fecha_entrega.split('-').reverse().join('/');
            }
            document.getElementById('gestion-fecha-entrega').textContent = fechaEntregaFmt;

            // --- MOSTRAR SEXO ---
            let sexoTexto = 'No especificado';
            if (data.evento.id_sexo === 'M') sexoTexto = 'Masculino';
            else if (data.evento.id_sexo === 'F') sexoTexto = 'Femenino';
            const spanSexo = document.getElementById('gestion-sexo-display');
            if(spanSexo) spanSexo.textContent = sexoTexto;
            
            // LÓGICA DE IMAGEN EN GESTIONAR
            let img = eventoAssetUrl(data.evento.url_imagen_portada);
            if (!data.evento.url_imagen_portada || data.evento.url_imagen_portada === '') {
                if (data.evento.id_sexo === 'M' && data.evento.url_imagen_m) {
                    img = eventoAssetUrl(data.evento.url_imagen_m);
                } else if (data.evento.id_sexo === 'F' && data.evento.url_imagen_f) {
                    img = eventoAssetUrl(data.evento.url_imagen_f);
                } else {
                    img = '/img/eventos/default.jpg';
                }
            }

            const imgEl = document.getElementById('gestion-img-portada');
            if(imgEl) imgEl.src = img;
            
            const linkUrl = `${window.location.origin}${verEventoUrl(data.evento.codigo_corto)}`;
            const inputLink = document.getElementById('link-compartir');
            if(inputLink) inputLink.value = linkUrl;

            const btnCopy = document.querySelector('.gestion-share-section .btn-copy, .share-box button');
            if(btnCopy) {
                if(navigator.share) {
                    btnCopy.innerHTML = '<i class="fas fa-share-alt"></i> Compartir';
                } else {
                    btnCopy.innerHTML = '<i class="fas fa-copy"></i> Copiar Link';
                }
            }

            // =======================================================
            // 1. RENDERIZAR TABLA GENERAL (GESTIÓN)
            // =======================================================
            const tbody = document.getElementById('tabla-lista-regalos');
            tbody.innerHTML = '';
            
            data.regalos.forEach(r => {
                const cantSol = parseInt(r.cantidad_solicitada) || 1;
                const totalReservasReales = parseInt(r.cantidad_regalada_real) || 0;

                // Calculamos cantidad visual para esta fila
                let cantFila = 0;
                if(r.nombre_reserva) {
                    const estadoRes = r.estado_reserva ? r.estado_reserva.toLowerCase() : '';
                    if (estadoRes !== 'rechazado' && estadoRes !== 'cancelado') {
                        cantFila = 1;
                    }
                }
                
                // Botón editar
                let btnAccionCantidad = '';
                if(totalReservasReales === 0) {
                    btnAccionCantidad = `
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-evt-action="edit-cantidad" data-id-evento="${r.id_evento}" data-id-producto="${r.id_producto}" data-cantidad="${cantSol}" title="Editar cantidad solicitada">
                            <i class="fas fa-pencil-alt" style="font-size:0.8rem;"></i>
                        </button>
                    `;
                } else {
                    btnAccionCantidad = `
                        <span class="text-muted" title="No editable: Ya existen reservas activas">
                            <i class="fas fa-lock" style="font-size:0.8rem; color:#aaa;"></i>
                        </span>
                    `;
                }

                let colCantidades = `
                    <div style="text-align:center;">
                        <span style="display:block; font-weight:600; color:#495057;">
                             ${cantFila} <small style="font-weight:400; color:#888;">Regalado</small>
                        </span>
                        <div style="border-top:1px solid #eee; margin:4px 0;"></div>
                        <div style="display:flex; align-items:center; justify-content:center; gap:6px;">
                            <span style="font-size:0.8rem; color:#555;">${cantSol} Solicitados en total</span>
                            ${btnAccionCantidad}
                        </div>
                    </div>
                `;

                // Info Reserva
                let infoReserva = '<small style="color:#aaa;">-</small>';
                let detalleInfo = '<small style="color:#aaa;">-</small>'; 
                let colAccion = ''; 

                if (r.nombre_reserva) {
                    let rawEstado = r.estado_reserva ? r.estado_reserva.toLowerCase() : 'pendiente';
                    let estMostrar = rawEstado.toUpperCase();
                    let colorEst = '#666'; 

                    switch(rawEstado) {
                        case 'rechazado':
                        case 'cancelado':
                            colorEst = '#000000'; estMostrar = 'RECHAZADO'; break;
                        case 'regalado':
                        case 'pagado':
                        case 'confirmado':
                            colorEst = '#28a745'; estMostrar = 'REGALADO'; break;
                        case 'reservado':
                            colorEst = '#fd7e14'; estMostrar = 'RESERVADO'; break;
                        case 'entregado':
                            colorEst = '#007bff'; estMostrar = 'ENTREGADO'; break;
                        case 'contactando':
                        case 'pendiente':
                            colorEst = '#ffc107'; estMostrar = 'CONTACTANDO'; break;
                        default:
                            colorEst = '#ffc107'; estMostrar = rawEstado.toUpperCase();
                    }

                    infoReserva = `
                        <div style="font-size:0.9rem; line-height:1.2;">
                            <strong>${r.nombre_reserva} ${r.apellido_reserva || ''}</strong><br>
                            <span style="font-size:0.8rem; color:#666;">${r.telefono_reserva || ''}</span><br>
                            <span style="font-size:0.75rem; font-weight:700; color:${colorEst}; margin-top:3px; display:inline-block;">
                                ESTADO: ${estMostrar}
                            </span>
                        </div>
                    `;
                    
                    let dedicatoria = r.dedicatoria ? `<em>"${r.dedicatoria}"</em>` : '';
                    let fechaEntrega = r.fecha_entrega ? `<br><span style="font-size:0.8rem; color:#007bff;"><i class="far fa-calendar-alt"></i> Entrega: ${r.fecha_entrega}</span>` : '';
                    
                    if(dedicatoria || fechaEntrega) {
                        detalleInfo = `<div style="font-size:0.85rem; max-width:250px;">${dedicatoria} ${fechaEntrega}</div>`;
                    } else {
                        detalleInfo = '<small style="color:#aaa;">Sin mensaje</small>';
                    }
                    
                    if(r.telefono_reserva) {
                        let msgWsp = `Hola ${r.nombre_reserva}, ¡muchas gracias por tu regalo (${r.nombre_producto})! Me encantó el detalle.`;
                        let linkWsp = `https://wa.me/${r.telefono_reserva}?text=${encodeURIComponent(msgWsp)}`;
                        colAccion = `
                            <a href="${linkWsp}" target="_blank" class="btn btn-sm" style="background:#25D366; color:#fff; border:none; width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center; border-radius:50%; box-shadow:0 2px 4px rgba(0,0,0,0.1);" title="Agradecer por WhatsApp">
                                <i class="fab fa-whatsapp" style="font-size:1.1rem;"></i>
                            </a>
                        `;
                    } else {
                        colAccion = '<span class="text-muted" style="font-size:0.8rem;">Sin Tlf</span>';
                    }
                } else {
                    infoReserva = '<span style="color:#666;">- Sin reservar -</span>';
                    
                    if(totalReservasReales === 0) {
                        colAccion = `
                            <button type="button" class="btn btn-danger btn-sm" style="width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center;" data-evt-action="eliminar-regalo" data-id-producto="${r.id_producto}" title="Eliminar de la lista">
                                <i class="fas fa-trash"></i>
                            </button>
                        `;
                    } else {
                        colAccion = '<span class="text-muted" title="No se puede eliminar, tiene actividad"><i class="fas fa-lock"></i></span>';
                    }
                }

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <img src="${escapeHtml(r.url_imagen || '')}" style="width:45px; height:45px; object-fit:cover; border-radius:6px; border:1px solid #f0f0f0;">
                            <div>
                                <div style="font-weight:600; color:#333;">${escapeHtml(r.nombre_producto || '')}</div>
                                <small style="color:#888;">S/ ${r.precio}</small>
                            </div>
                        </div>
                    </td>
                    <td style="vertical-align:middle;">${colCantidades}</td>
                    <td style="vertical-align:middle;">${infoReserva}</td>
                    <td style="vertical-align:middle;">${detalleInfo}</td>
                    <td style="vertical-align:middle; text-align:center;">${colAccion}</td>
                `;
                tbody.appendChild(tr);
            });

            // =======================================================
            // 2. NUEVA LÓGICA: TABLA RESUMEN DE REGALOS (Agrupada)
            // =======================================================
            const tbodyResumen = document.getElementById('tabla-resumen-regalos');
            tbodyResumen.innerHTML = '';

            const resumenMap = {};

            data.regalos.forEach(r => {
                // Solo consideramos reservas que tengan usuario asignado
                if (r.nombre_reserva) {
                    const est = r.estado_reserva ? r.estado_reserva.toLowerCase() : '';
                    
                    // --- FILTRO APLICADO: Solo 'regalado' (y variantes) o 'entregado' ---
                    const estadosPermitidos = ['regalado', 'pagado', 'confirmado', 'entregado'];

                    if (estadosPermitidos.includes(est)) {
                        
                        if (!resumenMap[r.id_producto]) {
                            resumenMap[r.id_producto] = {
                                nombre: r.nombre_producto,
                                imagen: r.url_imagen,
                                precio: r.precio,
                                cantidad_total: 0,
                                regaladores: []
                            };
                        }

                        // Aumentar contador
                        resumenMap[r.id_producto].cantidad_total += 1;

                        // Agregar detalle de la persona
                        resumenMap[r.id_producto].regaladores.push({
                            nombre: `${r.nombre_reserva} ${r.apellido_reserva || ''}`,
                            dedicatoria: r.dedicatoria || '',
                            estado: est.toUpperCase()
                        });
                    }
                }
            });

            const idsProductos = Object.keys(resumenMap);
            
            if (idsProductos.length === 0) {
                tbodyResumen.innerHTML = '<tr><td colspan="3" style="text-align:center; padding:30px; color:#999;">Aún no tienes regalos confirmados o entregados.</td></tr>';
            } else {
                idsProductos.forEach(idProd => {
                    const item = resumenMap[idProd];
                    
                    // Construir HTML de la lista de regaladores
                    let listaRegaladoresHTML = '<ul style="list-style:none; padding:0; margin:0;">';
                    item.regaladores.forEach(persona => {
                        let dedicatoriaHtml = persona.dedicatoria 
                            ? `<div style="font-style:italic; color:#666; font-size:0.85rem; margin-top:2px; padding-left:10px; border-left:2px solid #ddd;">"${persona.dedicatoria}"</div>` 
                            : '';
                        
                        // Colorcito para el estado
                        let colorEst = '#28a745'; // Verde
                        if(persona.estado === 'ENTREGADO') colorEst = '#007bff'; // Azul

                        listaRegaladoresHTML += `
                            <li style="margin-bottom:10px; padding-bottom:10px; border-bottom:1px dashed #eee;">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                                    <span style="font-weight:600; color:#2d3748;">
                                        <i class="fas fa-user-check" style="color:var(--evt-primary); margin-right:5px;"></i> ${persona.nombre}
                                    </span>
                                    <span style="font-size:0.75rem; font-weight:bold; color:${colorEst}; background:#f9f9f9; padding:2px 6px; border-radius:4px;">${persona.estado}</span>
                                </div>
                                ${dedicatoriaHtml}
                            </li>
                        `;
                    });
                    listaRegaladoresHTML += '</ul>';

                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td style="vertical-align:top;">
                            <div style="display:flex; align-items:center; gap:15px;">
                                <img src="${item.imagen}" style="width:60px; height:60px; object-fit:cover; border-radius:8px; border:1px solid #eee; box-shadow:0 2px 4px rgba(0,0,0,0.05);">
                                <div>
                                    <div style="font-weight:700; font-size:1rem; color:#2d3748;">${item.nombre}</div>
                                    <div style="color:#718096; font-size:0.9rem;">S/ ${item.precio} c/u</div>
                                </div>
                            </div>
                        </td>
                        <td style="vertical-align:top; text-align:center;">
                            <div style="background:var(--evt-primary); color:#fff; width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto; font-weight:bold; font-size:1.1rem; box-shadow:0 4px 6px rgba(100,168,78, 0.3);">
                                ${item.cantidad_total}
                            </div>
                            <small style="color:#666; display:block; margin-top:5px;">Unidades</small>
                        </td>
                        <td style="vertical-align:top;">
                            ${listaRegaladoresHTML}
                        </td>
                    `;
                    tbodyResumen.appendChild(tr);
                });
            }

            // --- INVITADOS ---
            const ulInv = document.getElementById('lista-invitados-ul');
            ulInv.innerHTML = '';
            
            if(data.invitados && data.invitados.length > 0) {
                data.invitados.forEach(inv => {
                    const li = document.createElement('li');
                    li.className = "guest-item"; 
                    li.innerHTML = `
                        <span class="guest-email-text">
                            <i class="far fa-user" style="margin-right:8px; color:#aaa"></i> ${escapeHtml(inv.email_invitado || '')}
                        </span>
                        <button type="button" data-evt-action="eliminar-invitado" data-email="${escapeHtml(inv.email_invitado || '')}" class="btn-remove-guest" title="Eliminar">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    ulInv.appendChild(li);
                });
            } else {
                ulInv.innerHTML = '<li style="text-align:center; color:#999; padding:10px;">No hay invitados aún.</li>';
            }
        }
    } catch (e) { console.error(e); }
}

function switchEventTab(tabName, btn) {
    document.querySelectorAll('.evt-tab-content').forEach(d => d.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-evt-' + tabName).style.display = 'block';
    if(btn) btn.classList.add('active');
}

let timeoutSearch = null;
function buscarProductosRegalo(val) {
    if(timeoutSearch) clearTimeout(timeoutSearch);
    timeoutSearch = setTimeout(async () => {
        const resCont = document.getElementById('results-regalos');
        const cat = document.getElementById('filter-categoria') ? document.getElementById('filter-categoria').value : 0;

        if(val.length < 3) { resCont.innerHTML=''; resCont.style.display='none'; return; }
        
        const fd = new FormData();
        fd.append('accion', 'buscar_producto');
        fd.append('query', val);
        fd.append('id_categoria', cat);
        
        const res = await fetch(EVENTO_API_URL, { method:'POST', body:fd });
        const json = await res.json();
        
        resCont.innerHTML = '';
        if(json.data && json.data.length > 0) {
            resCont.style.display = 'block';
            json.data.forEach(p => {
                const div = document.createElement('div');
                div.className = 'search-item';
                div.setAttribute('data-id-producto', String(p.id_producto));
                div.innerHTML = `
                    <img src="${escapeHtml(p.url_imagen || '')}" alt="${escapeHtml(p.nombre || '')}"> 
                    <div class="search-item-info" style="flex:1;">
                        <span class="search-item-name">${escapeHtml(p.nombre || '')}</span>
                        <span class="search-item-price">S/ ${escapeHtml(p.precio)}</span>
                    </div>
                    <div style="margin-left: auto;">
                        <i class="fas fa-plus-circle" style="color:var(--evt-primary); font-size:1.2rem;"></i>
                    </div>
                `;
                resCont.appendChild(div);
            });
        } else { resCont.style.display = 'none'; }
    }, 400);
}

async function agregarProductoALista(idProd) {
    const fd = new FormData();
    fd.append('accion', 'agregar_regalo');
    fd.append('id_evento', eventoActualId);
    fd.append('id_producto', idProd);
    eventoAppendCsrf(fd);
    try {
        const res = await fetch(EVENTO_API_URL, { method:'POST', body:fd });
        const json = await res.json();
        if(json.ok) {
            document.getElementById('results-regalos').style.display='none';
            document.getElementById('search-regalo').value='';
            gestionarEvento(eventoActualId); 
        } else { alert(json.msg); }
    } catch(e) { console.error(e); }
}

async function eliminarRegalo(idProducto) {
    if(!confirm('¿Quitar regalo de la lista?')) return;
    const fd = new FormData();
    fd.append('accion', 'eliminar_regalo');
    fd.append('id_evento', eventoActualId);
    fd.append('id_producto', idProducto);
    eventoAppendCsrf(fd);
    try {
        const res = await fetch(EVENTO_API_URL, { method:'POST', body:fd });
        const json = await res.json();
        if(json.ok) gestionarEvento(eventoActualId);
        else alert("Error: " + json.msg);
    } catch(e) { console.error(e); }
}

async function agregarInvitado() {
    const input = document.getElementById('input-email-invitado');
    if(!input.value) return;
    const fd = new FormData();
    fd.append('accion', 'agregar_invitado');
    fd.append('id_evento', eventoActualId);
    fd.append('email', input.value);
    eventoAppendCsrf(fd);
    await fetch(EVENTO_API_URL, { method:'POST', body:fd });
    input.value='';
    gestionarEvento(eventoActualId);
}

async function eliminarInvitado(email) {
    if(!confirm('¿Eliminar invitado?')) return;
    const fd = new FormData();
    fd.append('accion', 'eliminar_invitado'); 
    fd.append('id_evento', eventoActualId);
    fd.append('email', email);
    eventoAppendCsrf(fd);
    
    try {
        const res = await fetch(EVENTO_API_URL, { method:'POST', body:fd });
        gestionarEvento(eventoActualId);
    } catch(e) { console.error(e); }
}

function volverListaEventos() {
    document.getElementById('gestion-evento-detalle').style.display = 'none';
    document.getElementById('view-lista-eventos').style.display = 'block';
    cargarMisEventos(); 
}

async function copiarLinkEvento() {
    var copyText = document.getElementById("link-compartir");
    if (!copyText || !copyText.value) return;

    if (navigator.share) {
        try {
            await navigator.share({
                title: document.getElementById('gestion-titulo').textContent || 'Mi Evento',
                text: '¡Mira mi lista de deseos para este evento!',
                url: copyText.value
            });
            return;
        } catch (err) {
            console.log('Compartir cancelado o no soportado');
        }
    }

    try {
        await navigator.clipboard.writeText(copyText.value);
        alert("✅ Link copiado al portapapeles");
    } catch (err) {
        copyText.select();
        document.execCommand('copy');
        alert("✅ Link copiado al portapapeles");
    }
}

function abrirModalEditarCantidad(idEvento, idProducto, cantActual) {
    document.getElementById('edit-id-evento').value = idEvento;
    document.getElementById('edit-id-producto').value = idProducto;
    document.getElementById('edit-cantidad-val').value = cantActual;
    document.getElementById('modal-edit-cantidad').style.display = 'flex';
}

function verEventoActual() {
    if (eventoActualObj && eventoActualObj.codigo_corto) {
        window.open(verEventoUrl(eventoActualObj.codigo_corto), '_blank');
    } else {
        alert("Primero selecciona un evento.");
    }
}

async function reservarRegalo(idProducto, idEvento) {
    console.log("Reserva iniciada");
}

async function cargarEventosRecientes() {
    const containerSection = document.getElementById('container-eventos-recientes');
    const grid = document.getElementById('grid-eventos-recientes');
    
    // Spinner de carga
    grid.innerHTML = '<p style="text-align:center; width:100%; color:#666;">Cargando eventos...</p>';
    containerSection.style.display = 'block';

    const fd = new FormData();
    fd.append('accion', 'obtener_ultimos_eventos');

    try {
        const res = await fetch(EVENTO_API_URL, { method: 'POST', body: fd });
        const json = await res.json();

        if (json.ok && json.data.length > 0) {
            grid.innerHTML = ''; // Limpiar spinner
            
            // Array de meses para JS (índice 0 es Enero, pero usaremos el string de fecha)
            const mesesEs = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

            json.data.forEach(ev => {
                // 1. LÓGICA DE IMAGEN (Idéntica a la que corregimos en PHP)
                let imgFinal = eventoAssetUrl(ev.url_imagen_portada);
                
                if (!ev.url_imagen_portada || ev.url_imagen_portada === 'img/eventos/default.jpg' || ev.url_imagen_portada.trim() === '') {
                    const sexo = ev.id_sexo ? ev.id_sexo.trim() : '';
                    
                    if (sexo == 'M' && ev.url_imagen_m) {
                        imgFinal = eventoAssetUrl(ev.url_imagen_m);
                    } else if (sexo == 'F' && ev.url_imagen_f) {
                        imgFinal = eventoAssetUrl(ev.url_imagen_f);
                    } else {
                        imgFinal = '/img/eventos/default.jpg';
                    }
                }

                // 2. LÓGICA DE FECHA (Desglosamos el string YYYY-MM-DD para evitar problemas de zona horaria)
                // Ejemplo: "2026-01-31" -> partes[0]=2026, partes[1]=01, partes[2]=31
                const partesFecha = ev.fecha_evento.split('-');
                const dia = partesFecha[2];
                const mesIndex = parseInt(partesFecha[1], 10); // Convierte "01" a 1
                const nombreMes = mesesEs[mesIndex];

                // 3. GENERAR HTML
                const card = document.createElement('a');
                card.href = verEventoUrl(ev.codigo_acceso);
                card.className = 'evt-recent-card';

                const imgWrapper = document.createElement('div');
                imgWrapper.className = 'evt-recent-img-wrapper';

                const imgEl = document.createElement('img');
                imgEl.src = imgFinal;
                imgEl.alt = 'Portada del evento';
                imgEl.className = 'evt-recent-img';
                imgEl.addEventListener('error', function onImgError() {
                    imgEl.removeEventListener('error', onImgError);
                    imgEl.src = '/img/eventos/default.jpg';
                });

                const dateBadge = document.createElement('span');
                dateBadge.className = 'evt-recent-date-badge';
                dateBadge.textContent = `${dia} ${nombreMes}`;

                imgWrapper.appendChild(imgEl);
                imgWrapper.appendChild(dateBadge);

                const infoDiv = document.createElement('div');
                infoDiv.className = 'evt-recent-info';
                infoDiv.innerHTML = `
                    <h4 class="evt-recent-title">${escapeHtml(ev.titulo || '')}</h4>
                    <span class="evt-recent-organizer">Por: ${escapeHtml(ev.organizador || '')}</span>
                    <span class="evt-recent-link">Ver lista <i class="fas fa-arrow-right"></i></span>
                `;

                card.appendChild(imgWrapper);
                card.appendChild(infoDiv);
                grid.appendChild(card);
            });

        } else {
            // Si no hay eventos, ocultamos la sección completa
            containerSection.style.display = 'none';
        }

    } catch (e) {
        console.error("Error cargando eventos recientes:", e);
        grid.innerHTML = '<p>No se pudieron cargar los eventos.</p>';
    }
}