/* =====================================================================
   City Farmac - Datos de prueba (seed) - Instancia 2
   MariaDB 10.4  |  base city_farmac

   REQUISITOS CUMPLIDOS:
   - >=3 categorias principales + >=2 subcategorias por cada principal
     (incluye la principal inactiva Cosmetica natural).
   - >=5 marcas.  >=20 productos (22).  >=30 comentarios (30).
   - Productos destacados y no destacados; activos e inactivos.
   - Comentarios aprobados y pendientes; ranking 1..5.
   - Categorias, subcategorias y marcas INACTIVAS (para reglas de visibilidad),
     con productos que las referencian para probar que quedan ocultos.
   - Suficientes productos VISIBLES para Home y catalogo.
   - Productos sin comentarios aprobados (ranking promedio sin datos).
   - Imagenes referenciadas: SOLO archivos existentes en assets/img/
     (protector.jpg, micelar.jpg, crema.jpg, shampoo.jpg, desodorante.jpg, crema-facial.jpg).
   - Productos/marcas base reutilizados del primer parcial; acentos/ortografia corregidos.
   - INSERT INTO con nombres de columnas explicitos.  No DELETE / TRUNCATE / DROP.
   - Orden segun dependencias: categorias -> marcas -> productos -> comentarios.
   - FK respetadas (ids explicitos coherentes).
   - START TRANSACTION ... COMMIT.

   IMPORTANTE: disenado para ejecutarse UNA SOLA VEZ sobre tablas VACIAS
   (ya creadas con sql/esquema.sql). No se incluye DELETE/TRUNCATE; si se
   reimporta sobre datos ya cargados fallara por claves primarias/unicas.
   Este script NO se ejecuta ahora; se importa manualmente desde phpMyAdmin.
   ===================================================================== */

USE city_farmac;

SET NAMES utf8mb4;

START TRANSACTION;

/* ---------------------------------------------------------------------
   CATEGORIAS (autorrelacion). Primero padres (id 1-5), luego hijas.
   activo=1 activa / 0 inactiva. Incluye principal inactiva y subcategoria inactiva.
   Cada principal tiene >=2 subcategorias.
   --------------------------------------------------------------------- */
INSERT INTO categorias (id, nombre, categoria_padre_id, activo) VALUES
    (1,  'Dermocosmética',    NULL, 1),   /* principal activa */
    (2,  'Protección solar',  NULL, 1),   /* principal activa */
    (3,  'Cuidado personal',  NULL, 1),   /* principal activa */
    (4,  'Higiene',           NULL, 1),   /* principal activa */
    (5,  'Cosmética natural', NULL, 0),   /* principal INACTIVA */

    (6,  'Cuidado facial',       1, 1),   /* subcategoria de Dermocosmética */
    (7,  'Sérums faciales',      1, 1),   /* subcategoria de Dermocosmética */
    (8,  'Protectores solares',  2, 1),   /* subcategoria de Protección solar */
    (9,  'Protectores labiales', 2, 1),   /* subcategoria de Protección solar */
    (10, 'Cuidado corporal',     3, 1),   /* subcategoria de Cuidado personal */
    (11, 'Cabello',              3, 1),   /* subcategoria de Cuidado personal */
    (12, 'Desodorantes',         4, 1),   /* subcategoria de Higiene */
    (13, 'Cuidado bucal',        4, 1),   /* subcategoria de Higiene */
    (14, 'Cuidado capilar',      3, 0),   /* subcategoria INACTIVA (padre activo) */
    (15, 'Maquillaje natural',   5, 1),   /* subcategoria de principal inactiva */
    (16, 'Cuidado natural',      5, 1);   /* segunda subcategoria de principal inactiva */

/* ---------------------------------------------------------------------
   MARCAS. Nombre unico. activo=1/0. Incluye marca inactiva.
   --------------------------------------------------------------------- */
INSERT INTO marcas (id, nombre, activo) VALUES
    (1, 'Dermaglos', 1),
    (2, 'Garnier',   1),
    (3, 'Nivea',     1),
    (4, 'Pantene',   1),
    (5, 'Rexona',    1),
    (6, 'L’Oreal',   1),
    (7, 'Bioderma',  0);   /* marca INACTIVA */

/* ---------------------------------------------------------------------
   PRODUCTOS. 22 registros. categoria_id -> categorias.id (principal o sub).
   marca_id -> marcas.id. precio DECIMAL(10,2) > 0. imagen = archivo existente.
   destacado 1/0. activo 1/0 (baja logica). modelo opcional (NULL permitido).
   Sin columna de ranking (se calcula con comentarios aprobados).
   --------------------------------------------------------------------- */
INSERT INTO productos (id, nombre, descripcion, modelo, precio, imagen, destacado, activo, categoria_id, marca_id) VALUES
    /* --- base reutilizada del primer parcial (acentos corregidos; misma imagen) --- */
    (1,  'Protector Solar FPS 50',  'Protector solar facial y corporal.',            'FPS50-250', 18990.00, 'protector.jpg',     1, 1, 8,  1),
    (2,  'Agua Micelar',            'Agua micelar para limpieza facial.',            'MIC400',     9500.00, 'micelar.jpg',       1, 1, 6,  2),
    (3,  'Crema Corporal',          'Crema hidratante corporal.',                    'NIV400',     8200.00, 'crema.jpg',         1, 1, 10, 3),
    (4,  'Shampoo Reparador',       'Shampoo para cabello seco.',                    'PAN350',     7200.00, 'shampoo.jpg',       1, 1, 11, 4),
    (5,  'Desodorante',             'Desodorante aerosol.',                          'REX150',     4800.00, 'desodorante.jpg',   1, 1, 12, 5),
    (6,  'Crema Facial',            'Crema facial hidratante.',                      'LOF50',     11200.00, 'crema-facial.jpg',  1, 1, 6,  6),

    /* --- extras reales de City Farmac (reusan imagenes existentes) --- */
    (7,  'Protector Solar Facial FPS 30',   'Protector solar facial FPS 30.',        'FPS30',     14500.00, 'protector.jpg',     0, 1, 8,  1),
    (8,  'Protector Solar Corporal',        'Protector solar corporal FPS 50.',      'FPS50CORP', 21000.00, 'protector.jpg',     0, 1, 8,  1),
    (9,  'Protector Labial FPS 15',         'Protector solar labial.',               'LIP15',      3200.00, 'protector.jpg',     1, 1, 9,  6),
    (10, 'Sérum Hidratante Facial',         'Sérum facial hidratante.',              'SERUM-H',   12800.00, 'crema-facial.jpg',  1, 1, 7,  2),
    (11, 'Sérum Antiedad',                  'Sérum antienvejecimiento.',             'SERUM-A',   16500.00, 'crema-facial.jpg',  0, 1, 7,  6),
    (12, 'Crema Corporal Hidratante',       'Crema corporal de alta hidratación.',   'NIV450',     7800.00, 'crema.jpg',         1, 1, 10, 3),
    (13, 'Crema Corporal de Noche',         'Crema corporal de noche.',              'NIV500',     8500.00, 'crema.jpg',         0, 1, 10, 3),
    (14, 'Shampoo Cabello Seco',            'Shampoo reparador para cabello seco.',  'PAN400',     6900.00, 'shampoo.jpg',       1, 1, 11, 4),
    (15, 'Acondicionador',                  'Acondicionador reparador.',             'PAN360',     6500.00, 'shampoo.jpg',       0, 1, 11, 4),
    (16, 'Desodorante Invisible',           'Desodorante invisible.',                'REX160',     4600.00, 'desodorante.jpg',   1, 1, 12, 5),
    (17, 'Desodorante Spray',               'Desodorante en aerosol.',               'REX200',     4900.00, 'desodorante.jpg',   0, 1, 12, 5),
    (18, 'Enjuague Bucal',                  'Enjuague bucal refrescante.',           NULL,         4300.00, 'micelar.jpg',       1, 1, 13, 4),

    /* --- casos para reglas de visibilidad --- */
    (19, 'Producto Inactivo',                'Producto dado de baja (no visible).',     'INACTIVO',   1000.00, 'crema.jpg',         1, 0, 6,  3),  /* producto INACTIVO */
    (20, 'Producto en Subcategoría Inactiva','Producto en subcategoría inactiva.',      'SUBINACT',   1000.00, 'crema.jpg',         1, 1, 14, 3),  /* subcategoria inactiva -> no visible */
    (21, 'Producto en Categoría Inactiva',   'Producto en categoría padre inactiva.',   'CATINACT',   1000.00, 'crema.jpg',         1, 1, 15, 3),  /* padre inactivo -> no visible */
    (22, 'Producto con Marca Inactiva',      'Producto cuya marca está inactiva.',      'MARCAINACT', 1000.00, 'crema.jpg',         1, 1, 6,  7);  /* marca inactiva -> no visible */

/* ---------------------------------------------------------------------
   COMENTARIOS. 30 registros. ranking 1..5. aprobado 1/0. ip.
   Referencia producto_id valido. Mix aprobados/pendientes.
   --------------------------------------------------------------------- */
INSERT INTO comentarios (id, producto_id, email, comentario, ranking, ip, aprobado, fecha_creacion) VALUES
    /* producto 1 - Protector Solar FPS 50 */
    (1,  1,  'cliente1@email.com', 'Muy buen producto.',                 5, '192.168.1.10', 1, '2026-10-01 09:00:00'),
    (2,  1,  'cliente2@email.com', 'Cumple con lo esperado.',            4, '192.168.1.11', 1, '2026-10-02 10:30:00'),
    (3,  1,  'cliente3@email.com', 'No deja marca blanca.',              5, '192.168.1.12', 1, '2026-10-03 11:45:00'),
    (4,  1,  'cliente4@email.com', 'Esperaba más protección.',           3, '192.168.1.13', 0, '2026-10-04 12:15:00'),  /* pendiente */
    /* producto 2 - Agua Micelar */
    (5,  2,  'cliente5@email.com', 'Limpieza suave.',                    4, '192.168.1.14', 1, '2026-10-05 08:20:00'),
    (6,  2,  'cliente6@email.com', 'Muy buena relación precio-calidad.', 5, '192.168.1.15', 1, '2026-10-06 09:10:00'),
    (7,  2,  'cliente7@email.com', 'No me convenció el aroma.',          3, '192.168.1.16', 0, '2026-10-07 10:05:00'),  /* pendiente */
    /* producto 3 - Crema Corporal */
    (8,  3,  'cliente8@email.com', 'Hidrata mucho.',                     5, '192.168.1.17', 1, '2026-10-08 11:00:00'),
    (9,  3,  'cliente9@email.com', 'Piel suave.',                        4, '192.168.1.18', 1, '2026-10-09 12:00:00'),
    (10, 3,  'cliente10@email.com','Un poco grasosa.',                   2, '192.168.1.19', 0, '2026-10-10 13:00:00'),  /* pendiente */
    /* producto 4 - Shampoo Reparador */
    (11, 4,  'cliente11@email.com','Cabello menos seco.',                4, '192.168.1.20', 1, '2026-10-11 14:00:00'),
    (12, 4,  'cliente12@email.com','Poca espuma.',                       1, '192.168.1.21', 1, '2026-10-12 15:00:00'),
    /* producto 5 - Desodorante */
    (13, 5,  'cliente13@email.com','Buena protección.',                  4, '192.168.1.22', 1, '2026-10-13 16:00:00'),
    (14, 5,  'cliente14@email.com','Dura todo el día.',                  5, '192.168.1.23', 1, '2026-10-14 17:00:00'),
    (15, 5,  'cliente15@email.com','Irritó un poco la piel.',            2, '192.168.1.24', 0, '2026-10-15 18:00:00'),  /* pendiente */
    /* producto 6 - Crema Facial */
    (16, 6,  'cliente16@email.com','Excelente hidratación.',             5, '192.168.1.25', 1, '2026-10-16 09:30:00'),
    (17, 6,  'cliente17@email.com','Buena textura.',                     4, '192.168.1.26', 1, '2026-10-17 10:30:00'),
    (18, 6,  'cliente18@email.com','No vi diferencia.',                  3, '192.168.1.27', 0, '2026-10-18 11:30:00'),  /* pendiente */
    /* producto 7 - Protector Solar Facial FPS 30 */
    (19, 7,  'cliente19@email.com','FPS suficiente.',                    4, '192.168.1.28', 1, '2026-10-19 12:30:00'),
    (20, 7,  'cliente20@email.com','Se siente liviano.',                 5, '192.168.1.29', 1, '2026-10-20 13:30:00'),
    /* producto 8 - Protector Solar Corporal */
    (21, 8,  'cliente21@email.com','Gran cubrimiento.',                  5, '192.168.1.30', 1, '2026-10-21 14:30:00'),
    (22, 8,  'cliente22@email.com','Me deja pegajoso.',                  2, '192.168.1.31', 0, '2026-10-22 15:30:00'),  /* pendiente */
    /* producto 9 - Protector Labial FPS 15 */
    (23, 9,  'cliente23@email.com','Perfecto para el sol.',              4, '192.168.1.32', 1, '2026-10-23 16:30:00'),
    (24, 9,  'cliente24@email.com','Huele bien.',                        4, '192.168.1.33', 1, '2026-10-24 17:30:00'),
    /* producto 10 - Sérum Hidratante Facial */
    (25, 10, 'cliente25@email.com','Piel más luminosa.',                 5, '192.168.1.34', 1, '2026-10-25 18:30:00'),
    (26, 10, 'cliente26@email.com','Buen resultado.',                    4, '192.168.1.35', 1, '2026-10-26 09:45:00'),
    /* producto 12 - Crema Corporal Hidratante */
    (27, 12, 'cliente27@email.com','No resbala.',                        4, '192.168.1.36', 1, '2026-10-27 10:45:00'),
    (28, 12, 'cliente28@email.com','Cumple.',                            3, '192.168.1.37', 0, '2026-10-28 11:45:00'),  /* pendiente */
    /* producto 14 - Shampoo Cabello Seco */
    (29, 14, 'cliente29@email.com','Muy reparador.',                     5, '192.168.1.38', 1, '2026-10-29 12:45:00'),
    /* producto 16 - Desodorante Invisible */
    (30, 16, 'cliente30@email.com','Excelente.',                         5, '192.168.1.39', 1, '2026-10-30 13:45:00');
    /* productos sin comentarios aprobados (ranking promedio sin datos / 0):
       11,13,15,17,18,19,20,21,22  +  los que solo tengan comentarios pendientes. */

COMMIT;

/* Fin del seed. */
