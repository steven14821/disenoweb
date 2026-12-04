-- MySQL opcional. Con SQLite no hace falta importar nada: la tabla se crea sola.
CREATE DATABASE IF NOT EXISTS tienda_pagos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tienda_pagos;

CREATE TABLE IF NOT EXISTS pedidos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    referencia VARCHAR(80) NOT NULL UNIQUE,
    items_json TEXT NOT NULL,
    total_centavos BIGINT UNSIGNED NOT NULL,
    estado VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    transaccion_id VARCHAR(120) DEFAULT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
