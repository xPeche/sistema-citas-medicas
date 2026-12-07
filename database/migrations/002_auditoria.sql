USE sistema_citas_medicas;

CREATE TABLE IF NOT EXISTS AuditLog (
    idAudit BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idUsuario INT UNSIGNED NULL,
    rol VARCHAR(20) NOT NULL,
    accion VARCHAR(60) NOT NULL,
    entidad VARCHAR(40) NOT NULL,
    idEntidad BIGINT UNSIGNED NULL,
    creadoEn DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_usuario FOREIGN KEY (idUsuario)
        REFERENCES Usuario(idUsuario) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_audit_entidad (entidad, idEntidad, creadoEn),
    INDEX idx_audit_usuario (idUsuario, creadoEn)
) ENGINE=InnoDB;
