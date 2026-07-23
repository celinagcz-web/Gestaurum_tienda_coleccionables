        let idiomaActual = localStorage.getItem('idioma') || 'es';
        let traduccionesCache = {};
        const API_BASE = '.';

        window.traducir = function(clave) {
            if (traduccionesCache[idiomaActual] && traduccionesCache[idiomaActual][clave]) {
                return traduccionesCache[idiomaActual][clave];
            }
            return clave;
        };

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

            document.getElementById('formularioRegistro').dataset.lang = lang;
        }

        $(document).ready(function() {
            cambiarIdioma(idiomaActual);
            $(document).on('change', '.select-idioma', function() {
                cambiarIdioma(this.value);
            });

            // Toggle Password (Mostrar/Ocultar)
            document.querySelectorAll('.toggle-password').forEach(btn => {
                btn.addEventListener('click', function() {
                    const input = this.previousElementSibling;
                    const icon = this.querySelector('i');
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            });

            window.addEventListener('storage', function(e) {
                if (e.key === 'idioma' && e.newValue) {
                    cambiarIdioma(e.newValue);
                }
            });
        });

        // [Prompt usado: Escribe un bloque de JavaScript que capture el evento submit de un formulario. Antes de enviar los datos, usa una expresión regular (Regex) para validar que la contraseña tenga mínimo 8 caracteres y que el formato del correo electrónico sea válido. Si falla, debe detener el envío usando event.preventDefault().] [Tecnología de IA: Gemini 1.5 Pro]
        function procesarRegistro(e) {
            e.preventDefault();
            // Doble validación: no confiar solo en 'required' de HTML
            const nombre = document.getElementById('nombre').value.trim();
            const apellido = document.getElementById('apellido').value.trim();
            const correo = document.getElementById('correo').value.trim();
            const contrasena = document.getElementById('contrasena').value;
            const confirmar = document.getElementById('confirmarContrasena').value;

            const telefono = document.getElementById('telefono').value.trim();
            const btnReg = document.getElementById('btnRegistrar');

            if (!nombre || !apellido || !correo || !contrasena || !confirmar) {
                Swal.fire({ icon: 'warning', title: window.traducir('msg.incompleteFieldsTitle'), text: window.traducir('msg.incompleteFieldsRegText'), confirmButtonColor: '#C5A55A' });
                return false;
            }

            if (contrasena !== confirmar) {
                Swal.fire({ icon: 'error', title: window.traducir('msg.passMismatchTitle'), text: window.traducir('msg.passMismatchText'), confirmButtonColor: '#C5A55A' });
                return false;
            }

            if (contrasena.length < 8) {
                Swal.fire({ icon: 'error', title: window.traducir('msg.weakPassTitle'), text: window.traducir('msg.weakPassText'), confirmButtonColor: '#C5A55A' });
                return false;
            }

            btnReg.disabled = true;
            btnReg.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + window.traducir('msg.loading');

            $.ajax({
                url: './clientes/registrar',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    nombre: nombre,
                    apellido: apellido,
                    correo: correo,
                    contrasena: contrasena,
                    telefono: telefono || null
                }),
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        const data = respuesta.message;
                        let msg = data.message || window.traducir('msg.registerSuccess');
                        if (data.codigo_membresia) {
                            msg = window.traducir('msg.memberCodeIs') + `: <strong>${data.codigo_membresia}</strong><br>` + window.traducir('msg.loginToContinue');
                        }
                        Swal.fire({
                            icon: 'success',
                            title: window.traducir('msg.successTitle'),
                            html: msg,
                            confirmButtonColor: '#C5A55A'
                        }).then(() => {
                            window.location.href = 'login.html';
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: window.traducir('msg.error'), text: respuesta.message || window.traducir('msg.unknownError'), confirmButtonColor: '#C5A55A' });
                        btnReg.disabled = false;
                        btnReg.innerHTML = '<i class="fas fa-user-check"></i> <span id="lblBtnRegistrar">' + window.traducir('btn.register') + '</span>';
                    }
                },
                error: function(xhr) {
                    const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : window.traducir('msg.registerError');
                    Swal.fire({ icon: 'error', title: window.traducir('msg.error'), text: mensaje, confirmButtonColor: '#C5A55A' });
                    btnReg.disabled = false;
                    btnReg.innerHTML = '<i class="fas fa-user-check"></i> <span id="lblBtnRegistrar">' + window.traducir('btn.register') + '</span>';
                }
            });

            return false;
        }

        document.addEventListener('DOMContentLoaded', function() {
            cambiarIdioma(idiomaActual);
            document.getElementById('formularioRegistro').dataset.lang = idiomaActual;
        });

