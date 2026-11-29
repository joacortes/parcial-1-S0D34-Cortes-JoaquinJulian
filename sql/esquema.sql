/* =====================================================================
   City Farmac - Esquema de la base de datos (Instancia 2)
   Motor: MySQL 8.4 / MariaDB 10.4  |  InnoDB  |  utf8mb4 / utf8mb4_unicode_ci
   Base: city_farmac

   - Crea la base si no existe; NO usa DROP DATABASE ni instrucciones destructivas.
   - Crea las 4 tablas en orden de dependencias.
   - Claves foraneas ON UPDATE RESTRICT ON DELETE RESTRICT (las bajas son logicas).
   - Bajas logicas: activo / aprobado. No se borran registros fisicamente.
   - NO se crean tablas de usuarios/perfiles/permisos (Instancia 3).

   Para ejecutar (despues de revisar): phpMyAdmin -> Importar este archivo,
   o  mysql -u root city_farmac < sql/esquema.sql   (crea la base si no existe).
   Este script NO se ejecuta ahora; se importa manualmente.
   ===================================================================== */

/* Crear la base de datos si no existe (utf8mb4) */
CREATE DATABASE IF NOT EXISTS city_farmac
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

/* Seleccionar la base de datos */
USE city_farmac;

/* Codificacion para esta sesion */
SET NAMES utf8mb4;

/* ---------------------------------------------------------------------
   1) CATEGORIAS
   Categorias principales y subcategorias en una sola tabla.
   Autorrelacion: categoria_padre_id -> categorias.id
     NULL      = categoria principal (no tiene padre)
     id_padre  = subcategoria de esa categoria
   Cardinalidad: cada categoria tiene 0 o 1 padre y 0 o muchas subcategorias.
   Baja logica: activo.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS categorias (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,   /* clave primaria */
    nombre              VARCHAR(100) NOT NULL,                  /* obligatorio */
    categoria_padre_id  INT UNSIGNED NULL DEFAULT NULL,         /* NULL = principal; autorrelacion */
    activo              TINYINT(1)   NOT NULL DEFAULT 1,        /* baja logica: 1 activo, 0 inactivo */

    PRIMARY KEY (id),

    /* No repetir nombre dentro del mismo padre.
       NOTA: MariaDB/MySQL tratan cada NULL como distinto, asi que este UNIQUE
       NO impide dos categorias principales (categoria_padre_id IS NULL) con el mismo nombre.
       Esa unicidad incluyendo padre NULL se valida en la aplicacion PHP con
       consultas preparadas (comparacion null-safe, p. ej. <=>) al implementar el ABM. */
    UNIQUE KEY uq_categoria_nombre_padre (nombre, categoria_padre_id),

    /* Limites */
    CONSTRAINT chk_categoria_activo CHECK (activo IN (0, 1)),

    /* Autorrelacion; no se permite borrar fisicamente (RESTRICT). Una categoria no puede ser su propio padre en la app. */
    CONSTRAINT fk_categoria_padre
        FOREIGN KEY (categoria_padre_id) REFERENCES categorias (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   2) MARCAS
   Marca de los productos. Nombre obligatorio y UNICO. Baja logica: activo.
   Cardinalidad: una marca tiene 0 o muchos productos.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS marcas (
    id      INT UNSIGNED NOT NULL AUTO_INCREMENT,   /* clave primaria */
    nombre  VARCHAR(100) NOT NULL,                  /* obligatorio; unico */
    activo  TINYINT(1)   NOT NULL DEFAULT 1,        /* baja logica */

    PRIMARY KEY (id),

    UNIQUE KEY uq_marca_nombre (nombre),

    CONSTRAINT chk_marca_activo CHECK (activo IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   3) PRODUCTOS
   catalogo. categoria_id -> categorias.id (categoria principal o subcategoria).
   marca_id -> marcas.id.
   precio DECIMAL(10,2) > 0 (no FLOAT). modelo opcional (NULL). imagen obligatoria.
   destacado / activo TINYINT(1). Baja logica: activo.
   NO se almacena ranking promedio: se calcula con comentarios aprobados.
   Cardinalidad: 1 categoria -> 0..n productos; 1 marca -> 0..n productos.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS productos (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,  /* clave primaria */
    nombre       VARCHAR(150) NOT NULL,                 /* obligatorio */
    descripcion  TEXT         NOT NULL,                 /* obligatorio */
    modelo       VARCHAR(100) NULL DEFAULT NULL,        /* opcional (parcial-1) */
    precio       DECIMAL(10,2) NOT NULL,                /* dinero; no FLOAT; > 0 */
    imagen       VARCHAR(255) NOT NULL,                 /* nombre/ruta del archivo */
    destacado    TINYINT(1)   NOT NULL DEFAULT 0,       /* destacado: 1 / 0 */
    activo       TINYINT(1)   NOT NULL DEFAULT 1,       /* baja logica */
    categoria_id INT UNSIGNED NOT NULL,                 /* FK -> categorias.id */
    marca_id     INT UNSIGNED NOT NULL,                 /* FK -> marcas.id */

    PRIMARY KEY (id),

    /* limites */
    CONSTRAINT chk_producto_precio    CHECK (precio > 0),
    CONSTRAINT chk_producto_destacado CHECK (destacado IN (0, 1)),
    CONSTRAINT chk_producto_activo    CHECK (activo IN (0, 1)),

    /* claves foraneas; no se permite borrar fisicamente (RESTRICT) */
    CONSTRAINT fk_producto_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_producto_marca
        FOREIGN KEY (marca_id) REFERENCES marcas (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ---------------------------------------------------------------------
   4) COMENTARIOS
   Comentario sobre un producto. ranking 1..5. aprobado = moderacion.
   Solo los comentarios aprobados=1 se muestran y cuentan para el ranking promedio.
   ip VARCHAR(45) (IPv4/IPv6). fecha_creacion DEFAULT CURRENT_TIMESTAMP.
   Baja logica: aprobado. Cardinalidad: 1 producto -> 0..n comentarios.
   --------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS comentarios (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,   /* clave primaria */
    producto_id     INT UNSIGNED NOT NULL,                  /* FK -> productos.id */
    email           VARCHAR(150) NOT NULL,                  /* obligatorio */
    comentario      TEXT         NOT NULL,                  /* obligatorio */
    ranking         TINYINT      NOT NULL,                  /* valoracion 1 a 5 */
    ip              VARCHAR(45)  NOT NULL,                  /* IPv4/IPv6 */
    aprobado        TINYINT(1)   NOT NULL DEFAULT 0,        /* moderacion: 1 aprobado, 0 pendiente */
    fecha_creacion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    /* limites */
    CONSTRAINT chk_comentario_ranking  CHECK (ranking BETWEEN 1 AND 5),
    CONSTRAINT chk_comentario_aprobado CHECK (aprobado IN (0, 1)),

    /* clave foranea; no se permite borrar fisicamente (RESTRICT) */
    CONSTRAINT fk_comentario_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* Fin del esquema. */
