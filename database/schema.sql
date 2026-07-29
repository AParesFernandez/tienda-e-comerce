-- ============================================================
-- database/schema.sql
-- Estructura normalizada de la tienda e-commerce
-- (decisión documentada en el issue "Definir estructura de la
-- tabla de pedidos" — ver README.md)
-- ============================================================

CREATE DATABASE IF NOT EXISTS tienda_ecommerce
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE tienda_ecommerce;

CREATE TABLE IF NOT EXISTS categorias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS productos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_categoria INT NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    imagen_url VARCHAR(255),
    FOREIGN KEY (id_categoria) REFERENCES categorias(id)
);

CREATE TABLE IF NOT EXISTS usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS pedidos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    estado ENUM('pendiente','pagado','enviado','cancelado') DEFAULT 'pendiente',
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS pedido_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_pedido INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id)
);

-- Datos de ejemplo para probar la app
INSERT INTO categorias (nombre) VALUES ('Tecnología'), ('Hogar'), ('Ropa')
    ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

INSERT INTO productos (id_categoria, nombre, descripcion, precio, stock, imagen_url) VALUES
(1, 'Mouse inalámbrico', 'Mouse ergonómico con receptor USB', 12990, 25, ''),
(1, 'Teclado mecánico', 'Teclado mecánico retroiluminado', 34990, 10, ''),
(2, 'Set de sábanas', 'Sábanas 2 plazas, algodón', 18990, 15, ''),
(3, 'Polerón unisex', 'Polerón de algodón, tallas S-XL', 15990, 30, '');
