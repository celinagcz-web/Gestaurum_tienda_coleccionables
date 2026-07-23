        let idiomaActual = localStorage.getItem('idioma') || 'es';
        let traduccionesCache = {};

        let intentos = 0;
        const API_BASE = '.';

        window.traducir = function(clave) {
            if (traduccionesCache[idiomaActual] && traduccionesCache[idiomaActual][clave]) {
                return traduccionesCache[idiomaActual][clave];
            }
            return clave;
        };

        // [Prompt usado: Tengo un sistema de idiomas por AJAX. Quiero optimizarlo. Escribe una función en JavaScript que primero revise si el diccionario de traducciones ya existe en el localStorage. Si existe, que aplique los textos al DOM; y si no, que haga la petición GET mediante jQuery AJAX y guarde la respuesta en caché.] [Tecnología de IA: Claude 3.5 Sonnet]
        function cambiarIdioma(lang) {
            idiomaActual = lang;
            localStorage.setItem('idioma', lang);
            
            // Actualizar selectores de idioma en la interfaz si existen
            document.querySelectorAll('.select-idioma').forEach(sel => sel.value = lang);

            if (traduccionesCache[lang]) {
                aplicarTraducciones(traduccionesCache[lang], lang);
            } else {
                $.ajax({
                    url: API_BASE + '/dialogos/' + lang,
                    type: 'GET',
                    success: function(respuesta) {
                        if (respuesta.status === 'OK') {
                            traduccionesCache[lang] = respuesta.message;
                            aplicarTraducciones(respuesta.message, lang);
                        }
                    }
                });
            }
        }

        function aplicarTraducciones(t, lang) {
            // Textos normales
            document.querySelectorAll('[data-i18n]').forEach(el => {
                const clave = el.getAttribute('data-i18n');
                if (t[clave]) {
                    el.textContent = t[clave];
                }
            });

            // Placeholders
            document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
                const clave = el.getAttribute('data-i18n-placeholder');
                if (t[clave]) {
                    el.placeholder = t[clave];
                }
            });

            document.getElementById('formularioLogin').dataset.lang = lang;
        }

        $(document).ready(function() {
            cambiarIdioma(idiomaActual);
            $(document).on('change', '.select-idioma', function() {
                cambiarIdioma(this.value);
            });

            window.addEventListener('storage', function(e) {
                if (e.key === 'idioma' && e.newValue) {
                    cambiarIdioma(e.newValue);
                }
            });
        });

        function irARegistro() {
            window.location.href = 'registro.html';
        }

        function procesarLogin(e) {
            e.preventDefault();

            const correo = document.getElementById('correo').value.trim();
            const contrasena = document.getElementById('contrasena').value.trim();
            const lang = document.getElementById('formularioLogin').dataset.lang || 'es';
            const t = traduccionesCache[lang] || {};
            const btnIniciarSesion = document.getElementById('btnIniciarSesion');

            if (!correo || !contrasena) {
                Swal.fire({ icon: 'warning', title: window.traducir('msg.incompleteFieldsTitle'), text: window.traducir('msg.incompleteFieldsText'), confirmButtonColor: '#C5A55A' });
                return false;
            }

            btnIniciarSesion.disabled = true;
            btnIniciarSesion.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + window.traducir('msg.loading');

            $.ajax({
                url: API_BASE + '/auth/login_cliente',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ correo: correo, contrasena: contrasena }),
                success: function(respuesta) {
                    if (respuesta.status === 'OK' && respuesta.message && respuesta.message.token) {
                        const usuario = respuesta.message;
                        sessionStorage.setItem('cliente_token', usuario.token);
                        sessionStorage.setItem('cliente_datos', JSON.stringify({
                            id: usuario.id,
                            nombre: usuario.nombre,
                            apellido: usuario.apellido,
                            membresia: usuario.membresia,
                            correo: usuario.correo,
                            telefono: usuario.telefono,
                            tipo: usuario.tipo
                        }));

                        Swal.fire({ icon: 'success', title: window.traducir('msg.welcome'), text: window.traducir('msg.redirecting'), timer: 1500, showConfirmButton: false })
                            .then(() => { window.location.href = 'index.html'; });
                    } else {
                        Swal.fire({ icon: 'error', title: window.traducir('msg.error'), text: respuesta.message || window.traducir('msg.loginError'), confirmButtonColor: '#C5A55A' });
                        btnIniciarSesion.disabled = false;
                        btnIniciarSesion.innerHTML = '<i class="fas fa-sign-in-alt"></i> <span id="lblBtnIniciar">' + window.traducir('btn.login') + '</span>';
                    }
                },
                error: function(xhr) {
                    const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : window.traducir('msg.loginError');
                    if (mensaje.includes('bloqueada')) {
                        document.getElementById('advertenciaIntentos').style.display = 'block';
                    }
                    Swal.fire({ icon: 'error', title: window.traducir('msg.error'), text: mensaje, confirmButtonColor: '#C5A55A' });
                    btnIniciarSesion.disabled = false;
                    btnIniciarSesion.innerHTML = '<i class="fas fa-sign-in-alt"></i> <span id="lblBtnIniciar">' + window.traducir('btn.login') + '</span>';
                }
            });

            return false;
        }

        function enviarRecuperacion() {
            const correo = document.getElementById('correoRecuperar').value.trim();
            if (!correo) {
                Swal.fire(window.traducir('msg.attention'), window.traducir('msg.enterEmail'), 'warning');
                return;
            }
            $.ajax({
                url: API_BASE + '/auth/recuperar',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ correo: correo }),
                success: function(respuesta) {
                    const modal = bootstrap.Modal.getInstance(document.getElementById('modalRecuperar'));
                    modal.hide();
                    
                    if (respuesta.status === 'OK' && respuesta.message && respuesta.message.token) {
                        Swal.fire({
                            icon: 'success',
                            title: window.traducir('msg.simulatedEmailTitle'),
                            html: `<p>` + window.traducir('msg.tokenGenerated') + `</p>
                                   <div class="alert alert-warning"><strong>Token:</strong> ${respuesta.message.token}</div>
                                   <p>` + window.traducir('msg.copyToken') + `</p>`,
                            confirmButtonColor: '#C5A55A',
                            confirmButtonText: window.traducir('btn.enterToken')
                        }).then((result) => {
                            if (result.isConfirmed) {
                                abrirModalReset();
                            }
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: window.traducir('msg.error'), text: respuesta.message || window.traducir('msg.errorTokenGen'), confirmButtonColor: '#C5A55A' });
                    }
                },
                error: function(xhr) {
                    const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : window.traducir('msg.connError');
                    Swal.fire({ icon: 'error', title: window.traducir('msg.error'), text: mensaje, confirmButtonColor: '#C5A55A' });
                }
            });
        }

        function abrirModalReset() {
            const modal = new bootstrap.Modal(document.getElementById('modalResetear'));
            modal.show();
        }

        function resetearContrasena() {
            const token = document.getElementById('tokenRecuperacion').value.trim();
            const nuevaContrasena = document.getElementById('nuevaContrasenaReset').value.trim();
            if (!token || !nuevaContrasena) {
                Swal.fire(window.traducir('msg.attention'), window.traducir('msg.fillBothFields'), 'warning');
                return;
            }
            $.ajax({
                url: API_BASE + '/auth/resetear',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ token: token, nueva_contrasena: nuevaContrasena }),
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        const modal = bootstrap.Modal.getInstance(document.getElementById('modalResetear'));
                        modal.hide();
                        Swal.fire({ icon: 'success', title: window.traducir('msg.successTitle'), text: window.traducir('msg.passUpdated'), confirmButtonColor: '#C5A55A' });
                        document.getElementById('tokenReset').value = '';
                        document.getElementById('nuevaPassReset').value = '';
                    } else {
                        Swal.fire({ icon: 'error', title: window.traducir('msg.error'), text: respuesta.message || window.traducir('msg.invalidToken'), confirmButtonColor: '#C5A55A' });
                    }
                },
                error: function(xhr) {
                    const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : window.traducir('msg.connError');
                    Swal.fire({ icon: 'error', title: window.traducir('msg.error'), text: mensaje, confirmButtonColor: '#C5A55A' });
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            cambiarIdioma('es');
            document.getElementById('formularioLogin').dataset.lang = 'es';
        });

