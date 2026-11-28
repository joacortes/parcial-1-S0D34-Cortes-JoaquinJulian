<?php

// Catálogo público dinámico (instancia 2): productos desde MariaDB vía clase Producto.
// No se escribe SQL aquí. Filtros + ordenamiento seguros. data/data.php NO se elimina, pero aquí ya no se usa.
// Lógica ANTES de renderizar el header para poder fijar el código HTTP (500) sin salida previa.
// $errorBD distingue ERROR de conexión/consulta de LISTADO VACÍO (no hay productos que coincidan). HTTP 200 si listado válido (aunque vacío).

require_once __DIR__ . '/modelos/Producto.php';
require_once __DIR__ . '/modelos/Categoria.php';
require_once __DIR__ . '/modelos/Marca.php';

// ---- ids estrictos (sin cast silencioso; arrays/no-numéricos/inexistentes -> sin ampliar) ----
function idValidoCatalogo($valor): ?int
{
    if ($valor === null || is_array($valor) || is_bool($valor)) return null;
    if (!is_int($valor) && !is_string($valor)) return null;
    $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $n === false ? null : $n;
}

// ---- parámetros GET (estrictos; no ampliar listado por filtro inválido) ----
$filtroCategoria = idValidoCatalogo($_GET['categoria'] ?? null);
$filtroSubcategoria = idValidoCatalogo($_GET['subcategoria'] ?? null);
$filtroMarca = idValidoCatalogo($_GET['marca'] ?? null);

function filtroInvalido(string $nombre): bool
{
    if (!array_key_exists($nombre, $_GET)) return false;
    $v = $_GET[$nombre];
    if ($v === null || $v === '') return false;
    return idValidoCatalogo($v) === null;
}
$filtrosValidos = !filtroInvalido('categoria') && !filtroInvalido('subcategoria') && !filtroInvalido('marca');

$ordenesPermitidas = ['destacados', 'ranking', 'az', 'za'];
$orden = (isset($_GET['orden']) && is_string($_GET['orden']) && in_array($_GET['orden'], $ordenesPermitidas, true)) ? $_GET['orden'] : 'destacados';

$productos = [];
$categorias = []; $subcategorias = []; $marcas = [];
$errorBD = false;

try {
    $producto = new Producto();
    $categoria = new Categoria();
    $marca = new Marca();

    // catálogo visible con filtros combinables + ordenamiento seguro; filtro inválido -> sin resultados (no amplía)
    if ($filtrosValidos) {
        $productos = $producto->obtenerVisibles($filtroCategoria, $filtroSubcategoria, $filtroMarca, $orden);
    }

    // categorías activas + subcategorías activas (de la principal seleccionada)
    $categorias = $categoria->obtenerPrincipalesActivas();
    if ($filtroCategoria !== null) {
        $subcategorias = $categoria->obtenerSubcategoriasActivas($filtroCategoria);
    }
    $marcas = $marca->obtenerActivas();   // marcas activas
} catch (PDOException $e) { $errorBD = true; $productos = []; }
  catch (RuntimeException $e) { $errorBD = true; $productos = []; }

// HTTP 500 ANTES de renderizar cualquier salida
if ($errorBD) { http_response_code(500); }

require_once __DIR__ . '/inc/header.php';

// helper de escapado
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>

<h2>Productos</h2>

<form method="get" action="productos.php">
    <label for="categoria">Categoría</label>
    <select id="categoria" name="categoria">
        <option value="">Todas</option>
        <?php foreach ($categorias as $c): $sel = ($filtroCategoria !== null && (int) $filtroCategoria === (int) $c['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $c['id']; ?>"<?php echo $sel; ?>><?php echo $e($c['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="subcategoria">Subcategoría</label>
    <select id="subcategoria" name="subcategoria">
        <option value="">Todas</option>
        <?php foreach ($subcategorias as $s): $sel = ($filtroSubcategoria !== null && (int) $filtroSubcategoria === (int) $s['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $s['id']; ?>"<?php echo $sel; ?>><?php echo $e($s['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="marca">Marca</label>
    <select id="marca" name="marca">
        <option value="">Todas</option>
        <?php foreach ($marcas as $m): $sel = ($filtroMarca !== null && (int) $filtroMarca === (int) $m['id']) ? ' selected' : ''; ?>
            <option value="<?php echo (int) $m['id']; ?>"<?php echo $sel; ?>><?php echo $e($m['nombre']); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="orden">Ordenar</label>
    <select name="orden" id="orden">
        <option value="destacados" <?php echo $orden === 'destacados' ? 'selected' : ''; ?>>Destacados</option>
        <option value="ranking" <?php echo $orden === 'ranking' ? 'selected' : ''; ?>>Ranqueados mayor a menor</option>
        <option value="az" <?php echo $orden === 'az' ? 'selected' : ''; ?>>A-Z</option>
        <option value="za" <?php echo $orden === 'za' ? 'selected' : ''; ?>>Z-A</option>
    </select>

    <button type="submit">Filtrar</button>
    <a href="productos.php">Limpiar filtros</a>
</form>

<div class="productos">
    <?php if ($errorBD): ?>
        <p>Ocurrió un error al cargar los productos. Intentá nuevamente más tarde.</p>   <!-- error de conexión/consulta; distinto de vacío; sin info técnica -->
    <?php elseif (empty($productos)): ?>
        <p>No hay productos para mostrar.</p>                                            <!-- listado sin resultados (HTTP 200) -->
    <?php else: foreach ($productos as $producto): ?>
        <?php require __DIR__ . '/inc/producto-card.php'; ?>   <!-- require, NO require_once; tarjeta reutilizable -->
    <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/inc/footer.php'; ?>
