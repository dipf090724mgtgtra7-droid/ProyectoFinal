CREATE DATABASE sistema_encuestas;
USE sistema_encuestas;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(150) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    correo VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('usuario', 'administrador') DEFAULT 'usuario',
    edad INT DEFAULT NULL
);

CREATE TABLE aplicaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_app VARCHAR(100) NOT NULL,
    es_productiva TINYINT(1) NOT NULL 
);

CREATE TABLE registro_uso (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    app_id INT NOT NULL,
    horas_uso DECIMAL(5, 2) NOT NULL,
    fecha DATE NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (app_id) REFERENCES aplicaciones(id) ON DELETE CASCADE
);

INSERT INTO aplicaciones (nombre_app, es_productiva) VALUES 
('Duolingo', 1),
('Microsoft Excel', 1),
('Notion', 1),
('TikTok', 0),
('Instagram', 0),
('YouTube', 0);

INSERT INTO registro_uso (usuario_id, app_id, horas_uso, fecha) VALUES
(1, 1, 1.5, '2026-12-03'),
(1, 4, 2.0, '2026-12-03'),
(1, 6, 1.0, '2026-12-03'),
(1, 2, 3.0, '2026-12-03'),
(1, 3, 1.5, '2026-12-03'),
(1, 5, 0.5, '2026-12-03');

USE sistema_encuestas;

INSERT INTO usuarios (nombre_completo, usuario, correo, password_hash, rol, edad) VALUES
('Sofia Ramirez', 'sofia_r', 'sofia@ejemplo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'usuario', 16),
('Carlos Mendoza', 'carlos_m', 'carlos@ejemplo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'usuario', 22),
('Elena Torres', 'elena_t', 'elena@ejemplo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'usuario', 34);