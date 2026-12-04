document.addEventListener('DOMContentLoaded', function () {
    const formRegister = document.getElementById('form-register-secure');
    const errorDiv = document.getElementById('register-error');
    const btnSubmit = document.getElementById('btn-submit-register');
    const btnRefresh = document.getElementById('btn-refresh-captcha');
    const imgCaptcha = document.getElementById('captcha-img');
    const captchaWrap = document.getElementById('register-captcha-wrap');
    const inputCaptcha = document.getElementById('captcha');
    const btnConsultarDni = document.getElementById('btn-consultar-dni');
    const inputDni = document.getElementById('reg-dni');
    const inputNombres = document.getElementById('reg-nombres');
    const inputApellidos = document.getElementById('reg-apellidos');
    const inputNombreCompleto = document.getElementById('reg-nombre-completo');
    const nombreCheck = document.getElementById('reg-nombre-check');

    const setNombreCheckVisible = (ok) => {
        if (!nombreCheck) return;
        nombreCheck.classList.toggle('is-visible', !!ok);
        nombreCheck.setAttribute('aria-hidden', ok ? 'false' : 'true');
    };

    const syncNombreCompleto = () => {
        if (!inputNombreCompleto) return;
        const ape = inputApellidos ? inputApellidos.value.trim() : '';
        const nom = inputNombres ? inputNombres.value.trim() : '';
        inputNombreCompleto.value = ape && nom ? `${ape} ${nom}` : '';
    };

    const titleCaseWords = (s) => {
        const t = String(s || '').trim();
        if (!t) return '';
        return t
            .split(/\s+/)
            .map((w) => (w.length ? w.charAt(0).toUpperCase() + w.slice(1).toLowerCase() : ''))
            .join(' ');
    };

    let dniConsultadoOk = null;

    const showRegisterError = (msg) => {
        if (errorDiv) {
            errorDiv.innerText = msg;
            errorDiv.classList.remove('is-success');
            errorDiv.style.display = 'block';
            errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            alert(msg);
        }
    };

    const showRegisterSuccess = (msg) => {
        if (errorDiv) {
            errorDiv.innerText = msg;
            errorDiv.classList.add('is-success');
            errorDiv.style.display = 'block';
            errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    };

    const generarClaveSegura = (length = 14) => {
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

    const pass1 = document.getElementById('reg-pass');
    const pass2 = document.getElementById('reg-pass2');
    const btnGenerarClave = document.getElementById('btn-generar-clave-registro');
    const passHint = document.getElementById('reg-pass-generada-hint');
    const passField = document.getElementById('reg-pass-field');
    const passBubble = document.getElementById('reg-pass-bubble');
    const passReqLen = document.getElementById('reg-pass-req-len');
    const passReqLetter = document.getElementById('reg-pass-req-letter');
    const passReqDigit = document.getElementById('reg-pass-req-digit');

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
        if (!pass1) return true;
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

    if (btnGenerarClave && pass1 && pass2) {
        btnGenerarClave.addEventListener('click', async () => {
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

    if (pass1) {
        const hidePlainPass = () => {
            if (pass1.type === 'text') pass1.type = 'password';
            if (pass2 && pass2.type === 'text') pass2.type = 'password';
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
    }
    if (pass2) {
        pass2.addEventListener('input', () => {
            if (pass2.type === 'text') pass2.type = 'password';
            if (pass1 && pass1.type === 'text') pass1.type = 'password';
        });
    }

    const refreshCaptchaImage = () => {
        if (imgCaptcha) {
            imgCaptcha.src = '/includes/captcha.php?v=' + Date.now();
        }
    };

    const ensureCaptchaVisible = () => {
        if (!captchaWrap || !inputCaptcha) return;
        captchaWrap.style.display = 'block';
        inputCaptcha.required = true;
        refreshCaptchaImage();
    };

    const aplicarDatosReniec = (data) => {
        if (!data) return;

        let nombresRaw = (data.nombres || '').trim();
        const apPat = (data.apellido_paterno || '').trim();
        const apMat = (data.apellido_materno || '').trim();
        let apellidosRaw = [apPat, apMat].filter(Boolean).join(' ').trim();

        if (!nombresRaw && !apellidosRaw) {
            const completo = (data.nombre_completo || '').trim();
            if (completo) {
                const parts = completo.split(/\s+/).filter(Boolean);
                if (parts.length >= 3) {
                    apellidosRaw = `${parts[0]} ${parts[1]}`;
                    nombresRaw = parts.slice(2).join(' ');
                } else if (parts.length === 2) {
                    apellidosRaw = parts[0];
                    nombresRaw = parts[1];
                } else {
                    nombresRaw = completo;
                }
            }
        }

        const nombres = titleCaseWords(nombresRaw);
        const apellidos = titleCaseWords(apellidosRaw);

        if (inputNombres) inputNombres.value = nombres;
        if (inputApellidos) inputApellidos.value = apellidos;
        syncNombreCompleto();
    };

    if (btnConsultarDni && inputDni) {
        btnConsultarDni.addEventListener('click', async function () {
            const dni = inputDni.value.trim();
            if (dni.length !== 8) {
                showRegisterError('Ingrese un DNI de 8 dígitos.');
                return;
            }

            if (errorDiv) errorDiv.style.display = 'none';

            const labelOriginal = btnConsultarDni.innerHTML;
            btnConsultarDni.disabled = true;
            btnConsultarDni.innerHTML = '...';

            if (inputNombreCompleto) inputNombreCompleto.placeholder = 'Consultando...';

            try {
                const resp = await fetch('/includes/api_dni.php?dni=' + encodeURIComponent(dni));
                let res;
                try {
                    res = await resp.json();
                } catch {
                    showRegisterError('Respuesta inválida del servicio de DNI.');
                    if (inputNombres) inputNombres.value = '';
                    if (inputApellidos) inputApellidos.value = '';
                    syncNombreCompleto();
                    dniConsultadoOk = null;
                    setNombreCheckVisible(false);
                    return;
                }

                if (res.success && res.data) {
                    aplicarDatosReniec(res.data);
                    const nomOk = inputNombres && inputNombres.value.trim();
                    const apeOk = inputApellidos && inputApellidos.value.trim();
                    if (!nomOk || !apeOk) {
                        showRegisterError('No se obtuvieron apellidos y nombres completos para este DNI.');
                        if (inputNombres) inputNombres.value = '';
                        if (inputApellidos) inputApellidos.value = '';
                        syncNombreCompleto();
                        dniConsultadoOk = null;
                        setNombreCheckVisible(false);
                    } else {
                        dniConsultadoOk = dni;
                        setNombreCheckVisible(true);
                    }
                } else {
                    showRegisterError(res.message || 'No se pudo obtener datos del DNI.');
                    if (inputNombres) inputNombres.value = '';
                    if (inputApellidos) inputApellidos.value = '';
                    syncNombreCompleto();
                    dniConsultadoOk = null;
                    setNombreCheckVisible(false);
                }
            } catch {
                showRegisterError('Error al consultar el DNI.');
                if (inputNombres) inputNombres.value = '';
                if (inputApellidos) inputApellidos.value = '';
                syncNombreCompleto();
                dniConsultadoOk = null;
                setNombreCheckVisible(false);
            } finally {
                btnConsultarDni.disabled = false;
                btnConsultarDni.innerHTML = labelOriginal;
                if (inputNombreCompleto) inputNombreCompleto.placeholder = 'Consulte el DNI';
            }
        });
    }

    if (inputDni && inputNombres && inputApellidos) {
        inputDni.addEventListener('input', () => {
            const actual = inputDni.value.trim();
            if (dniConsultadoOk !== null && actual !== dniConsultadoOk) {
                inputNombres.value = '';
                inputApellidos.value = '';
                syncNombreCompleto();
                dniConsultadoOk = null;
                setNombreCheckVisible(false);
            }
        });
    }

    if (btnRefresh && imgCaptcha) {
        btnRefresh.addEventListener('click', function () {
            refreshCaptchaImage();
        });
    }

    if (formRegister) {
        formRegister.addEventListener('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            if (errorDiv) errorDiv.style.display = 'none';

            const dniVal = inputDni ? inputDni.value.trim() : '';
            const nomVal = inputNombres ? inputNombres.value.trim() : '';
            const apeVal = inputApellidos ? inputApellidos.value.trim() : '';

            if (nomVal === '' || apeVal === '' || dniConsultadoOk === null || dniVal !== dniConsultadoOk) {
                showRegisterError('Debe consultar tu DNI con el botón de la lupa para poder validarlo.');
                return;
            }

            const claveVal = pass1 ? pass1.value : '';
            const claveVal2 = pass2 ? pass2.value : '';

            if (claveVal !== claveVal2) {
                showRegisterError('Las contraseñas no coinciden.');
                return;
            }

            if (!actualizarIndicadoresClave({ fromSubmit: true })) {
                showRegisterError('La contraseña no es segura. Revisa las condiciones del globo.');
                if (pass1) pass1.focus();
                return;
            }

            const aceptoTerminos = document.getElementById('reg-acepto-terminos');
            if (!aceptoTerminos || !aceptoTerminos.checked) {
                showRegisterError('Debes aceptar los Términos de servicio y la Política de privacidad para registrarte.');
                return;
            }

            const htmlOriginal = btnSubmit ? btnSubmit.innerHTML : 'Registrarme';
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Creando cuenta...';
            }

            const formData = new FormData(formRegister);

            fetch('/models/registro_model.php', {
                method: 'POST',
                body: formData,
            })
                .then((response) => response.json())
                .then((data) => {
                    if (btnSubmit) {
                        btnSubmit.disabled = false;
                        btnSubmit.innerHTML = htmlOriginal;
                    }

                    if (data.ok) {
                        window.location.href = data.redir || '/aviso_verificacion_correo/';
                        return;
                    }

                    if (errorDiv) {
                        errorDiv.innerText = data.msg || 'No se pudo registrar.';
                        errorDiv.classList.remove('is-success');
                        errorDiv.style.display = 'block';
                        errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }

                    if (data.need_captcha) {
                        ensureCaptchaVisible();
                    }
                    if (inputCaptcha) inputCaptcha.value = '';
                    refreshCaptchaImage();
                })
                .catch((err) => {
                    console.error(err);
                    if (btnSubmit) {
                        btnSubmit.disabled = false;
                        btnSubmit.innerHTML = htmlOriginal;
                    }
                    showRegisterError('Error de conexión.');
                });
        });
    }
});
