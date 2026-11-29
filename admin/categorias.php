<?php

// admin/categorias.php — ABM de categorías y subcategorías (instancia 2).
// Sin SQL aquí: todo el acceso a datos pasa por la clase Categoria.
// Bajas lógicas (activo). No se borra nada. No se implementa autenticación.
// PRG (Post/Redirect/Get) + flash en sesión para evitar reenvío de formularios.
// Protección CSRF: token de sesión + random_bytes + hash_equals en TODO POST.
// Identificadores estrictos: sin cast silencioso, rechazando arrays; estado estricto 0/1.
// Errores: se capturan PDOException (consultas) y RuntimeException (ej. conexión de database()).

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelos/Categoria.php';

// ---- token CSRF (sesión existente; no es autenticación) ----
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// valores por defecto del formulario
$nombreForm = '';
$padreForm = null;
$editarId = null;

$mensaje = '';
$tipo = 'exito';

// contexto por defecto por si hay error de conexión
$filas = []; $principales = []; $padre = null; $padreId = null;

try {
    $categoria = new Categoria();   // database() puede lanzar RuntimeException

    // ---- mensaje flash tras un redirect (PRG) ----
    if (isset($_SESSION['flash_mensaje'])) {
        $mensaje = $_SESSION['flash_mensaje'];
        $tipo = isset($_SESSION['flash_tipo']) ? $_SESSION['flash_tipo'] : 'exito';
        unset($_SESSION['flash_mensaje'], $_SESSION['flash_tipo']);
    }

    // ---- contexto: listado de principales o de subcategorías (GET estricto) ----
    $padreId = idValido($_GET['padre'] ?? null);   // arrays rechazados; inválido -> null; sin cast silencioso

    // ---- procesar POST (acciones que modifican datos) ----
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';
        if (!is_string($accion)) { $accion = ''; }

        // volver al mismo contexto tras redirect (estricto)
        $volverPadre = idValido($_POST['padre_actual'] ?? null);
        $base = redirect_base($volverPadre);

        // ==== protección CSRF: validar token ANTES de cualquier modificación ====
        $tokenCsrf = $_POST['csrf_token'] ?? null;
        $csrfOk = is_string($tokenCsrf)
               && !is_array($tokenCsrf)
               && hash_equals($_SESSION['csrf_token'], $tokenCsrf);

        if (!$csrfOk) {
            http_response_code(403);   // token CSRF inválido/ausente; sin escritura; mantiene alerta de error; no altera PRG
            $mensaje = 'Solicitud no válida (verificación de seguridad). Volvé a intentar.';
            $tipo = 'error';
            // no se modifica ningún registro
        } elseif ($accion === 'cambiar_estado') {
            // baja lógica: activar / inactivar
            $id = idValido($_POST['id'] ?? null);              // estricto, sin cast; arrays rechazados
            $activoRaw = $_POST['activo'] ?? null;

            // estado estricto: SOLAMENTE 0 o 1
            $activoOk = ($activoRaw === '1' || $activoRaw === 1 || $activoRaw === '0' || $activoRaw === 0)
                        && !is_array($activoRaw);

            if ($id === null || $categoria->obtenerPorId($id) === null) {
                flash('Identificador de categoría inválido.', 'error', $base);
            }
            if (!$activoOk) {
                flash('Estado inválido. Solo se permiten los valores 0 (inactivo) o 1 (activo).', 'error', $base);
            }

            $activo = ($activoRaw === '1' || $activoRaw === 1) ? 1 : 0;

            try {
                if ($categoria->cambiarEstado($id, $activo)) {
                    flash($activo ? 'Categoría activada correctamente.' : 'Categoría inactivada correctamente.', 'exito', $base);
                }
                flash('No se pudo cambiar el estado de la categoría.', 'error', $base);
            } catch (PDOException $e) {
                flash('No se pudo cambiar el estado de la categoría.', 'error', $base);
            } catch (RuntimeException $e) {
                flash('No se pudo cambiar el estado de la categoría.', 'error', $base);
            }
        } elseif ($accion === 'crear' || $accion === 'modificar') {
            // conservar lo que el usuario escribió
            $nombreForm = leerNombre($_POST['nombre'] ?? null);

            // categoría padre opcional: '' -> null (principal); si no va, debe ser id válido
            $padreForm = null;
            $padreRaw = $_POST['categoria_padre_id'] ?? '';
            if (is_array($padreRaw)) {
                $mensaje = 'Categoría padre inválida.'; $tipo = 'error';
            } elseif ($padreRaw !== '' && $padreRaw !== null) {
                $padreIdForm = idValido($padreRaw);
                if ($padreIdForm === null) {
                    $mensaje = 'Categoría padre inválida.'; $tipo = 'error';
                } else {
                    $padreForm = $padreIdForm;
                }
            }

            // identificador estricto al modificar
            $editarId = null;
            if ($accion === 'modificar') {
                $editarId = idValido($_POST['id'] ?? null);
                if ($editarId === null) {
                    $mensaje = 'Identificador de categoría inválido.'; $tipo = 'error';
                }
            }

            // ---- validación del lado del servidor ----
            if ($tipo !== 'error') {
                $error = validarNombre($nombreForm, $categoria, $padreForm, $editarId);
                if ($error !== null) {
                    $mensaje = $error; $tipo = 'error';
                }
            }

            if ($tipo !== 'error') {
                try {
                    if ($accion === 'crear') {
                        if ($categoria->crear($nombreForm, $padreForm)) {
                            flash('Categoría creada correctamente.', 'exito', redirect_base($padreForm));
                        }
                        $mensaje = 'No se pudo crear la categoría. Revisá los datos (nombre repetido o categoría padre inválida).';
                        $tipo = 'error';
                    } else {
                        if ($categoria->obtenerPorId($editarId) === null) {
                            $mensaje = 'Identificador de categoría inválido.'; $tipo = 'error';
                        } elseif ($categoria->modificar($editarId, $nombreForm, $padreForm)) {
                            flash('Categoría modificada correctamente.', 'exito', redirect_base($padreForm));
                        } else {
                            $mensaje = 'No se pudo modificar la categoría. Revisá los datos (no repetido, padre válido, sin ciclos ni niveles extra).';
                            $tipo = 'error';
                        }
                    }
                } catch (PDOException $e) {
                    $mensaje = 'No se pudo guardar la categoría.'; $tipo = 'error';
                } catch (RuntimeException $e) {
                    $mensaje = 'No se pudo guardar la categoría.'; $tipo = 'error';
                }
            }
            // sin redirect en error: re-render conservando lo ingresado
        }
    }

    // ---- datos para el listado ----
    $padre = null;
    if ($padreId !== null) {
        $padre = $categoria->obtenerPorId($padreId);
        if ($padre === null || $padre['categoria_padre_id'] !== null) {
            $padreId = null; $padre = null;
        }
    }

    $filas = ($padreId !== null) ? $categoria->obtenerSubcategorias($padreId) : $categoria->obtenerPrincipales();
    $principales = $categoria->obtenerPrincipales();   // posibles padres (solo principales)

    // si venimos a modificar sin error, precargar desde BD (id estricto, arrays rechazados)
    if ($editarId === null) {
        $editarGet = idValido($_GET['editar'] ?? null);
        if ($editarGet !== null) { $editarId = $editarGet; }
    }
    if ($editarId !== null) {
        $edit = $categoria->obtenerPorId($editarId);
        if ($edit !== null) {
            // conservar lo ingresado si falló; si no, precargar
            if (!($_SERVER['REQUEST_METHOD'] === 'POST' && $tipo === 'error')) {
                $nombreForm = $edit['nombre'];
                $padreForm = $edit['categoria_padre_id'] === null ? null : (int) $edit['categoria_padre_id'];
            }
        } else {
            $editarId = null;
        }
    }

    // contexto preseleccionado de padre (alta desde listado de subcategorías)
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $padreForm === null && $padreId !== null && $editarId === null) {
        $padreForm = $padreId;
    }

} catch (PDOException $e) {
    $mensaje = 'Ocurrió un error al acceder a los datos.'; $tipo = 'error';
    $filas = []; $principales = []; $padre = null; $padreId = null;
} catch (RuntimeException $e) {
    // incluye RuntimeException de database() (conexión); sin detalles técnicos
    $mensaje = 'Ocurrió un error al acceder a los datos.'; $tipo = 'error';
    $filas = []; $principales = []; $padre = null; $padreId = null;
}

require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/sidebar.php';

?>

<h1>Categorías</h1>

<?php require __DIR__ . '/../alert.php'; ?>

<?php if ($padreId !== null && $padre !== null): ?>
    <p>
        Subcategorías de <strong><?php echo htmlspecialchars($padre['nombre'], ENT_QUOTES, 'UTF-8'); ?></strong>
        <a href="categorias.php">Volver al listado principal</a>
    </p>
<?php endif; ?>

<?php
    $formAction = 'categorias.php' . ($padreId !== null ? '?padre=' . (int) $padreId : '');
    $padreActual = $padreId;
?>

<h2><?php echo $editarId !== null ? 'Modificar categoría' : 'Alta'; ?></h2>

<form method="post" action="<?php echo htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="accion" value="<?php echo $editarId !== null ? 'modificar' : 'crear'; ?>">
    <input type="hidden" name="padre_actual" value="<?php echo $padreActual !== null ? (int) $padreActual : ''; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

    <?php if ($editarId !== null): ?>
        <input type="hidden" name="id" value="<?php echo (int) $editarId; ?>">
    <?php endif; ?>

    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" maxlength="100" required
           value="<?php echo htmlspecialchars($nombreForm, ENT_QUOTES, 'UTF-8'); ?>">

    <label for="categoria_padre_id">Categoría padre</label>
    <select id="categoria_padre_id" name="categoria_padre_id">
        <option value="">Sin categoría padre (categoría principal)</option>
        <?php foreach ($principales as $p): ?>
            <?php
                if ($editarId !== null && (int) $p['id'] === (int) $editarId) { continue; }  // excluir categoría actual
                $sel = ($padreForm !== null && (int) $padreForm === (int) $p['id']) ? ' selected' : '';
            ?>
            <option value="<?php echo (int) $p['id']; ?>"<?php echo $sel; ?>>
                <?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Guardar</button>
    <?php if ($editarId !== null): ?>
        <a href="categorias.php<?php echo $padreId !== null ? '?padre=' . (int) $padreId : ''; ?>">Cancelar</a>
    <?php endif; ?>
</form>

<h2>Listado</h2>
<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Padre</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($filas)): ?>
        <tr><td colspan="4">No hay categorías para mostrar.</td></tr>
    <?php else: foreach ($filas as $fila): ?>
        <tr>
            <td><?php echo htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td>
                <?php
                    if ($padreId !== null && $padre !== null) {
                        echo htmlspecialchars($padre['nombre'], ENT_QUOTES, 'UTF-8');
                    } else {
                        echo '-';
                    }
                ?>
            </td>
            <td><?php echo ((int) $fila['activo'] === 1) ? 'Activo' : 'Inactivo'; ?></td>
            <td>
                <?php if ($padreId === null): ?>
                    <a href="categorias.php?padre=<?php echo (int) $fila['id']; ?>">Ver subcategorías</a>
                <?php endif; ?>

                <a href="categorias.php?editar=<?php echo (int) $fila['id']; ?><?php echo $padreId !== null ? '&padre=' . (int) $padreId : ''; ?>">Modificar</a>

                <form method="post" action="categorias.php" style="display:inline">
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="id" value="<?php echo (int) $fila['id']; ?>">
                    <input type="hidden" name="activo" value="<?php echo ((int) $fila['activo'] === 1) ? '0' : '1'; ?>">
                    <input type="hidden" name="padre_actual" value="<?php echo $padreId !== null ? (int) $padreId : ''; ?>">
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

// id estricto: entero positivo; rechaza arrays/bool/null/no-numéricos/junk; SIN cast silencioso. null si inválido.
function idValido($valor): ?int
{
    if ($valor === null || is_array($valor) || is_bool($valor)) {
        return null;
    }
    if (is_int($valor)) {
        return $valor > 0 ? $valor : null;
    }
    if (!is_string($valor)) {
        return null;                 // float, objeto, etc.
    }
    $valor = trim($valor);
    if ($valor === '' || !ctype_digit($valor)) {
        return null;                 // '1abc', '1.5', '-1', '+1', '0x1', 'xyz', '' ...
    }
    $n = (int) $valor;               // ya sabemos que es dígito
    return $n > 0 ? $n : null;
}

// nombre: string; arrays -> '' (no se acepta array)
function leerNombre($valor): string
{
    if (!is_string($valor)) {
        return '';
    }
    return trim($valor);
}

// nombre obligatorio + longitud <=100 + no repetido dentro del mismo padre; null si ok, string error si no
function validarNombre(string $nombre, Categoria $categoria, ?int $padreId, ?int $idExcluir): ?string
{
    if ($nombre === '') {
        return 'El nombre es obligatorio.';
    }
    if (mb_strlen($nombre, 'UTF-8') > 100) {
        return 'El nombre no puede superar los 100 caracteres.';
    }
    if ($categoria->existeNombre($nombre, $padreId, $idExcluir)) {
        return 'Ya existe una categoría con ese nombre dentro del mismo padre.';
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

// URL de redirect tras operación, manteniendo el contexto (listado padre / subcategorías)
function redirect_base(?int $padreId): string
{
    global $base_url;
    $url = (isset($base_url) ? $base_url : '') . '/admin/categorias.php';
    if ($padreId !== null && $padreId > 0) {
        $url .= '?padre=' . $padreId;
    }
    return $url;
}
