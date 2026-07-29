<?php
// src/GestionPedidos.php
// ============================================================
// Orquesta la creación de un pedido completo (cabecera + items),
// dentro de una transacción para mantener consistencia si algo falla
// a mitad de camino (ej. falta de stock).
// ============================================================

class GestionPedidos
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    /**
     * @param array $items Arreglo de ['id_producto' => int, 'cantidad' => int]
     */
    public function crearPedidoConItems(int $idUsuario, array $items): int
    {
        if (empty($items)) {
            throw new InvalidArgumentException('El pedido debe tener al menos un ítem.');
        }

        $this->conexion->begin_transaction();

        try {
            $total = 0.0;
            $preciosPorProducto = [];

            foreach ($items as $item) {
                $stmtProducto = $this->conexion->prepare(
                    'SELECT precio, stock FROM productos WHERE id = ? FOR UPDATE'
                );
                $stmtProducto->bind_param('i', $item['id_producto']);
                $stmtProducto->execute();
                $producto = $stmtProducto->get_result()->fetch_assoc();
                $stmtProducto->close();

                if (!$producto) {
                    throw new RuntimeException("Producto {$item['id_producto']} no existe.");
                }
                if ($producto['stock'] < $item['cantidad']) {
                    throw new RuntimeException("Stock insuficiente para el producto {$item['id_producto']}.");
                }

                $preciosPorProducto[$item['id_producto']] = (float) $producto['precio'];
                $total += $producto['precio'] * $item['cantidad'];
            }

            $stmtPedido = $this->conexion->prepare(
                "INSERT INTO pedidos (id_usuario, estado, total, fecha_creacion) VALUES (?, 'pendiente', ?, NOW())"
            );
            $stmtPedido->bind_param('id', $idUsuario, $total);
            $stmtPedido->execute();
            $idPedido = (int) $stmtPedido->insert_id;
            $stmtPedido->close();

            foreach ($items as $item) {
                $precioUnitario = $preciosPorProducto[$item['id_producto']];

                $stmtItem = $this->conexion->prepare(
                    'INSERT INTO pedido_items (id_pedido, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)'
                );
                $stmtItem->bind_param('iiid', $idPedido, $item['id_producto'], $item['cantidad'], $precioUnitario);
                $stmtItem->execute();
                $stmtItem->close();

                $stmtStock = $this->conexion->prepare(
                    'UPDATE productos SET stock = stock - ? WHERE id = ?'
                );
                $stmtStock->bind_param('ii', $item['cantidad'], $item['id_producto']);
                $stmtStock->execute();
                $stmtStock->close();
            }

            $this->conexion->commit();
            return $idPedido;
        } catch (Throwable $e) {
            $this->conexion->rollback();
            throw $e;
        }
    }

    /**
     * Cancela un pedido y repone el stock de sus ítems.
     * No se permite cancelar pedidos ya cancelados o ya enviados.
     */
    public function cancelarPedido(int $idPedido): void
    {
        $this->conexion->begin_transaction();

        try {
            $stmtPedido = $this->conexion->prepare(
                'SELECT estado FROM pedidos WHERE id = ? FOR UPDATE'
            );
            $stmtPedido->bind_param('i', $idPedido);
            $stmtPedido->execute();
            $pedido = $stmtPedido->get_result()->fetch_assoc();
            $stmtPedido->close();

            if (!$pedido) {
                throw new RuntimeException("El pedido {$idPedido} no existe.");
            }
            if ($pedido['estado'] === 'cancelado') {
                throw new RuntimeException("El pedido {$idPedido} ya está cancelado.");
            }
            if ($pedido['estado'] === 'enviado') {
                throw new RuntimeException("No se puede cancelar un pedido que ya fue enviado.");
            }

            $stmtItems = $this->conexion->prepare(
                'SELECT id_producto, cantidad FROM pedido_items WHERE id_pedido = ?'
            );
            $stmtItems->bind_param('i', $idPedido);
            $stmtItems->execute();
            $items = $stmtItems->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtItems->close();

            foreach ($items as $item) {
                $stmtStock = $this->conexion->prepare(
                    'UPDATE productos SET stock = stock + ? WHERE id = ?'
                );
                $stmtStock->bind_param('ii', $item['cantidad'], $item['id_producto']);
                $stmtStock->execute();
                $stmtStock->close();
            }

            $stmtEstado = $this->conexion->prepare(
                "UPDATE pedidos SET estado = 'cancelado' WHERE id = ?"
            );
            $stmtEstado->bind_param('i', $idPedido);
            $stmtEstado->execute();
            $stmtEstado->close();

            $this->conexion->commit();
        } catch (Throwable $e) {
            $this->conexion->rollback();
            throw $e;
        }
    }
}
