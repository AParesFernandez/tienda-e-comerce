<?php
// src/Producto.php
// ============================================================
// Modelo de Producto: listar, buscar por nombre y filtrar por
// categoría / rango de precio.
// ============================================================

class Producto
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    /**
     * Busca y filtra productos.
     *
     * @param string|null $texto      Texto libre a buscar en el nombre.
     * @param int|null    $idCategoria Filtrar por categoría específica.
     * @param float|null  $precioMax   Filtrar por precio máximo.
     */
    public function buscarYFiltrar(?string $texto, ?int $idCategoria, ?float $precioMax): array
    {
        $condiciones = [];
        $parametros = [];
        $tipos = '';

        if ($texto !== null && $texto !== '') {
            $condiciones[] = 'p.nombre LIKE ?';
            $parametros[] = '%' . $texto . '%';
            $tipos .= 's';
        }

        if ($idCategoria !== null) {
            $condiciones[] = 'p.id_categoria = ?';
            $parametros[] = $idCategoria;
            $tipos .= 'i';
        }

        if ($precioMax !== null) {
            $condiciones[] = 'p.precio <= ?';
            $parametros[] = $precioMax;
            $tipos .= 'd';
        }

        $sql = 'SELECT p.id, p.nombre, p.descripcion, p.precio, p.stock, c.nombre AS categoria
                FROM productos p
                JOIN categorias c ON c.id = p.id_categoria';

        if (!empty($condiciones)) {
            $sql .= ' WHERE ' . implode(' AND ', $condiciones);
        }
        $sql .= ' ORDER BY p.nombre';

        $stmt = $this->conexion->prepare($sql);
        if (!empty($parametros)) {
            $stmt->bind_param($tipos, ...$parametros);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();
        $productos = $resultado->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $productos;
    }

    public function obtenerCategorias(): array
    {
        $resultado = $this->conexion->query('SELECT id, nombre FROM categorias ORDER BY nombre');
        return $resultado->fetch_all(MYSQLI_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare('SELECT * FROM productos WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $producto = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $producto ?: null;
    }
}
