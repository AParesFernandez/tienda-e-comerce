<?php
// src/Pedido.php
// ============================================================
// Modelo de Pedido: representa la cabecera de un pedido.
// ============================================================

class Pedido
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    public function crear(int $idUsuario, float $total): int
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO pedidos (id_usuario, estado, total, fecha_creacion) VALUES (?, 'pendiente', ?, NOW())"
        );
        $stmt->bind_param('id', $idUsuario, $total);
        $stmt->execute();
        $idPedido = (int) $stmt->insert_id;
        $stmt->close();
        return $idPedido;
    }

    public function actualizarEstado(int $idPedido, string $nuevoEstado): bool
    {
        $estadosValidos = ['pendiente', 'pagado', 'enviado', 'cancelado'];
        if (!in_array($nuevoEstado, $estadosValidos, true)) {
            throw new InvalidArgumentException("Estado inválido: {$nuevoEstado}");
        }

        $stmt = $this->conexion->prepare('UPDATE pedidos SET estado = ? WHERE id = ?');
        $stmt->bind_param('si', $nuevoEstado, $idPedido);
        $exito = $stmt->execute();
        $stmt->close();
        return $exito;
    }

    public function obtenerPorId(int $idPedido): ?array
    {
        $stmt = $this->conexion->prepare('SELECT * FROM pedidos WHERE id = ?');
        $stmt->bind_param('i', $idPedido);
        $stmt->execute();
        $pedido = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $pedido ?: null;
    }
}
