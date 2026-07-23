
        // ============================================================
        // 1. SISTEMA DE CARGA DE MÓDULOS (SPA)
        // ============================================================
        
        let idiomaActual = localStorage.getItem('idioma') || 'es';
        let traduccionesCache = {};
        const API_BASE = '../public';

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
                aplicarTraducciones(traduccionesCache[lang]);
            } else {
                $.ajax({
                    url: API_BASE + '/dialogos/' + lang,
                    type: 'GET',
                    success: function(respuesta) {
                        if (respuesta.status === 'OK') {
                            traduccionesCache[lang] = respuesta.message;
                            aplicarTraducciones(respuesta.message);
                        }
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
            
            // Recargar módulo actual para traducir sus textos dinámicos
            const moduloActual = document.querySelector('.menu-lateral .nav-item.active')?.dataset.modulo;
            if (moduloActual) {
                cargarModulo(moduloActual);
            }
        }

        $(document).ready(function() {
            $(document).on('change', '.select-idioma', function() {
                cambiarIdioma(this.value);
            });

            window.addEventListener('storage', function(e) {
                if (e.key === 'idioma' && e.newValue) {
                    cambiarIdioma(e.newValue);
                }
            });
        });

        $.ajaxSetup({
            error: function(xhr, status, error) {
                if (xhr.status === 401) {
                    Swal.fire({
                        icon: 'warning',
                        title: window.traducir('msg.sessionExpiredTitle'),
                        text: window.traducir('msg.sessionExpiredText'),
                        confirmButtonColor: '#C5A55A',
                        allowOutsideClick: false
                    }).then(() => {
                        sessionStorage.removeItem('token');
                        sessionStorage.removeItem('usuario');
                        window.location.href = 'login.html';
                    });
                }
            }
        });

        function cargarModulo(modulo) {
            document.querySelectorAll('.barra-lateral-menu .nav-item').forEach(el => el.classList.remove('active'));
            document.querySelector(`.barra-lateral-menu .nav-item[data-modulo="${modulo}"]`)?.classList.add('active');

            const titulos = {
                dashboard: window.traducir('menu.dashboard'), 
                empleados: window.traducir('menu.empMgmt'), 
                clientes: window.traducir('menu.clientMgmt'),
                categorias: window.traducir('menu.categories'), 
                inventario: window.traducir('menu.inventory'), 
                'punto-venta': window.traducir('menu.pos'),
                reportes: window.traducir('menu.reports'), 
                logs: window.traducir('menu.logs')
            };
            document.getElementById('tituloModulo').textContent = titulos[modulo] || window.traducir('menu.module');

            const contenedor = document.getElementById('contenido');
            switch (modulo) {
                case 'dashboard': contenedor.innerHTML = renderDashboard(); fetchDashboard(); break;
                case 'empleados': contenedor.innerHTML = renderEmpleados(); fetchEmpleados(); break;
                case 'clientes': contenedor.innerHTML = renderClientes(); fetchClientes(); break;
                case 'categorias': contenedor.innerHTML = renderCategorias(); fetchCategorias(); break;
                case 'inventario': contenedor.innerHTML = renderInventario(); fetchInventario(); break;
                case 'punto-venta': contenedor.innerHTML = renderPuntoVenta(); break;
                case 'reportes': contenedor.innerHTML = renderReportes(); fetchReportes(); break;
                case 'logs': contenedor.innerHTML = renderLogs(); fetchLogs(); break;
                default: contenedor.innerHTML = '<div class="alert alert-warning">' + window.traducir('msg.moduleNotFound') + '</div>';
            }
            contenedor.scrollTop = 0;
        }

        // ============================================================
        // 2. RENDERIZADO DE MÓDULOS
        // ============================================================

        // --- DASHBOARD (CU-22, RF-31, RF-32) ---
        function renderDashboard() {
            return `
                <!-- RF-31 y RF-32: Estadísticas y KPIs -->
                <div class="row row-cols-1 row-cols-md-6 g-4" id="kpiCards">
                    <div class="col-12 text-center"><i class="fas fa-spinner fa-spin"></i> ` + window.traducir('msg.loadingKpis') + `</div>
                </div>
                <div class="row mt-4" id="kpiLists">
                    <div class="col-md-4"><div class="modulo-tarjeta"><h6><i class="fas fa-chart-simple"></i> ` + window.traducir('lbl.topSellingItems') + `</h6><hr><ul class="list-unstyled" id="kpiTopArticulos"><li>` + window.traducir('msg.loading') + `</li></ul></div></div>
                    <div class="col-md-4"><div class="modulo-tarjeta"><h6><i class="fas fa-exclamation-triangle"></i> ` + window.traducir('lbl.lowStock') + ` (< 5)</h6><hr><ul class="list-unstyled" id="kpiStockBajo"><li>` + window.traducir('msg.loading') + `</li></ul></div></div>
                    <div class="col-md-4"><div class="modulo-tarjeta"><h6><i class="fas fa-trophy"></i> ` + window.traducir('lbl.employeeOfMonth') + `</h6><hr><div id="kpiTopEmpleado">` + window.traducir('msg.loading') + `</div></div></div>
                </div>
            `;
        }

        function fetchDashboard() {
            const token = sessionStorage.getItem('token');
            $.ajax({
                url: '../public/dashboard/kpis',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        const data = respuesta.message;
                        const ingresos = data.resumen.ingresos_totales || 0;
                        const totalVentas = data.resumen.total_ventas || 0;
                        const carritos = data.carritos_abandonados || 0;
                        const cliTop = (data.top_clientes && data.top_clientes.length > 0) ? data.top_clientes[0].cliente : 'N/A';
                        const empTop = (data.top_empleados && data.top_empleados.length > 0) ? data.top_empleados[0].empleado : 'N/A';
                        const countStockBajo = (data.stock_bajo) ? data.stock_bajo.length : 0;
                        
                        document.getElementById('kpiCards').innerHTML = `
                            <div class="col"><div class="tarjeta-kpi"><div class="icono-kpi"><i class="fas fa-dollar-sign"></i></div><div class="numero-kpi">L.${parseFloat(ingresos).toFixed(2)}</div><div class="etiqueta-kpi">Ingresos Totales</div></div></div>
                            <div class="col"><div class="tarjeta-kpi"><div class="icono-kpi"><i class="fas fa-receipt"></i></div><div class="numero-kpi">${totalVentas}</div><div class="etiqueta-kpi">Ventas Realizadas</div></div></div>
                            <div class="col"><div class="tarjeta-kpi text-danger"><div class="icono-kpi"><i class="fas fa-exclamation-triangle"></i></div><div class="numero-kpi">${countStockBajo}</div><div class="etiqueta-kpi">Artículos Stock Bajo</div></div></div>
                            <div class="col"><div class="tarjeta-kpi"><div class="icono-kpi"><i class="fas fa-shopping-cart"></i></div><div class="numero-kpi">${carritos}</div><div class="etiqueta-kpi">Carritos Abandonados</div></div></div>
                            <div class="col"><div class="tarjeta-kpi"><div class="icono-kpi"><i class="fas fa-user-star"></i></div><div class="numero-kpi">${cliTop}</div><div class="etiqueta-kpi">Cliente Top</div></div></div>
                            <div class="col"><div class="tarjeta-kpi"><div class="icono-kpi"><i class="fas fa-medal"></i></div><div class="numero-kpi">${empTop}</div><div class="etiqueta-kpi">Vendedor Top</div></div></div>
                        `;

                        let htmlArt = '';
                        if (data.top_articulos && data.top_articulos.length > 0) {
                            data.top_articulos.slice(0, 5).forEach(a => {
                                htmlArt += `<li><i class="fas fa-chevron-right text-gold me-2"></i> ${a.articulo} <span class="float-end badge bg-petrol">${a.total_vendido} ud.</span></li>`;
                            });
                        } else {
                            htmlArt = '<li>No hay ventas registradas.</li>';
                        }
                        document.getElementById('kpiTopArticulos').innerHTML = htmlArt;

                        let htmlStock = '';
                        if (data.stock_bajo && data.stock_bajo.length > 0) {
                            data.stock_bajo.forEach(a => {
                                htmlStock += `<li><i class="fas fa-arrow-down text-danger me-2"></i> ${a.nombre} <span class="float-end badge bg-danger">${a.stock} en stock</span></li>`;
                            });
                        } else {
                            htmlStock = '<li><span class="text-success"><i class="fas fa-check-circle"></i> Stock óptimo en todos los artículos.</span></li>';
                        }
                        document.getElementById('kpiStockBajo').innerHTML = htmlStock;

                        let htmlEmp = '';
                        if (data.top_empleados && data.top_empleados.length > 0) {
                            htmlEmp = `
                                <div class="text-center mt-3">
                                    <div style="font-size: 50px; color: var(--gold);"><i class="fas fa-medal"></i></div>
                                    <h4 class="mt-2 text-petrol">${data.top_empleados[0].empleado}</h4>
                                    <p class="text-muted">${data.top_empleados[0].ventas_realizadas} ventas concretadas</p>
                                </div>
                            `;
                        } else {
                            htmlEmp = '<div class="text-center text-muted">No hay datos suficientes.</div>';
                        }
                        document.getElementById('kpiTopEmpleado').innerHTML = htmlEmp;
                    } else {
                        document.getElementById('kpiCards').innerHTML = `<div class="col-12 text-center text-danger">${respuesta.message.message || respuesta.message}</div>`;
                        document.getElementById('kpiTopArticulos').innerHTML = '<li>Error al cargar</li>';
                        document.getElementById('kpiTopEmpleado').innerHTML = 'Error al cargar';
                    }
                },
                error: function() {
                    document.getElementById('kpiCards').innerHTML = `<div class="col-12 text-center text-danger">Error al cargar el dashboard.</div>`;
                    document.getElementById('kpiTopArticulos').innerHTML = '<li>Error al cargar</li>';
                    document.getElementById('kpiTopEmpleado').innerHTML = 'Error al cargar';
                }
            });
        }

        // --- EMPLEADOS (CU-01 a CU-04, RF-05, RF-06) ---
        function renderEmpleados() {
            return `
                <div class="modulo-tarjeta">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5><i class="fas fa-user-tie"></i> ` + window.traducir('menu.employees') + `</h5>
                            <button class="btn btn-dorado" onclick="abrirModalEmpleado(0)"><i class="fas fa-plus"></i> ` + window.traducir('btn.new') + `</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>#</th><th>` + window.traducir('lbl.code') + `</th><th>` + window.traducir('lbl.name') + `</th><th>` + window.traducir('lbl.email') + `</th><th>` + window.traducir('lbl.role') + `</th><th>` + window.traducir('lbl.status') + `</th><th>` + window.traducir('lbl.actions') + `</th></tr></thead>
                                <tbody id="tablaEmpleadosBody">
                                    <tr><td colspan="7" class="text-center"><i class="fas fa-spinner fa-spin"></i> ` + window.traducir('msg.loadingEmployees') + `</td></tr>
                                </tbody>
                            </table>
                        </div>
                </div>
            `;
        }
        let empleadosData = [];
        function fetchEmpleados() {
            const token = sessionStorage.getItem('token');
            const currentUser = JSON.parse(sessionStorage.getItem('usuario'));
            $.ajax({
                url: '../public/empleados',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        empleadosData = respuesta.message;
                        let html = '';
                        // [Prompt usado: Recibo un arreglo de objetos JSON de mi API con los datos de los empleados. Escribe un ciclo forEach en Javascript que construya las filas <tr> de una tabla. Usa un operador ternario para que, si el estado es 'activo', me genere un <span> verde de Bootstrap, y si es 'inactivo', un <span> rojo.] [Tecnología de IA: Claude 3.5 Sonnet]
                        empleadosData.forEach((emp, i) => {
                            const rolBadge = emp.rol === 'Administrador' ? '<span class="badge bg-primary">' + window.traducir('lbl.adminRole') + '</span>' : '<span class="badge bg-success">' + window.traducir('lbl.employeeRole') + '</span>';
                            const estadoBadge = emp.estado === 'activo' ? '<span class="badge badge-active">' + window.traducir('lbl.active') + '</span>' : '<span class="badge badge-inactive">' + window.traducir('lbl.inactive') + '</span>';
                            const isSelf = currentUser && currentUser.id == emp.id_empleado;
                            
                            let btnEstado = '';
                            if (isSelf) {
                                btnEstado = `<button class="btn btn-sm btn-outline-secondary" disabled title="` + window.traducir('msg.cantChangeOwnStatus') + `"><i class="fas fa-ban"></i></button>`;
                            } else {
                                const btnClass = emp.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-success';
                                const btnIcon = emp.estado === 'activo' ? 'fa-ban' : 'fa-check';
                                btnEstado = `<button class="btn btn-sm ${btnClass}" onclick="desactivarEmpleado(${emp.id_empleado}, '${emp.estado}')"><i class="fas ${btnIcon}"></i></button>`;
                            }
                            
                            html += `<tr>
                                <td>${i+1}</td>
                                <td>${emp.codigo_empleado}</td>
                                <td>${emp.nombre} ${emp.apellido}</td>
                                <td>${emp.correo}</td>
                                <td>${rolBadge}</td>
                                <td>${estadoBadge}</td>
                                <td>
                                    <button class="btn btn-sm btn-contorno-dorado" onclick="abrirModalEmpleadoEdit(${emp.id_empleado})"><i class="fas fa-edit"></i></button>
                                    ${btnEstado}
                                </td>
                            </tr>`;
                        });
                        document.getElementById('tablaEmpleadosBody').innerHTML = html || '<tr><td colspan="7" class="text-center">' + window.traducir('msg.noEmployees') + '</td></tr>';
                    } else {
                        document.getElementById('tablaEmpleadosBody').innerHTML = `<tr><td colspan="7" class="text-center text-danger">${respuesta.message.message || respuesta.message}</td></tr>`;
                    }
                },
                error: function() {
                    document.getElementById('tablaEmpleadosBody').innerHTML = '<tr><td colspan="7" class="text-center text-danger">' + window.traducir('msg.errorLoadingEmployees') + '</td></tr>';
                }
            });
        }

        // --- CLIENTES (CU-24, CU-26, RF-10) ---
        function renderClientes() {
            return `
                <div class="modulo-tarjeta">
                    <h5><i class="fas fa-user-circle"></i> ` + window.traducir('lbl.registeredClients') + `</h5>
                    <div class="table-responsive mt-3">
                        <table class="table table-hover">
                            <thead><tr><th>` + window.traducir('lbl.memberCode') + `</th><th>` + window.traducir('lbl.name') + `</th><th>` + window.traducir('lbl.email') + `</th><th>` + window.traducir('lbl.phone') + `</th><th>` + window.traducir('lbl.status') + `</th><th>` + window.traducir('lbl.regDate') + `</th><th>` + window.traducir('lbl.action') + `</th></tr></thead>
                            <tbody id="tablaClientesBody">
                                <tr><td colspan="7" class="text-center"><i class="fas fa-spinner fa-spin"></i> ` + window.traducir('msg.loadingClients') + `</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
        }

        function fetchClientes() {
            const token = sessionStorage.getItem('token');
            $.ajax({
                url: '../public/clientes',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        let html = '';
                        respuesta.message.forEach(cli => {
                            let badgeClass = 'badge-inactive';
                            if (cli.estado === 'activo') badgeClass = 'badge-active';
                            if (cli.estado === 'bloqueado') badgeClass = 'badge-blocked';
                            
                            let translationKey = 'lbl.' + cli.estado;
                            if (cli.estado === 'activo') translationKey = 'lbl.active';
                            else if (cli.estado === 'inactivo') translationKey = 'lbl.inactive';
                            else if (cli.estado === 'bloqueado') translationKey = 'lbl.blocked';

                            html += `<tr>
                                <td>${cli.codigo_membresia}</td>
                                <td>${cli.nombre} ${cli.apellido}</td>
                                <td>${cli.correo}</td>
                                <td>${cli.telefono || '---'}</td>
                                <td><span class="badge ${badgeClass}">${window.traducir(translationKey)}</span></td>
                                <td>${cli.fecha_registro.split(' ')[0]}</td>
                                <td><button class="btn btn-sm btn-contorno-dorado" onclick="abrirModalCliente(${cli.id_cliente}, '${cli.nombre.replace(/'/g, "\\'")}', '${cli.estado}')"><i class="fas fa-user-cog"></i> ` + window.traducir('btn.changeStatus') + `</button></td>
                            </tr>`;
                        });
                        document.getElementById('tablaClientesBody').innerHTML = html || '<tr><td colspan="7" class="text-center">' + window.traducir('msg.noClients') + '</td></tr>';
                    } else {
                        document.getElementById('tablaClientesBody').innerHTML = `<tr><td colspan="7" class="text-center text-danger">${respuesta.message.message || respuesta.message}</td></tr>`;
                    }
                },
                error: function() {
                    document.getElementById('tablaClientesBody').innerHTML = '<tr><td colspan="7" class="text-center text-danger">' + window.traducir('msg.errorLoadingClients') + '</td></tr>';
                }
            });
        }

        // --- CATEGORÍAS (CU-05, RF-14) ---
        function renderCategorias() {
            return `
                <div class="modulo-tarjeta">
                    <h5><i class="fas fa-tags"></i> Categorías</h5>
                    <button class="btn btn-dorado mb-3" onclick="abrirModalCategoria(0)"><i class="fas fa-plus"></i> Nueva</button>
                    <ul class="list-group" id="listaCategorias">
                        <li class="list-group-item text-center"><i class="fas fa-spinner fa-spin"></i> Cargando categorías...</li>
                    </ul>
                </div>
            `;
        }

        function fetchCategorias() {
            const token = sessionStorage.getItem('token');
            $.ajax({
                url: '../public/categorias',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        categoriasData = respuesta.message;
                        let html = '';
                        categoriasData.forEach(cat => {
                            const badge = cat.estado === 'activo' ? '<span class="badge badge-active">Activa</span>' : '<span class="badge badge-inactive">Inactiva</span>';
                            const btnEstadoClass = cat.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-success';
                            const btnEstadoIcon = cat.estado === 'activo' ? 'fa-ban' : 'fa-check';
                            
                            html += `<li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${cat.nombre}</strong> <small class="text-muted d-block">${cat.descripcion || ''}</small>
                                </div>
                                <div>
                                    ${badge}
                                    <button class="btn btn-sm btn-contorno-dorado ms-2" onclick="abrirModalCategoria(${cat.id_categoria})"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-sm ${btnEstadoClass}" onclick="desactivarCategoria(${cat.id_categoria}, '${cat.estado}')"><i class="fas ${btnEstadoIcon}"></i></button>
                                </div>
                            </li>`;
                        });
                        document.getElementById('listaCategorias').innerHTML = html || '<li class="list-group-item text-center">No hay categorías registradas.</li>';
                    } else {
                        document.getElementById('listaCategorias').innerHTML = `<li class="list-group-item text-center text-danger">${respuesta.message.message || respuesta.message}</li>`;
                    }
                },
                error: function() {
                    document.getElementById('listaCategorias').innerHTML = '<li class="list-group-item text-center text-danger">Error al cargar categorías.</li>';
                }
            });
        }

        // --- INVENTARIO (CU-06 a CU-08, RF-13, RF-15, RF-16, RF-18, RF-19) ---
        function renderInventario() {
            return `
                <div class="modulo-tarjeta">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="fas fa-cube"></i> Artículos</h5>
                        <button class="btn btn-dorado" onclick="abrirModalArticulo(0)"><i class="fas fa-plus"></i> Nuevo Artículo</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>ID</th><th>Nombre</th><th>Categorías</th><th>Precio</th><th>Stock</th><th>Estado</th><th>Acciones</th></tr></thead>
                            <tbody id="tablaInventarioBody">
                                <tr><td colspan="7" class="text-center"><i class="fas fa-spinner fa-spin"></i> Cargando inventario...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
        }

        function fetchInventario() {
            const token = sessionStorage.getItem('token');
            $.ajax({
                url: '../public/articulos',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        inventarioData = respuesta.message;
                        let html = '';
                        inventarioData.forEach(art => {
                            const badge = art.estado === 'activo' ? '<span class="badge badge-active">Activo</span>' : '<span class="badge badge-inactive">Inactivo</span>';
                            const btnEstadoClass = art.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-success';
                            const btnEstadoIcon = art.estado === 'activo' ? 'fa-ban' : 'fa-check';
                            const stockBadge = art.stock > 10 ? 'bg-success' : (art.stock > 0 ? 'bg-warning' : 'bg-danger');
                            
                            let catsHtml = '';
                            if (art.categorias && art.categorias.length > 0) {
                                art.categorias.forEach(c => catsHtml += `<span class="badge bg-secondary me-1">${c.nombre_categoria}</span>`);
                            } else {
                                catsHtml = '<span class="text-muted text-sm">Sin categoría</span>';
                            }
                            
                            html += `<tr>
                                <td>${art.id_articulo}</td>
                                <td>${art.nombre}</td>
                                <td>${catsHtml}</td>
                                <td>L. ${parseFloat(art.precio).toFixed(2)}</td>
                                <td><span class="badge ${stockBadge}">${art.stock}</span></td>
                                <td>${badge}</td>
                                <td>
                                    <button class="btn btn-sm btn-contorno-dorado" onclick="abrirModalArticulo(${art.id_articulo})"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-sm ${btnEstadoClass}" onclick="desactivarArticulo(${art.id_articulo}, '${art.estado}')"><i class="fas ${btnEstadoIcon}"></i></button>
                                </td>
                            </tr>`;
                        });
                        document.getElementById('tablaInventarioBody').innerHTML = html || '<tr><td colspan="7" class="text-center">No hay artículos registrados.</td></tr>';
                    } else {
                        document.getElementById('tablaInventarioBody').innerHTML = `<tr><td colspan="7" class="text-center text-danger">${respuesta.message.message || respuesta.message}</td></tr>`;
                    }
                },
                error: function() {
                    document.getElementById('tablaInventarioBody').innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error al cargar inventario.</td></tr>';
                }
            });
        }

        // --- PUNTO DE VENTA (CU-09, CU-10, RF-23 a RF-26, RF-29) ---
        function renderPuntoVenta() {
            return `
                <div class="modulo-tarjeta">
                    <h5><i class="fas fa-cash-register"></i> Punto de Venta</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="card p-3">
                                <h6>Buscar Cliente</h6>
                                <div class="input-group">
                                    <input type="text" id="pvBuscarCliente" class="form-control" placeholder="Código de membresía (MEM-XXXXXX)">
                                    <button class="btn btn-dorado" onclick="buscarClientePOS()"><i class="fas fa-search"></i></button>
                                </div>
                                <div id="pvClienteInfo" class="mt-3"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card p-3 h-100">
                                <h6>Detalles del Carrito</h6>
                                <div id="pvCarritoDetalles">
                                    <p class="text-muted text-center">Busca un cliente para ver su carrito.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        let pvClienteSeleccionado = null;

        window.buscarClientePOS = function() {
            const codigo = document.getElementById('pvBuscarCliente').value.trim();
            if (!codigo) {
                Swal.fire('Atención', 'Ingrese un código de membresía', 'warning');
                return;
            }

            const token = sessionStorage.getItem('token');
            $.ajax({
                url: `../public/clientes/buscar_membresia/${codigo}`,
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        const cliente = respuesta.message;
                        pvClienteSeleccionado = cliente.id_cliente;
                        
                        document.getElementById('pvClienteInfo').innerHTML = `
                            <div class="alert alert-success m-0">
                                <strong>${cliente.nombre} ${cliente.apellido}</strong><br>
                                Membresía: ${cliente.codigo_membresia}
                            </div>
                        `;

                        renderizarCarritoPOS(cliente.carrito);
                    } else {
                        document.getElementById('pvClienteInfo').innerHTML = `<div class="alert alert-danger m-0">${respuesta.message.message || respuesta.message}</div>`;
                        document.getElementById('pvCarritoDetalles').innerHTML = '<p class="text-muted text-center">Sin resultados.</p>';
                        pvClienteSeleccionado = null;
                    }
                },
                error: function(xhr) {
                    const mensaje = xhr.responseJSON ? (xhr.responseJSON.message || xhr.responseJSON) : 'Error al buscar cliente.';
                    document.getElementById('pvClienteInfo').innerHTML = `<div class="alert alert-danger m-0">${msg}</div>`;
                    document.getElementById('pvCarritoDetalles').innerHTML = '<p class="text-muted text-center">Sin resultados.</p>';
                    pvClienteSeleccionado = null;
                }
            });
        };

        function renderizarCarritoPOS(carrito) {
            if (!carrito || carrito.length === 0) {
                document.getElementById('pvCarritoDetalles').innerHTML = '<div class="alert alert-warning">El cliente no tiene artículos en su carrito.</div>';
                return;
            }

            let html = '<ul class="list-group mb-3">';
            let subtotalGlobal = 0;

            carrito.forEach(item => {
                const precio = parseFloat(item.precio_unitario);
                const subtotal = precio * parseInt(item.cantidad);
                subtotalGlobal += subtotal;

                html += `
                    <li class="list-group-item d-flex justify-content-between lh-sm">
                        <div>
                            <h6 class="my-0">${item.nombre}</h6>
                            <small class="text-muted">Cant: ${item.cantidad} x L. ${precio.toFixed(2)}</small>
                            ${item.disponible == 0 ? '<span class="badge bg-danger ms-2">Sin stock</span>' : ''}
                        </div>
                        <span class="text-muted">L. ${subtotal.toFixed(2)}</span>
                    </li>
                `;
            });
            html += '</ul>';

            const impuesto = subtotalGlobal * 0.15;
            const total = subtotalGlobal + impuesto;

            html += `
                <div class="d-flex justify-content-between"><span>Subtotal</span><strong>L. ${subtotalGlobal.toFixed(2)}</strong></div>
                <div class="d-flex justify-content-between text-danger"><span>ISV (15%)</span><strong>L. ${impuesto.toFixed(2)}</strong></div>
                <hr>
                <div class="d-flex justify-content-between mb-3"><span class="fs-5">Total a Pagar</span><strong class="fs-5 text-gold">L. ${total.toFixed(2)}</strong></div>
                
                <div class="mb-3">
                    <label class="form-label">Método de Pago</label>
                    <select id="pvMetodoPago" class="form-select">
                        <option value="1">Efectivo</option>
                        <option value="2">Tarjeta</option>
                        <option value="3">Criptomoneda</option>
                    </select>
                </div>
                <div class="mb-3" id="pvReferenciaWrapper" style="display:none;">
                    <label class="form-label">Referencia</label>
                    <input type="text" id="pvReferencia" class="form-control" placeholder="Ej. Últimos 4 dígitos">
                </div>
                
                <button class="btn btn-dorado w-100 btn-lg" onclick="procesarVentaPOS()"><i class="fas fa-check-circle"></i> Procesar Venta</button>
            `;

            document.getElementById('pvCarritoDetalles').innerHTML = html;

            document.getElementById('pvMetodoPago').addEventListener('change', function() {
                document.getElementById('pvReferenciaWrapper').style.display = this.value == 1 ? 'none' : 'block';
            });
        }

        window.procesarVentaPOS = function() {
            if (!pvClienteSeleccionado) return;

            const metodo = document.getElementById('pvMetodoPago').value;
            const referencia = document.getElementById('pvReferencia')?.value || '';

            const token = sessionStorage.getItem('token');
            const data = {
                id_cliente: pvClienteSeleccionado,
                id_metodo: metodo,
                referencia_pago: referencia
            };

            Swal.fire({
                title: '¿Confirmar Venta?',
                text: "Se generará la factura y se reducirá el stock.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#C5A55A',
                confirmButtonText: 'Sí, procesar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '../public/ventas/checkout',
                        method: 'POST',
                        contentType: 'application/json',
                        headers: { 'Authorization': 'Bearer ' + token },
                        data: JSON.stringify(data),
                        success: function(respuesta) {
                            if (respuesta.status === 'OK') {
                                Swal.fire({
                                    icon: 'success',
                                    title: '¡Venta Exitosa!',
                                    text: `Folio de Factura: ${respuesta.message.folio}`,
                                    confirmButtonColor: '#C5A55A'
                                });
                                document.getElementById('pvBuscarCliente').value = '';
                                document.getElementById('pvClienteInfo').innerHTML = '';
                                document.getElementById('pvCarritoDetalles').innerHTML = '<p class="text-muted text-center">Busca un cliente para ver su carrito.</p>';
                                pvClienteSeleccionado = null;
                            } else {
                                Swal.fire('Error', respuesta.message.message || respuesta.message, 'error');
                            }
                        },
                        error: function(xhr) {
                            const mensaje = xhr.responseJSON ? (xhr.responseJSON.message || xhr.responseJSON) : 'Error al procesar la venta.';
                            Swal.fire('Error', mensaje, 'error');
                        }
                    });
                }
            });
        };

        // --- REPORTES (CU-22, CU-26, RF-30, RF-31, RF-32) ---
        function renderReportes() {
            return `
                <div class="modulo-tarjeta">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="fas fa-chart-pie"></i> Estadísticas y Ventas</h5>
                        <button class="btn btn-outline-secondary" onclick="window.print()"><i class="fas fa-print"></i> Imprimir Reporte</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>Folio</th><th>Fecha</th><th>Total</th></tr></thead>
                            <tbody id="tablaReportesBody">
                                <tr><td colspan="3" class="text-center"><i class="fas fa-spinner fa-spin"></i> Cargando ventas...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
        }
        
        function fetchReportes() {
            const token = sessionStorage.getItem('token');
            $.ajax({
                url: '../public/ventas',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        let html = '';
                        respuesta.message.forEach(v => {
                            html += `<tr><td>${v.folio}</td><td>${v.fecha_venta}</td><td>L. ${parseFloat(v.total).toFixed(2)}</td></tr>`;
                        });
                        document.getElementById('tablaReportesBody').innerHTML = html || '<tr><td colspan="3" class="text-center">No hay ventas registradas.</td></tr>';
                    } else {
                        document.getElementById('tablaReportesBody').innerHTML = `<tr><td colspan="3" class="text-center text-danger">${respuesta.message.message || respuesta.message}</td></tr>`;
                    }
                },
                error: function() {
                    document.getElementById('tablaReportesBody').innerHTML = '<tr><td colspan="3" class="text-center text-danger">Error al cargar reportes.</td></tr>';
                }
            });
        }

        // --- LOGS (CU-23, RF-07, RF-33) ---
        function renderLogs() {
            return `
                <div class="modulo-tarjeta">
                    <h5><i class="fas fa-clipboard-list"></i> Bitácora</h5>
                    <div class="table-responsive">
                        <table class="table table-hover" id="tablaLogs">
                            <thead><tr><th>Fecha/Hora</th><th>Usuario</th><th>Acción</th><th>IP</th></tr></thead>
                            <tbody id="tablaLogsBody">
                                <tr><td colspan="4" class="text-center"><i class="fas fa-spinner fa-spin"></i> Cargando logs...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
        }

        function fetchLogs() {
            const token = sessionStorage.getItem('token');
            $.ajax({
                url: '../public/logs',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    const tbody = document.getElementById('tablaLogsBody');
                    tbody.innerHTML = '';
                    if (respuesta.status === 'OK') {
                        const logs = respuesta.message;
                        if (!logs || logs.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No hay registros en la bitácora.</td></tr>';
                            return;
                        }
                        logs.forEach(l => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${l.fecha}</td>
                                <td>${l.usuario}</td>
                                <td>${l.accion} <br><small class="text-muted">${l.detalles}</small></td>
                                <td>${l.ip}</td>
                            `;
                            tbody.appendChild(tr);
                        });
                    } else {
                        tbody.innerHTML = `<tr><td colspan="4" class="text-center text-danger">Error: ${respuesta.message}</td></tr>`;
                    }
                },
                error: function(xhr) {
                    const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al cargar los logs.';
                    document.getElementById('tablaLogsBody').innerHTML = `<tr><td colspan="4" class="text-center text-danger">${msg}</td></tr>`;
                }
            });
        }

        // ============================================================
        // 3. FUNCIONES PARA MODALES (ABRIR / GUARDAR)
        // ============================================================
        function abrirModalEmpleado(id) {
            const titulo = id ? 'Editar Empleado (CU-02)' : 'Nuevo Empleado (CU-01)';
            document.getElementById('modalEmpleadoTitle').innerHTML = '<i class="fas fa-user-tie"></i> ' + titulo;
            document.getElementById('empId').value = id;
            document.getElementById('empCodigoWrap').style.display = id ? 'block' : 'none';
            const pwLabel = document.querySelector('#empContrasenaWrap label');
            if (pwLabel) pwLabel.innerHTML = id ? 'Nueva Contraseña (dejar vacío para no cambiar)' : 'Contraseña <span class="text-danger">*</span>';
            if (id) {
                document.getElementById('empCodigo').value = 'EMP-0002';
                document.getElementById('empNombre').value = 'Ana';
                document.getElementById('empApellido').value = 'Gómez';
                document.getElementById('empCorreo').value = 'ana@gestaurum.hn';
                document.getElementById('empContrasena').value = '';
                document.getElementById('empRol').value = '2';
            } else {
                document.getElementById('formEmpleado').reset();
                document.getElementById('empId').value = 0;
            }
            new bootstrap.Modal(document.getElementById('modalEmpleado')).show();
        }
        function guardarEmpleado() {
            const id = parseInt(document.getElementById('empId').value) || 0;
            const nombre = document.getElementById('empNombre').value.trim();
            const apellido = document.getElementById('empApellido').value.trim();
            const correo = document.getElementById('empCorreo').value.trim();
            const contrasena = document.getElementById('empContrasena').value;
            const id_rol = document.getElementById('empRol').value;

            if (!nombre || !apellido || !correo) {
                Swal.fire('Campos incompletos', 'Nombre, apellido y correo son obligatorios.', 'warning');
                return;
            }
            
            if (id === 0 && !contrasena) {
                Swal.fire('Contraseña requerida', 'Debes asignar una contraseña al nuevo empleado.', 'warning');
                return;
            }
            
            if (contrasena && contrasena.length < 8) {
                Swal.fire('Contraseña débil', 'La contraseña debe tener al menos 8 caracteres.', 'warning');
                return;
            }

            const token = sessionStorage.getItem('token');
            if (!token) {
                Swal.fire('Error', 'No se encontró el token de autenticación.', 'error');
                return;
            }

            const url = id > 0 ? `../public/empleados/${id}/editar` : '../public/empleados';
            const method = id > 0 ? 'PUT' : 'POST';

            const payload = {
                nombre: nombre,
                apellido: apellido,
                correo: correo,
                id_rol: id_rol
            };
            if (!id || contrasena) {
                payload.contrasena = contrasena;
            }

            const btn = document.getElementById('btnGuardarEmpleado');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';

            $.ajax({
                url: url,
                method: method,
                contentType: 'application/json',
                headers: {
                    'Authorization': 'Bearer ' + token
                },
                data: JSON.stringify(payload),
                success: function(respuesta) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-save"></i> Guardar';
                    
                    if (respuesta.status === 'OK') {
                        Swal.fire('Éxito', respuesta.message.message || respuesta.message, 'success');
                        bootstrap.Modal.getInstance(document.getElementById('modalEmpleado')).hide();
                        fetchEmpleados();
                    } else {
                        Swal.fire('Error', respuesta.message || 'Ocurrió un error al guardar.', 'error');
                    }
                },
                // [Prompt usado: Tengo este bloque de código AJAX para guardar un cliente. Si el servidor me devuelve un error 400 con un mensaje JSON, ¿cómo capturo ese mensaje exacto dentro de la función error(xhr) para mostrarlo usando un popup de SweetAlert2 en lugar de un console.log?] [Tecnología de IA: Claude 3.5 Sonnet]
                error: function(xhr) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-save"></i> Guardar';
                    const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al guardar el empleado.';
                    Swal.fire('Error', mensaje, 'error');
                }
            });
        }

        function desactivarEmpleado(id, estadoActual) {
            const accion = estadoActual === 'activo' ? 'desactivar' : 'reactivar';
            Swal.fire({ 
                title: `¿${accion.charAt(0).toUpperCase() + accion.slice(1)} empleado?`, 
                text: estadoActual === 'activo' ? 'Se marcará como inactivo.' : 'Se volverá a activar el empleado.', 
                icon: 'question', 
                showCancelButton: true, 
                confirmButtonColor: '#C5A55A', 
                confirmButtonText: `Sí, ${accion}` 
            }).then(r => { 
                if (r.isConfirmed) {
                    const token = sessionStorage.getItem('token');
                    $.ajax({
                        url: `../public/empleados/${id}/${accion}`,
                        method: 'PATCH',
                        headers: { 'Authorization': 'Bearer ' + token },
                        success: function(respuesta) {
                            if (respuesta.status === 'OK') {
                                Swal.fire('Éxito', respuesta.message, 'success');
                                fetchEmpleados();
                            } else {
                                Swal.fire('Error', respuesta.message, 'error');
                            }
                        },
                        error: function(xhr) {
                            const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : `Error al ${accion} el empleado.`;
                            Swal.fire('Error', mensaje, 'error');
                        }
                    });
                }
            });
        }
        
        // [Prompt usado: Cuando intento editar un empleado desde mi tabla, el Modal de Bootstrap no se abre y la consola tira 'Cannot read properties of null'. Aquí tienes mi archivo admin-script.js y mi tabla HTML, ¿hay algún desfase entre los IDs del HTML y mi Javascript?] [Tecnología de IA: Claude 3.5 Sonnet]
        function abrirModalEmpleadoEdit(id) {
            const emp = empleadosData.find(e => e.id_empleado == id);
            if (emp) {
                document.getElementById('modalEmpleadoTitle').innerHTML = '<i class="fas fa-user-tie"></i> Editar Empleado (CU-02)';
                document.getElementById('empId').value = id;
                document.getElementById('empCodigoWrap').style.display = 'block';
                document.querySelector('#empContrasenaWrap label').innerHTML = 'Nueva Contraseña (dejar vacío para no cambiar)';
                document.getElementById('empCodigo').value = emp.codigo_empleado;
                document.getElementById('empNombre').value = emp.nombre;
                document.getElementById('empApellido').value = emp.apellido;
                document.getElementById('empCorreo').value = emp.correo;
                document.getElementById('empContrasena').value = '';
                document.getElementById('empRol').value = emp.rol === 'Administrador' ? '1' : '2';
                new bootstrap.Modal(document.getElementById('modalEmpleado')).show();
            }
        }
        function abrirModalCliente(id, nombre, estado) {
            document.getElementById('clienteNombreModal').innerText = nombre;
            document.getElementById('clienteEstadoSelect').value = estado;
            document.getElementById('clienteEstadoSelect').dataset.id = id;
            new bootstrap.Modal(document.getElementById('modalClienteEstado')).show();
        }
        
        function guardarEstadoCliente() {
            let id = document.getElementById('clienteEstadoSelect').dataset.id;
            let estado = document.getElementById('clienteEstadoSelect').value;
            const token = sessionStorage.getItem('token');
            
            $.ajax({
                url: `../public/clientes/${id}/estado`,
                method: 'PATCH',
                contentType: 'application/json',
                headers: { 'Authorization': 'Bearer ' + token },
                data: JSON.stringify({ estado: estado }),
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        Swal.fire('Éxito', respuesta.message, 'success');
                        bootstrap.Modal.getInstance(document.getElementById('modalClienteEstado')).hide();
                        fetchClientes();
                    } else {
                        Swal.fire('Error', respuesta.message, 'error');
                    }
                },
                error: function(xhr) {
                    const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al cambiar estado del cliente.';
                    Swal.fire('Error', msg, 'error');
                }
            });
        }

        let categoriasData = [];
        function fetchCategorias() {
            const token = sessionStorage.getItem('token');
            $.ajax({
                url: '../public/categorias',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        categoriasData = respuesta.message;
                        let html = '';
                        categoriasData.forEach(cat => {
                            const badge = cat.estado === 'activo' ? '<span class="badge badge-active">Activa</span>' : '<span class="badge badge-inactive">Inactiva</span>';
                            const btnEstadoClass = cat.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-success';
                            const btnEstadoIcon = cat.estado === 'activo' ? 'fa-ban' : 'fa-check';
                            
                            html += `<li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${cat.nombre}</strong> <small class="text-muted d-block">${cat.descripcion || ''}</small>
                                </div>
                                <div>
                                    ${badge}
                                    <button class="btn btn-sm btn-contorno-dorado ms-2" onclick="abrirModalCategoria(${cat.id_categoria})"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-sm ${btnEstadoClass}" onclick="desactivarCategoria(${cat.id_categoria}, '${cat.estado}')"><i class="fas ${btnEstadoIcon}"></i></button>
                                </div>
                            </li>`;
                        });
                        document.getElementById('listaCategorias').innerHTML = html || '<li class="list-group-item text-center">No hay categorías registradas.</li>';
                    }
                },
                error: function() {
                    document.getElementById('listaCategorias').innerHTML = '<li class="list-group-item text-center text-danger">Error al cargar categorías.</li>';
                }
            });
        }

        // abrirModalCategoria: CU-05
        function abrirModalCategoria(id) {
            document.getElementById('catId').value = id;
            document.getElementById('modalCatTitle').innerHTML = '<i class="fas fa-tag"></i> ' + (id ? 'Editar Categoría (CU-05)' : 'Nueva Categoría (CU-05)');
            document.getElementById('btnGuardarCat').textContent = id ? 'Actualizar' : 'Guardar';
            if (id) {
                const cat = categoriasData.find(c => c.id_categoria == id);
                document.getElementById('catNombre').value = cat ? cat.nombre : '';
                document.getElementById('catDesc').value = cat ? cat.descripcion : '';
            } else {
                document.getElementById('catNombre').value = '';
                document.getElementById('catDesc').value = '';
            }
            new bootstrap.Modal(document.getElementById('modalCategoria')).show();
        }

        function guardarCategoria() {
            const id = document.getElementById('catId').value;
            const nombre = document.getElementById('catNombre').value.trim();
            const desc = document.getElementById('catDesc').value.trim();
            
            if (!nombre) { Swal.fire('Campo requerido', 'El nombre de la categoría es obligatorio.', 'warning'); return; }
            
            const token = sessionStorage.getItem('token');
            const url = id > 0 ? `../public/categorias/${id}` : '../public/categorias';
            const method = id > 0 ? 'PUT' : 'POST';
            
            $.ajax({
                url: url,
                method: method,
                contentType: 'application/json',
                headers: { 'Authorization': 'Bearer ' + token },
                data: JSON.stringify({ nombre: nombre, descripcion: desc }),
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        Swal.fire('Éxito', respuesta.message.message || respuesta.message, 'success');
                        bootstrap.Modal.getInstance(document.getElementById('modalCategoria')).hide();
                        fetchCategorias();
                    } else {
                        Swal.fire('Error', respuesta.message, 'error');
                    }
                },
                error: function(xhr) {
                    const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al guardar la categoría.';
                    Swal.fire('Error', msg, 'error');
                }
            });
        }

        function desactivarCategoria(id, estadoActual) {
            const accion = estadoActual === 'activo' ? 'desactivar' : 'reactivar';
            Swal.fire({ title: `¿${accion.charAt(0).toUpperCase() + accion.slice(1)} categoría?`, text: estadoActual === 'activo' ? 'Los artículos asignados seguirán existiendo.' : 'La categoría volverá a estar disponible.', icon: 'question', showCancelButton: true, confirmButtonColor: '#C5A55A', confirmButtonText: 'Sí' })
                .then(r => { 
                    if (r.isConfirmed) {
                        const token = sessionStorage.getItem('token');
                        $.ajax({
                            url: `../public/categorias/${id}/${accion}`,
                            method: 'PATCH',
                            headers: { 'Authorization': 'Bearer ' + token },
                            success: function(respuesta) {
                                if (respuesta.status === 'OK') {
                                    Swal.fire('Éxito', respuesta.message, 'success');
                                    fetchCategorias();
                                } else {
                                    Swal.fire('Error', respuesta.message, 'error');
                                }
                            },
                            error: function(xhr) {
                                const mensaje = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : `Error al ${accion} la categoría.`;
                                Swal.fire('Error', msg, 'error');
                            }
                        });
                    } 
                });
        }

        let inventarioData = [];
        function fetchInventario() {
            const token = sessionStorage.getItem('token');
            $.ajax({
                url: '../public/articulos',
                method: 'GET',
                headers: { 'Authorization': 'Bearer ' + token },
                success: function(respuesta) {
                    if (respuesta.status === 'OK') {
                        inventarioData = respuesta.message;
                        let html = '';
                        inventarioData.forEach(art => {
                            const badge = art.estado === 'activo' ? '<span class="badge badge-active">Activo</span>' : '<span class="badge badge-inactive">Inactivo</span>';
                            const btnEstadoClass = art.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-success';
                            const btnEstadoIcon = art.estado === 'activo' ? 'fa-ban' : 'fa-check';
                            const stockBadge = art.stock > 10 ? 'bg-success' : (art.stock > 0 ? 'bg-warning' : 'bg-danger');
                            
                            let catsHtml = '';
                            if (art.categorias && art.categorias.length > 0) {
                                art.categorias.forEach(c => catsHtml += `<span class="badge bg-secondary me-1">${c.nombre_categoria}</span>`);
                            } else {
                                catsHtml = '<span class="text-muted text-sm">Sin categoría</span>';
                            }
                            
                            html += `<tr>
                                <td>${art.id_articulo}</td>
                                <td>${art.nombre}</td>
                                <td>${catsHtml}</td>
                                <td>L. ${parseFloat(art.precio).toFixed(2)}</td>
                                <td><span class="badge ${stockBadge}">${art.stock}</span></td>
                                <td>${badge}</td>
                                <td>
                                    <button class="btn btn-sm btn-contorno-dorado" onclick="abrirModalArticulo(${art.id_articulo})"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-sm ${btnEstadoClass}" onclick="desactivarArticulo(${art.id_articulo}, '${art.estado}')"><i class="fas ${btnEstadoIcon}"></i></button>
                                </td>
                            </tr>`;
                        });
                        document.getElementById('tablaInventarioBody').innerHTML = html || '<tr><td colspan="7" class="text-center">No hay artículos registrados.</td></tr>';
                    } else {
                        document.getElementById('tablaInventarioBody').innerHTML = `<tr><td colspan="7" class="text-center text-danger">${respuesta.message.message || respuesta.message}</td></tr>`;
                    }
                },
                error: function() {
                    document.getElementById('tablaInventarioBody').innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error al cargar inventario.</td></tr>';
                }
            });
        }

        function abrirModalArticulo(id) {
            document.getElementById('artId').value = id;
            document.getElementById('modalArtTitle').innerHTML = '<i class="fas fa-box"></i> ' + (id ? 'Editar Artículo (CU-07)' : 'Nuevo Artículo (CU-06)');
            document.getElementById('btnGuardarArt').textContent = id ? 'Actualizar' : 'Guardar';
            
            // Cargar checkboxes de categorías
            const loadCatsAndForm = () => {
                let container = document.getElementById('categoriasCheckboxes');
                let catHtml = '';
                const currentArt = id ? inventarioData.find(a => a.id_articulo == id) : null;
                const currentCatIds = currentArt && currentArt.categorias ? currentArt.categorias.map(c => c.id_categoria) : [];
                
                categoriasData.forEach(cat => {
                    const isChecked = currentCatIds.includes(cat.id_categoria) ? 'checked' : '';
                    catHtml += `<div class="form-check"><input class="form-check-input art-cat-checkbox" type="checkbox" value="${cat.id_categoria}" id="cat_art_${cat.id_categoria}" ${isChecked}><label class="form-check-label" for="cat_art_${cat.id_categoria}">${cat.nombre}</label></div>`;
                });
                container.innerHTML = catHtml || '<small class="text-muted">No hay categorías disponibles.</small>';
                
                if (id && currentArt) {
                    document.getElementById('artNombre').value = currentArt.nombre;
                    document.getElementById('artPrecio').value = currentArt.precio;
                    document.getElementById('artStock').value = currentArt.stock;
                    document.getElementById('artDesc').value = currentArt.descripcion || '';
                    document.getElementById('artFoto').value = ''; 
                    document.getElementById('artEstado').value = currentArt.estado;
                } else {
                    ['artNombre','artPrecio','artStock','artDesc','artFoto'].forEach(f => document.getElementById(f).value = '');
                    document.getElementById('artEstado').value = 'activo';
                }
                new bootstrap.Modal(document.getElementById('modalArticulo')).show();
            };

            if (categoriasData.length === 0) {
                const token = sessionStorage.getItem('token');
                $.ajax({ url: '../public/categorias', method: 'GET', headers: { 'Authorization': 'Bearer ' + token }, success: res => { if(res.status==='OK') categoriasData = res.message; loadCatsAndForm(); } });
            } else {
                loadCatsAndForm();
            }
        }

        function guardarArticulo() {
            const id = document.getElementById('artId').value;
            const nombre = document.getElementById('artNombre').value.trim();
            const precio = document.getElementById('artPrecio').value;
            const stock = document.getElementById('artStock').value;
            const descripcion = document.getElementById('artDesc').value.trim();
            
            if (!nombre || !precio || stock === '') { Swal.fire('Campos requeridos', 'Nombre, precio y stock son obligatorios.', 'warning'); return; }
            
            const checkboxes = document.querySelectorAll('.art-cat-checkbox:checked');
            if (checkboxes.length > 3) { Swal.fire('Límite de categorías', 'Un artículo no puede tener más de 3 categorías.', 'warning'); return; }
            
            let formData = new FormData();
            formData.append('nombre', nombre);
            formData.append('precio', precio);
            formData.append('stock', stock);
            formData.append('descripcion', descripcion);
            if (id == 0) {
                // Estado en POST no se envía o se asume activo
            } else {
                // PUT no soporta FormData con archivos binarios en PHP fácilmente, pero enviaremos como POST con _method=PUT o usaremos PUT si no hay foto
            }

            const fotoInput = document.getElementById('artFoto');
            if (fotoInput.files.length > 0) {
                formData.append('foto', fotoInput.files[0]);
            } else if (id > 0) {
                // Si estamos editando y no hay foto nueva, enviamos la foto actual
                const currentArt = inventarioData.find(a => a.id_articulo == id);
                if (currentArt && currentArt.foto_url) {
                    formData.append('foto_url', currentArt.foto_url);
                }
            }
            
            checkboxes.forEach(cb => formData.append('cats[]', cb.value));

            const token = sessionStorage.getItem('token');
            const btn = document.getElementById('btnGuardarArt');
            btn.disabled = true; btn.innerHTML = 'Guardando...';

            if (id > 0) {
                // Para enviar archivos en edición con PHP, usamos POST hacia la ruta del recurso
                $.ajax({
                    url: `../public/articulos/${id}`,
                    method: 'POST',
                    processData: false,
                    contentType: false,
                    headers: { 'Authorization': 'Bearer ' + token },
                    data: formData,
                    success: function(respuesta) {
                        btn.disabled = false; btn.innerHTML = 'Actualizar';
                        if (respuesta.status === 'OK') {
                            Swal.fire('Éxito', respuesta.message.message || respuesta.message, 'success');
                            bootstrap.Modal.getInstance(document.getElementById('modalArticulo')).hide();
                            fetchInventario();
                        } else Swal.fire('Error', respuesta.message, 'error');
                    },
                    error: function(xhr) {
                        btn.disabled = false; btn.innerHTML = 'Actualizar';
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al actualizar', 'error');
                    }
                });
            } else {
                // POST con FormData para crear
                $.ajax({
                    url: '../public/articulos',
                    method: 'POST',
                    processData: false,
                    contentType: false,
                    headers: { 'Authorization': 'Bearer ' + token },
                    data: formData,
                    success: function(respuesta) {
                        btn.disabled = false; btn.innerHTML = 'Guardar';
                        if (respuesta.status === 'OK') {
                            Swal.fire('Éxito', 'Artículo creado exitosamente', 'success');
                            bootstrap.Modal.getInstance(document.getElementById('modalArticulo')).hide();
                            fetchInventario();
                        } else Swal.fire('Error', respuesta.message, 'error');
                    },
                    error: function(xhr) {
                        btn.disabled = false; btn.innerHTML = 'Guardar';
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al crear', 'error');
                    }
                });
            }
        }

        function desactivarArticulo(id, estadoActual) {
            const accion = estadoActual === 'activo' ? 'desactivar' : 'reactivar';
            Swal.fire({ title: `¿${accion.charAt(0).toUpperCase() + accion.slice(1)} artículo?`, text: estadoActual === 'activo' ? 'Ya no aparecerá en el catálogo público.' : 'Volverá a aparecer en el catálogo.', icon: 'question', showCancelButton: true, confirmButtonColor: '#C5A55A', confirmButtonText: 'Sí' })
                .then(r => { 
                    if (r.isConfirmed) {
                        const token = sessionStorage.getItem('token');
                        $.ajax({
                            url: `../public/articulos/${id}/${accion}`,
                            method: 'PATCH',
                            headers: { 'Authorization': 'Bearer ' + token },
                            success: function(respuesta) {
                                if (respuesta.status === 'OK') {
                                    Swal.fire('Éxito', respuesta.message, 'success');
                                    fetchInventario();
                                } else Swal.fire('Error', respuesta.message, 'error');
                            },
                            error: function(xhr) {
                                Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error', 'error');
                            }
                        });
                    } 
                });
        }

        function generarVenta() {
            Swal.fire({ icon: 'success', title: 'Venta generada', text: 'Factura creada exitosamente', confirmButtonColor: '#C5A55A' });
        }

        // ============================================================
        // 4. AUXILIARES Y AUTENTICACIÓN
        // ============================================================

        window.toggleBarraLateral = function() { document.getElementById('barra-lateral').classList.toggle('open'); }
        
        function confirmarCierre() {
            Swal.fire({ title: '¿Cerrar sesión?', icon: 'question', showCancelButton: true, confirmButtonColor: '#C5A55A', confirmButtonText: 'Sí, cerrar sesión' })
                .then(r => { 
                    if (r.isConfirmed) {
                        sessionStorage.removeItem('token');
                        sessionStorage.removeItem('usuario');
                        window.location.href = 'login.html';
                    }
                });
        }

        // ============================================================
        // 5. INICIALIZACIÓN CON JWT Y ROLES REALES
        // ============================================================
        function inicializarApp() {
            const token = sessionStorage.getItem('token');
            const userStr = sessionStorage.getItem('usuario');
            
            if (!token || !userStr) {
                window.location.href = 'login.html';
                return;
            }
            
            const usuario = JSON.parse(userStr);
            const itemsAdmin = document.querySelectorAll('.admin-only');
            
            // Actualizar interfaz con datos del usuario real
            document.getElementById('avatarLetra').textContent = usuario.nombre.charAt(0).toUpperCase();
            document.getElementById('nombreUsuario').textContent = usuario.nombre;
            
            if (usuario.id_rol == 1) {
                // Administrador
                document.getElementById('rolUsuario').textContent = 'Administrador';
                itemsAdmin.forEach(item => item.style.display = 'block');
            } else {
                // Empleado normal
                document.getElementById('rolUsuario').textContent = 'Empleado';
                itemsAdmin.forEach(item => item.style.display = 'none');
            }
            
            // Cargar dashboard por defecto
            cargarModulo('dashboard');
            
            // Si es empleado normal y entra en ruta bloqueada (por URL directa/caché), redirigir a dashboard
            const currentTab = document.querySelector('.barra-lateral-menu .nav-item.active')?.dataset.modulo || 'dashboard';
            const adminTabs = ['empleados', 'clientes', 'categorias', 'inventario', 'logs'];
            if (usuario.id_rol != 1 && adminTabs.includes(currentTab)) {
                cargarModulo('dashboard');
            }
        }

        // Configurar jQuery AJAX para que envíe siempre el token JWT en las peticiones a la API
        $.ajaxSetup({
            beforeSend: function(xhr) {
                const token = sessionStorage.getItem('token');
                if (token) {
                    xhr.setRequestHeader('Authorization', 'Bearer ' + token);
                }
            }
        });

        document.addEventListener('DOMContentLoaded', function() { 
            cambiarIdioma(idiomaActual);
            inicializarApp();
        });
    

