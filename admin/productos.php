<?php

// admin/productos.php — ABM de productos (instancia 2).
// Sin SQL aquí: todo el acceso a datos pasa por Producto (+ Categoria + Marca).
// Bajas lógicas (activo). No se borra nada. No se implementa autenticación.
// PRG + flash en sesión. Protección CSRF en todo POST. ids estrictos. errores PDOException + RuntimeException.
// Imagen: selector de archivos EXISTENTES en assets/img (validado); sin subida física todavía.
// (Acceso a comentarios del producto: PENDIENTE hasta el módulo de comentarios.)

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelos/Producto.php';
require_once __DIR__ . '/../modelos/Categoria.php';
require_once __DIR__ . '/../modelos/Marca.php';

// ---- token CSRF ----
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// ---- imágenes disponibles (archivos reales en assets/img; sin rutas externas/arbitrarias) ----
$imagenes = imagenesDisponibles();

// ---- filtros (GET estricto) ----
$filtroCategoria = idValido($_GET['categoria'] ?? null);
$filtroSubcategoria = idValido($_GET['subcategoria'] ?? null);

// ---- formulario por defecto ----
$editarId = null;
$nombreForm = '';
$descripcionForm = '';
$modeloForm = '';
$precioForm = '';
$categoriaForm = null;
$subcategoriaForm = null;
$marcaForm = null;
$imagenForm = $imagenes[0] ?? '';
$destacadoForm = 0;
$activoForm = 1;

$mensaje = null;   // null -> no alerta vacía
$tipo = 'exito';

$filas = []; $categorias = []; $marcas = []; $subcategoriasFiltro = [];

try {
    $producto = new Producto();
    $categoria = new Categoria();
    $marca = new Marca();

    $categorias = $categoria->obtenerTodas();          // para selects (incl. inactivas en admin)
    $marcas = $marca->obtenerTodas();

    // flash
    if (isset($_SESSION['flash_mensaje'])) {
        $mensaje = $_SESSION['flash_mensaje'];
        $tipo = isset($_SESSION['flash_tipo']) ? $_SESSION['flash_tipo'] : 'exito';
        unset($_SESSION['flash_mensaje'], $_SESSION['flash_tipo']);
    }

    // subcategorías de la categoría principal seleccionada (filtro)
    if ($filtroCategoria !== null) {
        $subcategoriasFiltro = $categoria->obtenerSubcategorias($filtroCategoria);
    }

    // si se pasan ambas, la subcategoría debe corresponder a la principal; se delega a Producto::obtenerTodos
    // (sub no corresponde / inexistente -> sin resultados), no se convierte silenciosamente en otro filtro.

    // ---- procesar POST ----
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';
        if (!is_string($accion)) { $accion = ''; }

        // contexto de filtros tras redirect
        $fCategoria = idValido($_POST['filtro_categoria'] ?? null);
        $fSubcategoria = idValido($_POST['filtro_subcategoria'] ?? null);
        $base = (isset($base_url) ? $base_url : '') . '/admin/productos.php' . filtroQuery($fCategoria, $fSubcategoria);

        // CSRF ANTES de modificar
        $tokenCsrf = $_POST['csrf_token'] ?? null;
        $csrfOk = is_string($tokenCsrf) && !is_array($tokenCsrf) && hash_equals($_SESSION['csrf_token'], $tokenCsrf);

        if (!$csrfOk) {
            $mensaje = 'Solicitud no válida (verificación de seguridad). Volvé a intentar.'; $tipo = 'error';
        } elseif ($accion === 'cambiar_estado') {
            $id = idValido($_POST['id'] ?? null);
            $activoRaw = $_POST['activo'] ?? null;
            $activoOk = ($activoRaw === '1' || $activoRaw === 1 || $activoRaw === '0' || $activoRaw === 0) && !is_array($activoRaw);

            if ($id === null || $producto->obtenerPorId($id) === null) { flash('Identificador de producto inválido.', 'error', $base); }
            if (!$activoOk) { flash('Estado inválido. Solo se permiten los valores 0 (inactivo) o 1 (activo).', 'error', $base); }

            $activo = ($activoRaw === '1' || $activoRaw === 1) ? 1 : 0;
            try {
                if ($producto->cambiarEstado($id, $activo)) {
                    flash($activo ? 'Producto activado correctamente.' : 'Producto inactivado correctamente.', 'exito', $base);
                }
                flash('No se pudo cambiar el estado del producto.', 'error', $base);
            } catch (PDOException $e) { flash('No se pudo cambiar el estado del producto.', 'error', $base); }
              catch (RuntimeException $e) { flash('No se pudo cambiar el estado del producto.', 'error', $base); }
        } elseif ($accion === 'crear' || $accion === 'modificar') {
            // conservar lo ingresado
            $nombreForm = leerTexto($_POST['nombre'] ?? null);
            $descripcionForm = leerTexto($_POST['descripcion'] ?? null);
            $modeloForm = leerTexto($_POST['modelo'] ?? null);
            $precioForm = isset($_POST['precio']) && !is_array($_POST['precio']) ? (string) $_POST['precio'] : '';
            $marcaForm = idValido($_POST['marca_id'] ?? null);
            $categoriaForm = idValido($_POST['categoria_id'] ?? null);
            $subcategoriaForm = idValido($_POST['subcategoria_id'] ?? null);
            $imagenForm = leerTexto($_POST['imagen'] ?? null);
            $destacadoForm = (isset($_POST['destacado']) && (string) $_POST['destacado'] === '1') ? 1 : 0;

            $editarId = null;
            if ($accion === 'modificar') {
                $editarId = idValido($_POST['id'] ?? null);
                if ($editarId === null) { $mensaje = 'Identificador de producto inválido.'; $tipo = 'error'; }
            }

            // validación servidor
            $error = null;
            if ($tipo !== 'error') {
                $error = validarProducto($nombreForm, $descripcionForm, $modeloForm, $precioForm, $marcaForm, $categoriaForm, $subcategoriaForm, $imagenForm, $destacadoForm, $imagenes, $categoria, $marca);
                if ($error !== null) { $mensaje = $error; $tipo = 'error'; }
            }

            if ($tipo !== 'error') {
                $categoriaEfectiva = $subcategoriaForm ?? $categoriaForm;   // producto en principal o sub
                try {
                    if ($accion === 'crear') {
                        if ($producto->crear($nombreForm, $descripcionForm, $precioForm, $categoriaEfectiva, $marcaForm, $imagenForm, $modeloForm === '' ? null : $modeloForm, $destacadoForm)) {
                            flash('Producto creado correctamente.', 'exito', $base);
                        }
                        $mensaje = 'No se pudo crear el producto. Revisá los datos.'; $tipo = 'error';
                    } else {
                        if ($producto->obtenerPorId($editarId) === null) {
                            $mensaje = 'Identificador de producto inválido.'; $tipo = 'error';
                        } elseif ($producto->modificar($editarId, $nombreForm, $descripcionForm, $precioForm, $categoriaEfectiva, $marcaForm, $imagenForm, $modeloForm === '' ? null : $modeloForm, $destacadoForm)) {
                            flash('Producto modificado correctamente.', 'exito', $base);
                        } else {
                            $mensaje = 'No se pudo modificar el producto. Revisá los datos.'; $tipo = 'error';
                        }
                    }
                } catch (PDOException $e) { $mensaje = 'No se pudo guardar el producto.'; $tipo = 'error'; }
                  catch (RuntimeException $e) { $mensaje = 'No se pudo guardar el producto.'; $tipo = 'error'; }
            }
        }
    }

    // ---- listado (filtros cat + subcat; incluye inactivos; no duplica) ----
    $filas = $producto->obtenerTodos($filtroCategoria, $filtroSubcategoria);

    // `editar` GET estricto + precarga (conserva lo ingresado si hubo error en POST)
    if ($editarId === null) {
        $editarRaw = $_GET['editar'] ?? null;
        $editarGet = idValido($editarRaw);
        if (is_array($editarRaw)) {
            $mensaje = 'Identificador de producto inválido.'; $tipo = 'error';
        } elseif (array_key_exists('editar', $_GET) && $editarRaw !== '') {
            if ($editarGet === null) { $mensaje = 'Identificador de producto inválido.'; $tipo = 'error'; }
            else {
                $edit = $producto->obtenerPorId($editarGet);
                if ($edit === null) { $mensaje = 'Producto no encontrado.'; $tipo = 'error'; }
                elseif (!($_SERVER['REQUEST_METHOD'] === 'POST' && $tipo === 'error')) {
                    $editarId = $editarGet;
                    $nombreForm = $edit['nombre'];
                    $descripcionForm = $edit['descripcion'];
                    $modeloForm = $edit['modelo'] ?? '';
                    $precioForm = (string) $edit['precio'];
                    $imagenForm = $edit['imagen'];
                    $destacadoForm = ((int) $edit['destacado'] === 1) ? 1 : 0;
                    $activoForm = ((int) $edit['activo'] === 1) ? 1 : 0;
                    // separar principal + subcategoría
                    $catId = (int) $edit['categoria_id'];
                    $catInfo = $categoria->obtenerPorId($catId);
                    if ($catInfo !== null && $catInfo['categoria_padre_id'] !== null) {
                        $categoriaForm = (int) $catInfo['categoria_padre_id'];
                        $subcategoriaForm = $catId;
                    } else {
                        $categoriaForm = $catId;
                        $subcategoriaForm = null;
                    }
                    $marcaForm = (int) $edit['marca_id'];
                }
            }
        }
    }

} catch (PDOException $e) { $mensaje = 'Ocurrió un error al acceder a los datos.'; $tipo = 'error'; $filas = []; }
  catch (RuntimeException $e) { $mensaje = 'Ocurrió un error al acceder a los datos.'; $tipo = 'error'; $filas = []; }

require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/sidebar.php';

$esc = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<h1>Productos</h1>

<?php require __DIR__ . '/../alert.php'; ?>

<h2><?php echo $editarId !== null ? 'Modificar producto' : 'Alta'; ?></h2>

<form method="post" action="productos.php<?php echo $filtroCategoria !== null ? '?categoria=' . (int) $filtroCategoria . ($filtroSubcategoria !== null ? '&subcategoria=' . (int) $filtroSubcategoria : '') : ''; ?>">
    <input type="hidden" name="accion" value="<?php echo $editarId !== null ? 'modificar' : 'crear'; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $esc($csrfToken); ?>">
    <input type="hidden" name="filtro_categoria" value="<?php echo $filtroCategoria !== null ? (int) $filtroCategoria : ''; ?>">
    <input type="hidden" name="filtro_subcategoria" value="<?php echo $filtroSubcategoria !== null ? (int) $filtroSubcategoria : ''; ?>">
    <?php if ($editarId !== null): ?>
        <input type="hidden" name="id" value="<?php echo (int) $editarId; ?>">
    <?php endif; ?>

    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" maxlength="150" required value="<?php echo $esc($nombreForm); ?>">

    <label for="descripcion">Descripción</label>
    <textarea id="descripcion" name="descripcion" required><?php echo $esc($descripcionForm); ?></textarea>

    <label for="modelo">Modelo (opcional)</label>
    <input type="text" id="modelo" name="modelo" maxlength="100" value="<?php echo $esc($modeloForm); ?>">

    <label for="precio">Precio</label>
    <input type="number" id="precio" name="precio" min="0.01" step="0.01" max="99999999.99" required value="<?php echo $esc($precioForm); ?>">

    <label for="categoria_id">Categoría</label>
    <select id="categoria_id" name="categoria_id" required>
        <option value="">Seleccionar</option>
        <?php foreach ($categorias as $c): if ($c['categoria_padre_id'] !== null) continue; // principales
            $sel = ($categoriaForm !== null && (int) $categoriaForm === (int) $c['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $c['id']; ?>"<?php echo $sel; ?>><?php echo $esc($c['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="subcategoria_id">Subcategoría (opcional)</label>
    <select id="subcategoria_id" name="subcategoria_id">
        <option value="">-- categoría principal --</option>
        <?php
            // subcategorías disponibles (de la base); se filtran por la principal elegida si hay
            foreach ($categorias as $c):
                if ($c['categoria_padre_id'] === null) continue;
                if ($categoriaForm !== null && (int) $c['categoria_padre_id'] !== (int) $categoriaForm) continue;
                $sel = ($subcategoriaForm !== null && (int) $subcategoriaForm === (int) $c['id']) ? ' selected' : '';
        ?>
            <option value="<?php echo (int) $c['id']; ?>"<?php echo $sel; ?>><?php echo $esc($c['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="marca_id">Marca</label>
    <select id="marca_id" name="marca_id" required>
        <option value="">Seleccionar</option>
        <?php foreach ($marcas as $m): $sel = ($marcaForm !== null && (int) $marcaForm === (int) $m['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $m['id']; ?>"<?php echo $sel; ?>><?php echo $esc($m['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="imagen">Imagen (archivos existentes en assets/img)</label>
    <select id="imagen" name="imagen" required>
        <?php foreach ($imagenes as $img): $sel = ($imagenForm === $img) ? ' selected' : ''; ?>
            <option value="<?php echo $esc($img); ?>"<?php echo $sel; ?>><?php echo $esc($img); ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($imagenForm !== ''): ?>
        <img src="<?php echo $esc((isset($base_url) ? $base_url : '') . '/assets/img/' . $imagenForm); ?>" alt="<?php echo $esc($nombreForm); ?>" style="max-width:120px;height:auto;">
    <?php endif; ?>

    <label><input type="checkbox" name="destacado" value="1" <?php echo $destacadoForm === 1 ? 'checked' : ''; ?>> Destacado</label>

    <button type="submit">Guardar</button>
    <?php if ($editarId !== null): ?>
        <a href="productos.php<?php echo $filtroCategoria !== null ? '?categoria=' . (int) $filtroCategoria . ($filtroSubcategoria !== null ? '&subcategoria=' . (int) $filtroSubcategoria : '') : ''; ?>">Cancelar</a>
    <?php endif; ?>
</form>

<h2>Listado</h2>

<form method="get" action="productos.php">
    <label for="categoria">Categoría</label>
    <select id="categoria" name="categoria">
        <option value="">Todas</option>
        <?php foreach ($categorias as $c): if ($c['categoria_padre_id'] !== null) continue; $sel = ($filtroCategoria !== null && (int) $filtroCategoria === (int) $c['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $c['id']; ?>"<?php echo $sel; ?>><?php echo $esc($c['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="subcategoria">Subcategoría</label>
    <select id="subcategoria" name="subcategoria">
        <option value="">Todas</option>
        <?php foreach ($subcategoriasFiltro as $s): $sel = ($filtroSubcategoria !== null && (int) $filtroSubcategoria === (int) $s['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $s['id']; ?>"<?php echo $sel; ?>><?php echo $esc($s['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Filtrar</button>
    <a href="productos.php">Limpiar filtros</a>
</form>

<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Imagen</th>
            <th>Nombre</th>
            <th>Marca</th>
            <th>Categoría</th>
            <th>Subcategoría</th>
            <th>Precio</th>
            <th>Destacado</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($filas)): ?>
        <tr><td colspan="9">No hay productos para mostrar.</td></tr>
    <?php else: foreach ($filas as $p): ?>
        <tr>
            <td><img src="<?php echo $esc((isset($base_url) ? $base_url : '') . '/assets/img/' . $p['imagen']); ?>" alt="<?php echo $esc($p['nombre']); ?>" style="max-width:60px;height:auto;"></td>
            <td><?php echo $esc($p['nombre']); ?></td>
            <td><?php echo $esc($p['marca_nombre']); ?></td>
            <td><?php echo $esc($p['categoria_nombre']); ?></td>
            <td><?php echo $p['categoria_padre_nombre'] !== null ? $esc($p['categoria_padre_nombre']) : '-'; ?></td>
            <td>$<?php echo $esc($p['precio']); ?></td>
            <td><?php echo ((int) $p['destacado'] === 1) ? 'Sí' : 'No'; ?></td>
            <td><?php echo ((int) $p['activo'] === 1) ? 'Activo' : 'Inactivo'; ?></td>
            <td>
                <a href="productos.php?editar=<?php echo (int) $p['id']; ?><?php echo $filtroCategoria !== null ? '&categoria=' . (int) $filtroCategoria : ''; ?><?php echo $filtroSubcategoria !== null ? '&subcategoria=' . (int) $filtroSubcategoria : ''; ?>">Modificar</a>

                <form method="post" action="productos.php<?php echo $filtroCategoria !== null ? '?categoria=' . (int) $filtroCategoria . ($filtroSubcategoria !== null ? '&subcategoria=' . (int) $filtroSubcategoria : '') : ''; ?>" style="display:inline">
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                    <input type="hidden" name="activo" value="<?php echo ((int) $p['activo'] === 1) ? '0' : '1'; ?>">
                    <input type="hidden" name="filtro_categoria" value="<?php echo $filtroCategoria !== null ? (int) $filtroCategoria : ''; ?>">
                    <input type="hidden" name="filtro_subcategoria" value="<?php echo $filtroSubcategoria !== null ? (int) $filtroSubcategoria : ''; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $esc($csrfToken); ?>">
                    <button type="submit"><?php echo ((int) $p['activo'] === 1) ? 'Inactivar' : 'Activar'; ?></button>
                </form>
                <!-- Acceso a comentarios del producto: PENDIENTE hasta el módulo de comentarios -->
                <button type="button" disabled>Ver comentarios</button>
            </td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
</div>

<?php require_once __DIR__ . '/inc/footer.php'; ?>

<?php

// --- helpers simples (sin SQL) ---

function idValido($valor): ?int
{
    if ($valor === null || is_array($valor) || is_bool($valor)) return null;
    if (!is_int($valor) && !is_string($valor)) return null;
    $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $n === false ? null : $n;
}

function leerTexto($valor): string
{
    return is_string($valor) ? $valor : '';
}

// imágenes existentes en assets/img (nombres base; sin rutas externas ni arbitrarias)
function imagenesDisponibles(): array
{
    $dir = __DIR__ . '/../assets/img';
    $exts = 'jpg,jpeg,png,gif,webp';
    $archivos = glob($dir . '/*.{' . $exts . '}', GLOB_BRACE) ?: [];
    $nombres = array_map('basename', $archivos);
    sort($nombres, SORT_NATURAL | SORT_FLAG_CASE);
    return array_values($nombres);
}

// ¿subcategoría $sub pertenece a la principal $padre?
function subPertenece(Categoria $categoria, int $sub, int $padre): bool
{
    $c = $categoria->obtenerPorId($sub);
    return $c !== null && $c['categoria_padre_id'] !== null && (int) $c['categoria_padre_id'] === $padre;
}

function filtroQuery(?int $categoria, ?int $subcategoria): string
{
    $q = [];
    if ($categoria !== null) { $q[] = 'categoria=' . $categoria; }
    if ($subcategoria !== null) { $q[] = 'subcategoria=' . $subcategoria; }
    return empty($q) ? '' : '?' . implode('&', $q);
}

// validación servidor completa; null si ok, string error si no (sin SQL)
function validarProducto($nombre, $descripcion, $modelo, $precio, $marcaId, $categoriaId, $subcategoriaId, $imagen, $destacado, $imagenes, Categoria $categoria, Marca $marca): ?string
{
    if (!is_string($nombre) || trim($nombre) === '') return 'El nombre es obligatorio.';
    if (mb_strlen(trim($nombre), 'UTF-8') > 150) return 'El nombre no puede superar los 150 caracteres.';

    if (!is_string($descripcion) || trim($descripcion) === '') return 'La descripción es obligatoria (no puede estar vacía ni contener solo espacios).';

    if ($modelo !== null && $modelo !== '') {
        if (!is_string($modelo)) return 'Modelo inválido.';
        if (mb_strlen(trim($modelo), 'UTF-8') > 100) return 'El modelo no puede superar los 100 caracteres.';
    }

    // precio estricto (reutiliza reglas simples; Producto también revalida)
    if (!precioValido($precio)) return 'Precio inválido. Debe ser numérico, mayor que 0, máximo 99999999.99, con hasta 2 decimales y sin notación científica.';

    // categoría + subcategoría + marca existentes; sub pertenece a principal
    if ($marcaId === null || $marca->obtenerPorId($marcaId) === null) return 'Marca inexistente.';
    if ($categoriaId === null || $categoria->obtenerPorId($categoriaId) === null) return 'Categoría inexistente.';

    if ($subcategoriaId !== null) {
        if (!subPertenece($categoria, $subcategoriaId, $categoriaId)) return 'Subcategoría inexistente o no pertenece a la categoría seleccionada.';
    }

    // imagen: archivo permitido existente (whitelist); sin rutas externas/arbitrarias
    if (!is_string($imagen) || !in_array($imagen, $imagenes, true)) return 'Imagen inválida. Debe ser un archivo existente en assets/img.';

    // destacado estricto 0/1
    if (!($destacado === 0 || $destacado === 1)) return 'Destacado inválido.';

    return null;
}

function precioValido($precio): bool
{
    if (is_bool($precio) || is_array($precio) || $precio === null) return false;
    if (!is_numeric($precio)) return false;
    if (preg_match('/[eE]/', (string) $precio)) return false;   // rechazar notación científica
    $n = filter_var($precio, FILTER_VALIDATE_FLOAT);
    if ($n === false || !is_finite($n)) return false;
    if ($n <= 0 || $n > 99999999.99) return false;
    if (abs($n - round($n, 2)) > 0.0000001) return false;       // máx 2 decimales; sin redondeo silencioso
    return true;
}

function flash(string $mensaje, string $tipo, string $base): void
{
    $_SESSION['flash_mensaje'] = $mensaje;
    $_SESSION['flash_tipo'] = $tipo;
    header('Location: ' . $base);
    exit;
}
