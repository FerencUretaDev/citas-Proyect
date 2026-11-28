
CREATE TABLE IF NOT EXISTS resoluciones_pagos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pago_id INT NOT NULL,
    cita_id INT NOT NULL,
    administrador_id INT NOT NULL,

    accion ENUM(
        'reprogramar',
        'regularizar_atencion',
        'gestionar_devolucion'
    ) NOT NULL,

    motivo TEXT NOT NULL,

    estado_pago_anterior VARCHAR(30) NOT NULL,
    estado_pago_nuevo VARCHAR(30) NOT NULL,
    estado_cita_anterior VARCHAR(30) NOT NULL,
    estado_cita_nuevo VARCHAR(30) NOT NULL,

    fecha_resolucion TIMESTAMP
        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    KEY idx_resolucion_pago (pago_id),
    KEY idx_resolucion_cita (cita_id),
    KEY idx_resolucion_admin (administrador_id),

    CONSTRAINT fk_resolucion_pago
        FOREIGN KEY (pago_id)
        REFERENCES pagos(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_resolucion_cita
        FOREIGN KEY (cita_id)
        REFERENCES citas(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_resolucion_admin
        FOREIGN KEY (administrador_id)
        REFERENCES usuarios(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;
