<?php

require_once 'data/data.php';

$marcaSeleccionada = '';

if(isset($_GET['marca'])) {
    $marcaSeleccionada = $_GET['marca'];
}

$categoriaSeleccionada = "";

if(isset($_GET['categoria'])){
    $categoriaSeleccionada = $_GET['categoria'];
}

$ordenSeleccionado = '';

if (isset($_GET['orden'])) {
    $ordenSeleccionado = $_GET['orden'];
}

$productosFiltrados = [];



foreach($productos as $producto){
    $mostrar = true;

    if($producto['activo'] == false) {
        $mostrar = false;
    }

    if($marcaSeleccionada != ''){
        if($producto['marca'] != $marcaSeleccionada){
            $mostrar = false;
        }
    }

    if($categoriaSeleccionada != ''){
        if($producto['categoria'] != $categoriaSeleccionada){
            $mostrar = false;
        }
    }

    if($mostrar == true){
        $productosFiltrados[] = $producto;
    }
}

// Primero se filtran los productos y después se ordena el resultado (usort FUERA del foreach).
usort($productosFiltrados, function ($a, $b) use ($ordenSeleccionado) {

    // Prioridad de la consigna: los productos destacados van primero, después el resto.
    $destacados = ((int)$b['destacado']) - ((int)$a['destacado']);
    if($destacados !== 0){
        return $destacados;
    }

    // Orden secundario según la opción elegida (cuatro criterios; sin BD todavía).
    switch($ordenSeleccionado){
        case 'az':
            return strcmp($a['nombre'], $b['nombre']);
        case 'za':
            return strcmp($b['nombre'], $a['nombre']);
        case 'ranking':
            return ((int)$b['ranking']) - ((int)$a['ranking']);
        default: // 'destacados'
            return 0;
    }
});

require_once 'inc/header.php';
?>

<h2>Productos</h2>

<form method="get">
    <label for="categoria">Categoria</label>
    <select name="categoria" id="categoria">
        <option value="">Todas</option>

        <?php foreach($categorias as $categoria) { ?>

        <option value="<?php echo $categoria; ?>"><?php echo $categoria; ?></option>
        <?php } ?>
    </select>

    <label for="marca">Marca</label>
    <select name="marca" id="marca">
        <option value="">Todas</option>

        <?php foreach($marcas as $marca) { ?>

        <option value="<?php echo $marca; ?>"><?php echo $marca; ?></option>
        <?php } ?>
    </select>

    <label for="orden">Ordenar</label>
    <select name="orden" id="orden">
        <option value="destacados">Destacados</option>
        <option value="ranking">Ranqueados mayor a menor</option>
        <option value="az">A-Z</option>
        <option value="za">Z-A</option>
    </select>

    <button type="submit">Filtrar</button>
</form>

<div class="productos">
    <?php
    if(count($productosFiltrados) == 0){
    ?>
    
    <p>No hay productos para mostrar</p>

    <?php
    } else {
        foreach($productosFiltrados as $producto){


    ?>

    <?php require __DIR__ . '/inc/producto-card.php'; ?>
    <?php
        }
    }
    ?>
</div>

<?php
require_once 'inc/footer.php';
?>