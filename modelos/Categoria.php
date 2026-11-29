<?php

// modelos/Categoria.php
// Clase Categoria: acceso a datos de la tabla `categorias`, separado de las vistas.
// PDO + consultas preparadas. Una sola tabla con autorrelación (un nivel).
// Categorías principales: categoria_padre_id IS NULL. Bajas lógicas (activo). No se usa DELETE.

require_once __DIR__ . '/../config/database.php';

class Categoria
{
    // Propiedad privada: conexión PDO. Solo se usa dentro de la clase ($this->pdo).
    private PDO $pdo;

    // Constructor: al crear el objeto (new Categoria()) se obtiene la conexión PDO.
    public function __construct()
    {
        $this->pdo = database();   // función centralizada de config/database.php
    }

    // Categorías PRINCIPALES (categoria_padre_id IS NULL): activas e inactivas.
    public function obtenerPrincipales(): array
    {
        $sql = 'SELECT id, nombre, categoria_padre_id, activo
                FROM categorias
                WHERE categoria_padre_id IS NULL
                ORDER BY nombre';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Subcategorías de una categoría padre.
    public function obtenerSubcategorias($padreId): array
    {
        // id estricto; sin conversión silenciosa; padre inválido -> []
        $padreId = $this->idValido($padreId);
        if ($padreId === null) return [];

        $sql = 'SELECT id, nombre, categoria_padre_id, activo
                FROM categorias
                WHERE categoria_padre_id = ?
                ORDER BY nombre';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$padreId]);          // parámetro seguro, no se concatena

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Todas las categorías (principales + subcategorías; activas e inactivas).
    public function obtenerTodas(): array
    {
        $sql = 'SELECT id, nombre, categoria_padre_id, activo
                FROM categorias
                ORDER BY categoria_padre_id IS NOT NULL, categoria_padre_id, nombre';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una categoría por id, o null si no existe.
    public function obtenerPorId($id): ?array
    {
        $sql = 'SELECT id, nombre, categoria_padre_id, activo
                FROM categorias
                WHERE id = ?
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([(int) $id]);

        $categoria = $stmt->fetch(PDO::FETCH_ASSOC);

        return $categoria === false ? null : $categoria;   // fetch devuelve false si no hay fila
    }

    // ¿Existe ya este nombre dentro del MISMO padre? Contempla padre NULL y excluye el registro actual.
    public function existeNombre($nombre, $padreId, $idExcluir = null): bool
    {
        $nombre = trim((string) $nombre);
        $padreId = $this->normalizarPadre($padreId);
        if ($padreId === false) return false;     // padre inválido; sin conversión silenciosa

        // '<=>' es la comparación null-safe de MariaDB: NULL <=> NULL es verdadero.
        $sql = 'SELECT COUNT(*)
                FROM categorias
                WHERE nombre = ?
                  AND categoria_padre_id <=> ?';
        $params = [$nombre, $padreId];

        if ($idExcluir !== null) {
            $sql .= ' AND id <> ?';
            $params[] = (int) $idExcluir;       // excluir el propio registro al modificar
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return ((int) $stmt->fetchColumn()) > 0;   // fetchColumn devuelve el COUNT(*)
    }

    // Crear categoría o subcategoría. Devuelve true si se insertó; false si la validación falla.
    public function crear($nombre, $padreId): bool
    {
        $nombre = trim((string) $nombre);
        $padreId = $this->normalizarPadre($padreId);

        if ($nombre === '') {
            return false;                         // nombre obligatorio
        }

        if (mb_strlen($nombre, 'UTF-8') > 100) {
            return false;                         // nombre no supera los 100 caracteres
        }

        if ($padreId === false) {
            return false;                         // padre inválido (tipo/valor), sin conversión silenciosa
        }

        if (!$this->padreValido($padreId)) {
            return false;                         // padre inexistente o no es principal
        }

        if ($this->existeNombre($nombre, $padreId)) {
            return false;                         // nombre repetido dentro del mismo padre
        }

        $sql = 'INSERT INTO categorias (nombre, categoria_padre_id, activo) VALUES (?, ?, 1)';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([$nombre, $padreId]);   // null -> SQL NULL para principales
    }

    // Modificar nombre y padre. Devuelve true si se actualizó; false si la validación falla.
    public function modificar($id, $nombre, $padreId): bool
    {
        // id estricto: entero positivo; sin conversión silenciosa; arrays/bool/null/junk -> false
        $id = $this->idValido($id);
        if ($id === null) {
            return false;                         // identificador inválido
        }

        $nombre = trim((string) $nombre);
        $padreId = $this->normalizarPadre($padreId);

        if ($nombre === '') {
            return false;                         // nombre obligatorio
        }

        if (mb_strlen($nombre, 'UTF-8') > 100) {
            return false;                         // nombre no supera los 100 caracteres
        }

        if ($this->obtenerPorId($id) === null) {
            return false;                         // la categoría a modificar debe existir
        }

        if ($padreId === false) {
            return false;                         // padre inválido (tipo/valor), sin conversión silenciosa
        }

        // Una categoría no puede ser su propio padre.
        if ($padreId !== null && $padreId === $id) {
            return false;
        }

        // No convertir en subcategoría una categoría que ya tiene hijas. (Evita ciclos.)
        if ($padreId !== null && $this->tieneHijas($id)) {
            return false;
        }

        if (!$this->padreValido($padreId)) {
            return false;                         // padre inexistente o no es principal
        }

        // No puede quedar una subcategoría debajo de una subcategoría (un solo nivel). (padreValido lo garantiza.)

        if ($this->existeNombre($nombre, $padreId, $id)) {
            return false;                         // nombre repetido dentro del mismo padre (excluye a sí misma)
        }

        $sql = 'UPDATE categorias SET nombre = ?, categoria_padre_id = ? WHERE id = ?';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([$nombre, $padreId, $id]);
    }

    // Activar/inactivar mediante BAJA LÓGICA. No se borra (no DELETE).
    // id estricto; estado SOLAMENTE 0 o 1 (int o string); verifica que la categoría exista; rechaza inválidos sin modificar.
    public function cambiarEstado($id, $activo): bool
    {
        $id = $this->idValido($id);
        if ($id === null) {
            return false;                         // identificador inválido
        }

        // estado estricto: SOLAMENTE 0 o 1 (rechaza bool/array/no numérico/otros valores)
        if (!($activo === 0 || $activo === 1 || $activo === '0' || $activo === '1')) {
            return false;
        }
        $activo = ((string) $activo === '1') ? 1 : 0;

        if ($this->obtenerPorId($id) === null) {
            return false;                         // la categoría debe existir
        }

        $sql = 'UPDATE categorias SET activo = ? WHERE id = ?';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([$activo, $id]);
    }

    /* ===================== SITIO PÚBLICO (no modifica lo administrativo) ===================== */

    // categorías PRINCIPALES activas (categoria_padre_id IS NULL AND activo=1), ORDER BY nombre
    public function obtenerPrincipalesActivas(): array
    {
        $sql = 'SELECT id, nombre, categoria_padre_id, activo
                FROM categorias
                WHERE categoria_padre_id IS NULL AND activo = 1
                ORDER BY nombre';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
     * subcategorías activas de una principal activa:
     *   c.activo=1 AND categoria_padre_id=? AND padre.activo=1 (JOIN padre); ORDER BY nombre.
     * id estricto; si padre inexistente/inactivo/no principal -> [].
     */
    public function obtenerSubcategoriasActivas($padreId): array
    {
        $padreId = $this->idValido($padreId);
        if ($padreId === null) return [];

        $sql = 'SELECT c.id, c.nombre, c.categoria_padre_id, c.activo
                FROM categorias c
                JOIN categorias padre ON padre.id = c.categoria_padre_id
                WHERE c.categoria_padre_id = ? AND c.activo = 1 AND padre.activo = 1 AND padre.categoria_padre_id IS NULL
                ORDER BY c.nombre';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$padreId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // id estricto simple (sin cast silencioso; arrays/bool/null/invalidos -> null)
    private function idValido($valor): ?int
    {
        if ($valor === null || is_array($valor) || is_bool($valor)) return null;
        if (!is_int($valor) && !is_string($valor)) return null;
        $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $n === false ? null : $n;
    }

    // --- helpers privados ---

    // '' / 0 / '0' / null -> null (categoría principal). id positivo válido -> int.
    // INVÁLIDO (array/bool/no numérico/junk/'1.5'/'1abc'/desbordamiento) -> false. SIN conversión silenciosa.
    private function normalizarPadre($padreId): int|null|false
    {
        if ($padreId === null || $padreId === '' || $padreId === 0 || $padreId === '0') {
            return null;
        }
        if (is_array($padreId) || is_bool($padreId)) {
            return false;
        }
        if (!is_int($padreId) && !is_string($padreId)) {
            return false;
        }
        $n = filter_var($padreId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $n === false ? false : $n;
    }

    // El padre, si no es null, debe existir y ser una categoría PRINCIPAL (categoria_padre_id IS NULL).
    private function padreValido(?int $padreId): bool
    {
        if ($padreId === null) {
            return true;
        }
        $padre = $this->obtenerPorId($padreId);
        if ($padre === null) {
            return false;                         // padre inexistente
        }
        return $padre['categoria_padre_id'] === null;   // solo se permite ser hija de una principal
    }

    // ¿La categoría tiene subcategorías hijas?
    private function tieneHijas(int $id): bool
    {
        $sql = 'SELECT COUNT(*) FROM categorias WHERE categoria_padre_id = ?';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);

        return ((int) $stmt->fetchColumn()) > 0;
    }
}
