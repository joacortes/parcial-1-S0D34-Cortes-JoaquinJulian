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
    <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/styles.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/styles.css'); ?>">
    <script src="<?php echo $base_url; ?>/assets/js/menu.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/menu.js'); ?>" defer></script>
</head>
<body>
    <header class="header">
        <div class="contenedor header-inner">
            <a class="brand" href="<?php echo $base_url; ?>/index.php" aria-label="City Farmac - Inicio">
                <span class="brand-mark" aria-hidden="true">+</span>
                <span class="brand-text">
                    <span class="brand-name">City Farmac</span>
                    <span class="brand-tagline">Farmacia y bienestar</span>
                </span>
            </a>

            <button class="menu-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="menu-principal menu-categorias">
                <span class="menu-toggle-bar" aria-hidden="true"></span>
                <span class="menu-toggle-bar" aria-hidden="true"></span>
                <span class="menu-toggle-bar" aria-hidden="true"></span>
            </button>

            <nav class="nav-principal" id="menu-principal" aria-label="Navegación principal">
                <a href="<?php echo $base_url; ?>/index.php">Inicio</a>
                <a href="<?php echo $base_url; ?>/productos.php">Productos</a>
                <a href="<?php echo $base_url; ?>/contacto.php">Contacto</a>
                <a href="<?php echo $base_url; ?>/admin/login.php">Administración</a>
            </nav>
        </div>

        <?php if (!empty($menuCategorias)): ?>
        <div class="contenedor categorias-wrap">
            <nav class="menu-categorias" id="menu-categorias" aria-label="Categorías">
                <ul class="menu-categorias-lista">
                <?php foreach ($menuCategorias as $cat): $cid = (int) $cat['id']; $subs = $subcategoriasPorCategoria[$cid] ?? []; ?>
                    <li class="menu-categoria">
                        <details class="menu-categoria-details">
                            <summary class="menu-categoria-toggle"><?php echo $e($cat['nombre']); ?></summary>
                            <ul class="subcategorias">
                                <li class="subcategoria-ver"><a href="<?php echo $base_url; ?>/productos.php?categoria=<?php echo $cid; ?>">Ver <?php echo $e($cat['nombre']); ?></a></li>
                                <?php foreach ($subs as $sub): ?>
                                    <li><a href="<?php echo $base_url; ?>/productos.php?categoria=<?php echo $cid; ?>&subcategoria=<?php echo (int) $sub['id']; ?>"><?php echo $e($sub['nombre']); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    </li>
                <?php endforeach; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </header>

    <main class="contenedor">
