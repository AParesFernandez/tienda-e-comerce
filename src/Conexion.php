<?php
// src/Conexion.php
// ============================================================
// Maneja la conexión MySQLi a partir de variables de entorno
// definidas en el archivo .env (nunca credenciales hardcodeadas).
// ============================================================

class Conexion
{
    private static ?mysqli $instancia = null;

    public static function obtener(): mysqli
    {
        if (self::$instancia === null) {
            self::cargarEnv(__DIR__ . '/../.env');

            $host = getenv('DB_HOST') ?: 'localhost';
            $usuario = getenv('DB_USER') ?: 'root';
            $password = getenv('DB_PASSWORD') ?: '';
            $baseDatos = getenv('DB_NAME') ?: 'tienda_ecommerce';
            $puerto = (int) (getenv('DB_PORT') ?: 3306);

            $mysqli = mysqli_init();
            $conexionExitosa = $mysqli->real_connect($host, $usuario, $password, $baseDatos, $puerto);

            if (!$conexionExitosa) {
                throw new RuntimeException('Error al conectar a la base de datos: ' . mysqli_connect_error());
            }

            $mysqli->set_charset('utf8mb4');
            self::$instancia = $mysqli;
        }

        return self::$instancia;
    }

    /**
     * Carga variables desde un archivo .env simple (KEY=VALUE por línea),
     * sin depender de librerías externas como vlucas/phpdotenv.
     */
    private static function cargarEnv(string $rutaEnv): void
    {
        if (!file_exists($rutaEnv)) {
            return;
        }

        $lineas = file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                continue;
            }
            [$clave, $valor] = explode('=', $linea, 2);
            $clave = trim($clave);
            $valor = trim($valor);
            if (getenv($clave) === false) {
                putenv("{$clave}={$valor}");
            }
        }
    }
}
