<?php

// admin/comentarios.php — Moderación de comentarios (instancia 2).
// Sin SQL aquí: todo el acceso a datos pasa por Comentario (+ Producto).
// Solo aprobar/desaprobar (aprobado). No se crea, no se edita texto/email/ranking/fecha/ip, no se borra.
// PRG + flash en sesión. Protección CSRF en todo POST. ids estrictos. errores PDOException + RuntimeException.

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelos/Comentario.php';
require_once __DIR__ . '/../modelos/Producto.php';

// ---- token CSRF ----
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// ---- filtros (GET estricto) ----
$filtroProducto = idValido($_GET['producto'] ?? null);
$filtroEstado = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : 'todos';
$aprobado = null;
if ($filtroEstado === 'aprobados') { $aprobado = 1; }
elseif ($filtroEstado === 'no_aprobados') { $aprobado = 0; }   // aprobado=0 distinto de null sin filtro

$mensaje = null;   // null -> no alerta vacía
$tipo = 'exito';
$filas = []; $productos = [];

try {
    $comentario = new Comentario();
    $producto = new Producto();

    // flash
    if (isset($_SESSION['flash_mensaje'])) {
        $mensaje = $_SESSION['flash_mensaje'];
        $tipo = isset($_SESSION['flash_tipo']) ? $_SESSION['flash_tipo'] : 'exito';
        unset($_SESSION['flash_mensaje'], $_SESSION['flash_tipo']);
    }

    // ---- procesar POST (aprobar/desaprobar) ----
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';
        if (!is_string($accion)) { $accion = ''; }

        // contexto de filtros tras redirect
        $fProducto = idValido($_POST['filtro_producto'] ?? null);
        $fEstado = (isset($_POST['filtro_estado']) && is_string($_POST['filtro_estado'])) ? $_POST['filtro_estado'] : 'todos';
        $base = (isset($base_url) ? $base_url : '') . '/admin/comentarios.php' . filtroQuery($fProducto, $fEstado);

        // CSRF ANTES de modificar
        $tokenCsrf = $_POST['csrf_token'] ?? null;
        $csrfOk = is_string($tokenCsrf) && !is_array($tokenCsrf) && hash_equals($_SESSION['csrf_token'], $tokenCsrf);

        if (!$csrfOk) {
            http_response_code(403);   // token CSRF inválido/ausente; sin escritura; mantiene alerta de error; no altera PRG
            $mensaje = 'Solicitud no válida (verificación de seguridad). Volvé a intentar.'; $tipo = 'error';
        } elseif ($accion === 'cambiar_aprobacion') {
            $id = idValido($_POST['id'] ?? null);              // estricto, sin cast; arrays rechazados
            $aprobadoRaw = $_POST['aprobado'] ?? null;

            // estado estricto: SOLAMENTE 0 o 1
            $aprobadoOk = ($aprobadoRaw === '1' || $aprobadoRaw === 1 || $aprobadoRaw === '0' || $aprobadoRaw === 0) && !is_array($aprobadoRaw);

            if ($id === null || $comentario->obtenerPorId($id) === null) { flash('Identificador de comentario inválido.', 'error', $base); }
            if (!$aprobadoOk) { flash('Estado inválido. Solo se permiten los valores 0 (no aprobado) o 1 (aprobado).', 'error', $base); }

            $aprobadoVal = ($aprobadoRaw === '1' || $aprobadoRaw === 1) ? 1 : 0;

            try {
                if ($comentario->cambiarAprobacion($id, $aprobadoVal)) {
                    flash($aprobadoVal ? 'Comentario aprobado correctamente.' : 'Comentario desaprobado correctamente.', 'exito', $base);
                }
                flash('No se pudo cambiar la aprobación del comentario.', 'error', $base);
            } catch (PDOException $e) { flash('No se pudo cambiar la aprobación del comentario.', 'error', $base); }
              catch (RuntimeException $e) { flash('No se pudo cambiar la aprobación del comentario.', 'error', $base); }
        }
    }

    // ---- listado (filtros combinables; fecha DESC; incluye pendientes + productos inactivos) ----
    $filas = $comentario->obtenerTodos($filtroProducto, $aprobado);
    $productos = $producto->obtenerTodos();   // para el filtro por producto (todos, incl. inactivos)

} catch (PDOException $e) { $mensaje = 'Ocurrió un error al acceder a los datos.'; $tipo = 'error'; $filas = []; }
  catch (RuntimeException $e) { $mensaje = 'Ocurrió un error al acceder a los datos.'; $tipo = 'error'; $filas = []; }

require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/sidebar.php';

$esc = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<h1>Comentarios</h1>

<?php require __DIR__ . '/../alert.php'; ?>

<?php if ($filtroProducto !== null): ?>
    <p><a href="comentarios.php">Volver al listado de comentarios</a> ·
       <a href="productos.php">Volver al listado de productos</a></p>
<?php endif; ?>

<form method="get" action="comentarios.php">
    <label for="producto">Producto</label>
    <select id="producto" name="producto">
        <option value="">Todos</option>
        <?php foreach ($productos as $p): $sel = ($filtroProducto !== null && (int) $filtroProducto === (int) $p['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $p['id']; ?>"<?php echo $sel; ?>><?php echo $esc($p['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="estado">Estado</label>
    <select id="estado" name="estado">
        <option value="todos" <?php echo $filtroEstado === 'todos' ? 'selected' : ''; ?>>Todos</option>
        <option value="aprobados" <?php echo $filtroEstado === 'aprobados' ? 'selected' : ''; ?>>Aprobados</option>
        <option value="no_aprobados" <?php echo $filtroEstado === 'no_aprobados' ? 'selected' : ''; ?>>No aprobados</option>
    </select>

    <button type="submit">Filtrar</button>
    <a href="comentarios.php">Limpiar filtros</a>
</form>

<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Comentario</th>
            <th>Email</th>
            <th>Ranking</th>
            <th>Fecha</th>
            <th>Producto</th>
            <th>Estado</th>
            <th>Acción</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($filas)): ?>
        <tr><td colspan="7">No hay comentarios para mostrar.</td></tr>
    <?php else: foreach ($filas as $c): ?>
        <tr>
            <td><?php echo $esc($c['comentario']); ?></td>
            <td><?php echo $esc($c['email']); ?></td>
            <td><?php echo (int) $c['ranking']; ?>/5</td>
            <td><?php echo $esc($c['fecha_creacion']); ?></td>
            <td><?php echo $esc($c['producto_nombre']); ?></td>
            <td><?php echo ((int) $c['aprobado'] === 1) ? 'Aprobado' : 'No aprobado'; ?></td>
            <td>
                <form method="post" action="comentarios.php<?php echo $filtroProducto !== null ? '?producto=' . (int) $filtroProducto . '&estado=' . $esc($filtroEstado) : '?estado=' . $esc($filtroEstado); ?>" style="display:inline">
                    <input type="hidden" name="accion" value="cambiar_aprobacion">
                    <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
                    <input type="hidden" name="aprobado" value="<?php echo ((int) $c['aprobado'] === 1) ? '0' : '1'; ?>">
                    <input type="hidden" name="filtro_producto" value="<?php echo $filtroProducto !== null ? (int) $filtroProducto : ''; ?>">
                    <input type="hidden" name="filtro_estado" value="<?php echo $esc($filtroEstado); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $esc($csrfToken); ?>">
                    <button type="submit"><?php echo ((int) $c['aprobado'] === 1) ? 'Desaprobar' : 'Aprobar'; ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/inc/footer.php'; ?>

<?php

// id estricto: entero positivo; rechaza arrays/bool/null/no numérico/junk; FILTER_VALIDATE_INT; sin cast silencioso.
function idValido($valor): ?int
{
    if ($valor === null || is_array($valor) || is_bool($valor)) return null;
    if (!is_int($valor) && !is_string($valor)) return null;
    $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $n === false ? null : $n;
}

function filtroQuery(?int $producto, string $estado): string
{
    $q = [];
    if ($producto !== null) { $q[] = 'producto=' . $producto; }
    if ($estado !== 'todos') { $q[] = 'estado=' . $estado; }
    return empty($q) ? '' : '?' . implode('&', $q);
}

// guarda mensaje flash, redirecciona (PRG) y corta
function flash(string $mensaje, string $tipo, string $base): void
{
    $_SESSION['flash_mensaje'] = $mensaje;
    $_SESSION['flash_tipo'] = $tipo;
    header('Location: ' . $base);
    exit;
}
