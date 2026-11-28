CREATE TABLE IF NOT EXISTS cita_cancelaciones (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cita_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    rol ENUM('cliente', 'barbero') NOT NULL,
    cancelada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_cita_cancelaciones_cita (cita_id),
    KEY idx_cita_cancelaciones_fecha (cancelada_en),
    CONSTRAINT fk_cita_cancelaciones_cita FOREIGN KEY (cita_id) REFERENCES citas (id) ON DELETE CASCADE,
    CONSTRAINT fk_cita_cancelaciones_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
