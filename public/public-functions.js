
        // URL BASE DE LA API (relativa — funciona sin importar el nombre de la carpeta)
        const API_BASE = '.';

        // ===================================================================
        // 1. TRADUCCIONES (RF-01)
        // ===================================================================
        // ===================================================================
        // 1. TRADUCCIONES (RF-01) - Desde BD
        // ===================================================================
        let idiomaActual = localStorage.getItem('idioma') || 'es';
        let traduccionesCache = {};

        window.traducir = function(clave) {
            if (traduccionesCache[idiomaActual] && traduccionesCache[idiomaActual][clave]) {
                return traduccionesCache[idiomaActual][clave];
            }
            return clave; // Fallback a la clave si no existe
        };

        function cambiarIdioma(lang) {
            idiomaActual = lang;
            localStorage.setItem('idioma', lang);
            
            // Actualizar selectores de idioma en la interfaz si existen
            document.querySelectorAll('.select-idioma').forEach(sel => sel.value = lang);

            // Si ya están en caché, usar esas
            if (traduccionesCache[lang]) {
                aplicarTraducciones(traduccionesCache[lang]);
            } else {
                // Si no, pedirlas a la API
                $.ajax({
                    url: API_BASE + '/dialogos/' + lang,
                    type: 'GET',
                    success: function(respuesta) {
                        if (respuesta.status === 'OK') {
                            traduccionesCache[lang] = respuesta.message;
                            aplicarTraducciones(respuesta.message);
                        }
                    },
                    error: function() {
                        console.error("Error cargando el idioma desde la BD.");
                    }
                });
            }
        }

        function aplicarTraducciones(t) {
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

            // Refrescar cualquier elemento dinámico si es necesario
            if (typeof cargarCategorias === 'function') {
                cargarCategorias();
            }
            if (typeof cargarArticulos === 'function') {
                cargarArticulos();
            }
            if (typeof cargarHistorial === 'function') {
                cargarHistorial();
            }
            if (typeof actualizarContadorCarrito === 'function') {
                actualizarContadorCarrito();
            }
            if (typeof renderizarCarrito === 'function') {
                renderizarCarrito();
            }
        }

        // Inicializar idioma al cargar la página
        $(document).ready(function() {
            cambiarIdioma(idiomaActual);
            
            // Event listener para selects de idioma
            $(document).on('change', '.select-idioma', function() {
                cambiarIdioma(this.value);
            });

            // Sincronizar idioma entre múltiples pestañas
            window.addEventListener('storage', function(e) {
                if (e.key === 'idioma' && e.newValue) {
                    cambiarIdioma(e.newValue);
                }
            });
        });

        // ===================================================================
        // 2. NAVEGACIÓN ENTRE SECCIONES
        // ===================================================================
        function mostrarSeccion(seccion) {
            document.querySelectorAll('.seccion').forEach(el => el.classList.remove('active'));
            document.getElementById('seccion-' + seccion).classList.add('active');

            // Si es carrito, no abrimos modal, solo mostramos la sección (pero el carrito es modal)
            if (seccion === 'carrito') {
                abrirCarrito();
            } else if (seccion === 'historial') {
                if (typeof cargarHistorial === 'function') cargarHistorial();
            }
        }

        // ===================================================================
        // 3. CARRITO DE COMPRAS (CU-15, CU-16, CU-17, CU-18, RF-21, RF-22, RF-28)
        // ===================================================================
        let carrito = [];

        function cargarCarritoAPI() {
            const token = sessionStorage.getItem('cliente_token');
            if (!token) return;

            $.ajax({
                url: API_BASE + '/carrito',
                method: 'GET',
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        carrito = respuesta.message;
                        actualizarContadorCarrito();
                        renderizarCarrito();
                    }
                }
            });
        }

        function abrirCarrito() {
            renderizarCarrito();
            new bootstrap.Modal(document.getElementById('modalCarrito')).show();
        }

        function renderizarCarrito() {
            const contenedor = document.getElementById('carritoItems');
            if (carrito.length === 0) {
                contenedor.innerHTML = `<li class="list-group-item text-center text-muted">${window.traducir('msg.cartEmpty')}</li>`;
                document.getElementById('carritoTotal').textContent = 'L. 0.00';
                return;
            }

            let html = '';
            let subtotalGlobal = 0;
            carrito.forEach(item => {
                const precio = parseFloat(item.precio_unitario);
                const subtotal = precio * parseInt(item.cantidad);
                subtotalGlobal += subtotal;
                html += `
                    <li class="list-group-item d-flex justify-content-between align-items-center" data-id="${item.id_detalle}">
                        <div>
                            <strong>${item.nombre}</strong>
                            <span class="badge bg-secondary">L. ${precio.toFixed(2)} c/u</span>
                            ${item.disponible == 0 ? '<span class="badge bg-danger ms-2">' + window.traducir('msg.outOfStock') + '</span>' : ''}
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <input type="number" value="${item.cantidad}" min="1" max="${item.stock_actual}" class="form-control form-control-sm" style="width:70px;" onchange="actualizarCantidadCarrito(${item.id_detalle}, this.value)">
                            <span class="fw-bold">L. ${subtotal.toFixed(2)}</span>
                            <button class="btn btn-sm btn-outline-danger" onclick="eliminarDelCarrito(${item.id_detalle})"><i class="fas fa-trash"></i></button>
                        </div>
                    </li>
                `;
            });
            contenedor.innerHTML = html;
            const impuesto = subtotalGlobal * 0.15;
            const totalFinal = subtotalGlobal + impuesto;
            document.getElementById('carritoSubtotal').textContent = 'L. ' + subtotalGlobal.toFixed(2);
            document.getElementById('carritoImpuesto').textContent = 'L. ' + impuesto.toFixed(2);
            document.getElementById('carritoTotal').textContent = 'L. ' + totalFinal.toFixed(2);
        }

        function agregarAlCarrito(id, nombre, precio, stock) {
            const token = sessionStorage.getItem('cliente_token');
            if (!token) {
                Swal.fire({ icon: 'warning', title: window.traducir('msg.loginRequiredTitle'), text: window.traducir('msg.loginRequiredText'), confirmButtonColor: '#C5A55A' });
                return;
            }

            if (stock < 1) {
                Swal.fire({ icon: 'error', title: window.traducir('msg.outOfStock'), text: `${nombre} ` + window.traducir('msg.notAvailable'), confirmButtonColor: '#C5A55A' });
                return;
            }

            $.ajax({
                url: API_BASE + '/carrito',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ id_articulo: id, cantidad: 1 }),
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        Swal.fire({ icon: 'success', title: window.traducir('msg.added'), text: `${nombre} ` + window.traducir('msg.addedToCart'), timer: 1500, showConfirmButton: false });
                        cargarCarritoAPI();
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: respuesta.message.message || respuesta.message, confirmButtonColor: '#C5A55A' });
                    }
                },
                error: function(xhr) {
                    let msg = 'Error al procesar la solicitud.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire({ icon: 'error', title: 'Error', text: msg, confirmButtonColor: '#C5A55A' });
                }
            });
        }

        function agregarDesdeDetalle() {
            const nombre = document.getElementById('detalleNombre').textContent;
            const precioText = document.getElementById('detallePrecio').textContent;
            const precio = parseFloat(precioText.replace('L. ', ''));
            const stock = parseInt(document.getElementById('detalleStock').textContent);
            const id = parseInt(document.getElementById('detalleBtnAgregar').dataset.id);
            agregarAlCarrito(id, nombre, precio, stock);
        }

        function actualizarCantidadCarrito(id_detalle, nuevaCantidad) {
            const cant = parseInt(nuevaCantidad);
            if (isNaN(cant) || cant < 1) {
                Swal.fire({ icon: 'warning', title: window.traducir('msg.invalidQtyTitle'), text: window.traducir('msg.invalidQtyText'), confirmButtonColor: '#C5A55A' });
                cargarCarritoAPI();
                return;
            }

            $.ajax({
                url: API_BASE + '/carrito/' + id_detalle,
                method: 'PUT',
                contentType: 'application/json',
                data: JSON.stringify({ cantidad: cant }),
                success: function(respuesta) {
                    if (respuesta.status !== 'OK') {
                        Swal.fire({ icon: 'warning', title: 'Aviso', text: respuesta.message.message || respuesta.message, confirmButtonColor: '#C5A55A' });
                    }
                    cargarCarritoAPI();
                },
                error: function(xhr) {
                    let msg = 'Error al procesar la solicitud.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire({ icon: 'error', title: 'Error', text: msg, confirmButtonColor: '#C5A55A' });
                }
            });
        }

        function eliminarDelCarrito(id_detalle) {
            Swal.fire({
                title: '¿Eliminar artículo?',
                text: 'Este artículo se quitará de tu carrito.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#C5A55A',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar'
            }).then(result => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: API_BASE + '/carrito/' + id_detalle,
                        method: 'DELETE',
                        success: function(respuesta) {
                            if (respuesta.status === 'OK') {
                                Swal.fire({ icon: 'info', title: 'Eliminado', text: 'Artículo removido del carrito.', timer: 1500, showConfirmButton: false });
                                cargarCarritoAPI();
                            }
                        }
                    });
                }
            });
        }

        function vaciarCarrito() {
            Swal.fire({ icon: 'info', title: window.traducir('msg.notice'), text: window.traducir('msg.emptyCartNotice'), confirmButtonColor: '#C5A55A' });
        }

        function actualizarContadorCarrito() {
            const total = carrito.reduce((sum, item) => sum + item.cantidad, 0);
            document.getElementById('carritoContador').textContent = total;
        }

        function comprarEnTienda() {
            if (carrito.length === 0) {
                Swal.fire({ icon: 'warning', title: window.traducir('msg.cartEmptyTitle'), text: window.traducir('msg.cartEmptyNotice'), confirmButtonColor: '#C5A55A' });
                return;
            }
            Swal.fire({
                icon: 'success',
                title: window.traducir('msg.ready'),
                text: window.traducir('msg.purchaseInStoreInst'),
                confirmButtonColor: '#C5A55A'
            });
        }

        // ===================================================================
        // 4. DETALLE DE PRODUCTO
        // ===================================================================
        function verDetalle(id, nombre, precio, stock, descripcion, categorias) {
            document.getElementById('detalleImagen').src = 'https://via.placeholder.com/400x200/1A3A4A/C5A55A?text=' + encodeURIComponent(nombre);
            document.getElementById('detalleNombre').textContent = nombre;
            document.getElementById('detallePrecio').textContent = 'L. ' + parseFloat(precio).toFixed(2);
            document.getElementById('detalleStock').textContent = stock;
            document.getElementById('detalleDescripcion').textContent = descripcion;
            document.getElementById('detalleCategorias').textContent = categorias.join(', ');
            document.getElementById('detalleBtnAgregar').dataset.id = id;

            const botonAgregar = document.getElementById('detalleBtnAgregar');
            if (stock <= 0) {
                botonAgregar.disabled = true;
                botonAgregar.textContent = window.traducir('msg.outOfStock');
                botonAgregar.classList.remove('btn-dorado');
                botonAgregar.classList.add('btn-secondary');
            } else {
                botonAgregar.disabled = false;
                botonAgregar.innerHTML = '<i class="fas fa-cart-plus"></i> ' + window.traducir('btn.addCart');
                botonAgregar.classList.remove('btn-secondary');
                botonAgregar.classList.add('btn-dorado');
            }

            new bootstrap.Modal(document.getElementById('modalDetalleProducto')).show();
        }

        // ===================================================================
        // 4. CATÁLOGO Y FILTROS (CU-14, RF-19, RF-20)
        // ===================================================================
        // Evidencia de uso de IA (Req 14)
        // Prompt IA (Gemini 1.5 Pro): "Genera una función en JavaScript que permita filtrar 
        // un arreglo de objetos de catálogo usando múltiples criterios: categoría, precio mínimo, 
        // precio máximo y término de búsqueda, combinándolos dinámicamente y usando métodos inmutables."
        
        let todosLosArticulos = [];

        function renderizarCatálogo(articulos) {
            const grid = document.getElementById('cuadriculaProductos');
            if (articulos.length === 0) {
                grid.innerHTML = '<div class="col-12 text-center text-muted py-5"><i class="fas fa-box-open fa-3x mb-3"></i><br>' + window.traducir('msg.noResults') + '</div>';
                return;
            }

            let html = '';
            articulos.forEach(art => {
                let rutaImagen = 'https://via.placeholder.com/400x200/1A3A4A/C5A55A?text=' + encodeURIComponent(art.nombre);
                if (art.foto_url) {
                    if (art.foto_url.startsWith('http')) {
                        rutaImagen = art.foto_url;
                    } else {
                        rutaImagen = '../' + art.foto_url;
                    }
                }
                const nombreEscapado = art.nombre.replace(/"/g, '&quot;');
                const categoriasPill = art.categorias && art.categorias.length > 0 ? art.categorias.map(c => c.nombre_categoria).join(', ') : window.traducir('lbl.general');
                
                let etiquetaStock = '';
                let botonAgregar = '';
                if (art.stock <= 0) {
                    etiquetaStock = '<p class="stock text-danger"><i class="fas fa-times-circle"></i> ' + window.traducir('msg.soldOut') + '</p>';
                    botonAgregar = '<button class="btn btn-secondary w-100" disabled><i class="fas fa-cart-plus"></i> ' + window.traducir('msg.outOfStock') + '</button>';
                } else if (art.stock <= 5) {
                    etiquetaStock = `<p class="stock text-warning"><i class="fas fa-exclamation-triangle"></i> ` + window.traducir('msg.lastUnits') + ` (${art.stock})</p>`;
                    botonAgregar = `<button class="btn btn-dorado w-100" onclick="agregarAlCarritoSafe(${art.id_articulo})"><i class="fas fa-cart-plus"></i> ` + window.traducir('btn.add') + `</button>`;
                } else {
                    etiquetaStock = `<p class="stock text-success"><i class="fas fa-check-circle"></i> ` + window.traducir('msg.available') + ` (${art.stock})</p>`;
                    botonAgregar = `<button class="btn btn-dorado w-100" onclick="agregarAlCarritoSafe(${art.id_articulo})"><i class="fas fa-cart-plus"></i> ` + window.traducir('btn.add') + `</button>`;
                }

                html += `
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <div class="tarjeta-producto">
                        <img src="${rutaImagen}" alt="${nombreEscapado}">
                        <div class="cuerpo-tarjeta">
                            <h5 class="titulo-tarjeta">${nombreEscapado}</h5>
                            <p class="Price">L. ${parseFloat(art.precio).toFixed(2)}</p>
                            ${etiquetaStock}
                            <div class="mt-auto">
                                ${botonAgregar}
                                <button class="btn btn-sm btn-outline-secondary w-100 mt-1" onclick="verDetalleSafe(${art.id_articulo})">` + window.traducir('btn.viewDetail') + `</button>
                            </div>
                        </div>
                    </div>
                </div>`;
            });
            grid.innerHTML = html;
        }

        window.agregarAlCarritoSafe = function(id) {
            const art = todosLosArticulos.find(a => a.id_articulo == id);
            if (art) agregarAlCarrito(art.id_articulo, art.nombre, art.precio, art.stock);
        };

        window.verDetalleSafe = function(id) {
            const art = todosLosArticulos.find(a => a.id_articulo == id);
            if (art) {
                const textoDesc = art.descripcion || window.traducir('msg.noDescription');
                const arregloCategorias = art.categorias ? art.categorias.map(c => c.nombre_categoria) : [];
                verDetalle(art.id_articulo, art.nombre, art.precio, art.stock, textoDesc, arregloCategorias);
            }
        };

        function aplicarFiltros() {
            const busqueda = document.getElementById('filtroBusqueda').value.toLowerCase();
            const categoriaId = document.getElementById('filtroCategoria').value;
            const min = parseFloat(document.getElementById('filtroPrecioMin').value);
            const max = parseFloat(document.getElementById('filtroPrecioMax').value);

            const filtrados = todosLosArticulos.filter(art => {
                // Filtro por nombre o descripción
                const coincideBusqueda = art.nombre.toLowerCase().includes(busqueda) || 
                                         (art.descripcion && art.descripcion.toLowerCase().includes(busqueda));
                
                // Filtro por categoría (busca si dentro del array de categorías del artículo está la seleccionada)
                let coincideCategoria = true;
                if (categoriaId !== '') {
                    if (!art.categorias || art.categorias.length === 0) {
                        coincideCategoria = false;
                    } else {
                        coincideCategoria = art.categorias.some(c => c.id_categoria == categoriaId);
                    }
                }

                // Filtro por precios
                const precio = parseFloat(art.precio);
                const coincideMin = isNaN(min) || precio >= min;
                const coincideMax = isNaN(max) || precio <= max;

                return coincideBusqueda && coincideCategoria && coincideMin && coincideMax;
            });

            renderizarCatálogo(filtrados);
        }

        function cargarCategorias() {
            $.ajax({
                url: API_BASE + '/categorias',
                method: 'GET',
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        let html = '<option value="">' + window.traducir('lbl.allCategories') + '</option>';
                        // Mostrar solo categorías activas en el filtro
                        respuesta.message.filter(c => c.estado === 'activo').forEach(cat => {
                            html += `<option value="${cat.id_categoria}">${cat.nombre}</option>`;
                        });
                        document.getElementById('filtroCategoria').innerHTML = html;
                    }
                }
            });
        }

        function cargarArticulos() {
            $.ajax({
                url: API_BASE + '/articulos',
                method: 'GET',
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        // Para la tienda pública, mostramos solo artículos con estado activo
                        todosLosArticulos = respuesta.message.filter(a => a.estado === 'activo');
                        aplicarFiltros(); // Renderiza inicial aplicando los filtros vacíos
                    } else {
                        document.getElementById('cuadriculaProductos').innerHTML = '<div class="col-12 text-center text-danger">' + window.traducir('msg.catalogError') + '</div>';
                    }
                },
                error: function() {
                    document.getElementById('cuadriculaProductos').innerHTML = '<div class="col-12 text-center text-danger">' + window.traducir('msg.catalogConnError') + '</div>';
                }
            });
        }

        // ===================================================================
        // 6. PERFIL (CU-13, RF-12)
        // ===================================================================
        function cargarHistorial() {
            const token = sessionStorage.getItem('cliente_token');
            if (!token) return;

            $.ajax({
                url: API_BASE + '/ventas',
                method: 'GET',
                success: function(respuesta) {
                    const tbody = document.getElementById('historialComprasBody');
                    if (respuesta.status === 'OK' && respuesta.message.length > 0) {
                        let html = '';
                        respuesta.message.forEach(venta => {
                            html += `
                                <tr>
                                    <td>${venta.folio}</td>
                                    <td>${venta.fecha_venta}</td>
                                    <td>L. ${parseFloat(venta.subtotal).toFixed(2)}</td>
                                    <td>L. ${parseFloat(venta.impuesto).toFixed(2)}</td>
                                    <td>L. ${parseFloat(venta.total).toFixed(2)}</td>
                                    <td>${venta.metodo_pago}</td>
                                    <td><button class="btn btn-sm btn-contorno-dorado" onclick="verFactura(${venta.id_venta})"><i class="fas fa-file-invoice"></i> ` + window.traducir('btn.view') + `</button></td>
                                </tr>
                            `;
                        });
                        window.historialVentas = respuesta.message;
                        tbody.innerHTML = html;
                    } else {
                        tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-4">${window.traducir('msg.noPurchases')}</td></tr>`;
                    }
                },
                error: function() {
                    tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">${window.traducir('msg.historyError')}</td></tr>`;
                }
            });
        }

        function guardarPerfil() {
            const nombre = document.getElementById('perfilNombre').value.trim();
            const apellido = document.getElementById('perfilApellido').value.trim();
            const telefono = document.getElementById('perfilTelefono').value.trim();
            const contrasena = document.getElementById('perfilContrasena').value;

            if (!nombre || !apellido) {
                Swal.fire({ icon: 'warning', title: window.traducir('msg.incompleteFieldsTitle'), text: window.traducir('msg.incompleteFieldsText'), confirmButtonColor: '#C5A55A' });
                return;
            }

            const payload = {
                nombre: nombre,
                apellido: apellido,
                telefono: telefono,
                contrasena: contrasena
            };

            $.ajax({
                url: API_BASE + '/clientes/perfil',
                method: 'PUT',
                contentType: 'application/json',
                data: JSON.stringify(payload),
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        Swal.fire({ icon: 'success', title: window.traducir('msg.profileUpdatedTitle'), text: window.traducir('msg.profileUpdatedText'), confirmButtonColor: '#C5A55A' });
                        // Actualizar datos en sesion local
                        let userStr = sessionStorage.getItem('cliente_datos');
                        if(userStr) {
                            let userObj = JSON.parse(userStr);
                            userObj.nombre = nombre;
                            userObj.apellido = apellido;
                            userObj.telefono = telefono;
                            sessionStorage.setItem('cliente_datos', JSON.stringify(userObj));
                            document.getElementById('nombreUsuario').textContent = nombre + ' ' + apellido;
                        }
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: respuesta.message, confirmButtonColor: '#C5A55A' });
                    }
                },
                error: function(xhr) {
                    let msg = 'Ocurrió un error al guardar los cambios.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire({ icon: 'error', title: 'Error', text: msg, confirmButtonColor: '#C5A55A' });
                }
            });
        }

        // ===================================================================
        // 7. HISTORIAL Y FACTURA (CU-19, RF-11, RF-27)
        // ===================================================================
        function verFactura(id_venta) {
            const token = sessionStorage.getItem('cliente_token');
            if (!token) return;

            const venta = window.historialVentas.find(v => v.id_venta == id_venta);
            if (!venta) return;

            // Llenar cabecera estática del modal
            document.getElementById('factFolio').textContent = venta.folio;
            document.getElementById('factFecha').textContent = venta.fecha_venta;

            $.ajax({
                url: API_BASE + '/ventas/' + id_venta + '/detalle',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        let html = '';
                        respuesta.message.forEach(item => {
                            html += `<tr>
                                <td>${item.nombre}</td>
                                <td>${item.cantidad}</td>
                                <td>L. ${parseFloat(item.precio_unitario).toFixed(2)}</td>
                                <td>L. ${parseFloat(item.subtotal).toFixed(2)}</td>
                            </tr>`;
                        });
                        document.querySelector('#modalFactura tbody').innerHTML = html;
                        
                        // Llenar pie
                        document.querySelector('#modalFactura tfoot').innerHTML = `
                            <tr><td colspan="3" class="text-end" data-i18n="lbl.subtotal">${window.traducir('lbl.subtotal')}:</td><td>L. ${parseFloat(venta.subtotal).toFixed(2)}</td></tr>
                            <tr><td colspan="3" class="text-end text-muted small" data-i18n="lbl.tax">${window.traducir('lbl.tax')} (15%):</td><td class="text-muted small">L. ${parseFloat(venta.impuesto).toFixed(2)}</td></tr>
                            <tr><th colspan="3" class="text-end"><span data-i18n="lbl.total">${window.traducir('lbl.total')}</span>:</th><th style="color:var(--gold)">L. ${parseFloat(venta.total).toFixed(2)}</th></tr>
                        `;
                        
                        // Método de pago
                        document.querySelector('#modalFactura p').innerHTML = `<strong><span data-i18n="lbl.payMethod">${window.traducir('lbl.payMethod')}</span>:</strong> ${venta.metodo_pago} | <strong><span data-i18n="lbl.reference">${window.traducir('lbl.reference')}</span>:</strong> N/A`;

                        new bootstrap.Modal(document.getElementById('modalFactura')).show();
                    } else {
                        Swal.fire('Error', respuesta.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'No se pudo cargar el detalle.', 'error');
                }
            });
        }

        // ===================================================================
        // 8. CERRAR SESIÓN Y AUTENTICACIÓN
        // ===================================================================
        // (API_BASE ya está definido al inicio del archivo)

        function cerrarSesion() {
            Swal.fire({
                title: window.traducir('msg.logoutConfirmTitle'),
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#C5A55A',
                cancelButtonColor: '#d33',
                confirmButtonText: window.traducir('btn.yesLogout')
            }).then(result => {
                if (result.isConfirmed) {
                    sessionStorage.removeItem('cliente_token');
                    sessionStorage.removeItem('cliente_datos');
                    window.location.reload();
                }
            });
        }

        // Configurar AJAX para incluir token de cliente
        $.ajaxSetup({
            beforeSend: function(xhr) {
                const token = sessionStorage.getItem('cliente_token');
                if (token) {
                    xhr.setRequestHeader('Authorization', 'Bearer ' + token);
                }
            }
        });

        // ===================================================================
        // 10. INICIALIZACIÓN
        // ===================================================================
        $.ajaxSetup({
            beforeSend: function(xhr) {
                const token = sessionStorage.getItem('cliente_token');
                if (token) {
                    xhr.setRequestHeader('Authorization', 'Bearer ' + token);
                }
            }
        });

        // ===================================================================
        // 9. INICIALIZACIÓN CON JWT REAL
        // ===================================================================
        $.ajaxSetup({
            beforeSend: function(xhr) {
                const token = sessionStorage.getItem('cliente_token');
                if (token) {
                    xhr.setRequestHeader('Authorization', 'Bearer ' + token);
                }
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            cambiarIdioma('es');
            actualizarContadorCarrito();
            
            cargarCategorias();
            cargarArticulos();
            
            const token = sessionStorage.getItem('cliente_token');
            const userStr = sessionStorage.getItem('cliente_datos');

            const menuUsuario = document.querySelector('.navbar-nav .dropdown');
            const botonesLogin = document.getElementById('botonesLogin');

            if (token && userStr) {
                // Usuario logueado
                const usuario = JSON.parse(userStr);
                document.getElementById('nombreUsuario').textContent = usuario.nombre;
                menuUsuario.style.display = 'block';
                botonesLogin.style.display = 'none';

                // Llenar datos del perfil
                document.getElementById('perfilCodigo').value = usuario.membresia || '';
                document.getElementById('perfilNombre').value = usuario.nombre || '';
                document.getElementById('perfilApellido').value = usuario.apellido || '';
                document.getElementById('perfilCorreo').value = usuario.correo || '';
                document.getElementById('perfilTelefono').value = usuario.telefono || '';
                
                // Cargar historial de compras reales y el carrito de la API
                cargarHistorial();
                cargarCarritoAPI();
            } else {
                // Visitante
                menuUsuario.style.display = 'none';
                botonesLogin.style.display = 'block';
            }

            // Mostrar catálogo por defecto
            mostrarSeccion('catalogo');
        });
    
