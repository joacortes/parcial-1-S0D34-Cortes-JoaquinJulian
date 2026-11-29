<?php

// modelos/Comentario.php
// Clase Comentario: acceso a datos de la tabla `comentarios`, separado de las vistas.
// PDO + consultas preparadas. Moderación por `aprobado`. No se usa DELETE.
// NO se crea/edita comentario, no se edita texto/ranking, no se borra. No ranking promedio aquí.
// JOIN con `productos` para el nombre del producto (incluye productos inactivos). No se concatenan valores en SQL.

require_once __DIR__ . '/../config/database.php';

class Comentario
{
    // Propiedad privada: conexión PDO. Solo se usa dentro de la clase ($this->pdo).
    private PDO $pdo;

    // Constructor: al crear el objeto (new Comentario()) se obtiene la conexión PDO.
    public function __construct()
    {
        $this->pdo = database();   // función centralizada de config/database.php
    }

    /*
     * obtenerTodos($productoId = null, $aprobado = null): todos los comentarios (aprobados + pendientes;
     * incluye comentarios de productos inactivos). JOIN con productos para `producto_nombre`.
     *
     * Filtros combinables:
     *   $productoId: id estricto; null = sin filtrar; inválido -> [] ; id inexistente -> sin filas.
     *   $aprobado:   null = sin filtrar; SOLAMENTE 0 o 1 (distingue aprobado=0 de null sin filtro); inválido -> [].
     * Orden: fecha_creacion DESC. No duplica registros.
     */
    public function obtenerTodos($productoId = null, $aprobado = null): array
    {
        // null = sin filtrar; si se pasa valor, debe ser válido
        $productoProvided = $productoId !== null;
        $aprobadoProvided = $aprobado !== null;
        $productoId = $this->idValido($productoId);
        $aprobado = $this->aprobadoValido($aprobado);

        if ($productoProvided && $productoId === null) return [];
        if ($aprobadoProvided && $aprobado === null) return [];

        $sql = 'SELECT
                    c.id, c.producto_id, c.email, c.comentario, c.ranking, c.ip, c.aprobado, c.fecha_creacion,
                    p.nombre AS producto_nombre
                FROM comentarios c
                JOIN productos p ON p.id = c.producto_id';

        $where = [];
        $params = [];

        if ($productoId !== null) {
            $where[] = 'c.producto_id = ?';
            $params[] = $productoId;
        }
        if ($aprobado !== null) {
            $where[] = 'c.aprobado = ?';
            $params[] = $aprobado;   // 0 o 1 (0 no se confunde con sin filtro)
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);   // armado por la clase; valores en ?
        }
        $sql .= ' ORDER BY c.fecha_creacion DESC, c.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Un comentario por id (con producto_nombre), o null si no existe / id inválido.
    public function obtenerPorId($id): ?array
    {
        $id = $this->idValido($id);
        if ($id === null) {
            return null;
        }

        $sql = 'SELECT
                    c.id, c.producto_id, c.email, c.comentario, c.ranking, c.ip, c.aprobado, c.fecha_creacion,
                    p.nombre AS producto_nombre
                FROM comentarios c
                JOIN productos p ON p.id = c.producto_id
                WHERE c.id = ?
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);

        $comentario = $stmt->fetch(PDO::FETCH_ASSOC);

        return $comentario === false ? null : $comentario;
    }

    /*
     * cambiarAprobacion($id, $aprobado): aprobar/desaprobar. Baja lógica de visibilidad. No DELETE.
     * id estricto; $aprobado SOLAMENTE 0 o 1; verifica que el comentario exista; rechaza inválidos sin modificar.
     */
    public function cambiarAprobacion($id, $aprobado): bool
    {
        $id = $this->idValido($id);
        if ($id === null) {
            return false;   // identificador inválido
        }

        $aprobado = $this->aprobadoValido($aprobado);
        if ($aprobado === null) {
            return false;   // solamente 0 o 1
        }

        if ($this->obtenerPorId($id) === null) {
            return false;   // el comentario debe existir
        }

        $sql = 'UPDATE comentarios SET aprobado = ? WHERE id = ?';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([$aprobado, $id]);
    }

    // comentarios APROBADOS de un producto (id estricto), orden fecha_creacion DESC. No duplica.
    // SITIO PÚBLICO: selecciona SOLO campos necesarios para mostrar; NO devuelve email ni IP.
    // (Datos administrativos email/ip siguen disponibles en obtenerTodos/obtenerPorId.)
    public function obtenerAprobadosPorProducto($productoId): array
    {
        $productoId = $this->idValido($productoId);
        if ($productoId === null) {
            return [];
        }

        $sql = 'SELECT c.id, c.producto_id, c.comentario, c.ranking, c.fecha_creacion
                FROM comentarios c
                WHERE c.producto_id = ? AND c.aprobado = 1
                ORDER BY c.fecha_creacion DESC, c.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$productoId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --- helpers privados ---

    // id estricto: entero positivo; rechaza arrays/bool/null/no numérico/junk; FILTER_VALIDATE_INT; sin cast silencioso.
    private function idValido($valor): ?int
    {
        if ($valor === null || is_array($valor) || is_bool($valor)) {
            return null;
        }
        if (!is_int($valor) && !is_string($valor)) {
            return null;
        }

        $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $n === false ? null : $n;
    }

    // estado estricto: SOLAMENTE 0 o 1 (int o string); null si inválido; distingue 0 de null-sin-filtro.
    private function aprobadoValido($valor): ?int
    {
        if (is_array($valor) || is_bool($valor)) {
            return null;
        }
        if ($valor === 0 || $valor === '0') return 0;
        if ($valor === 1 || $valor === '1') return 1;
        return null;
    }
}
