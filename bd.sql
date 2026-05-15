-- ============================================
-- BASE DE DATOS: pokeapi
-- En HeidiSQL pega esto y ejecuta con F9
-- ============================================

CREATE DATABASE IF NOT EXISTS pokeapi;
USE pokeapi;

-- Tabla de usuarios con contraseña
CREATE TABLE IF NOT EXISTS usuarios (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(50)  NOT NULL UNIQUE,
    contrasena   VARCHAR(255) NOT NULL
);

-- Tabla de puntajes
CREATE TABLE IF NOT EXISTS puntajes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    puntaje    INT NOT NULL,
    fecha      DATETIME NOT NULL DEFAULT NOW(),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabla de logs
CREATE TABLE IF NOT EXISTS logs (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    mensaje TEXT NOT NULL,
    fecha   DATETIME NOT NULL DEFAULT NOW()
);
