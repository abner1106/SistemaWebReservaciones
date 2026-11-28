ALTER TABLE ventas
    ADD COLUMN IF NOT EXISTS metodo_pago ENUM('efectivo', 'tarjeta', 'transferencia') NOT NULL DEFAULT 'efectivo'
    AFTER total;
