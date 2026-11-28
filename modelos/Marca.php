<?php

// modelos/Marca.php
// Clase Marca: acceso a datos de la tabla `marcas`, separado de las vistas.
// PDO + consultas preparadas. Bajas lógicas (activo). No se usa DELETE.
// Nombre obligatorio, máximo 100 caracteres, único. No se concatenan valores en SQL.

require_once __DIR__ . '/../config/database.php';

class Marca
{
    // Propiedad privada: conexión PDO. Solo se usa dentro de la clase ($this->pdo).
    private PDO $pdo;

    // Constructor: al crear el objeto (new Marca()) se obtiene la conexión PDO.
    public function __construct()
    {
        $this->pdo = database();   // función centralizada de config/database.php
    }

    // Todas las marcas: activas e inactivas.
    public function obtenerTodas(): array
    {
        $sql = 'SELECT id, nombre, activo
                FROM marcas
                ORDER BY nombre';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una marca por id, o null si no existe.
    public function obtenerPorId($id): ?array
    {
        $id = $this->idValido($id);
        if ($id === null) {
            return null;
        }

        $sql = 'SELECT id, nombre, activo
                FROM marcas
                WHERE id = ?
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);

        $marca = $stmt->fetch(PDO::FETCH_ASSOC);

        return $marca === false ? null : $marca;   // fetch devuelve false si no hay fila
    }

    // ¿Existe ya este nombre (case-insensitive por collation)? Excluye el registro actual si se indica.
    public function existeNombre($nombre, $idExcluir = null): bool
    {
        if (!is_string($nombre)) {
            return false;                     // nombre debe ser string; sin conversión silenciosa
        }
        $nombre = trim($nombre);

        $sql = 'SELECT COUNT(*) FROM marcas WHERE nombre = ?';
        $params = [$nombre];

        if ($idExcluir !== null) {
            $idExcluir = $this->idValido($idExcluir);
            if ($idExcluir !== null) {
                $sql .= ' AND id <> ?';
                $params[] = $idExcluir;       // excluir el propio registro al modificar
            }
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return ((int) $stmt->fetchColumn()) > 0;
    }

    // Crear marca activa. Devuelve true si se insertó; false si la validación falla.
    public function crear($nombre): bool
    {
        if (!is_string($nombre)) {
            return false;                     // nombre debe ser string; sin conversión silenciosa
        }
        $nombre = trim($nombre);

        if (!$this->nombreValido($nombre)) {
            return false;                     // obligatorio + <=100
        }
        if ($this->existeNombre($nombre)) {
            return false;                     // nombre único
        }

        $sql = 'INSERT INTO marcas (nombre, activo) VALUES (?, 1)';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([$nombre]);
    }

    // Modificar nombre de una marca existente. Devuelve true si se actualizó; false si falla.
    public function modificar($id, $nombre): bool
    {
        $id = $this->idValido($id);
        if ($id === null) {
            return false;                     // identificador inválido
        }

        if (!is_string($nombre)) {
            return false;                     // nombre debe ser string; sin conversión silenciosa
        }
        $nombre = trim($nombre);
        if (!$this->nombreValido($nombre)) {
            return false;
        }

        if ($this->obtenerPorId($id) === null) {
            return false;                     // la marca a modificar debe existir
        }

        if ($this->existeNombre($nombre, $id)) {
            return false;                     // nombre único (excluye a sí misma)
        }

        $sql = 'UPDATE marcas SET nombre = ? WHERE id = ?';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([$nombre, $id]);
    }

    // Activar/inactivar mediante BAJA LÓGICA. No se borra (no DELETE). Estado estricto 0/1.
    public function cambiarEstado($id, $activo): bool
    {
        $id = $this->idValido($id);
        if ($id === null) {
            return false;                     // identificador inválido
        }

        // estado estricto: SOLAMENTE 0 o 1
        if (!($activo === 0 || $activo === 1 || $activo === '0' || $activo === '1')) {
            return false;
        }
        $activo = ((string) $activo === '1') ? 1 : 0;

        if ($this->obtenerPorId($id) === null) {
            return false;                     // la marca debe existir
        }

        $sql = 'UPDATE marcas SET activo = ? WHERE id = ?';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([$activo, $id]);
    }

    /* ===================== SITIO PÚBLICO (no modifica lo administrativo) ===================== */

    // marcas ACTIVAS (activo=1), ORDER BY nombre. Para el sitio público.
    public function obtenerActivas(): array
    {
        $sql = 'SELECT id, nombre, activo
                FROM marcas
                WHERE activo = 1
                ORDER BY nombre';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --- helpers privados ---

    private function nombreValido(string $nombre): bool
    {
        return $nombre !== '' && mb_strlen($nombre, 'UTF-8') <= 100;
    }

    // id estricto: entero positivo; rechaza arrays/bool/null/no numérico/junk; SIN cast silencioso.
    // FILTER_VALIDATE_INT + min_range=1: rechaza '1.5','1e3','1abc','xyz','+1','-1','0' y DESBORDAMIENTOS.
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
}
