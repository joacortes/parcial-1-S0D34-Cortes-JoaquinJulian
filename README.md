# City Farmac

Proyecto universitario de la materia **Producción Web**, carrera **Análisis de Sistemas**.  
Instancia 1 (template) + Instancia 2 (base de datos y ABM del catálogo).

## Objetivo

Sitio web y panel administrativo de una cadena de farmacias y perfumerías. El sitio público muestra el catálogo y permite navegar/filtrar/ordenar; el panel permite administrar **categorías, subcategorías, marcas, productos** y **moderar comentarios**. El panel queda accesible sin autenticación en esta instancia.

## Tecnologías

- **PHP 8+** (PHP puro, sin Laravel ni frameworks).
- **HTML5**, **CSS3**, **JavaScript puro** (`assets/js/productos.js`).
- **PDO** con **consultas preparadas** (`PDO::ATTR_EMULATE_PREPARES=false`).
- **MySQL 8.4 / MariaDB 10.4** (`InnoDB`, `utf8mb4`).
- Sin Composer ni dependencias externas.

### Versiones de referencia

Desarrollado inicialmente con **PHP 8.2** + **MariaDB 10.4**. Posteriormente **verificado con PHP 8.3.30, MySQL 8.4.3, Apache 2.4.66** en **Laragon** (Windows). Compatible también con **XAMPP** (Apache + MySQL/MariaDB + phpMyAdmin).

## Requisitos

- **PHP 8.2+ / 8.3** (CLI + web).
- **Extensiones PHP:** `PDO`, `pdo_mysql`, `mbstring`, `fileinfo`. (`mysqlnd`.)
- **MySQL 8.x o MariaDB 10.4+**.
- **Apache 2.4** con **`mod_rewrite`**. (En Laragon/XAMPP `mod_rewrite` suele estar activo por defecto.)
- **Laragon** o **XAMPP**.

## Instalación

### 1. Clonar
```bash
git clone <URL-del-repositorio>
cd <carpeta-del-proyecto>
```
**Cualquier nombre de carpeta funciona.** La ruta base se calcula sola (`$base_url`), no se hardcodea.

### 2. Ubicar el proyecto
- **Laragon:** copiar/clonar en `C:\laragon\www\<carpeta>`. Iniciar **Apache + MySQL**. Acceder `http://localhost/<carpeta>/`.
- **XAMPP:** copiar en `C:\xampp\htdocs\<carpeta>`. Iniciar Apache + MySQL. Acceder `http://localhost/<carpeta>/`.
- **Virtual host Laragon:** `DOCUMENT_ROOT` = carpeta del proyecto → `$base_url=''`. `http://<nombre>.test/`.
- **Raíz del servidor:** `DOCUMENT_ROOT` = proyecto → `http://localhost/`.

### 3. Apache + `mod_rewrite`
- Activar `LoadModule rewrite_module modules/mod_rewrite.so`. `AllowOverride All`.
- El `.htaccess` de la raíz reescribe rutas inexistentes a `404.php` (sin nombre de carpeta fijo).
- `assets/img/.htaccess` **deshabilita la ejecución de scripts** en el directorio de imágenes.

### 4. Base de datos
1. Crear/levantar MySQL/MariaDB.
2. **Crear la base + tablas** ejecutando **`sql/esquema.sql`**.
   - phpMyAdmin: `http://localhost/phpmyadmin` → **Import** → `sql/esquema.sql` (SQL, `utf8mb4`).
   - CLI: `mysql -u root city_farmac < sql/esquema.sql`. (La base `city_farmac` se crea con `CREATE DATABASE IF NOT EXISTS`.)
3. **Cargar datos de prueba** ejecutando **`sql/seed.sql`** **una sola vez sobre tablas vacías**.
   - phpMyAdmin **Import** → `sql/seed.sql`.
   - CLI: `mysql -u root city_farmac < sql/seed.sql`.
   - No incluye `DROP`/`DELETE`/`TRUNCATE`.
4. **Seeds mínimos:** 3+ categorías principales + 2 subcategorías cada una, 5+ marcas, 20+ productos (destacados/no, activos/no), 30 comentarios (aprobados + pendientes); incluye inactivos para reglas de visibilidad. Imágenes seed versionadas en `assets/img`.

### 5. Conexión `config/database.php`
Editar **`config/database.php`** (`database()`). Valores locales por defecto:
```php
$host='localhost'; $port=3306; $dbname='city_farmac'; $user='root'; $password=''; $charset='utf8mb4';
new PDO("mysql:host=...;port=...;dbname=city_farmac;charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES=>false,
]);
```
**`PDOException` + `RuntimeException`.** Sin secretos en vistas. No se modifica `config/config.php`.

### 6. Ruta base
`config/config.php` calcula **`$base_url`** dinámicamente (`__DIR__`,`realpath`,`DOCUMENT_ROOT`, separadores `\`/`/`, barra final, case, pertenencia; sin nombre fijo). Enlaces CSS/JS/imágenes con `$base_url`.

## Acceso

- **Sitio público:** `http://localhost/<carpeta>/index.php`
- **Panel:** `http://localhost/<carpeta>/admin/index.php`
- **Login (maquetado, sin autenticación real):** `admin/login.php`. **No hay control de acceso.**

## Estructura de carpetas

```
.
├── .htaccess                 # mod_rewrite -> 404.php; sin nombre de carpeta
├── README.md
├── AGENTS.md
├── .gitignore
├── index.php                 # home dinámico (MariaDB)
├── productos.php             # catálogo dinámico (filtros + 4 órdenes + visibilidad)
├── producto.php              # detalle dinámico + comentarios aprobados + 404/500
├── contacto.php              # formulario (no envía; fuera de alcance)
├── 404.php                   # página no encontrada (HTTP 404)
├── alert.php                 # componente éxito/error reutilizable
├── config/
│   ├── config.php            # $base_url dinámico
│   └── database.php          # conexión PDO única (database())
├── sql/
│   ├── esquema.sql           # estructura (MySQL 8.4 / MariaDB 10.4)
│   └── seed.sql              # datos de prueba
├── docs/
│   ├── parcial-1.pdf  parcial-2.pdf
│   ├── DER.md                # DER (Mermaid) + diccionario de datos
│   └── DER.svg               # DER en imagen
├── modelos/                  # acceso a datos, una clase por entidad (PDO preparado; sin SQL en vistas)
│   ├── Categoria.php  Marca.php  Producto.php  Comentario.php
├── inc/
│   ├── header.php  footer.php # header con menú dinámico (<details>/<summary>); footer
│   ├── producto-card.php      # tarjeta reutilizable
│   └── imagenes.php           # subida/validación imagen reutilizable
├── admin/                     # panel (sin auth; layout admin/inc/*)
│   ├── inc/ header.php sidebar.php footer.php head.php
│   ├── index.php login.php registro.php usuarios.php perfiles.php    # maquetado (instancia 3 autenticación/permisos)
│   ├── categorias.php marcas.php productos.php comentarios.php       # ABM + moderación
├── assets/
│   ├── css/styles.css        # diseño + responsive
│   ├── js/productos.js       # vista previa imagen (JS puro; solo admin/productos.php)
│   └── img/                  # imágenes; .htaccess no-exec; + seed + subidas
```

## Funcionalidades públicas

- Layout público header/footer reutilizable.
- **Menú dinámico** categorías/subcategorías activas `<details>/<summary>`.
- **Home:** hasta **6** productos visibles al azar entre **10 mejor ranqueados o destacados**.
- **Catálogo:** tarjetas reutilizables; **filtros** categoría principal (incl. subs) + subcategoría + marca; **4 órdenes** (Destacados, Ranqueados mayor a menor, A-Z, Z-A); **destacados primero**; filtros/orden conservados; vacío; error 500.
- **Detalle:** datos + `modelo` + marca + categoría/subcategoría + precio + **ranking promedio** (solo aprobados; 0 sin) + **# aprobados** + **comentarios aprobados** (fecha desc); **no IP/email público**; **404** si inexistente/no visible; **500** si error BD; no public submission.
- Contacto; 404; responsive.

## Funcionalidades administrativas

- Layout admin + menú lateral + `alert.php`.
- **Categorías/subcategorías:** listado principales + subs misma vista; alta padre opcional; modificar; activar/inactivar; validaciones.
- **Marcas:** listado; alta; modificar; activar/inactivar; nombre único.
- **Productos:** listado (incl inactivos; JOIN); filtros cat+sub; alta/modificar; **imagen** + **vista previa dinámica**; activar/inactivar; acceso a comentarios; validaciones servidor.
- **Comentarios:** moderación listado; filtro producto + estado; aprobar/desaprobar; **no editar/borrar**.
- `usuarios`, `perfiles`, `login`, `registro`: **solo maquetado instancia-1.**

## Validaciones y seguridad

- **Consultas preparadas**; **no SQL en vistas**; **no concatenar valores**; `PDO::ATTR_EMULATE_PREPARES=false`.
- **`FILTER_VALIDATE_INT`**; ids estrictos; arrays rechazados; **estados 0/1**; `FILTER_VALIDATE_FLOAT`; **precio `DECIMAL(10,2)`>0**; **sin notación científica**; **máx 2 decimales**.
- **No-repetido**; `UNIQUE`; `CHECK`; `RESTRICT`.
- **`htmlspecialchars(ENT_QUOTES,'UTF-8')`.**
- **CSRF** `bin2hex(random_bytes(32))`+`hash_equals`. **POST escritura.** **PRG+flash.**
- **`PDOException`/`RuntimeException`.** **sin info técnica/credenciales.** **`http_response_code(404/500)`.**
- **Imagen:** `multipart/form-data`; `$_FILES`; `UPLOAD_ERR_*`; `is_uploaded_file`; **`finfo` MIME real**; `getimagesize`; **JPEG/PNG/WebP**; **2 MB**; `move_uploaded_file`; **nombre `bin2hex(random_bytes(16))` seguro**; solo nombre en BD; **`@unlink` solo archivo nuevo**; **no borrar originales/viejas**; `assets/img/.htaccess`.
- **No `DELETE`; bajas lógicas `activo`/`aprobado`.**

### Imágenes
**Formatos:** `image/jpeg`, `image/png`, `image/webp`. **Límite 2 MB.** **Seed** versionada + subidas en `assets/img`.

### Alcance fuera de la segunda entrega
**No se implementa:** autenticación real / login funcional, **registro de usuarios, gestión efectiva de usuarios y permisos**, **envío de correos / envío del formulario de contacto**, **publicación pública de comentarios / envío público**, ranking por columna. (`admin/usuarios`,`perfiles`,`login`,`registro` = maquetado; `contacto`/comentario público no persisten.)

## DER
**`docs/DER.md`** (Mermaid + diccionario de datos) + **`docs/DER.svg`**. 4 tablas; `categorias` autorrelación; FK; bajas lógicas; `ranking` no columna. Compatible **MySQL 8.4 / MariaDB 10.4**.

## Git
Conventional Commits en español. Rama `developer`. `docs/`, `AGENTS.md`. (Imágenes subidas/untracked no se eliminan sin autorización; ver `.gitignore`.)

## Datos estáticos
**`data/data.php` eliminado** (instancia-1). El sitio lee de **MariaDB**.
