CREATE DATABASE sistema_encuestas;
USE sistema_encuestas;

-- 1. Tabla de usuarios (compatible con tu login y registro + edad)
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(150) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    correo VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('usuario', 'administrador') DEFAULT 'usuario',
    edad INT DEFAULT NULL
);

-- 2. Tabla de aplicaciones
CREATE TABLE aplicaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_app VARCHAR(100) NOT NULL,
    es_productiva TINYINT(1) NOT NULL -- 1 = Productiva, 0 = No productiva
);

-- 3. Tabla para guardar las respuestas de la encuesta (horas de uso)
CREATE TABLE registro_uso (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    app_id INT NOT NULL,
    horas_uso DECIMAL(5, 2) NOT NULL,
    fecha DATE NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (app_id) REFERENCES aplicaciones(id) ON DELETE CASCADE
);

-- Datos iniciales de aplicaciones para probar el formulario
INSERT INTO aplicaciones (nombre_app, es_productiva) VALUES 
('Duolingo', 1),
('Microsoft Excel', 1),
('Notion', 1),
('TikTok', 0),
('Instagram', 0),
('YouTube', 0);
