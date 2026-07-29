# Tienda E-commerce — Proyecto Programación Web II

Aplicación web de comercio electrónico que permite a los usuarios buscar y
filtrar productos, agregarlos al carrito de compras, pagar en línea de forma
segura y recibir notificaciones de promociones y descuentos.

## Stack tecnológico

| Capa                | Tecnología          |
|---------------------|---------------------|
| Frontend (estructura)| HTML5              |
| Frontend (estilos)  | CSS3                |
| Backend             | PHP (POO + sesiones)|
| Base de datos       | MySQL (MySQLi con sentencias preparadas) |

Se optó por este stack porque es el que el equipo maneja con mayor solidez
(sesiones, programación orientada a objetos y MySQLi vistos en el curso), lo
que reduce la curva de aprendizaje y permite avanzar rápido sin depender de
frameworks adicionales para un proyecto de este alcance.

## Estructura del repositorio

```
tienda-ecommerce/
├── public/              # Punto de entrada, assets públicos
│   ├── index.php
│   ├── css/
│   │   └── estilos.css
│   └── js/
├── src/
│   ├── Conexion.php     # Manejo de la conexión MySQLi
│   ├── Producto.php
│   ├── Pedido.php
│   ├── GestionPedidos.php
│   └── PasarelaPago.php # Interfaz para integración de pagos
├── database/
│   └── schema.sql       # Estructura de la base de datos
├── views/               # Plantillas HTML/PHP
└── README.md
```

## Conflicto técnico: estructura de la base de datos

Durante el desarrollo surgieron **opiniones distintas sobre cómo organizar la
base de datos** de productos y pedidos. En concreto, dos posturas:

- **Postura A — Normalización estricta:** separar `productos`, `categorias`,
  `pedidos`, `pedido_items` e `inventario` en tablas independientes, con
  llaves foráneas, para evitar redundancia y mantener consistencia de datos.
- **Postura B — Estructura simplificada:** guardar los ítems del pedido como
  un campo JSON dentro de la tabla `pedidos`, para reducir la cantidad de
  JOINs y acelerar el desarrollo inicial.

### Cómo se resolvió

En lugar de decidir en un chat informal, el conflicto se documentó como un
**issue en GitHub** ("Definir estructura de la tabla de pedidos"), donde cada
integrante expuso ventajas/desventajas de su propuesta con ejemplos de
consultas SQL. Se optó por la **Postura A (normalización)**, porque:

1. El proyecto necesita reportes por producto (más vendidos, stock bajo),
   lo que es mucho más simple con tablas relacionales que con JSON.
2. Facilita aplicar restricciones de integridad (`FOREIGN KEY`,
   `ON DELETE CASCADE`) que MySQL no puede aplicar dentro de un campo JSON.
3. Es más fácil de auditar para cumplir con futuras políticas de seguridad y
   privacidad (por ejemplo, borrar datos de un usuario específico).

La discusión completa quedó registrada en el issue correspondiente, y la
decisión final se reflejó en `database/schema.sql`, de modo que cualquier
integrante nuevo puede revisar el "por qué" del diseño sin tener que
preguntar de nuevo.

### Estructura de tablas resultante (simplificada)

```sql
CREATE TABLE productos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(150) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0
);

CREATE TABLE pedidos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    estado ENUM('pendiente','pagado','enviado','cancelado') DEFAULT 'pendiente',
    fecha_creacion DATETIME NOT NULL
);

CREATE TABLE pedido_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_pedido INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL,
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id)
);
```

## Otros conflictos técnicos anticipados

- **Pasarelas de pago y envío:** se maneja mediante una interfaz común
  (`PasarelaPago`) para que cambiar de proveedor no obligue a reescribir el
  checkout completo (ver issue "Definir estrategia de integración con
  pasarela de pago").
- **Cambios en políticas de seguridad/privacidad:** las credenciales de
  pagos y base de datos nunca se guardan en el repositorio; se usan
  variables de entorno (`.env`, ignorado vía `.gitignore`).

## Flujo de trabajo en GitHub

- Rama `main`: código estable y desplegable.
- Ramas `feature/<nombre>`: una por funcionalidad (ej. `feature/gestion-pedidos`).
- Todo cambio a `main` pasa por **Pull Request** con al menos una revisión.
- Issues para decisiones de diseño o problemas abiertos (no solo bugs).

## Instalación local

1. Clonar el repositorio y ubicarse en la carpeta del proyecto.
2. Crear la base de datos ejecutando `database/schema.sql` en MySQL.
3. Copiar `.env.example` a `.env` y completar credenciales de MySQL.
4. Levantar el proyecto con un servidor local (XAMPP, Laragon o
   `php -S localhost:8000 -t public`).
5. Abrir `http://localhost:8000` en el navegador.
