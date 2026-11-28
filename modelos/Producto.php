<?php

// modelos/Producto.php
// Clase Producto: acceso a datos de la tabla `productos`, separado de las vistas.
// PDO + consultas preparadas. Bajas lógicas (activo). No se usa DELETE.
// JOIN para nombre de marca + categoría + categoría padre. Filtros dinámicos seguros.
// No se concatenan valores de usuario en SQL. No se valida subida de imágenes todavía.

require_once __DIR__ . '/../config/database.php';

class Producto
{
    // Propiedad privada: conexión PDO. Solo se usa dentro de la clase ($this->pdo).
    private PDO $pdo;

    // Constructor: al crear el objeto (new Producto()) se obtiene la conexión PDO.
    public function __construct()
    {
        $this->pdo = database();   // función centralizada de config/database.php
    }

    /*
     * obtenerTodos($categoriaId = null, $subcategoriaId = null): listado ADMINISTRATIVO.
     * Incluye productos inactivos y productos cuya marca/categoría estén inactivas.
     * (La regla de visibilidad pública es de una etapa posterior.)
     *
     * Filtros (ids estrictos; null = sin filtrar; arrays/no-numéricos -> null = sin filtrar):
     *  - $categoriaId: si es categoría PRINCIPAL, incluye productos asignados directamente a ella
     *                  Y a sus subcategorías. Sin duplicar registros.
     *  - $subcategoriaId: filtra exactamente por esa subcategoría; si además se pasa $categoriaId,
     *                     se VERIFICA que la subcategoría pertenezca a esa categoría principal
     *                     (si no corresponde, no devuelve nada).
     *
     * Usa JOIN (marca + categoría) + LEFT JOIN (categoría padre). No duplica registros.
     */
    public function obtenerTodos($categoriaId = null, $subcategoriaId = null): array
    {
        // null = sin filtrar; si se pasa un valor, debe ser id VÁLIDO (sin conversión silenciosa)
        $categoriaProvided = $categoriaId !== null;
        $subcategoriaProvided = $subcategoriaId !== null;
        $categoriaId = $this->idValido($categoriaId);
        $subcategoriaId = $this->idValido($subcategoriaId);
        if ($categoriaProvided && $categoriaId === null) return [];
        if ($subcategoriaProvided && $subcategoriaId === null) return [];

        // base: JOIN marca + categoría, LEFT JOIN categoría padre. alias de tablas.
        $sql = 'SELECT
                    p.id, p.nombre, p.descripcion, p.modelo, p.precio, p.imagen, p.destacado, p.activo,
                    p.categoria_id, p.marca_id,
                    m.nombre AS marca_nombre, m.activo AS marca_activo,
                    c.nombre AS categoria_nombre, c.categoria_padre_id AS categoria_padre_id, c.activo AS categoria_activo,
                    cp.nombre AS categoria_padre_nombre, cp.activo AS categoria_padre_activo
                FROM productos p
                JOIN marcas m ON m.id = p.marca_id
                JOIN categorias c ON c.id = p.categoria_id
                LEFT JOIN categorias cp ON cp.id = c.categoria_padre_id';

        $where = [];
        $params = [];

        if ($subcategoriaId !== null) {
            // subcategoría exacta; si se indica categoría principal, verificar que corresponda
            if ($categoriaId !== null && !$this->subcategoriaPertenece($subcategoriaId, $categoriaId)) {
                return [];   // la subcategoría no existe o no pertenece a la categoría principal
            }
            $where[] = 'p.categoria_id = ?';
            $params[] = $subcategoriaId;
        } elseif ($categoriaId !== null) {
            // categoría principal: productos directos + en sus subcategorías (sin duplicar)
            $where[] = '(p.categoria_id = ? OR p.categoria_id IN (SELECT id FROM categorias WHERE categoria_padre_id = ?))';
            $params[] = $categoriaId;
            $params[] = $categoriaId;
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);   // 'where' armado por la clase; valores van en ?
        }
        $sql .= ' ORDER BY p.nombre';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Un producto por id (con marca + categoría + padre), o null si no existe / id inválido.
    public function obtenerPorId($id): ?array
    {
        $id = $this->idValido($id);
        if ($id === null) {
            return null;
        }

        $sql = 'SELECT
                    p.id, p.nombre, p.descripcion, p.modelo, p.precio, p.imagen, p.destacado, p.activo,
                    p.categoria_id, p.marca_id,
                    m.nombre AS marca_nombre, m.activo AS marca_activo,
                    c.nombre AS categoria_nombre, c.categoria_padre_id AS categoria_padre_id, c.activo AS categoria_activo,
                    cp.nombre AS categoria_padre_nombre, cp.activo AS categoria_padre_activo
                FROM productos p
                JOIN marcas m ON m.id = p.marca_id
                JOIN categorias c ON c.id = p.categoria_id
                LEFT JOIN categorias cp ON cp.id = c.categoria_padre_id
                WHERE p.id = ?
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);

        $producto = $stmt->fetch(PDO::FETCH_ASSOC);

        return $producto === false ? null : $producto;
    }

    /*
     * crear(...): insertar producto ACTIVO (activo=1).
     * Parámetros simples (en orden), nombres en español:
     *   $nombre       string no vacío, <=150
     *   $descripcion  string no vacío
     *   $precio       numérico > 0, <= 99999999.99, compatible con DECIMAL(10,2)
     *   $categoriaId  int id de categoría EXISTENTE
     *   $marcaId      int id de marca EXISTENTE
     *   $imagen       string no vacío, <=255 (referencia de archivo; sin validar formato/peso todavía)
     *   $modelo       opcional string|null, <=100
     *   $destacado    0|1 (por defecto 0)
     * Devuelve true si insertó; false si la validación falla. (No exige nombre de producto único.)
     */
    public function crear($nombre, $descripcion, $precio, $categoriaId, $marcaId, $imagen, $modelo = null, $destacado = 0): bool
    {
        if (!$this->datosValidos($nombre, $descripcion, $precio, $categoriaId, $marcaId, $imagen, $modelo, $destacado)) {
            return false;
        }

        $sql = 'INSERT INTO productos
                    (nombre, descripcion, modelo, precio, imagen, destacado, activo, categoria_id, marca_id)
                VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            trim($nombre),
            $descripcion,
            $this->modeloNormalizado($modelo),
            $this->precioNormalizado($precio),
            trim($imagen),
            ((string) $destacado === '1' || $destacado === 1) ? 1 : 0,
            $this->idValido($categoriaId),
            $this->idValido($marcaId),
        ]);
    }

    /*
     * modificar(...): actualizar producto existente (no toca `activo`; eso es cambiarEstado).
     * Mismos parámetros que crear + $id estricto primero. Devuelve true si actualizó; false si falla.
     */
    public function modificar($id, $nombre, $descripcion, $precio, $categoriaId, $marcaId, $imagen, $modelo = null, $destacado = 0): bool
    {
        $id = $this->idValido($id);
        if ($id === null) {
            return false;
        }
        if ($this->obtenerPorId($id) === null) {
            return false;   // producto a modificar debe existir
        }
        if (!$this->datosValidos($nombre, $descripcion, $precio, $categoriaId, $marcaId, $imagen, $modelo, $destacado)) {
            return false;
        }

        $sql = 'UPDATE productos
                SET nombre = ?, descripcion = ?, modelo = ?, precio = ?, imagen = ?, destacado = ?, categoria_id = ?, marca_id = ?
                WHERE id = ?';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            trim($nombre),
            $descripcion,
            $this->modeloNormalizado($modelo),
            $this->precioNormalizado($precio),
            trim($imagen),
            ((string) $destacado === '1' || $destacado === 1) ? 1 : 0,
            $this->idValido($categoriaId),
            $this->idValido($marcaId),
            $id,
        ]);
    }

    // Activar/inactivar mediante BAJA LÓGICA. No se borra (no DELETE). Estado estricto 0/1. id estricto.
    public function cambiarEstado($id, $activo): bool
    {
        $id = $this->idValido($id);
        if ($id === null) {
            return false;
        }
        if (!($activo === 0 || $activo === 1 || $activo === '0' || $activo === '1')) {
            return false;   // solamente 0 o 1
        }
        $activo = ((string) $activo === '1') ? 1 : 0;

        if ($this->obtenerPorId($id) === null) {
            return false;
        }

        $sql = 'UPDATE productos SET activo = ? WHERE id = ?';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([$activo, $id]);
    }

    /* ===================== SITIO PÚBLICO (no modifica lo administrativo) ===================== */

    /*
     * Regla de visibilidad pública (consigna instancia 2):
     *   p.activo=1 AND marca.activo=1 AND categoria.activo=1 AND (no padre OR padre.activo=1)
     * JOIN marca + categoría + LEFT JOIN categoría padre.
     */
    private const VISIBLE_WHERE = 'p.activo = 1 AND m.activo = 1 AND c.activo = 1 AND (c.categoria_padre_id IS NULL OR cp.activo = 1)';

    // subconsulta agrupada de comentarios aprobados (no duplica productos; ranking 0 si no hay aprobados)
    private const RANKING_JOIN = "LEFT JOIN (
                        SELECT producto_id, COUNT(*) AS comentarios_aprobados, AVG(ranking) AS ranking_promedio
                        FROM comentarios WHERE aprobado = 1 GROUP BY producto_id
                    ) r ON r.producto_id = p.id";

    private const VISIBLE_JOINS = 'FROM productos p
                JOIN marcas m ON m.id = p.marca_id
                JOIN categorias c ON c.id = p.categoria_id
                LEFT JOIN categorias cp ON cp.id = c.categoria_padre_id';

    private const VISIBLE_CAMPOS = 'p.id, p.nombre, p.descripcion, p.modelo, p.precio, p.imagen, p.destacado, p.activo,
                    p.categoria_id, p.marca_id,
                    m.nombre AS marca_nombre, c.nombre AS categoria_nombre, c.categoria_padre_id AS categoria_padre_id,
                    cp.nombre AS categoria_padre_nombre,
                    COALESCE(r.ranking_promedio, 0) AS ranking_promedio,
                    COALESCE(r.comentarios_aprobados, 0) AS comentarios_aprobados';

    // ORDER BY seguro: whitelist de opciones; no se concatena entrada del usuario. Destacados SIEMPRE primero.
    private const ORDENES = [
        'destacados' => 'p.nombre ASC',                 // solo destacados-primero + az
        'ranking'    => 'COALESCE(r.ranking_promedio,0) DESC',
        'az'         => 'p.nombre ASC',
        'za'         => 'p.nombre DESC',
    ];

    /*
     * obtenerVisibles($categoriaId=null,$subcategoriaId=null,$marcaId=null,$orden=null):
     * productos VISIBLES + ranking promedio (aprobados) + comentarios_aprobados. Filtros combinables.
     *  - categoria principal: incluye directos + subcategorías.
     *  - subcategoria: verifica pertenencia a la categoría principal si se pasan ambas.
     *  - marca. ids estrictos; null=sin filtrar; inválido -> [].
     *  - orden: 'destacados' | 'ranking' | 'az' | 'za'; destacados SIEMPRE primero; lista permitida.
     */
    public function obtenerVisibles($categoriaId = null, $subcategoriaId = null, $marcaId = null, $orden = null): array
    {
        $args = func_get_args();
        $categoriaRaw = $args[0] ?? null;
        $subcategoriaRaw = $args[1] ?? null;
        $marcaRaw = $args[2] ?? null;

        $categoriaId = $this->idValido($categoriaRaw);
        $subcategoriaId = $this->idValido($subcategoriaRaw);
        $marcaId = $this->idValido($marcaRaw);

        // si se pasa un valor no-null pero no es id válido -> sin resultados
        if ($categoriaRaw !== null && $categoriaId === null) return [];
        if ($subcategoriaRaw !== null && $subcategoriaId === null) return [];
        if ($marcaRaw !== null && $marcaId === null) return [];

        $ordenKey = (is_string($orden) && isset(self::ORDENES[$orden])) ? $orden : 'destacados';
        $ordenSql = 'p.destacado DESC, ' . self::ORDENES[$ordenKey];   // valor de whitelist; no input concatenado

        $where = [self::VISIBLE_WHERE];
        $params = [];

        if ($subcategoriaId !== null) {
            if ($categoriaId !== null && !$this->subcategoriaPertenece($subcategoriaId, $categoriaId)) return [];
            $where[] = 'p.categoria_id = ?';
            $params[] = $subcategoriaId;
        } elseif ($categoriaId !== null) {
            $where[] = '(p.categoria_id = ? OR p.categoria_id IN (SELECT id FROM categorias WHERE categoria_padre_id = ?))';
            $params[] = $categoriaId; $params[] = $categoriaId;
        }
        if ($marcaId !== null) {
            $where[] = 'p.marca_id = ?';
            $params[] = $marcaId;
        }

        $sql = 'SELECT ' . self::VISIBLE_CAMPOS . ' ' . self::VISIBLE_JOINS . ' ' . self::RANKING_JOIN
             . ' WHERE ' . implode(' AND ', $where)
             . ' ORDER BY ' . $ordenSql;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // obtenerVisiblePorId($id): producto VISIBLE por id + ranking, o null.
    public function obtenerVisiblePorId($id): ?array
    {
        $id = $this->idValido($id);
        if ($id === null) return null;

        $sql = 'SELECT ' . self::VISIBLE_CAMPOS . ' ' . self::VISIBLE_JOINS . ' ' . self::RANKING_JOIN
             . ' WHERE ' . self::VISIBLE_WHERE . ' AND p.id = ? LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);

        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
        return $producto === false ? null : $producto;
    }

    /*
     * obtenerParaInicio(): hasta 6 productos visibles al azar entre los 10 mejores candidatos.
     * Consigna (instancia 2): "muestra 6 productos elegidos al azar entre los 10 mejor ranqueados
     *   o los marcados como destacados."
     * Criterio aplicado:
     *   pool = productos VISIBLES AND ( p.destacado = 1  OR  entre los 10 con mayor ranking_promedio
     *          de comentarios aprobados  [COALESCE(...,0)], desempate destacado + id ).
     *   De ese pool se eligen 6 al azar. Ranking promedio NO se almacena; se calcula.
     */
    public function obtenerParaInicio(): array
    {
        $sql = 'SELECT ' . self::VISIBLE_CAMPOS . ' ' . self::VISIBLE_JOINS . ' ' . self::RANKING_JOIN
             . ' WHERE ' . self::VISIBLE_WHERE
             . ' ORDER BY COALESCE(r.ranking_promedio,0) DESC, p.destacado DESC, p.id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $todos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // ids de los 10 mejor ranqueados (ya ordenados)
        $top10 = [];
        foreach (array_slice($todos, 0, 10) as $p) { $top10[] = (int) $p['id']; }

        // pool: destacados OR en top-10 por ranking
        $pool = [];
        foreach ($todos as $p) {
            if ((int) $p['destacado'] === 1 || in_array((int) $p['id'], $top10, true)) { $pool[] = $p; }
        }

        shuffle($pool);                       // selección al azar
        return array_slice($pool, 0, 6);      // hasta 6
    }

    // --- helpers privados ---

    // valida todos los campos comunes de crear/modificar
    private function datosValidos($nombre, $descripcion, $precio, $categoriaId, $marcaId, $imagen, $modelo, $destacado): bool
    {
        // nombre
        if (!is_string($nombre)) return false;
        $nombre = trim($nombre);
        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 150) return false;

        // descripción obligatoria (no vacía); tipo string
        if (!is_string($descripcion) || trim($descripcion) === '') return false;

        // precio numérico > 0, compatible con DECIMAL(10,2)
        if (!$this->precioValido($precio)) return false;

        // categoría y marca existentes
        $categoriaId = $this->idValido($categoriaId);
        $marcaId = $this->idValido($marcaId);
        if ($categoriaId === null || !$this->categoriaExiste($categoriaId)) return false;
        if ($marcaId === null || !$this->marcaExiste($marcaId)) return false;

        // imagen obligatoria como referencia, <=255; tipo string (no se valida formato/peso todavía)
        if (!is_string($imagen)) return false;
        $imagen = trim($imagen);
        if ($imagen === '' || mb_strlen($imagen, 'UTF-8') > 255) return false;

        // modelo opcional; si viene, string <=100
        if ($modelo !== null) {
            if (!is_string($modelo)) return false;
            if (mb_strlen(trim($modelo), 'UTF-8') > 100) return false;
        }

        // destacado estricto 0/1
        if (!($destacado === 0 || $destacado === 1 || $destacado === '0' || $destacado === '1')) return false;

        return true;
    }

    // precio: rechaza bool/array/no numérico; >0; <=99999999.99; compatible con DECIMAL(10,2) (máx 2 decimales)
    // RECHAZA notación científica ('1e3','1E3','1e-3') y valores no finitos; NO redondea silenciosamente.
    private function precioValido($precio): bool
    {
        if (is_bool($precio) || is_array($precio) || $precio === null) return false;
        if (!is_numeric($precio)) return false;

        if (preg_match('/[eE]/', (string) $precio)) return false;   // rechazar notación científica

        $n = filter_var($precio, FILTER_VALIDATE_FLOAT);
        if ($n === false || !is_finite($n)) return false;
        if ($n <= 0) return false;
        if ($n > 99999999.99) return false;                          // DECIMAL(10,2)

        // no más de 2 decimales; no se acepta lo que habría que redondear
        if (abs($n - round($n, 2)) > 0.0000001) return false;

        return true;
    }

    private function precioNormalizado($precio): string
    {
        return number_format((float) $precio, 2, '.', '');   // string seguro para DECIMAL(10,2)
    }

    private function modeloNormalizado($modelo): ?string
    {
        if ($modelo === null) return null;
        $m = trim((string) $modelo);
        return $m === '' ? null : $m;
    }

    private function categoriaExiste(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM categorias WHERE id = ?');
        $stmt->execute([$id]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    private function marcaExiste(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM marcas WHERE id = ?');
        $stmt->execute([$id]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    // ¿la subcategoría $subcategoriaId existe y su categoria_padre_id es la categoría principal $categoriaId?
    private function subcategoriaPertenece(int $subcategoriaId, int $categoriaId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM categorias WHERE id = ? AND categoria_padre_id = ?');
        $stmt->execute([$subcategoriaId, $categoriaId]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    // id estricto: entero positivo; rechaza arrays/bool/null/no numérico/junk; FILTER_VALIDATE_INT; sin cast silencioso.
    private function idValido($valor): ?int
    {
        if ($valor === null || is_array($valor) || is_bool($valor)) return null;
        if (!is_int($valor) && !is_string($valor)) return null;

        $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $n === false ? null : $n;
    }
}
