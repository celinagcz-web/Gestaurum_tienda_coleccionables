
// URL BASE DE LA API
// ============================================================
const API_BASE = '../public';

// ============================================================
// 1. SISTEMA DE IDIOMA (RF-01) — sin cambios
// ============================================================
let idiomaActual = localStorage.getItem('idioma') || 'es';
let traduccionesCache = {};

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
            url: '../dialogos/' + lang, // Ruta adaptada para admin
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

// ============================================================
// 2. PROCESO DE LOGIN — REAL con API REST + JWT
// ============================================================
function procesarLogin(e) {
    e.preventDefault();

    const correo = document.getElementById('correo').value.trim();
    const contrasena = document.getElementById('contrasena').value.trim();
    const lang = document.getElementById('formularioLogin').dataset.lang || 'es';
    const t = traduccionesCache[lang] || {};
    const btnIniciarSesion = document.getElementById('btnIniciarSesion');

    if (!correo || !contrasena) {
        Swal.fire({ icon: 'warning', title: 'Campos incompletos', text: 'Por favor, completa todos los campos.', confirmButtonColor: '#C5A55A' });
        return false;
    }

    // Mostrar estado de carga
    btnIniciarSesion.disabled = true;
    btnIniciarSesion.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Iniciando...';

    $.ajax({
        url: API_BASE + '/auth/login_empleado',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ correo: correo, contrasena: contrasena }),
        success: function (res) {
            if (respuesta.status === 'OK' && respuesta.message && respuesta.message.token) {
                const usuario = respuesta.message;
                // Guardar token y datos de usuario en sessionStorage
                sessionStorage.setItem('token', usuario.token);
                sessionStorage.setItem('usuario', JSON.stringify({
                    id: usuario.id,
                    nombre: usuario.nombre,
                    apellido: usuario.apellido,
                    id_rol: usuario.id_rol,
                    tipo: usuario.tipo
                }));

                Swal.fire({
                    icon: 'success', title: '¡Bienvenido!',
                    text: 'Redirigiendo al panel de control...',
                    timer: 1200, showConfirmButton: false
                }).then(() => { window.location.href = 'index.html'; });
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: respuesta.message || t.errorLogin, confirmButtonColor: '#C5A55A' });
                btnIniciarSesion.disabled = false;
                btnIniciarSesion.innerHTML = '<i class="fas fa-sign-in-alt"></i> <span id="lblBtnIniciar">' + t.lblBtnIniciar + '</span>';
            }
        },
        error: function (xhr) {
            const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : t.errorLogin;
            // Detectar si fue bloqueado
            if (xhr.status === 401) {
                document.getElementById('advertenciaIntentos').classList.add('show');
                Swal.fire({ icon: 'error', title: 'Acceso denegado', text: mensaje, confirmButtonColor: '#C5A55A' });
            } else {
                Swal.fire({ icon: 'error', title: 'Credenciales incorrectas', text: mensaje, confirmButtonColor: '#C5A55A' });
            }
            btnIniciarSesion.disabled = false;
            btnIniciarSesion.innerHTML = '<i class="fas fa-sign-in-alt"></i> <span id="lblBtnIniciar">' + t.lblBtnIniciar + '</span>';
        }
    });

    return false;
}

// ============================================================
// 3. RECUPERACIÓN DE CONTRASEÑA (CU-25) — simulado
// ============================================================
function enviarRecuperacion() {
    const correo = document.getElementById('correoRecuperar').value.trim();
    if (!correo) {
        Swal.fire('Atención', 'Por favor ingresa tu correo.', 'warning');
        return;
    }
    $.ajax({
        url: API_BASE + '/auth/recuperar-empleado',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ correo: correo }),
        success: function(respuesta) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalRecuperar'));
            modal.hide();
            
            if (respuesta.status === 'OK' && respuesta.message && respuesta.message.token) {
                Swal.fire({
                    icon: 'success',
                    title: 'Recuperación Simulada',
                    html: `<p>Simulación de correo electrónico.</p>
                           <div class="alert alert-warning"><strong>Token:</strong> ${respuesta.message.token}</div>
                           <p>Copia este token para restablecer tu contraseña.</p>`,
                    confirmButtonColor: '#C5A55A',
                    confirmButtonText: 'Ingresar Token'
                }).then((result) => {
                    if (result.isConfirmed) {
                        abrirModalReset();
                    }
                });
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: respuesta.message || 'Error al generar el token.', confirmButtonColor: '#C5A55A' });
            }
        },
        error: function(xhr) {
            const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error de conexión.';
            Swal.fire({ icon: 'error', title: 'Error', text: mensaje, confirmButtonColor: '#C5A55A' });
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
        Swal.fire('Atención', 'Completa ambos campos.', 'warning');
        return;
    }

    $.ajax({
        url: API_BASE + '/auth/resetear-empleado',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ token: token, nueva_contrasena: nuevaContrasena }),
        success: function(respuesta) {
            if (respuesta.status === 'OK') {
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalResetear'));
                modal.hide();
                Swal.fire({ icon: 'success', title: '¡Éxito!', text: 'Contraseña actualizada. Ya puedes iniciar sesión.', confirmButtonColor: '#C5A55A' });
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: respuesta.message || 'Error al actualizar.', confirmButtonColor: '#C5A55A' });
            }
        },
        error: function(xhr) {
            const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error de conexión.';
            Swal.fire({ icon: 'error', title: 'Error', text: mensaje, confirmButtonColor: '#C5A55A' });
        }
    });
}

// ============================================================
// 4. INICIALIZACIÓN
// ============================================================
document.addEventListener('DOMContentLoaded', function () {
    // Si ya hay sesión activa, redirigir directo al panel
    if (sessionStorage.getItem('token') && sessionStorage.getItem('usuario')) {
        window.location.href = 'index.html';
        return;
    }
    cambiarIdioma('es');
});

