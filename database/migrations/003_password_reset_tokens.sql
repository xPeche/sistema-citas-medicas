USE sistema_citas_medicas;

CREATE TABLE IF NOT EXISTS PasswordResetToken (
    idToken BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idUsuario INT UNSIGNED NOT NULL,
    tokenHash CHAR(64) NOT NULL UNIQUE,
    expiraEn DATETIME NOT NULL,
    creadoEn DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    usadoEn DATETIME NULL,
    CONSTRAINT fk_password_reset_usuario FOREIGN KEY (idUsuario)
        REFERENCES Usuario(idUsuario) ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_password_reset_usuario_estado (idUsuario, usadoEn, expiraEn)
) ENGINE=InnoDB;
