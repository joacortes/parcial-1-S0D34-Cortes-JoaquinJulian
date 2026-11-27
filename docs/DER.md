# DER — City Farmac (base de datos `city_farmac`)

> Diagrama Entidad-Relación de la **Instancia 2**. Motor **MariaDB 10.4** (XAMPP), `InnoDB`, `utf8mb4`.
> Esta tarea **solo diseña** el modelo; **no** se crea la base ni se ejecuta SQL todavía.
> Consigna: `docs/parcial-2.pdf`. Versión en imagen: [`docs/DER.svg`](DER.svg).

## Diagrama (Mermaid)

```mermaid
erDiagram
    CATEGORIAS o|--o{ CATEGORIAS : "cero o un padre / cero o muchas subcategorias"
    CATEGORIAS ||--o{ PRODUCTOS : "clasifica"
    MARCAS ||--o{ PRODUCTOS : "fabrica"
    PRODUCTOS ||--o{ COMENTARIOS : "recibe"

    CATEGORIAS {
        int id PK
        varchar nombre
        int categoria_padre_id FK "NULL = categoria principal"
        tinyint activo "1=activo, 0=inactivo"
    }
    MARCAS {
        int id PK
        varchar nombre
        tinyint activo "1=activo, 0=inactivo"
    }
    PRODUCTOS {
        int id PK
        varchar nombre
        text descripcion
        varchar modelo
        decimal precio "DECIMAL(10,2)"
        varchar imagen
        tinyint destacado "1=destacado, 0=no"
        tinyint activo "1=activo, 0=inactivo"
        int categoria_id FK
        int marca_id FK
    }
    COMENTARIOS {
        int id PK
        int producto_id FK
        varchar email
        text comentario
        tinyint ranking "CHECK 1..5"
        varchar ip
        tinyint aprobado "1=aprobado, 0=pendiente"
        datetime fecha_creacion "DEFAULT CURRENT_TIMESTAMP"
    }
```

## Entidades

### `categorias`
Categorías principales y subcategorías **en una sola tabla** (árbol de un nivel), mediante autorrelación.
- **`categoria_padre_id IS NULL`** → categoría principal; **`categoria_padre_id = id_de_padre`** → subcategoría.
- `activo` (baja lógica). Un producto de una subcategoría **solo es visible** si la subcategoría **y su padre** están activos. Una categoría inactiva no aparece en el menú público. El admin sí ve inactivas.
- No se modelan más niveles (no se piden); simple.

### `marcas`
Marca de los productos. `activo` (baja lógica). Un producto **no es visible** si su marca está inactiva. `nombre` único.

### `productos`
Catálogo. `categoria_id` referencia **cualquier** categoría (principal o subcategoría). `marca_id` referencia `marcas`. `precio` **`DECIMAL(10,2)`** (no `FLOAT`). `destacado`. `activo` (baja lógica). `imagen` = nombre/ruta del archivo. **`modelo`.**
**No se almacena ranking promedio**: se calcula `AVG(comentarios.ranking)` **solo con `comentarios.aprobado = 1`** (producto sin comentarios aprobados → ranking 0 / sin dato).

### `comentarios`
Comentario sobre un producto. `ranking` **1 a 5** (`CHECK`). `aprobado` (moderación; baja lógica de visibilidad; solo los aprobados se muestran y cuentan para el ranking promedio). `ip`. `fecha_creacion`. `email`.
**No se borran físicamente**; se aprueba/desaprueba.

## Relaciones y cardinalidades

| Relación | Cardinalidad | FK | Significado |
|---|---|---|---|
| `CATEGORIAS` → `CATEGORIAS` (autorrelación `categoria_padre_id`) | **0..1 padre : 0..n subcategorías** | `categoria_padre_id → categorias.id`, **NULL permitido** | Una categoría tiene **cero o un padre** y **cero o muchas subcategorías**; una principal no tiene padre; una subcategoría pertenece a 1 padre. |
| `CATEGORIAS` → `PRODUCTOS` (`productos.categoria_id`) | **1 : 0..n** | `categoria_id → categorias.id`, **NOT NULL** | Una categoría clasifica 0..n productos; un producto tiene exactamente 1 categoría. |
| `MARCAS` → `PRODUCTOS` (`productos.marca_id`) | **1 : 0..n** | `marca_id → marcas.id`, **NOT NULL** | Una marca fabrica 0..n productos; un producto tiene exactamente 1 marca. |
| `PRODUCTOS` → `COMENTARIOS` (`comentarios.producto_id`) | **1 : 0..n** | `producto_id → productos.id`, **NOT NULL** | Un producto tiene 0..n comentarios; un comentario es de 1 producto. |

No hay entidades extra. **No** hay `usuarios`, `perfiles`, `permisos`, `roles`, `usuario_perfiles` (Instancia 3). **No** hay tabla `ranking`. 

## Restricciones

- **PK:** `id` en las 4 tablas (`INT UNSIGNED AUTO_INCREMENT`). 
- **FK:** `categoria_padre_id→categorias(id)`, `categoria_id→categorias(id)`, `marca_id→marcas(id)`, `producto_id→productos(id)`. `ON UPDATE RESTRICT ON DELETE RESTRICT` (las bajas son **lógicas**; no se borra físicamente). 
- **`NOT NULL`:** ver diccionario. **`NULL` solo** en `categorias.categoria_padre_id`. 
- **`CHECK`** (MariaDB 10.4 los aplica; MySQL 5.7 los ignoraría → validar en servidor igual): `comentarios.ranking BETWEEN 1 AND 5`, `productos.precio > 0`, `activo IN (0,1)`, `destacado IN (0,1)`, `aprobado IN (0,1)`. 
- **`UNIQUE`:** `marcas.nombre`; `categorias(nombre, categoria_padre_id)` (no-repetido dentro del mismo padre; **no** deduplica `categoria_padre_id IS NULL`, ver nota). 
- **No repetido dentro del mismo padre (incl. padre NULL):** ver nota abajo. 
- `activo`/`aprobado`/`destacado` `TINYINT(1)`; **bajas lógicas** (nunca `DELETE` físico). 

## Nota importante: unicidad de categoría dentro del mismo padre

`UNIQUE(nombre, categoria_padre_id)` **no alcanza**: en SQL `NULL` no es igual a `NULL`, así que dos **categorías principales** (`categoria_padre_id IS NULL`) con el mismo `nombre` **no** se bloquean. Para cumplir *“nombre no repetido dentro del mismo padre, **incluyendo** las categorías principales con padre NULL”* hay dos capas:

1. **Validación en servidor (PHP) — recomendada y suficiente para el ABM:** antes de insertar/editar, comprobar con un `SELECT` si ya existe `nombre` (comparación **null-safe**, p. ej. `categoria_padre_id <=> ?` en MariaDB) en el mismo padre, excluyendo el propio `id` al editar; mensaje de error vía `alert.php`. La consigna **exige** esta validación en la app de todos modos.
2. **`UNIQUE(nombre, categoria_padre_id)`** en la tabla: refuerza el no-repetido **donde el padre no es NULL**; **no deduplica `categoria_padre_id IS NULL`** (límite SQL de `NULL`). **No se incorporan columnas generadas ni entidades extra.** La garantía completa (**incluyendo padre NULL**) es la **validación en PHP con consultas preparadas** al implementar el ABM. 

Para `marcas`, `UNIQUE(nombre)` + validación en app. 

## Diccionario de datos

### `categorias`
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `nombre` | `VARCHAR(100)` | NO | — | — | NOT NULL; **no repetido dentro del mismo padre** (app + UNIQUE); `utf8mb4` | Nombre de la categoría/subcategoría. |
| `categoria_padre_id` | `INT UNSIGNED` | **SÍ** | `NULL` | **FK** → `categorias.id` | `ON DELETE RESTRICT`; **`NULL` = categoría principal**; no auto-padre/ciclos (app) | Autorrelación; `NULL` para principales. |
| `activo` | `TINYINT(1)` | NO | `1` | — | `CHECK(activo IN (0,1))`; **baja lógica** | `1`=activa, `0`=inactiva. |

### `marcas`
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `nombre` | `VARCHAR(100)` | NO | — | — | NOT NULL; **UNIQUE**; `utf8mb4` | Nombre de la marca (único). |
| `activo` | `TINYINT(1)` | NO | `1` | — | `CHECK(activo IN (0,1))`; **baja lógica** | `1`=activa, `0`=inactiva. |

### `productos`
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `nombre` | `VARCHAR(150)` | NO | — | — | NOT NULL | Nombre del producto. |
| `descripcion` | `TEXT` | NO | — | — | NOT NULL | Descripción. |
| `modelo` | `VARCHAR(100)` | **SI** | `NULL` | - | NULL (opcional; parcial-1) | Modelo. |
| `precio` | `DECIMAL(10,2)` | NO | — | — | NOT NULL; `CHECK(precio > 0)`; **no `FLOAT`**; app valida `is_numeric` y `>0` | Precio (dinero). |
| `imagen` | `VARCHAR(255)` | NO | — | — | NOT NULL; app valida formato/peso | Nombre/ruta de la imagen en `assets/img`. |
| `destacado` | `TINYINT(1)` | NO | `0` | — | `CHECK(destacado IN (0,1))` | `1`=destacado, `0`=no. |
| `activo` | `TINYINT(1)` | NO | `1` | — | `CHECK(activo IN (0,1))`; **baja lógica** | `1`=activo, `0`=inactivo. |
| `categoria_id` | `INT UNSIGNED` | NO | — | **FK** → `categorias.id` | NOT NULL; `ON DELETE RESTRICT`; app valida categoría existente | Categoría (principal o sub). |
| `marca_id` | `INT UNSIGNED` | NO | — | **FK** → `marcas.id` | NOT NULL; `ON DELETE RESTRICT`; app valida marca existente | Marca. |

### `comentarios`
| Campo | Tipo | Nulo | Default | Clave | Restricción | Descripción |
|---|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | **PK** | — | Identificador único. |
| `producto_id` | `INT UNSIGNED` | NO | — | **FK** → `productos.id` | NOT NULL; `ON DELETE RESTRICT` | Producto comentado. |
| `email` | `VARCHAR(150)` | NO | — | — | NOT NULL; app valida email | Email del comentarista. |
| `comentario` | `TEXT` | NO | — | — | NOT NULL | Texto del comentario. |
| `ranking` | `TINYINT` | NO | — | — | NOT NULL; **`CHECK(ranking BETWEEN 1 AND 5)`**; app valida 1..5 | Valoración 1 a 5. |
| `ip` | `VARCHAR(45)` | NO | — | — | NOT NULL | IP (IPv4/IPv6). |
| `aprobado` | `TINYINT(1)` | NO | `0` | — | `CHECK(aprobado IN (0,1))`; **moderación / baja lógica** | `1`=aprobado, `0`=pendiente; solo aprobados se muestran/cuentan. |
| `fecha_creacion` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | — | NOT NULL | Fecha de creación. |

## Tablas / `ENGINE` / charset
`CREATE TABLE ... ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`. Base `city_farmac`. 

## Ranking promedio (cálculo, no columna)
`SELECT AVG(ranking) FROM comentarios WHERE producto_id = ? AND aprobado = 1` → `COALESCE(...,0)`. Sin comentarios aprobados → `0`. No se persiste. 

## Decisiones tomadas
1. **Autorrelación** `categorias.categoria_padre_id` (`NULL`=principal; un nivel). 
2. **Normalización:** `categoria_id`/`marca_id` por FK en vez de nombres texto. 
3. **Bajas lógicas** `activo`, `aprobado`; sin `DELETE` físico; `ON DELETE RESTRICT`. 
4. **`precio DECIMAL(10,2)`.** 
5. **`ranking` 1..5 `CHECK`; promedio calculado con aprobados; no se guarda.** 
6. **`UNIQUE(marcas.nombre)`.** `UNIQUE(nombre, categoria_padre_id)` en categorías + **validación en PHP (consultas preparadas)** para no-repetido dentro del mismo padre **incluyendo `NULL`**; **sin columnas generadas**. 
7. **`utf8mb4`, `InnoDB`.** 
8. **Mínimo de tablas**; nada de usuarios/perfiles/permisos (Instancia 3). 
9. **`fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP`.** 
10. `NOT NULL` salvo `categoria_padre_id` (NULL=principal) y `productos.modelo` (opcional, NULL; parcial-1). 

## Aclaración sobre imagen/PDF
Este `DER.md` contiene el **Mermaid** y el **diccionario de datos**. La versión en imagen se genera **`docs/DER.svg`** con `@mermaid-js/mermaid-cli`. **Si no se puede generar imagen/PDF sin instalar dependencias, se informa**; `docs/DER.md` (Mermaid) es la fuente. Ver mensaje de la tarea. 
