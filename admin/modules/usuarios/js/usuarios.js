(function () {
'use strict';

const API_USUARIOS = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/usuarios_model.php')
    : 'models/usuarios_model.php';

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

function soloDigitosWa(s) {
  return String(s == null ? '' : s).replace(/\D/g, '');
}

function buildUsuarioWelcomeWaMessage(u) {
  const cfg = window.USUARIO_WA || {};
  const titulo = String(cfg.titulo || 'Chincha.pe');
  const nombre = String(u.nombres || '').trim() || 'Usuario';
  const cuentaActiva = String(u.estado || '') === 'activo';
  const urlCuenta = String(cfg.cuenta || '/cuenta');
  const urlComunidad = String(cfg.comunidad || '/comunidad');
  const urlTerminos = String(cfg.terminos || '/terminos');
  const urlPrivacidad = String(cfg.privacidad || '/privacidad');

  let msg = '¡Hola *' + nombre + '*!\n\n';
  msg += 'Te damos la bienvenida a ' + titulo + ', el directorio digital de Chincha.\n\n';

  if (cuentaActiva) {
    msg += 'Tu cuenta ya está *ACTIVA*. Puedes entrar cuando quieras: ' + urlCuenta + '\n\n';
  } else {
    msg += 'Tu cuenta en ' + titulo + ' aún no está activa. Cuando quede activa podrás entrar aquí: ' + urlCuenta + '\n\n';
  }

  msg += 'Con tu cuenta activa puedes:\n';
  msg += '• Actualizar tu perfil, datos de contacto y direcciones.\n';
  msg += '• Seguir tus pedidos y guardar favoritos.\n';
  msg += '• Explorar el directorio y contactar negocios con más facilidad.\n';
  msg += '• Podrás revisar eventos, empleos y contactar con vendedores en el marketplace.\n';
  msg += '• Podrás publicar alertas ciudadanas, comentarios y mucho más.\n\n';
  msg += 'Te invitamos a dar el siguiente paso: *únete a la Comunidad*.\n';
  msg += 'Con la membresía publicas como usuario, anuncias en el Marketplace, envías eventos y vacantes de trabajo, y participas en sorteos cuando estén habilitados.\n\n';
  msg += 'Únete aquí:\n' + urlComunidad + '\n\n';
  msg += '¡Agreganos a tus contactos y no te pierdas nuestros estados!\n\n';
  msg += 'Revisa nuestros términos de servicio y políticas de privacidad.\n';
  msg += urlTerminos + '\n' + urlPrivacidad + '\n';
  msg += '— Equipo ' + titulo;
  return msg;
}

function whatsappBienvenidaBtn(u) {
  const wa = soloDigitosWa(u.whatsapp || u.telefono);
  if (!wa) {
    return '<button type="button" class="btn small secondary" disabled title="Sin WhatsApp ni teléfono" aria-label="WhatsApp no disponible"><i class="fab fa-whatsapp" aria-hidden="true"></i></button>';
  }
  const num = wa.length === 9 ? '51' + wa : wa;
  const href = 'https://wa.me/' + num + '?text=' + encodeURIComponent(buildUsuarioWelcomeWaMessage(u));
  return '<a class="btn small secondary" href="' + href + '" target="_blank" rel="noopener" title="WhatsApp de bienvenida" aria-label="WhatsApp de bienvenida"><i class="fab fa-whatsapp" aria-hidden="true"></i></a>';
}

const ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
let userPerPage = 15;

// Referencias DOM
const panelListado = document.getElementById('panel-listado');
const panelForm = document.getElementById('panel-form-usuario');
const btnNuevo = document.getElementById('btn-nuevo-usuario');
const btnCancelar = document.getElementById('btn-user-cancelar');
const form = document.getElementById('form-usuario');
const btnGenPass = document.getElementById('btn-gen-pass'); 

const modalEst = document.getElementById('modal-establecimientos');
const formEst = document.getElementById('form-establecimientos');
const containerEst = document.getElementById('container-checkbox-establecimientos');
const modalPerm = document.getElementById('modal-permisos-menu');
const formPerm = document.getElementById('form-permisos-menu');
const containerPerm = document.getElementById('container-permisos-menu');

let paginaActual = 1;
let ordenActual = { col: 'id_usuario', dir: 'DESC' };
let filtrosActuales = {};
let moduleFilters = null;
let usuariosCache = {};
let rolesCache = {};

const panelRoles = document.getElementById('panel-usuario-roles');
const panelRolForm = document.getElementById('panel-rol-form');
const formRol = document.getElementById('form-rol-usuario');

function paintUsuariosPagination(data) {
  const container = document.getElementById('pagination-container');
  if (!container || typeof AdminPagination === 'undefined') {
    return;
  }
  AdminPagination.render(container, {
    currentPage: data.page ?? data.current ?? paginaActual,
    totalPages: data.total_pages ?? data.pages ?? 1,
    totalItems: data.total_items ?? data.total ?? 0,
    perPage: data.per_page ?? data.limit ?? userPerPage,
    allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
    onPageChange: (p) => {
      paginaActual = p;
      cargarUsuarios(p);
    },
    onPerPageChange: (n) => {
      userPerPage = n;
      paginaActual = 1;
      cargarUsuarios(1);
    },
  });
}

async function fetchJSON(url, options = {}) {
  const method = String(options.method || 'GET').toUpperCase();
  const res = method === 'POST' && typeof adminFetch === 'function'
    ? await adminFetch(url, options)
    : await fetch(url, options);
  const text = await res.text();
  try { return JSON.parse(text); } 
  catch (err) { console.error('Error JSON:', text); throw new Error('Respuesta inválida servidor'); }
}

function mostrarFormulario(mostrar) {
    if (mostrar) {
        if(panelForm) {
            panelForm.style.display = 'block';
            setTimeout(() => { panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
        }
    } else {
        if(panelForm) panelForm.style.display = 'none';
        if(panelListado) panelListado.scrollIntoView({ behavior: 'smooth', block: 'start' });
        resetFormUsuario();
    }
}

function resetFormUsuario() {
    form.reset();
    document.getElementById('user-id').value = '';
    document.getElementById('user-form-title').textContent = 'Registrar usuario';
    document.getElementById('user-message').style.display = 'none';
    document.getElementById('user-password').type = 'password';
}

function generarClaveSegura() {
    const chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%&*";
    let password = "";
    for (let i = 0; i < 12; i++) {
        password += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    const inputPass = document.getElementById('user-password');
    inputPass.value = password;
    inputPass.type = 'text'; 
    alert('Contraseña generada: ' + password);
}

function calcularDias(fechaStr) {
    if (!fechaStr) return 'Nunca';
    const fechaUlt = new Date(fechaStr);
    const hoy = new Date();
    const diffDays = Math.floor(Math.abs(hoy - fechaUlt) / (1000 * 60 * 60 * 24));
    if (diffDays === 0) return 'Hoy';
    if (diffDays === 1) return 'Ayer';
    return `Hace ${diffDays} días`;
}

function getClassDias(diasTxt) {
    if (diasTxt === 'Nunca') return 'badge-days';
    if (diasTxt === 'Hoy' || diasTxt === 'Ayer') return 'badge-days green';
    const match = diasTxt.match(/\d+/);
    if(match) {
        const d = parseInt(match[0]);
        if(d < 7) return 'badge-days green';
        if(d < 30) return 'badge-days yellow';
    }
    return 'badge-days red';
}

async function cargarUsuarios(pagina = 1) {
  const tbody = document.querySelector('#tabla-usuarios tbody');
  const pagBox = document.getElementById('pagination-container');

  tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Cargando...</td></tr>';
  if (pagBox) {
    pagBox.innerHTML = '';
  }

  const params = new URLSearchParams({
    action: 'list',
    page: pagina,
    per_page: userPerPage,
    sort: ordenActual.col,
    dir: ordenActual.dir,
    ...filtrosActuales,
  });

  try {
    const data = await fetchJSON(`${API_USUARIOS}?${params.toString()}`);
    if (!data.ok) throw new Error(data.msg);

    userPerPage = data.per_page ?? data.limit ?? userPerPage;

    actualizarIconosOrden();
    tbody.innerHTML = '';
    usuariosCache = {};

    if (data.usuarios.length === 0) {
        tbody.innerHTML = adminEmptyRow(8, 'fas fa-folder-open', 'No hay resultados.');
        paintUsuariosPagination(data);
        return;
    }

    data.usuarios.forEach(u => {
      usuariosCache[u.id_usuario] = u;
      const tr = document.createElement('tr');
      const rolLabel = (window.USUARIO_ROLES_LABELS && window.USUARIO_ROLES_LABELS[u.rol])
        ? window.USUARIO_ROLES_LABELS[u.rol]
        : (u.rol || '');
      const rolStyle = u.rol === 'admin' ? 'font-weight:bold; color:var(--admin-primary);' : '';
      const txtDias = calcularDias(u.fecha_ult_acceso);
      const classDias = getClassDias(txtDias);
      
      const fechaFull = u.fecha_ult_acceso 
        ? new Date(u.fecha_ult_acceso).toLocaleString('es-PE', { 
            year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: true
        }) : '-';

      const rolesPanel = ['admin', 'asociado', 'repartidor', 'reportero'];
      const esPanel = rolesPanel.includes(u.rol);
      const btnEstablecimientos = esPanel
        ? `<button type="button" class="btn small primary" data-usuario-action="establecimientos" data-id="${u.id_usuario}" title="Asignar Establecimientos"><i class="fas fa-store"></i></button>`
        : '';
      const btnPermisosMenu = esPanel
        ? `<button type="button" class="btn small secondary" data-usuario-action="permisos" data-id="${u.id_usuario}" title="Permisos de Menú"><i class="fas fa-shield-alt"></i></button>`
        : '';

      const emailVerificado = Number(u.email_verificado) === 1;
      const emailIcon = emailVerificado
        ? '<i class="fas fa-check-circle" style="color:#16a34a; margin-left:4px;" title="Correo verificado" aria-label="Correo verificado"></i>'
        : '<i class="fas fa-question-circle" style="color:#ca8a04; margin-left:4px;" title="Correo pendiente de verificación" aria-label="Correo pendiente de verificación"></i>';
      const emailHtml = u.email
        ? `${escapeHtml(u.email)}${emailIcon}`
        : '---';

      const fotoHtml = (u.tiene_foto && u.foto_url)
        ? `<img class="tabla-img tabla-img--round" src="${escapeHtml(u.foto_url)}" alt="" width="48" height="48" loading="lazy">`
        : `<span class="tabla-img tabla-img--round tabla-img--initial" aria-hidden="true">${escapeHtml(u.avatar_inicial || '?')}</span>`;

      tr.innerHTML = `
        <td>${fotoHtml}</td>
        <td>
            <div style="font-weight:600;">${escapeHtml(u.nombres || '')} ${escapeHtml(u.apellidos || '')}</div>
            <div style="font-size:0.7rem; color:#888;">IP: ${escapeHtml(u.ultima_ip || '---')} | ${emailHtml}</div>
        </td>
        <td>${escapeHtml(u.dni || '')}</td>
        <td style="${rolStyle}">${escapeHtml(rolLabel)}</td>
        <td>${escapeHtml(u.telefono || '-')}</td>
        <td><span class="${u.estado === 'activo' ? 'badge-days green' : 'badge-days red'}">${escapeHtml((u.estado || '').toUpperCase())}</span></td>
        <td>
            <span class="${classDias}">${txtDias}</span>
            <div style="font-size:0.7rem; color:#888; margin-top:2px;">${fechaFull}</div> 
        </td>
        <td>
          <div style="display:flex; gap:5px;">
              <button type="button" class="btn small" data-usuario-action="edit" data-id="${u.id_usuario}" title="Editar"><i class="fas fa-edit"></i></button>
              ${whatsappBienvenidaBtn(u)}
              ${btnEstablecimientos}
              ${btnPermisosMenu}
              <button type="button" class="${u.estado === 'activo' ? 'btn small secondary' : 'btn small primary'}" data-usuario-action="toggle-status" data-id="${u.id_usuario}" title="Activar/Inactivar">
                <i class="fas ${u.estado === 'activo' ? 'fa-user-slash' : 'fa-user-check'}"></i>
              </button>
              <button type="button" class="btn small danger" data-usuario-action="delete" data-id="${u.id_usuario}" title="Eliminar"><i class="fas fa-trash"></i></button>
          </div>
        </td>
      `;
      tbody.appendChild(tr);
    });

    paginaActual = data.page ?? data.current ?? paginaActual;
    paintUsuariosPagination(data);

  } catch (err) { tbody.innerHTML = adminEmptyRow(8, 'fas fa-circle-exclamation', 'Error al cargar datos'); }
}

async function abrirModalEstablecimientos(id, nombre) {
    document.getElementById('est-id-usuario').value = id;
    document.getElementById('est-nombre-usuario').textContent = nombre;
    containerEst.innerHTML = '<p>Cargando establecimientos...</p>';
    modalEst.style.display = 'flex';

    try {
        const data = await fetchJSON(`${API_USUARIOS}?action=list_establecimientos&id_usuario=${id}`);
        if (!data.ok) throw new Error(data.msg);

        containerEst.innerHTML = '';
        if (data.todos.length === 0) {
            adminEmptyRender(containerEst, 'fas fa-store', 'No hay establecimientos registrados.');
            return;
        }

        data.todos.forEach(est => {
            const acceso = data.accesos.find(a => a.id_establecimiento == est.id_establecimiento);
            const checkId = `est_${est.id_establecimiento}`;
            const radioId = `prin_${est.id_establecimiento}`;
            
            const div = document.createElement('div');
            div.className = 'form-checkbox-card';
            div.style.marginBottom = '10px';
            div.innerHTML = `
                <div style="display:flex; align-items:center; justify-content:space-between; gap:15px;">
                    <label class="checkbox-label-wrapper" for="${checkId}">
                        <input type="checkbox" name="establecimientos[]" value="${est.id_establecimiento}" id="${checkId}" class="checkbox-input-custom" data-toggle-principal ${acceso ? 'checked' : ''}>
                        <span class="checkbox-text">${escapeHtml(est.nombre || '')}</span>
                    </label>
                    <div style="display:flex; align-items:center; gap:5px;">
                        <input type="radio" name="id_principal" value="${est.id_establecimiento}" id="${radioId}" ${acceso && acceso.es_principal == 1 ? 'checked' : ''} ${!acceso ? 'disabled' : ''} required>
                        <label for="${radioId}" style="font-size:0.75rem; margin:0; cursor:pointer;">Principal</label>
                    </div>
                </div>
            `;
            containerEst.appendChild(div);
        });
    } catch (err) { alert(err.message); modalEst.style.display = 'none'; }
}

function togglePrincipalRadio(checkbox) {
    const radio = document.getElementById(`prin_${checkbox.value}`);
    radio.disabled = !checkbox.checked;
    if (!checkbox.checked) radio.checked = false;
}

formEst.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(formEst);
    formData.append('action', 'save_establecimientos');
    try {
        const data = await fetchJSON(API_USUARIOS, { method: 'POST', body: formData });
        if (!data.ok) throw new Error(data.msg);
        alert(data.msg);
        modalEst.style.display = 'none';
    } catch (err) { alert(err.message); }
});

window.cerrarModalEst = () => { modalEst.style.display = 'none'; };

async function abrirModalPermisosMenu(id, nombre) {
    document.getElementById('perm-id-usuario').value = id;
    document.getElementById('perm-nombre-usuario').textContent = nombre;
    containerPerm.innerHTML = '<p>Cargando permisos...</p>';
    modalPerm.style.display = 'flex';

    try {
        const data = await fetchJSON(`${API_USUARIOS}?action=list_menus_permisos&id_usuario=${id}`);
        if (!data.ok) throw new Error(data.msg);

        const permGiroInfo = document.getElementById('perm-giro-info');
        if (permGiroInfo) {
            if (data.giro_nombre) {
                permGiroInfo.textContent = `Solo se muestran menús del giro: ${data.giro_nombre}`;
                permGiroInfo.style.display = 'block';
            } else {
                permGiroInfo.style.display = 'none';
            }
        }

        const mapPerm = new Map();
        data.permisos.forEach((p) => {
            mapPerm.set(Number(p.id_menu), {
                ver: Number(p.puede_ver) === 1,
                editar: Number(p.puede_editar) === 1
            });
        });

        containerPerm.innerHTML = '';
        if (!Array.isArray(data.menus) || data.menus.length === 0) {
            adminEmptyRender(containerPerm, 'fas fa-list', 'No hay menús activos asignados a este giro en Menús Admin.');
            return;
        }

        data.menus.forEach((menu) => {
            const idMenu = Number(menu.id_menu);
            const perm = mapPerm.get(idMenu) || { ver: false, editar: false };
            const item = document.createElement('div');
            item.className = 'form-checkbox-card';
            item.style.marginBottom = '10px';
            item.innerHTML = `
                <div style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
                    <label class="checkbox-label-wrapper" for="perm_ver_${idMenu}">
                        <input type="checkbox" id="perm_ver_${idMenu}" name="menus[${idMenu}][ver]" class="checkbox-input-custom" data-toggle-perm-editar data-id-menu="${idMenu}" ${perm.ver ? 'checked' : ''}>
                        <span class="checkbox-text">${menu.nombre} <small style="color:#666;">(${menu.current_page})</small></span>
                    </label>
                    <label style="display:flex; align-items:center; gap:6px; font-size:0.85rem;">
                        <input type="checkbox" id="perm_edit_${idMenu}" name="menus[${idMenu}][editar]" ${perm.editar ? 'checked' : ''} ${perm.ver ? '' : 'disabled'}>
                        Puede editar
                    </label>
                </div>
            `;
            containerPerm.appendChild(item);
        });
    } catch (err) {
        alert(err.message);
        modalPerm.style.display = 'none';
    }
}

function togglePermEditar(idMenu) {
    const chkVer = document.getElementById(`perm_ver_${idMenu}`);
    const chkEdit = document.getElementById(`perm_edit_${idMenu}`);
    if (!chkVer || !chkEdit) return;
    chkEdit.disabled = !chkVer.checked;
    if (!chkVer.checked) chkEdit.checked = false;
}

window.cerrarModalPermisos = () => {
    modalPerm.style.display = 'none';
    const permGiroInfo = document.getElementById('perm-giro-info');
    if (permGiroInfo) permGiroInfo.style.display = 'none';
};

async function cambiarEstado(id, estadoActual, nombre) {
    const accion = (estadoActual === 'activo') ? 'INACTIVAR' : 'ACTIVAR';
    if (!confirm(`¿Estás seguro que deseas ${accion} al usuario ${nombre}?`)) return;
    const formData = new FormData();
    formData.append('action', 'toggle_status');
    formData.append('id_usuario', id);
    formData.append('estado', estadoActual);
    try {
        const data = await fetchJSON(API_USUARIOS, { method: 'POST', body: formData });
        if (!data.ok) throw new Error(data.msg);
        cargarUsuarios(paginaActual);
    } catch (err) { alert(err.message); }
}

function actualizarIconosOrden() {
    document.querySelectorAll('.sortable').forEach(th => {
        th.classList.remove('asc', 'desc');
        if (th.dataset.sort === ordenActual.col) { th.classList.add(ordenActual.dir.toLowerCase()); }
    });
}

function aplicarFiltros() {
    filtrosActuales = {
        nombre: document.getElementById('f-nombre').value.trim(),
        telefono: document.getElementById('f-telefono').value.trim(),
        rol: document.getElementById('f-rol').value,
        estado: document.getElementById('f-estado').value,
        fecha_ini: document.getElementById('f-fec-ini').value,
        fecha_fin: document.getElementById('f-fec-fin').value
    };
    cargarUsuarios(1);
    moduleFilters?.refreshBadge();
}

function limpiarFiltros() {
    document.getElementById('f-nombre').value = '';
    document.getElementById('f-telefono').value = '';
    document.getElementById('f-rol').value = '';
    document.getElementById('f-estado').value = '';
    document.getElementById('f-fec-ini').value = '';
    document.getElementById('f-fec-fin').value = '';
    filtrosActuales = {};
    cargarUsuarios(1);
    moduleFilters?.refreshBadge();
}

async function guardarUsuario(ev) {
  ev.preventDefault();
  const formData = new FormData(ev.target);
  formData.append('action', 'save');
  try {
    const data = await fetchJSON(API_USUARIOS, { method: 'POST', body: formData });
    if (!data.ok) throw new Error(data.msg);
    alert(data.msg);
    mostrarFormulario(false);
    cargarUsuarios(paginaActual);
  } catch (err) { alert(err.message); }
}

function editar(u) {
    document.getElementById('user-id').value = u.id_usuario;
    document.getElementById('user-dni').value = u.dni || '';
    document.getElementById('user-nombres').value = u.nombres;
    document.getElementById('user-apellidos').value = u.apellidos;
    document.getElementById('user-sexo').value = u.id_sexo || 'M';
    document.getElementById('user-email').value = u.email;
    document.getElementById('user-telefono').value = u.telefono || '';
    const waEl = document.getElementById('user-whatsapp');
    if (waEl) waEl.value = u.whatsapp || '';
    document.getElementById('user-rol').value = u.rol;
    document.getElementById('user-estado').value = u.estado; 
    document.getElementById('user-password').value = '';
    document.getElementById('user-form-title').textContent = 'Editar usuario #' + u.id_usuario;
    mostrarFormulario(true);
}

async function eliminarUsuario(id) {
  if (!confirm('¿Seguro que deseas eliminar este usuario?')) return;
  const formData = new FormData();
  formData.append('action', 'delete');
  formData.append('id_usuario', id);
  try {
    const data = await fetchJSON(API_USUARIOS, { method: 'POST', body: formData });
    if (!data.ok) throw new Error(data.msg);
    alert(data.msg);
    cargarUsuarios(paginaActual);
  } catch (err) { alert(err.message); }
}

function actualizarSelectsRoles(labels, selectedRol) {
  const map = labels || window.USUARIO_ROLES_LABELS || {};
  window.USUARIO_ROLES_LABELS = map;

  const buildOptions = (includeEmpty) => {
    let html = includeEmpty ? '<option value="">Todos</option>' : '';
    Object.keys(map).forEach((codigo) => {
      html += '<option value="' + esc(codigo) + '">' + esc(map[codigo]) + '</option>';
    });
    return html;
  };

  const fRol = document.getElementById('f-rol');
  const userRol = document.getElementById('user-rol');
  const prevF = fRol ? fRol.value : '';
  const prevU = userRol ? userRol.value : (selectedRol || 'usuario');

  if (fRol) {
    fRol.innerHTML = buildOptions(true);
    if (prevF && map[prevF]) fRol.value = prevF;
  }
  if (userRol) {
    userRol.innerHTML = buildOptions(false);
    if (prevU && map[prevU]) userRol.value = prevU;
    else if (map.usuario) userRol.value = 'usuario';
  }
}

function showRolesPanel(show) {
  if (panelRoles) panelRoles.style.display = show ? 'block' : 'none';
  if (panelListado) panelListado.style.display = show ? 'none' : 'block';
  if (panelForm) panelForm.style.display = 'none';
  if (show) {
    hideRolForm();
    cargarRoles();
    panelRoles?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

function hideRolForm() {
  if (panelRolForm) panelRolForm.style.display = 'none';
  formRol?.reset();
  const rolId = document.getElementById('rol-id');
  if (rolId) rolId.value = '0';
  const rolCodigo = document.getElementById('rol-codigo');
  if (rolCodigo) rolCodigo.disabled = false;
}

function openRolForm(row) {
  if (!panelRolForm || !formRol) return;
  const rolId = document.getElementById('rol-id');
  const rolNombre = document.getElementById('rol-nombre');
  const rolCodigo = document.getElementById('rol-codigo');
  const rolEstado = document.getElementById('rol-estado');
  const rolTitle = document.getElementById('rol-form-title');

  if (row) {
    if (rolId) rolId.value = String(row.id_rol || 0);
    if (rolNombre) rolNombre.value = row.nombre || '';
    if (rolCodigo) {
      rolCodigo.value = row.codigo || '';
      rolCodigo.disabled = true;
    }
    if (rolEstado) rolEstado.value = row.estado === 'inactivo' ? 'inactivo' : 'activo';
    if (Number(row.es_sistema) === 1 && rolEstado) {
      rolEstado.disabled = true;
    } else if (rolEstado) {
      rolEstado.disabled = false;
    }
    if (rolTitle) rolTitle.textContent = 'Editar rol';
  } else {
    formRol.reset();
    if (rolId) rolId.value = '0';
    if (rolCodigo) rolCodigo.disabled = false;
    if (rolEstado) {
      rolEstado.value = 'activo';
      rolEstado.disabled = false;
    }
    if (rolTitle) rolTitle.textContent = 'Nuevo rol';
  }

  panelRolForm.style.display = 'block';
  panelRolForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function cargarRoles() {
  const tbody = document.querySelector('#tabla-usuario-roles tbody');
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Cargando roles…</td></tr>';

  try {
    const data = await fetchJSON(API_USUARIOS + '?action=listar_roles');
    if (!data.ok) throw new Error(data.msg || 'No se pudieron cargar los roles');
    rolesCache = {};
    (data.data || []).forEach((row) => { rolesCache[row.id_rol] = row; });

    if (data.labels) actualizarSelectsRoles(data.labels);

    tbody.innerHTML = (data.data || []).map((row) => {
      const sistema = Number(row.es_sistema) === 1;
      const badge = row.estado === 'activo' ? 'badge-days green' : 'badge-days red';
      const btnDel = sistema
        ? ''
        : '<button type="button" class="btn small danger" data-rol-action="delete" data-id="' + row.id_rol + '" title="Eliminar"><i class="fas fa-trash"></i></button>';
      return '<tr>'
        + '<td>' + esc(String(row.orden || '')) + '</td>'
        + '<td><strong>' + esc(row.nombre || '') + '</strong>' + (sistema ? ' <span class="badge-days" style="margin-left:6px;">Sistema</span>' : '') + '</td>'
        + '<td><code>' + esc(row.codigo || '') + '</code></td>'
        + '<td>' + esc(String(row.usuarios || 0)) + '</td>'
        + '<td><span class="' + badge + '">' + esc((row.estado || '').toUpperCase()) + '</span></td>'
        + '<td style="text-align:center; white-space:nowrap;">'
        + '<button type="button" class="btn small secondary" data-rol-action="edit" data-id="' + row.id_rol + '" title="Editar"><i class="fas fa-pen"></i></button> '
        + btnDel
        + '</td>'
        + '</tr>';
    }).join('') || '<tr><td colspan="6" style="text-align:center;">No hay roles registrados.</td></tr>';
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">' + esc(err.message || 'Error') + '</td></tr>';
  }
}

async function guardarRol(ev) {
  ev.preventDefault();
  const fd = new FormData(formRol);
  fd.append('action', 'guardar_rol');
  try {
    const data = await fetchJSON(API_USUARIOS, { method: 'POST', body: fd });
    if (!data.ok) throw new Error(data.msg);
    alert(data.msg);
    hideRolForm();
    cargarRoles();
  } catch (err) {
    alert(err.message);
  }
}

async function eliminarRol(id) {
  if (!window.confirm('¿Eliminar este rol? Si tiene usuarios asignados se desactivará.')) return;
  const fd = new FormData();
  fd.append('action', 'eliminar_rol');
  fd.append('id_rol', String(id));
  try {
    const data = await fetchJSON(API_USUARIOS, { method: 'POST', body: fd });
    if (!data.ok) throw new Error(data.msg);
    alert(data.msg);
    cargarRoles();
  } catch (err) {
    alert(err.message);
  }
}

if (formPerm) {
    formPerm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(formPerm);
        formData.append('action', 'save_menus_permisos');
        try {
            const data = await fetchJSON(API_USUARIOS, { method: 'POST', body: formData });
            if (!data.ok) throw new Error(data.msg);
            alert(data.msg);
            modalPerm.style.display = 'none';
        } catch (err) {
            alert(err.message);
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    cargarUsuarios(1);
    if(btnNuevo) btnNuevo.addEventListener('click', () => { resetFormUsuario(); mostrarFormulario(true); });
    if(btnCancelar) btnCancelar.addEventListener('click', () => mostrarFormulario(false));
    if(form) form.addEventListener('submit', guardarUsuario);
    if(btnGenPass) btnGenPass.addEventListener('click', generarClaveSegura);
    document.getElementById('btn-admin-roles')?.addEventListener('click', () => showRolesPanel(true));
    document.getElementById('btn-roles-cerrar')?.addEventListener('click', () => showRolesPanel(false));
    document.getElementById('btn-rol-nuevo')?.addEventListener('click', () => openRolForm(null));
    document.getElementById('btn-rol-cancelar')?.addEventListener('click', () => hideRolForm());
    formRol?.addEventListener('submit', guardarRol);
    document.getElementById('tabla-usuario-roles')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-rol-action]');
        if (!btn) return;
        const id = parseInt(btn.getAttribute('data-id') || '0', 10);
        if (!id) return;
        const row = rolesCache[id];
        if (btn.getAttribute('data-rol-action') === 'edit' && row) openRolForm(row);
        if (btn.getAttribute('data-rol-action') === 'delete') eliminarRol(id);
    });
    document.getElementById('btn-filtrar').addEventListener('click', aplicarFiltros);
    document.getElementById('btn-limpiar').addEventListener('click', limpiarFiltros);
    document.querySelectorAll('th.sortable').forEach(th => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (ordenActual.col === col) { ordenActual.dir = (ordenActual.dir === 'ASC') ? 'DESC' : 'ASC'; } 
            else { ordenActual.col = col; ordenActual.dir = 'ASC'; }
            cargarUsuarios(1);
        });
    });

    document.getElementById('tabla-usuarios')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-usuario-action]');
        if (!btn) return;

        const action = btn.getAttribute('data-usuario-action');
        const id = parseInt(btn.getAttribute('data-id') || '0', 10);
        if (!id) return;

        const u = usuariosCache[id];
        if (action === 'edit') {
            if (u) editar(u);
        } else if (action === 'establecimientos') {
            abrirModalEstablecimientos(id, u ? (u.nombres || '') : '');
        } else if (action === 'permisos') {
            abrirModalPermisosMenu(id, u ? (u.nombres || '') : '');
        } else if (action === 'toggle-status') {
            if (u) cambiarEstado(id, u.estado || '', u.nombres || '');
        } else if (action === 'delete') {
            eliminarUsuario(id);
        }
    });

    containerEst?.addEventListener('change', (e) => {
        if (e.target.matches('[data-toggle-principal]')) {
            togglePrincipalRadio(e.target);
        }
    });

    containerPerm?.addEventListener('change', (e) => {
        const chk = e.target.closest('[data-toggle-perm-editar]');
        if (chk) {
            const idMenu = parseInt(chk.getAttribute('data-id-menu') || '0', 10);
            if (idMenu) togglePermEditar(idMenu);
        }
    });
});

})();