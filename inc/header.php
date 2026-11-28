<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modelos/Categoria.php';

// menú dinámico de categorías activas + subcategorías activas desde MariaDB.
// Sin SQL aquí (clase Categoria). Si la BD falla, el resto del header se renderiza igual.
$menuCategorias = [];
try {
    $categoriaMenu = new Categoria();
    $menuCategorias = $categoriaMenu->obtenerPrincipalesActivas();
    // precargar subcategorías activas por categoría (evita N+1 en la vista; una query por principal)
    $subcategoriasPorCategoria = [];
    foreach ($menuCategorias as $catMenu) {
        $subcategoriasPorCategoria[(int) $catMenu['id']] = $categoriaMenu->obtenerSubcategoriasActivas((int) $catMenu['id']);
    }
} catch (PDOException $e) {
    $menuCategorias = []; $subcategoriasPorCategoria = [];
} catch (RuntimeException $e) {
    $menuCategorias = []; $subcategoriasPorCategoria = [];   // incluye conexión; no se expone info técnica
}

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>City Farmac</title>
    <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/styles.css">
</head>
<body>
    <header class="header">
        <div class="contenedor">
            <h1>City Farmac</h1>

            <nav>
                <a href="<?php echo $base_url; ?>/index.php">Inicio</a>
                <a href="<?php echo $base_url; ?>/productos.php">Productos</a>
                <a href="<?php echo $base_url; ?>/contacto.php">Contacto</a>
                <a href="<?php echo $base_url; ?>/admin/login.php">Administración</a>
            </nav>

            <?php if (!empty($menuCategorias)): ?>
            <nav class="menu-categorias" aria-label="Categorías">
                <ul class="menu-categorias-lista">
                <?php foreach ($menuCategorias as $cat): $cid = (int) $cat['id']; $subs = $subcategoriasPorCategoria[$cid] ?? []; ?>
                    <li class="menu-categoria">
                        <details>
                            <summary><?php echo $e($cat['nombre']); ?></summary>
                            <ul class="subcategorias">
                                <li><a href="<?php echo $base_url; ?>/productos.php?categoria=<?php echo $cid; ?>">Ver <?php echo $e($cat['nombre']); ?></a></li>
                                <?php foreach ($subs as $sub): ?>
                                    <li><a href="<?php echo $base_url; ?>/productos.php?categoria=<?php echo $cid; ?>&subcategoria=<?php echo (int) $sub['id']; ?>"><?php echo $e($sub['nombre']); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    </li>
                <?php endforeach; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </header>

    <main class="contenedor">
