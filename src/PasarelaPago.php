<?php
// src/PasarelaPago.php
// ============================================================
// Interfaz común para cualquier pasarela de pago. Cualquier
// proveedor (Webpay, Mercado Pago, Stripe, etc.) debe implementar
// estos 3 métodos, de modo que el checkout no dependa del proveedor
// específico (decisión documentada en el issue correspondiente).
// ============================================================

interface PasarelaPago
{
    /**
     * Inicia el proceso de pago y retorna una URL o token para redirigir
     * al usuario (o para continuar el flujo del lado del cliente).
     */
    public function iniciarPago(float $monto, string $referenciaPedido): string;

    /**
     * Confirma que un pago fue exitoso, normalmente llamado desde un
     * webhook o al volver de la pasarela.
     */
    public function confirmarPago(string $tokenPago): bool;

    /**
     * Reversa/anula un pago (por ejemplo, si el pedido se cancela).
     */
    public function reversarPago(string $tokenPago): bool;
}
