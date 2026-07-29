<?php
// public/index.php
// ============================================================
// Página principal: búsqueda/filtro de productos y carrito de
// compras básico (guardado en sesión).
// ============================================================

session_start();

require_once __DIR__ . '/../src/Conexion.php';
require_once __DIR__ . '/../src/Producto.php';

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = []; // [id_producto => cantidad]
}

// Agregar al carrito
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_carrito'])) {
    $idProducto = (int) $_POST['id_producto'];
    $cantidad = max(1, (int) $_POST['cantidad']);
    $_SESSION['carrito'][$idProducto] = ($_SESSION['carrito'][$idProducto] ?? 0) + $cantidad;
    header('Location: index.php');
    exit;
}

// Vaciar carrito
if (isset($_GET['vaciar_carrito'])) {
    $_SESSION['carrito'] = [];
    header('Location: index.php');
    exit;
}

$conexion = Conexion::obtener();
$modeloProducto = new Producto($conexion);

$texto = trim($_GET['buscar'] ?? '');
$idCategoria = isset($_GET['categoria']) && $_GET['categoria'] !== '' ? (int) $_GET['categoria'] : null;
$precioMax = isset($_GET['precio_max']) && $_GET['precio_max'] !== '' ? (float) $_GET['precio_max'] : null;

$productos = $modeloProducto->buscarYFiltrar($texto ?: null, $idCategoria, $precioMax);
$categorias = $modeloProducto->obtenerCategorias();

$totalItemsCarrito = array_sum($_SESSION['carrito']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tienda E-commerce</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<header class="cabecera">
    <h1>🛒 Tienda E-commerce</h1>
    <div class="carrito-resumen">
        Carrito: <strong><?= $totalItemsCarrito ?></strong> ítem(s)
        <a href="?vaciar_carrito=1" class="enlace-vaciar">Vaciar</a>
    </div>
</header>

<main class="contenedor">

    <section class="panel-filtros">
        <h2>Buscar y filtrar</h2>
        <form method="get" class="formulario-filtros">
            <input
                type="text"
                name="buscar"
                placeholder="Buscar producto..."
                value="<?= htmlspecialchars($texto) ?>"
            >

            <select name="categoria">
                <option value="">Todas las categorías</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= $categoria['id'] ?>"
                        <?= $idCategoria === (int) $categoria['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($categoria['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input
                type="number"
                name="precio_max"
                placeholder="Precio máximo"
                value="<?= $precioMax !== null ? htmlspecialchars((string) $precioMax) : '' ?>"
            >

            <button type="submit">Filtrar</button>
        </form>
    </section>

    <section class="lista-productos">
        <?php if (empty($productos)): ?>
            <p class="sin-resultados">No se encontraron productos con esos criterios.</p>
        <?php endif; ?>

        <?php foreach ($productos as $producto): ?>
            <article class="tarjeta-producto">
                <h3><?= htmlspecialchars($producto['nombre']) ?></h3>
                <p class="categoria-tag"><?= htmlspecialchars($producto['categoria']) ?></p>
                <p class="descripcion"><?= htmlspecialchars($producto['descripcion']) ?></p>
                <p class="precio">$<?= number_format((float) $producto['precio'], 0, ',', '.') ?></p>
                <p class="stock">Stock: <?= (int) $producto['stock'] ?></p>

                <form method="post" class="formulario-agregar">
                    <input type="hidden" name="id_producto" value="<?= $producto['id'] ?>">
                    <input type="number" name="cantidad" value="1" min="1" max="<?= (int) $producto['stock'] ?>">
                    <button type="submit" name="agregar_carrito" <?= $producto['stock'] < 1 ? 'disabled' : '' ?>>
                        Agregar al carrito
                    </button>
                </form>
            </article>
        <?php endforeach; ?>
    </section>

</main>

</body>
</html>
