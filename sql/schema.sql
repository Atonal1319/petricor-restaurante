CREATE DATABASE IF NOT EXISTS petricor_restaurante
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE petricor_restaurante;

CREATE TABLE IF NOT EXISTS roles (
    id TINYINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO roles (nombre) VALUES
    ('administrador'), ('gerente'), ('mesero'), ('cocinero'), ('cliente');

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    rol_id TINYINT UNSIGNED NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    telefono VARCHAR(25) NOT NULL DEFAULT '',
    password_hash VARCHAR(255) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categorias_menu (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    activa BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS platillos (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    categoria_id INT UNSIGNED NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    descripcion VARCHAR(300) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    costo_estimado DECIMAL(10,2) NOT NULL DEFAULT 0,
    disponible BOOLEAN NOT NULL DEFAULT TRUE,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_platillos_precio CHECK (precio >= 0),
    CONSTRAINT chk_platillos_costo CHECK (costo_estimado >= 0),
    CONSTRAINT fk_platillos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias_menu(id),
    INDEX idx_platillos_disponible (disponible, categoria_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ingredientes (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(120) NOT NULL UNIQUE,
    unidad VARCHAR(20) NOT NULL,
    stock DECIMAL(12,3) NOT NULL DEFAULT 0,
    stock_minimo DECIMAL(12,3) NOT NULL DEFAULT 0,
    costo_unitario DECIMAL(10,2) NOT NULL DEFAULT 0,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_ingredientes_stock CHECK (stock >= 0),
    CONSTRAINT chk_ingredientes_minimo CHECK (stock_minimo >= 0),
    CONSTRAINT chk_ingredientes_costo CHECK (costo_unitario >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recetas (
    platillo_id INT UNSIGNED NOT NULL,
    ingrediente_id INT UNSIGNED NOT NULL,
    cantidad DECIMAL(12,3) NOT NULL,
    PRIMARY KEY (platillo_id, ingrediente_id),
    CONSTRAINT chk_recetas_cantidad CHECK (cantidad > 0),
    CONSTRAINT fk_recetas_platillo FOREIGN KEY (platillo_id) REFERENCES platillos(id),
    CONSTRAINT fk_recetas_ingrediente FOREIGN KEY (ingrediente_id) REFERENCES ingredientes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mesas (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    numero VARCHAR(10) NOT NULL UNIQUE,
    capacidad TINYINT UNSIGNED NOT NULL,
    ubicacion VARCHAR(50) NOT NULL DEFAULT 'salón',
    activa BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT chk_mesas_capacidad CHECK (capacidad BETWEEN 1 AND 20)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservaciones (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT UNSIGNED NULL,
    mesa_id INT UNSIGNED NULL,
    nombre_cliente VARCHAR(120) NOT NULL,
    email_cliente VARCHAR(254) NOT NULL,
    telefono VARCHAR(25) NOT NULL,
    personas TINYINT UNSIGNED NOT NULL,
    fecha_hora DATETIME NOT NULL,
    estado ENUM('solicitada', 'confirmada', 'cancelada', 'completada')
        NOT NULL DEFAULT 'solicitada',
    notas VARCHAR(300) NOT NULL DEFAULT '',
    creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_reservaciones_personas CHECK (personas BETWEEN 1 AND 20),
    CONSTRAINT fk_reservaciones_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    CONSTRAINT fk_reservaciones_mesa FOREIGN KEY (mesa_id) REFERENCES mesas(id) ON DELETE SET NULL,
    INDEX idx_reservaciones_fecha_estado (fecha_hora, estado)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pedidos (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT UNSIGNED NULL,
    mesa_id INT UNSIGNED NULL,
    tipo ENUM('salon', 'recoger', 'domicilio') NOT NULL,
    estado ENUM('nuevo', 'preparacion', 'listo', 'entregado', 'cancelado')
        NOT NULL DEFAULT 'nuevo',
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    descuento DECIMAL(12,2) NOT NULL DEFAULT 0,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_pedidos_totales CHECK (subtotal >= 0 AND descuento >= 0 AND total >= 0),
    CONSTRAINT fk_pedidos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    CONSTRAINT fk_pedidos_mesa FOREIGN KEY (mesa_id) REFERENCES mesas(id) ON DELETE SET NULL,
    INDEX idx_pedidos_estado_fecha (estado, creado_en)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pedido_detalles (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    pedido_id INT UNSIGNED NOT NULL,
    platillo_id INT UNSIGNED NOT NULL,
    cantidad TINYINT UNSIGNED NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    observaciones VARCHAR(300) NOT NULL DEFAULT '',
    CONSTRAINT chk_detalles_cantidad CHECK (cantidad BETWEEN 1 AND 20),
    CONSTRAINT chk_detalles_precio CHECK (precio_unitario >= 0),
    CONSTRAINT fk_detalles_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    CONSTRAINT fk_detalles_platillo FOREIGN KEY (platillo_id) REFERENCES platillos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pagos (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    pedido_id INT UNSIGNED NOT NULL UNIQUE,
    metodo ENUM('efectivo', 'tarjeta', 'transferencia') NOT NULL,
    importe DECIMAL(12,2) NOT NULL,
    referencia VARCHAR(100) NOT NULL DEFAULT '',
    pagado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_pagos_importe CHECK (importe > 0),
    CONSTRAINT fk_pagos_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
    INDEX idx_pagos_fecha (pagado_en)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS movimientos_inventario (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    ingrediente_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NULL,
    tipo ENUM('entrada', 'ajuste', 'consumo') NOT NULL,
    cantidad DECIMAL(12,3) NOT NULL,
    nota VARCHAR(255) NOT NULL DEFAULT '',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_movimientos_ingrediente FOREIGN KEY (ingrediente_id) REFERENCES ingredientes(id),
    CONSTRAINT fk_movimientos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_movimientos_fecha (creado_en)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bitacora_reservaciones (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    reservacion_id INT UNSIGNED NOT NULL,
    estado_anterior VARCHAR(20) NOT NULL,
    estado_nuevo VARCHAR(20) NOT NULL,
    cambiado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bitacora_reservacion FOREIGN KEY (reservacion_id) REFERENCES reservaciones(id) ON DELETE CASCADE,
    INDEX idx_bitacora_fecha (cambiado_en)
) ENGINE=InnoDB;

DROP TRIGGER IF EXISTS trg_reservaciones_bitacora;
CREATE TRIGGER trg_reservaciones_bitacora
    AFTER UPDATE ON reservaciones
    FOR EACH ROW
    INSERT INTO bitacora_reservaciones (reservacion_id, estado_anterior, estado_nuevo)
    SELECT NEW.id, OLD.estado, NEW.estado FROM DUAL WHERE OLD.estado <> NEW.estado;

DROP PROCEDURE IF EXISTS sp_reservaciones_por_fecha;
CREATE PROCEDURE sp_reservaciones_por_fecha(IN p_fecha DATE)
    SQL SECURITY INVOKER
    SELECT id, nombre_cliente, telefono, personas, fecha_hora, estado
    FROM reservaciones
    WHERE DATE(fecha_hora) = p_fecha
    ORDER BY fecha_hora;
