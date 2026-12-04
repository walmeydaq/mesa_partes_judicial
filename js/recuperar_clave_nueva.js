/**
 * Validación de clave + botón «Generar clave segura» en recuperar_clave/nueva.
 * Misma lógica que el registro (js/registro.js).
 */
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('form-recuperar-clave-nueva');
  const pass1 = document.getElementById('new_password');
  const pass2 = document.getElementById('new_password2');
  const btnGenerar = document.getElementById('btn-generar-clave-recover');
  const passHint = document.getElementById('recover-pass-generada-hint');
  const passField = document.getElementById('recover-pass-field');
  const passBubble = document.getElementById('recover-pass-bubble');
  const passReqLen = document.getElementById('recover-pass-req-len');
  const passReqLetter = document.getElementById('recover-pass-req-letter');
  const passReqDigit = document.getElementById('recover-pass-req-digit');

  if (!pass1 || !pass2) return;

  const generarClaveSegura = (length) => {
    length = length || 14;
    const lowers = 'abcdefghijkmnopqrstuvwxyz';
    const uppers = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    const digits = '23456789';
    const symbols = '!@#$%&*?-+';
    const all = lowers + uppers + digits + symbols;
    const pick = (chars) => {
      const arr = new Uint32Array(1);
      crypto.getRandomValues(arr);
      return chars[arr[0] % chars.length];
    };
    const chars = [pick(lowers), pick(uppers), pick(digits), pick(symbols)];
    const rest = new Uint32Array(Math.max(0, length - chars.length));
    crypto.getRandomValues(rest);
    for (let i = 0; i < rest.length; i++) {
      chars.push(all[rest[i] % all.length]);
    }
    for (let i = chars.length - 1; i > 0; i--) {
      const arr = new Uint32Array(1);
      crypto.getRandomValues(arr);
      const j = arr[0] % (i + 1);
      const tmp = chars[i];
      chars[i] = chars[j];
      chars[j] = tmp;
    }
    return chars.join('');
  };

  const evaluarClaveSegura = (value) => {
    const clave = String(value || '');
    return {
      len: clave.length >= 8,
      letter: /[A-Za-z]/.test(clave),
      digit: /\d/.test(clave),
    };
  };

  const claveCumpleReglas = (checks) => !!(checks && checks.len && checks.letter && checks.digit);

  const setReqState = (el, ok) => {
    if (!el) return;
    el.classList.toggle('is-ok', ok);
    const icon = el.querySelector('i');
    if (icon) {
      icon.className = ok ? 'fas fa-check-circle' : 'fas fa-circle';
    }
  };

  const mostrarGloboClave = (visible) => {
    if (!passBubble || !passField) return;
    if (visible) {
      passBubble.hidden = false;
      passBubble.classList.add('is-visible');
      passField.classList.add('has-bubble-open');
    } else {
      passBubble.hidden = true;
      passBubble.classList.remove('is-visible');
      passField.classList.remove('has-bubble-open');
    }
  };

  const actualizarIndicadoresClave = (opts) => {
    opts = opts || {};
    const checks = evaluarClaveSegura(pass1.value);
    setReqState(passReqLen, checks.len);
    setReqState(passReqLetter, checks.letter);
    setReqState(passReqDigit, checks.digit);
    const ok = claveCumpleReglas(checks);
    if (passField) {
      passField.classList.toggle('is-invalid', !ok && pass1.value.length > 0);
    }
    if (opts.forceShow || (!ok && (pass1.value.length > 0 || opts.fromSubmit))) {
      mostrarGloboClave(true);
    } else if (ok) {
      mostrarGloboClave(false);
    }
    return ok;
  };

  if (btnGenerar) {
    btnGenerar.addEventListener('click', async () => {
      const clave = generarClaveSegura(14);
      pass1.value = clave;
      pass2.value = clave;
      pass1.type = 'text';
      pass2.type = 'text';
      actualizarIndicadoresClave();
      const setPassHint = (msg) => {
        if (!passHint) return;
        passHint.hidden = false;
        passHint.textContent = msg;
      };
      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          await navigator.clipboard.writeText(clave);
          setPassHint('Clave segura generada y copiada al portapapeles.');
        } else {
          setPassHint('Clave segura generada. Cópiala antes de continuar.');
        }
      } catch (err) {
        setPassHint('Clave segura generada. Cópiala antes de continuar.');
      }
      pass1.focus();
      pass1.select();
    });
  }

  const hidePlainPass = () => {
    if (pass1.type === 'text') pass1.type = 'password';
    if (pass2.type === 'text') pass2.type = 'password';
  };

  pass1.addEventListener('input', () => {
    hidePlainPass();
    actualizarIndicadoresClave();
  });
  pass1.addEventListener('focus', () => {
    if (pass1.value.length > 0 && !claveCumpleReglas(evaluarClaveSegura(pass1.value))) {
      actualizarIndicadoresClave({ forceShow: true });
    }
  });
  pass1.addEventListener('blur', () => {
    if (claveCumpleReglas(evaluarClaveSegura(pass1.value)) || pass1.value.length === 0) {
      mostrarGloboClave(false);
      if (passField) passField.classList.remove('is-invalid');
    }
  });
  pass2.addEventListener('input', hidePlainPass);

  if (form) {
    form.addEventListener('submit', (e) => {
      if (!actualizarIndicadoresClave({ fromSubmit: true })) {
        e.preventDefault();
        pass1.focus();
        return;
      }
      if (pass1.value !== pass2.value) {
        e.preventDefault();
        alert('Las contraseñas no coinciden.');
        pass2.focus();
      }
    });
  }
});
