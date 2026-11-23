DROP DATABASE IF EXISTS db_devconnect;
CREATE DATABASE db_devconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_devconnect;

-- 1. Usuarios (Login, registro y perfil)
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) UNIQUE NOT NULL,
    nom_real VARCHAR(100) NOT NULL,
    correo VARCHAR(150) UNIQUE NOT NULL,
    contrasena VARCHAR(255) NOT NULL,
    foto_perfil VARCHAR(255) DEFAULT 'default.jpg'
) ENGINE=InnoDB;

-- 2. Categorías para filtros sumativos (Backend, Frontend, BBDD...)
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) UNIQUE NOT NULL
) ENGINE=InnoDB;

-- 3. Preguntas del foro (el estado "resuelta" se saca de respuestas.es_solucion)
CREATE TABLE preguntas (
    id_pregunta INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_categoria INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT NOT NULL,
    fecha_publicacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_categoria) REFERENCES categorias (id_categoria)
) ENGINE=InnoDB;

-- 4. Respuestas a preguntas (máximo 500 caracteres)
CREATE TABLE respuestas (
    id_respuesta INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT NOT NULL,
    id_usuario INT NOT NULL,
    contenido VARCHAR(500) NOT NULL,
    es_solucion TINYINT(1) NOT NULL DEFAULT 0,
    fecha_publicacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pregunta) REFERENCES preguntas (id_pregunta),
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB;

-- 5. Amistades 
CREATE TABLE amistades (
    id_amistad INT AUTO_INCREMENT PRIMARY KEY,
    id_solicitante INT NOT NULL,
    id_destinatario INT NOT NULL,
    estado ENUM('pendiente', 'aceptada', 'bloqueado') DEFAULT 'pendiente',
    FOREIGN KEY (id_solicitante) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_destinatario) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB;

-- 6. Mensajes privados del chat (contenido NULL por si solo envían un archivo)
CREATE TABLE mensajes (
    id_mensaje INT AUTO_INCREMENT PRIMARY KEY,
    id_emisor INT NOT NULL,
    id_receptor INT NOT NULL,
    contenido VARCHAR(250) NULL,
    fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    leido TINYINT(1) NOT NULL DEFAULT 0,
    eliminado TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (id_emisor) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_receptor) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB;

-- 7. Adjuntos múltiples (para preguntas, respuestas y mensajes del chat)
CREATE TABLE adjuntos (
    id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT NULL,
    id_respuesta INT NULL,
    id_mensaje INT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    FOREIGN KEY (id_pregunta) REFERENCES preguntas (id_pregunta),
    FOREIGN KEY (id_respuesta) REFERENCES respuestas (id_respuesta),
    FOREIGN KEY (id_mensaje) REFERENCES mensajes (id_mensaje)
) ENGINE=InnoDB;

-- 8. Likes en preguntas (PK compuesta impide duplicados)
CREATE TABLE likes_preguntas (
    id_usuario INT NOT NULL,
    id_pregunta INT NOT NULL,
    PRIMARY KEY (id_usuario, id_pregunta),
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_pregunta) REFERENCES preguntas (id_pregunta)
) ENGINE=InnoDB;

-- 9. Likes en respuestas (PK compuesta impide duplicados)
CREATE TABLE likes_respuestas (
    id_usuario INT NOT NULL,
    id_respuesta INT NOT NULL,
    PRIMARY KEY (id_usuario, id_respuesta),
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_respuesta) REFERENCES respuestas (id_respuesta)
) ENGINE=InnoDB;

-- 10. Likes en mensajes del chat (PK compuesta impide duplicados)
CREATE TABLE likes_mensajes (
    id_usuario INT NOT NULL,
    id_mensaje INT NOT NULL,
    PRIMARY KEY (id_usuario, id_mensaje),
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario),
    FOREIGN KEY (id_mensaje) REFERENCES mensajes (id_mensaje)
) ENGINE=InnoDB;

-- Categorías base para arrancar el foro
INSERT INTO categorias (nombre) VALUES
('Backend'),
('Frontend'),
('Bases de Datos'),
('Git y DevOps'),
('General');