-- ==========================================================
-- GESTAURUM: DATOS DE PRUEBA Y CARGA INICIAL
-- ==========================================================
-- Asegurarse de ejecutar bd_tienda_coleccionables.sql primero.

USE `tienda_coleccionables`;
/*!40101 SET NAMES utf8mb4 */;


-- =====================================
-- DATOS RESTAURADOS DE V0 (CAPACITACION)
-- =====================================

-- TABLE: articulo
INSERT IGNORE INTO `articulo` (`id_articulo`, `nombre`, `descripcion`, `precio`, `stock`, `foto_url`, `estado`, `fecha_creacion`) VALUES
(1, 'Figura Dragon Ball Z - Goku SSJ Modificada Test 2', NULL, 600.00, 8, 'assets/img/art_6a4ccde126822.jpeg', 'activo', '2026-07-06 21:12:39'),
(2, 'Figura Demon Slayer - Tanjiro', 'Figura coleccionable de Tanjiro Kamado con katana, 25 cm.', 450.00, 8, 'assets/img/comic-marvel-1.jpeg', 'activo', '2026-07-06 21:12:39'),
(3, 'Cómic Marvel - Spider-Man #1', 'Edición original del primer número de Spider-Man, estado de menta.', 1200.00, 0, 'assets/img/funko-pop-star-wars.jpeg', 'activo', '2026-07-06 21:12:39'),
(4, 'Cómic DC - Batman: The Dark Knight Returns', 'Novela gráfica icónica de Frank Miller, edición deluxe.', 800.00, 1, 'assets/img/art_6a4cd5293380c.jpeg', 'activo', '2026-07-06 21:12:39'),
(5, 'Catan - Juego de Mesa', 'El clásico juego de estrategia de construcción de colonias, para 3-4 jugadores.', 650.00, 7, 'assets/img/art_6a4cce42ad11b.jpeg', 'activo', '2026-07-06 21:12:39'),
(6, 'Funko Pop - Iron Man #4', 'Funko Pop de Iron Man con casco dorado, edición exclusiva.', 350.00, 17, 'assets/img/art_6a4cce1685984.jpeg', 'activo', '2026-07-06 21:12:39'),
(20, 'Figura de Melínoe', 'Figura de Melínoe Inframundo en MONSTER', 110.00, 0, 'assets/img/art_6a4ccefdabce2.jpg', 'activo', '2026-07-07 04:03:41'),
(21, 'prueba3', 'prueba3 de categoria3', 3.00, 2, 'assets/img/art_6a4cdeb2425c4.png', 'activo', '2026-07-07 05:10:42'),
(22, 'prueba4', 'prueba4 de categoria4', 3.00, 2, 'assets/img/art_6a4ceda0932ba.png', 'activo', '2026-07-07 06:14:24');

-- TABLE: articulo_categoria
INSERT IGNORE INTO `articulo_categoria` (`id_articulo`, `id_categoria`) VALUES
(1, 1),
(2, 1),
(3, 2),
(4, 2),
(5, 3),
(6, 1),
(20, 1),
(20, 4),
(21, 10),
(22, 11);

-- TABLE: carrito
INSERT IGNORE INTO `carrito` (`id_carrito`, `id_cliente`, `fecha_creacion`, `fecha_ultima_modificacion`) VALUES
(1, 1, '2026-07-06 21:12:39', '2026-07-06 21:12:39'),
(2, 2, '2026-07-06 21:12:39', '2026-07-06 21:12:39'),
(3, 3, '2026-07-06 21:12:39', '2026-07-06 21:12:39'),
(4, 4, '2026-07-06 22:02:17', '2026-07-06 22:02:17'),
(5, 5, '2026-07-06 22:08:45', '2026-07-06 22:08:45'),
(6, 6, '2026-07-06 22:27:10', '2026-07-06 22:27:10'),
(7, 7, '2026-07-06 22:32:17', '2026-07-06 22:32:17'),
(11, 11, '2026-07-07 01:45:54', '2026-07-07 01:45:54'),
(13, 13, '2026-07-07 04:27:35', '2026-07-07 04:27:35');

-- TABLE: carrito_detalle
INSERT IGNORE INTO `carrito_detalle` (`id_detalle`, `id_carrito`, `id_articulo`, `cantidad`, `precio_unitario`, `estado`, `fecha_agregado`) VALUES
(1, 13, 3, 1, 1200.00, 'comprado', '2026-07-07 04:57:14'),
(2, 13, 20, 1, 110.00, 'comprado', '2026-07-07 04:57:17'),
(3, 13, 4, 1, 800.00, 'comprado', '2026-07-07 04:57:20'),
(4, 13, 1, 1, 600.00, 'comprado', '2026-07-07 06:15:55'),
(5, 13, 6, 1, 350.00, 'comprado', '2026-07-07 06:15:58'),
(6, 13, 3, 1, 1200.00, 'eliminado', '2026-07-07 06:16:32'),
(7, 13, 5, 1, 650.00, 'comprado', '2026-07-07 06:16:34'),
(8, 13, 5, 1, 650.00, 'comprado', '2026-07-07 06:17:44'),
(9, 13, 20, 1, 110.00, 'eliminado', '2026-07-07 06:17:47'),
(10, 13, 21, 1, 3.00, 'comprado', '2026-07-07 06:18:49'),
(11, 13, 22, 1, 3.00, 'comprado', '2026-07-07 06:18:51'),
(12, 13, 3, 1, 1200.00, 'comprado', '2026-07-07 06:39:05'),
(13, 13, 1, 1, 600.00, 'comprado', '2026-07-07 06:39:07'),
(14, 13, 4, 1, 800.00, 'comprado', '2026-07-07 06:45:02'),
(15, 13, 5, 1, 650.00, 'comprado', '2026-07-07 23:01:55'),
(16, 13, 4, 3, 800.00, 'comprado', '2026-07-09 12:22:17'),
(17, 13, 20, 2, 110.00, 'comprado', '2026-07-09 12:22:19');

-- TABLE: categoria
INSERT IGNORE INTO `categoria` (`id_categoria`, `nombre`, `descripcion`, `estado`, `fecha_creacion`) VALUES
(1, 'Figuras', 'Figuras de acción, personajes de anime, películas y videojuegos.', 'activo', '2026-07-06 21:12:39'),
(2, 'Cómics', 'Cómics originales, ediciones especiales y novelas gráficas.', 'activo', '2026-07-06 21:12:39'),
(3, 'Juegos de Mesa', 'Juegos de estrategia, rol, cartas y entretenimiento familiar.', 'activo', '2026-07-06 21:12:39'),
(4, 'Anime Clásico', 'Figuras y artículos de anime retro', 'activo', '2026-07-06 21:52:30'),
(8, 'Retro', 'Objetos retros', 'activo', '2026-07-07 03:22:31'),
(9, 'Acción', 'Peliculas de accion', 'activo', '2026-07-07 04:12:15'),
(10, 'Prueba3', 'prueba3de categoria', 'activo', '2026-07-07 05:09:53'),
(11, 'Prueba4', 'prueba4', 'activo', '2026-07-07 06:13:37');

-- TABLE: cliente
INSERT IGNORE INTO `cliente` (`id_cliente`, `codigo_membresia`, `nombre`, `apellido`, `correo`, `contrasena_hash`, `telefono`, `estado`, `intentos_fallidos`, `bloqueado_hasta`, `token_recuperacion`, `token_expiracion`, `fecha_registro`) VALUES
(1, 'MEM-000001', 'Juan', 'Pérez', 'juan@mail.com', '$2y$10$6unF9LZJJy541I0gZil0ROZcf6MsOkEey0I4Ni2nXvcDrhEh7eo62', '9999-1111', 'activo', 1, NULL, NULL, NULL, '2026-07-06 21:12:39'),
(2, 'MEM-000002', 'María', 'López', 'maria@mail.com', '$2y$10$6unF9LZJJy541I0gZil0ROZcf6MsOkEey0I4Ni2nXvcDrhEh7eo62', '9999-2222', 'activo', 0, NULL, NULL, NULL, '2026-07-06 21:12:39'),
(3, 'MEM-000003', 'Carlos', 'Martínez', 'carlos@mail.com', '$2y$10$6unF9LZJJy541I0gZil0ROZcf6MsOkEey0I4Ni2nXvcDrhEh7eo62', '9999-3333', 'activo', 0, NULL, NULL, NULL, '2026-07-06 21:12:39'),
(4, 'MEM-000004', 'Luis', 'Gomez', 'luis2@mail.com', '$2y$10$6unF9LZJJy541I0gZil0ROZcf6MsOkEey0I4Ni2nXvcDrhEh7eo62', '555-1234', 'activo', 0, NULL, NULL, NULL, '2026-07-06 22:02:17'),
(5, 'MEM-000005', 'Samuel', 'Espino', 'darwin@correo.com', '$2y$10$PI.0WVo9Pt3pgFU8QEyE2etiBPAbfCLeZUBV.TlprADuFoItDJC72', '9993-2344', 'bloqueado', 0, NULL, NULL, NULL, '2026-07-06 22:08:45'),
(6, 'MEM-000006', 'Luis', 'Martinez', 'luis.nuevo@mail.com', '$2y$10$jNbqIN6.jUcdVnpZ5GEm1OglqCrBwiPf9mwH85qgsC3lZJqy3L.aS', '', 'activo', 0, NULL, NULL, NULL, '2026-07-06 22:27:10'),
(7, 'MEM-000007', 'Angie', 'Valle', 'angie@correo.com', '$2y$10$E0OdKdcvxV4aUPyoyMpNceCri72D0orP7obIhhd.LW9HM1DnsDpJW', 'darwin@correo.com', 'activo', 0, NULL, NULL, NULL, '2026-07-06 22:32:17'),
(11, 'MEM-000011', 'Rosa', 'Valle', 'rosa@correo.com', '$2y$10$3drt9roaoEFjq9u/Mzxtlew6iLBPNIjZDQF.69qWoASiI7uJLN.Ji', 'rosa@coleccionables', 'activo', 0, NULL, NULL, NULL, '2026-07-07 01:45:54'),
(13, 'MEM-000013', 'Alicia', 'Varela', 'alicia@correo.com', '$2y$10$NNxvjq.c84qUNmRIR81V0ONpI3NV0NUMrPLf2DxlIhXIMNEjhgcM2', '88725405', 'activo', 0, NULL, NULL, NULL, '2026-07-07 04:27:35');

-- TABLE: empleado
INSERT IGNORE INTO `empleado` (`id_empleado`, `codigo_empleado`, `nombre`, `apellido`, `correo`, `contrasena_hash`, `id_rol`, `estado`, `intentos_fallidos`, `bloqueado_hasta`, `fecha_creacion`) VALUES
(1, 'EMP-0001', 'Admin', 'Sistema', 'admin@coleccionables.hn', '$2y$10$AOeQAcPhBxE/2Pqkw5ozAe.rpnITtMSBAC/bSSDt9TopUNI8CsM9i', 1, 'activo', 0, NULL, '2026-07-06 20:21:28'),
(2, 'EMP-0002', 'Ana', 'Gómez', 'ana@coleccionables.hn', '$2y$10$AhBDfKPRs5Vl8Dx.eV5CF.BjaLfxO2Mn1LTMnwRmejDJoJ2PfxH.2', 2, 'activo', 0, NULL, '2026-07-06 21:12:39'),
(4, 'EMP-0004', 'Carlos', 'Ramírez', 'carlos@mail.com', '$2y$10$AhBDfKPRs5Vl8Dx.eV5CF.BjaLfxO2Mn1LTMnwRmejDJoJ2PfxH.2', 2, 'activo', 0, NULL, '2026-07-06 21:50:23'),
(5, 'EMP-0005', 'Carlos Antonio', 'Ramírez', 'carlos2@mail.com', '$2y$10$AhBDfKPRs5Vl8Dx.eV5CF.BjaLfxO2Mn1LTMnwRmejDJoJ2PfxH.2', 2, 'activo', 0, NULL, '2026-07-06 21:51:38'),
(6, 'EMP-0006', 'Daniela', 'Quiñonez', 'danielaempleado@coleccionables.hn', '$2y$10$oJ4lYGKoCD/liTBafiXtgu35KItDnesGALFCExz1IjIwVPvhd2J1.', 2, 'activo', 0, NULL, '2026-07-06 22:09:48'),
(7, 'EMP-0007', 'Daniela', 'Quiñonez', 'd@coleccionables.hn', '$2y$10$YTEsUYzR.dXi9UZs3Vu2ueXx5kS06S4P9ERaprEsHABidehIOAdfa', 2, 'inactivo', 2, NULL, '2026-07-06 22:10:53'),
(8, 'EMP-0008', 'Test2', 'Emp2', 'testemp@mail.com', '$2y$10$a8L7ttWDpOSbujUfwlQ9.e5woo0vdIS/9xnEglqLacRa/YbN5t8XW', 2, 'activo', 4, NULL, '2026-07-06 22:27:50'),
(10, 'EMP-0010', 'Testt', 'Empp', 'testemp3@mail.com', '$2y$10$3CznT7gmST4iOlvF1vu1l.A5nU9LCtJqNwAutWUe5aQ.7eKp8lIDG', 2, 'activo', 0, NULL, '2026-07-07 03:21:05'),
(11, 'EMP-0011', 'Michelle', 'Valle', 'michelle@correo.com', '$2y$10$lpqDfa9b4C6qjfk2KNuKduW.XBvfaVwMF/bfUBBpT5i4b5JI7Bi.C', 2, 'activo', 0, NULL, '2026-07-07 06:12:57'),
(12, 'EMP-0012', 'Mariela', 'Espino', 'mariela@correo.com', '$2y$10$dSrVoymWEBxof6.b412i7eYYMq26ARCQDTqrVP9PqErT5Avb3o4v2', 2, 'activo', 0, NULL, '2026-07-09 12:20:56');

-- TABLE: metodo_pago
INSERT IGNORE INTO `metodo_pago` (`id_metodo`, `nombre`) VALUES
(3, 'Criptomoneda'),
(1, 'Efectivo'),
(2, 'Tarjeta');

-- TABLE: rol
INSERT IGNORE INTO `rol` (`id_rol`, `nombre`) VALUES
(1, 'Administrador'),
(2, 'Empleado');

-- TABLE: venta
INSERT IGNORE INTO `venta` (`id_venta`, `folio`, `id_cliente`, `id_empleado`, `id_metodo`, `referencia_pago`, `subtotal`, `impuesto`, `total`, `estado`, `fecha_venta`) VALUES
(1, 'FAC-20260701-000001', 1, 1, 2, 'TXN-123456', 950.00, 142.50, 1092.50, 'completada', '2026-07-01 10:30:00'),
(2, 'FAC-20260703-000002', 2, 2, 1, NULL, 2000.00, 300.00, 2300.00, 'completada', '2026-07-03 14:15:00'),
(3, 'FAC-20260705-000003', 3, 1, 3, 'CRYPTO-BTC-789', 1000.00, 150.00, 1150.00, 'completada', '2026-07-05 09:00:00'),
(7, 'FAC-20260707-000007', 13, 10, 1, '', 2110.00, 316.50, 2426.50, 'completada', '2026-07-07 05:04:28'),
(8, 'FAC-20260707-000008', 13, 6, 1, '', 2800.00, 420.00, 3220.00, 'completada', '2026-07-07 06:17:10'),
(9, 'FAC-20260707-000009', 13, 6, 1, '', 650.00, 97.50, 747.50, 'completada', '2026-07-07 06:18:11'),
(10, 'FAC-20260707-000010', 13, 6, 1, '', 6.00, 0.90, 6.90, 'completada', '2026-07-07 06:19:03'),
(11, 'FAC-20260707-000011', 13, 6, 1, '', 1800.00, 270.00, 2070.00, 'completada', '2026-07-07 06:39:22'),
(12, 'FAC-20260707-000012', 13, 6, 1, '', 1450.00, 217.50, 1667.50, 'completada', '2026-07-07 23:02:11'),
(13, 'FAC-20260709-000013', 13, 1, 1, '', 2620.00, 393.00, 3013.00, 'completada', '2026-07-09 12:23:06');

-- TABLE: venta_detalle
INSERT IGNORE INTO `venta_detalle` (`id_venta_det`, `id_venta`, `id_articulo`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
(1, 1, 1, 1, 500.00, 500.00),
(2, 1, 2, 1, 450.00, 450.00),
(3, 2, 3, 1, 1200.00, 1200.00),
(4, 2, 4, 1, 800.00, 800.00),
(5, 3, 5, 1, 650.00, 650.00),
(6, 3, 6, 1, 350.00, 350.00),
(7, 1, 1, 1, 500.00, 500.00),
(8, 1, 2, 1, 450.00, 450.00),
(9, 2, 3, 1, 1200.00, 1200.00),
(10, 2, 4, 1, 800.00, 800.00),
(11, 3, 5, 1, 650.00, 650.00),
(12, 3, 6, 1, 350.00, 350.00),
(13, 7, 3, 1, 1200.00, 1200.00),
(14, 7, 20, 1, 110.00, 110.00),
(15, 7, 4, 1, 800.00, 800.00),
(16, 8, 1, 1, 600.00, 600.00),
(17, 8, 6, 1, 350.00, 350.00),
(18, 8, 3, 1, 1200.00, 1200.00),
(19, 8, 5, 1, 650.00, 650.00),
(23, 9, 5, 1, 650.00, 650.00),
(24, 10, 21, 1, 3.00, 3.00),
(25, 10, 22, 1, 3.00, 3.00),
(27, 11, 3, 1, 1200.00, 1200.00),
(28, 11, 1, 1, 600.00, 600.00),
(30, 12, 4, 1, 800.00, 800.00),
(31, 12, 5, 1, 650.00, 650.00),
(33, 13, 4, 3, 800.00, 2400.00),
(34, 13, 20, 2, 110.00, 220.00);


-- =====================================
-- DATOS DE PRUEBA INICIALES NUEVOS
-- =====================================

-- 1. Crear el Administrador Inicial
-- Usuario: admin@tienda.com
-- Contraseña: admin123
INSERT IGNORE INTO `empleado` (`nombre`, `apellido`, `correo`, `contrasena_hash`, `id_rol`, `codigo_empleado`) VALUES 
('Super', 'Admin', 'admin@tienda.com', '$2y$10$PdvmAwUwJfo5B.mABk8IpeS.9t617wpk9tRg238AzLLF2ZvfR/sHq', 1, 'EMP-9999');

-- Crear Empleado Inicial
-- Usuario: empleado@tienda.com
-- Contraseña: admin123
INSERT IGNORE INTO `empleado` (`nombre`, `apellido`, `correo`, `contrasena_hash`, `id_rol`, `codigo_empleado`) VALUES 
('Juan', 'Pérez', 'empleado@tienda.com', '$2y$10$PdvmAwUwJfo5B.mABk8IpeS.9t617wpk9tRg238AzLLF2ZvfR/sHq', 2, 'EMP-9998');

-- 4. Crear Categorías de Prueba
INSERT IGNORE INTO `categoria` (`nombre`, `descripcion`) VALUES 
('Funko Pop', 'Figuras coleccionables de vinilo con cabezas grandes'),
('Cartas Coleccionables', 'TCG de diferentes franquicias como Pokémon o Yu-Gi-Oh!'),
('Videojuegos Retro', 'Cartuchos, consolas y accesorios de generaciones clásicas'),
('Accesorios', 'Protectores, álbumes y exhibidores para coleccionables'),
('Peluches Coleccionables', 'Peluches oficiales y ediciones limitadas de franquicias populares'),
('Kits de Modelismo', 'Kits de armado, gunpla y autos a escala para coleccionistas.'),
('Vinilos y Música', 'Discos de vinilo originales y ediciones especiales de bandas sonoras');


-- 5. Crear Artículos de Prueba
INSERT IGNORE INTO `articulo` (`nombre`, `descripcion`, `precio`, `stock`, `foto_url`) VALUES 
('Funko Pop! Iron Man', 'Edición especial de Iron Man con armadura Mark 85', 450.00, 15, 'assets/img/productos/funko_ironman.jpg'),
('Caja Booster Pokémon TCG', 'Caja sellada con 36 sobres de la expansión Espada y Escudo', 3500.00, 5, 'assets/img/productos/pokemon_booster.jpg'),
('Funko Pop! Batman', 'Figura clásica de Batman de DC Comics', 400.00, 20, 'assets/img/productos/funko_batman.jpg'),
('Álbum para Cartas 9 Bolsillos', 'Álbum protector de alta calidad para TCG', 250.00, 30, 'assets/img/productos/album_cartas.jpg'),
('Cartucho Super Mario World SNES', 'Cartucho original en buen estado, funcional', 900.00, 6, 'assets/img/productos/mario_juego.jpg'),
('Cartucho Pokémon Rojo GBC', 'Edición original Game Boy Color, con caja', 1500.00, 4, 'assets/img/productos/juego_pokemon.jpg'),
('Control Sega Genesis', 'Control de 6 botones compatible con Genesis y Mega Drive', 350.00, 10, 'assets/img/productos/control.jpg'),
('Gunpla RX-78-2 Gundam', 'Kit de armar escala 1/144, nivel principiante', 600.00, 12, 'assets/img/productos/gunpla.jpg'),
('Maqueta Halcón Milenario', 'Réplica a escala del Halcón Milenario de Star Wars', 3200.00, 5, 'assets/img/productos/maqueta.jpg'),
('Kit Auto F1 Escala 1/24', 'Maqueta de auto de fórmula 1 para armar', 1800.00, 8, 'assets/img/productos/f1_coleccionable.jpg'),
('Peluche Pikachu 30cm', 'Peluche oficial de Pokémon Center, edición original', 550.00, 18, 'assets/img/productos/peluche_pokemon.jpg'),
('Peluche Baby Yoda Grogu', 'Peluche de Star Wars The Mandalorian, 25cm, incluye cuna', 950.00, 14, 'assets/img/productos/peluche_yoda.jpg'),
('Peluche Snorlax Pokémon', 'Peluche gigante de Snorlax, 50cm', 950.00, 6, 'assets/img/productos/peluche_snorlax.jpg'),
('Vinilo OST Interstellar', 'Banda sonora original de Hans Zimmer en vinilo doble', 1200.00, 7, 'assets/img/productos/vinilo_interstellar.jpg'),
('Vinilo Thriller Michael Jackson', 'Edición remasterizada en vinilo 180g', 1400.00, 5, 'assets/img/productos/vinilo_thriller.png'),
('Vinilo OST Dragon Ball Z', 'Compilación de música original de la serie', 1100.00, 9, 'assets/img/productos/vinilo_dbz.jpg');


-- 6. Crear Cliente de Prueba
-- Usuario: cliente@mail.com
-- Contraseña: cliente123
INSERT IGNORE INTO `cliente` (`nombre`, `apellido`, `correo`, `telefono`, `contrasena_hash`, `codigo_membresia`) VALUES 
('Juan', 'Pérez', 'cliente@mail.com', '9999-1111', '$2y$10$ujjwH/tYssUvFD6O1qCI6uxDQrhwReo5fFLAGzN6l6rfUj30FeAtW', 'MEM-9999');

-- Crear el carrito del cliente de prueba
INSERT IGNORE INTO `carrito` (`id_cliente`) VALUES 
((SELECT `id_cliente` FROM `cliente` WHERE `correo` = 'cliente@mail.com'));

-- 7. Crear una Venta de Prueba
-- Simularemos que el admin le vendió un Funko Pop al cliente de prueba.
INSERT IGNORE INTO `venta` (`id_cliente`, `id_empleado`, `id_metodo`, `referencia_pago`, `subtotal`, `impuesto`, `total`, `folio`) VALUES 
(
  (SELECT `id_cliente` FROM `cliente` WHERE `correo` = 'cliente@mail.com'),
  (SELECT `id_empleado` FROM `empleado` WHERE `correo` = 'admin@tienda.com'),
  1, 
  'EFECTIVO-001', 
  450.00, 
  67.50, 
  517.50,
  'FAC-0000001'
);

-- Obtener el ID de la venta insertada y añadir su detalle
SET @id_v = (SELECT `id_venta` FROM `venta` ORDER BY `id_venta` DESC LIMIT 1);
SET @id_a = (SELECT `id_articulo` FROM `articulo` WHERE `nombre` LIKE 'Funko Pop! Iron Man' LIMIT 1);

INSERT IGNORE INTO `venta_detalle` (`id_venta`, `id_articulo`, `cantidad`, `precio_unitario`, `subtotal`) VALUES 
(@id_v, @id_a, 1, 450.00, 450.00);

-- 8. Asignar Categorías a los Artículos de Prueba
INSERT IGNORE INTO `articulo_categoria` (`id_articulo`, `id_categoria`) VALUES
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Funko Pop! Iron Man' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Funko Pop' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Caja Booster Pokémon TCG' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Cartas Coleccionables' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Funko Pop! Batman' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Funko Pop' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Álbum para Cartas 9 Bolsillos' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Accesorios' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Cartucho Super Mario World SNES' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Videojuegos Retro' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Cartucho Pokémon Rojo GBC' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Videojuegos Retro' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Control Sega Genesis' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Videojuegos Retro' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Gunpla RX-78-2 Gundam' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Kits de Modelismo' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Maqueta Halcón Milenario' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Kits de Modelismo' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Kit Auto F1 Escala 1/24' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Kits de Modelismo' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Peluche Pikachu 30cm' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Peluches Coleccionables' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Peluche Baby Yoda Grogu' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Peluches Coleccionables' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Peluche Snorlax Pokémon' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Peluches Coleccionables' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Vinilo OST Interstellar' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Vinilos y Música' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Vinilo Thriller Michael Jackson' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Vinilos y Música' LIMIT 1)),
((SELECT `id_articulo` FROM `articulo` WHERE `nombre` = 'Vinilo OST Dragon Ball Z' LIMIT 1), (SELECT `id_categoria` FROM `categoria` WHERE `nombre` = 'Vinilos y Música' LIMIT 1));
