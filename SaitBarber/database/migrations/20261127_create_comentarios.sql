CREATE TABLE IF NOT EXISTS comentarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cita_id INT UNSIGNED NULL,
    barbero_id INT UNSIGNED NULL,
    cliente_id INT UNSIGNED NULL,
    autor_usuario_id INT UNSIGNED NOT NULL,
    texto TEXT NOT NULL,
    calificacion TINYINT UNSIGNED NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_comentarios_cita (cita_id),
    KEY idx_comentarios_barbero (barbero_id),
    KEY idx_comentarios_cliente (cliente_id),
    KEY idx_comentarios_autor (autor_usuario_id),
    CONSTRAINT fk_comentarios_cita FOREIGN KEY (cita_id) REFERENCES citas (id) ON DELETE SET NULL,
    CONSTRAINT fk_comentarios_barbero FOREIGN KEY (barbero_id) REFERENCES barberos (id) ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_cliente FOREIGN KEY (cliente_id) REFERENCES clientes (id) ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_autor FOREIGN KEY (autor_usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
