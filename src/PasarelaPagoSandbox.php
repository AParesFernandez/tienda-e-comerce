<?php
// src/PasarelaPagoSandbox.php
// ============================================================
// Implementación de ejemplo/sandbox de PasarelaPago, útil para
// desarrollo y pruebas mientras se define el proveedor definitivo.
// ============================================================

require_once __DIR__ . '/PasarelaPago.php';

class PasarelaPagoSandbox implements PasarelaPago
{
    public function iniciarPago(float $monto, string $referenciaPedido): string
    {
        // En un proveedor real, aquí se llamaría a su API vía cURL y se
        // devolvería la URL de redirección que entrega esa API.
        $token = bin2hex(random_bytes(8));
        return "https://sandbox-pagos.local/pagar?token={$token}&monto={$monto}&pedido={$referenciaPedido}";
    }

    public function confirmarPago(string $tokenPago): bool
    {
        // Simulación: en sandbox, todo pago se considera exitoso.
        return true;
    }

    public function reversarPago(string $tokenPago): bool
    {
        // Simulación de reversa exitosa.
        return true;
    }
}
