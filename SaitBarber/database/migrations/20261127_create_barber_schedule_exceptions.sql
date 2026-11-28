CREATE TABLE IF NOT EXISTS excepciones_horario_barbero (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    barbero_id INT UNSIGNED NOT NULL,
    fecha DATE NOT NULL,
    sin_servicio TINYINT(1) NOT NULL DEFAULT 0,
    hora_inicio TIME NULL,
    hora_fin TIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_excepciones_horario_barbero_fecha (barbero_id, fecha),
    CONSTRAINT fk_excepciones_horario_barbero
        FOREIGN KEY (barbero_id) REFERENCES barberos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
