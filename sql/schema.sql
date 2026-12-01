CREATE DATABASE IF NOT EXISTS app_comentarios
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE app_comentarios;

CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    author VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comment_id INT NOT NULL,
    author VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_replies_comment_created_at (comment_id, created_at),
    CONSTRAINT fk_replies_comment_id FOREIGN KEY (comment_id) REFERENCES comments (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO comments (author, content, created_at) VALUES
('María', '¡Muy buena la clase de hoy! El concepto de vibe coding me dejó pensando.', NOW()),
('Juan', '¿Alguien pudo hacer funcionar la app después del sprint?', NOW()),
('Ana', 'Creo que el problema principal es que sin spec la IA no sabe qué puede tocar.', NOW());

INSERT INTO replies (comment_id, author, content, created_at)
SELECT id, 'Lucía', 'Coincido, el concepto de vibe coding cambia la forma de trabajar.', NOW()
FROM comments ORDER BY id LIMIT 1;

INSERT INTO replies (comment_id, author, content, created_at)
SELECT id, 'Pedro', 'A mí me costó arrancar hasta que apliqué la especificación.', NOW()
FROM comments ORDER BY id LIMIT 1 OFFSET 1;

INSERT INTO replies (comment_id, author, content, created_at)
SELECT id, 'Sofía', 'Totalmente: sin spec, el agente inventa alcance.', NOW()
FROM comments ORDER BY id LIMIT 1 OFFSET 2;
