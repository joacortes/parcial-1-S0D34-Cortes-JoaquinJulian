<?php

// admin/marcas.php — ABM de marcas (instancia 2).
// Sin SQL aquí: todo el acceso a datos pasa por la clase Marca.
// Bajas lógicas (activo). No se borra nada. No se implementa autenticación.
// PRG (Post/Redirect/Get) + flash en sesión. Protección CSRF en todo POST.
// Identificadores estrictos; estado estricto 0/1. Errores PDOException + RuntimeException.
// (Misma metodología que admin/categorias.php.)

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelos/Marca.php';

// ---- token CSRF (sesión existente; no es autenticación) ----
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$nombreForm = '';
$editarId = null;

$mensaje = null;   // null -> alert.php no renderiza ninguna alerta en el listado normal
$tipo = 'exito';

$filas = [];

try {
    $marca = new Marca();   // database() puede lanzar RuntimeException

    // ---- mensaje flash tras un redirect (PRG) ----
    if (isset($_SESSION['flash_mensaje'])) {
        $mensaje = $_SESSION['flash_mensaje'];
        $tipo = isset($_SESSION['flash_tipo']) ? $_SESSION['flash_tipo'] : 'exito';
        unset($_SESSION['flash_mensaje'], $_SESSION['flash_tipo']);
    }

    // ---- procesar POST (acciones que modifican datos) ----
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';
        if (!is_string($accion)) { $accion = ''; }

        $base = (isset($base_url) ? $base_url : '') . '/admin/marcas.php';

        // ==== protección CSRF: validar token ANTES de cualquier modificación ====
        $tokenCsrf = $_POST['csrf_token'] ?? null;
        $csrfOk = is_string($tokenCsrf) && !is_array($tokenCsrf) && hash_equals($_SESSION['csrf_token'], $tokenCsrf);

        if (!$csrfOk) {
            http_response_code(403);   // token CSRF inválido/ausente; sin escritura; mantiene alerta de error; no altera PRG
            $mensaje = 'Solicitud no válida (verificación de seguridad). Volvé a intentar.';
            $tipo = 'error';
        } elseif ($accion === 'cambiar_estado') {
            $id = idValido($_POST['id'] ?? null);              // estricto, sin cast; arrays rechazados
            $activoRaw = $_POST['activo'] ?? null;

            $activoOk = ($activoRaw === '1' || $activoRaw === 1 || $activoRaw === '0' || $activoRaw === 0) && !is_array($activoRaw);

            if ($id === null || $marca->obtenerPorId($id) === null) {
                flash('Identificador de marca inválido.', 'error', $base);
            }
            if (!$activoOk) {
                flash('Estado inválido. Solo se permiten los valores 0 (inactivo) o 1 (activo).', 'error', $base);
            }

            $activo = ($activoRaw === '1' || $activoRaw === 1) ? 1 : 0;

            try {
                if ($marca->cambiarEstado($id, $activo)) {
                    flash($activo ? 'Marca activada correctamente.' : 'Marca inactivada correctamente.', 'exito', $base);
                }
                flash('No se pudo cambiar el estado de la marca.', 'error', $base);
            } catch (PDOException $e) {
                flash('No se pudo cambiar el estado de la marca.', 'error', $base);
            } catch (RuntimeException $e) {
                flash('No se pudo cambiar el estado de la marca.', 'error', $base);
            }
        } elseif ($accion === 'crear' || $accion === 'modificar') {
            // conservar lo que el usuario escribió
            $nombreForm = leerNombre($_POST['nombre'] ?? null);

            $editarId = null;
            if ($accion === 'modificar') {
                $editarId = idValido($_POST['id'] ?? null);
                if ($editarId === null) {
                    $mensaje = 'Identificador de marca inválido.'; $tipo = 'error';
                }
            }

            // ---- validación del lado del servidor ----
            $error = null;
            if ($tipo !== 'error') {
                $error = validarNombre($nombreForm, $marca, $editarId);
                if ($error !== null) { $mensaje = $error; $tipo = 'error'; }
            }

            if ($tipo !== 'error') {
                try {
                    if ($accion === 'crear') {
                        if ($marca->crear($nombreForm)) {
                            flash('Marca creada correctamente.', 'exito', $base);
                        }
                        $mensaje = 'No se pudo crear la marca. Revisá los datos (nombre repetido o inválido).';
                        $tipo = 'error';
                    } else {
                        if ($marca->obtenerPorId($editarId) === null) {
                            $mensaje = 'Identificador de marca inválido.'; $tipo = 'error';
                        } elseif ($marca->modificar($editarId, $nombreForm)) {
                            flash('Marca modificada correctamente.', 'exito', $base);
                        } else {
                            $mensaje = 'No se pudo modificar la marca. Revisá los datos (nombre repetido o inválido).';
                            $tipo = 'error';
                        }
                    }
                } catch (PDOException $e) {
                    $mensaje = 'No se pudo guardar la marca.'; $tipo = 'error';
                } catch (RuntimeException $e) {
                    $mensaje = 'No se pudo guardar la marca.'; $tipo = 'error';
                }
            }
            // sin redirect en error: re-render conservando lo ingresado
        }
    }

    // ---- datos para el listado ----
    $filas = $marca->obtenerTodas();

    // si venimos a modificar sin error, precargar desde BD (id estricto, arrays rechazados)
    // `editar` presente pero INVÁLIDO o INEXISTENTE -> mensaje de error; ausente/'' -> no hace nada
    if ($editarId === null) {
        $editarRaw = $_GET['editar'] ?? null;
        $editarPresente = array_key_exists('editar', $_GET) && $editarRaw !== '' && !is_array($editarRaw);
        $editarGet = idValido($editarRaw);

        if (is_array($editarRaw)) {
            $mensaje = 'Identificador de marca inválido.'; $tipo = 'error';
        } elseif ($editarPresente) {
            if ($editarGet === null) {
                $mensaje = 'Identificador de marca inválido.'; $tipo = 'error';
            } else {
                $edit = $marca->obtenerPorId($editarGet);
                if ($edit === null) {
                    $mensaje = 'Marca no encontrada.'; $tipo = 'error';
                } else {
                    $editarId = $editarGet;
                    if (!($_SERVER['REQUEST_METHOD'] === 'POST' && $tipo === 'error')) {
                        $nombreForm = $edit['nombre'];
                    }
                }
            }
        }
    }

} catch (PDOException $e) {
    $mensaje = 'Ocurrió un error al acceder a los datos.'; $tipo = 'error';
    $filas = [];
} catch (RuntimeException $e) {
    $mensaje = 'Ocurrió un error al acceder a los datos.'; $tipo = 'error';
    $filas = [];
}

require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/sidebar.php';

?>

<h1>Marcas</h1>

<?php require __DIR__ . '/../alert.php'; ?>

<h2><?php echo $editarId !== null ? 'Modificar marca' : 'Alta'; ?></h2>

<form method="post" action="marcas.php">
    <input type="hidden" name="accion" value="<?php echo $editarId !== null ? 'modificar' : 'crear'; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

    <?php if ($editarId !== null): ?>
        <input type="hidden" name="id" value="<?php echo (int) $editarId; ?>">
    <?php endif; ?>

    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" maxlength="100" required
           value="<?php echo htmlspecialchars($nombreForm, ENT_QUOTES, 'UTF-8'); ?>">

    <button type="submit">Guardar</button>
    <?php if ($editarId !== null): ?>
        <a href="marcas.php">Cancelar</a>
    <?php endif; ?>
</form>

<h2>Listado</h2>
<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Marca</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($filas)): ?>
        <tr><td colspan="3">No hay marcas para mostrar.</td></tr>
    <?php else: foreach ($filas as $fila): ?>
        <tr>
            <td><?php echo htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo ((int) $fila['activo'] === 1) ? 'Activo' : 'Inactivo'; ?></td>
            <td>
                <a href="marcas.php?editar=<?php echo (int) $fila['id']; ?>">Modificar</a>

                <form method="post" action="marcas.php" style="display:inline">
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="id" value="<?php echo (int) $fila['id']; ?>">
                    <input type="hidden" name="activo" value="<?php echo ((int) $fila['activo'] === 1) ? '0' : '1'; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit"><?php echo ((int) $fila['activo'] === 1) ? 'Inactivar' : 'Activar'; ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/inc/footer.php'; ?>

<?php

// --- helpers simples (sin SQL) ---

// id estricto: entero positivo; rechaza arrays/bool/null/no numérico/junk; SIN cast silencioso. null si inválido.
function idValido($valor): ?int
{
    if ($valor === null || is_array($valor) || is_bool($valor)) {
        return null;
    }
    if (!is_int($valor) && !is_string($valor)) {
        return null;
    }

    // FILTER_VALIDATE_INT + min_range=1: rechaza '1.5','1e3','1abc','xyz','+1','-1','0' y DESBORDAMIENTOS; sin cast silencioso.
    $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $n === false ? null : $n;
}

function leerNombre($valor): string
{
    return is_string($valor) ? trim($valor) : '';
}

// nombre obligatorio + longitud <=100 + no repetido; null si ok, string error si no
function validarNombre(string $nombre, Marca $marca, ?int $idExcluir): ?string
{
    if ($nombre === '') {
        return 'El nombre es obligatorio.';
    }
    if (mb_strlen($nombre, 'UTF-8') > 100) {
        return 'El nombre no puede superar los 100 caracteres.';
    }
    if ($marca->existeNombre($nombre, $idExcluir)) {
        return 'Ya existe una marca con ese nombre.';
    }
    return null;
}

// guarda mensaje flash, redirecciona (PRG) y corta
function flash(string $mensaje, string $tipo, string $base): void
{
    $_SESSION['flash_mensaje'] = $mensaje;
    $_SESSION['flash_tipo'] = $tipo;
    header('Location: ' . $base);
    exit;
}
