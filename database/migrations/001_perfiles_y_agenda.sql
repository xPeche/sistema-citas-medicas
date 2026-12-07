CREATE TABLE IF NOT EXISTS Usuario (
    idUsuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(120) NOT NULL UNIQUE,
    passwordHash VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'medico', 'paciente') NOT NULL,
    idMedico INT UNSIGNED NULL UNIQUE,
    idPaciente INT UNSIGNED NULL UNIQUE,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creadoEn DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_medico FOREIGN KEY (idMedico)
        REFERENCES Medico(idMedico) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_usuario_paciente FOREIGN KEY (idPaciente)
        REFERENCES Paciente(idPaciente) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Especialidad (
    idEspecialidad INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL UNIQUE,
    activa TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS MedicoEspecialidad (
    idMedico INT UNSIGNED NOT NULL,
    idEspecialidad INT UNSIGNED NOT NULL,
    PRIMARY KEY (idMedico, idEspecialidad),
    CONSTRAINT fk_medico_especialidad_medico FOREIGN KEY (idMedico)
        REFERENCES Medico(idMedico) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_medico_especialidad_especialidad FOREIGN KEY (idEspecialidad)
        REFERENCES Especialidad(idEspecialidad) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS PacienteMedico (
    idPaciente INT UNSIGNED NOT NULL,
    idMedico INT UNSIGNED NOT NULL,
    fechaRegistro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idPaciente, idMedico),
    CONSTRAINT fk_paciente_medico_paciente FOREIGN KEY (idPaciente)
        REFERENCES Paciente(idPaciente) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_paciente_medico_medico FOREIGN KEY (idMedico)
        REFERENCES Medico(idMedico) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS DisponibilidadMedico (
    idDisponibilidad INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idMedico INT UNSIGNED NOT NULL,
    fechaHora DATETIME NOT NULL,
    duracionMinutos SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    estado ENUM('Disponible', 'Reservado', 'Bloqueado') NOT NULL DEFAULT 'Disponible',
    numeroCita INT UNSIGNED NULL UNIQUE,
    creadoEn DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_disponibilidad_duracion CHECK (duracionMinutos > 0),
    CONSTRAINT chk_disponibilidad_precio CHECK (precio >= 0),
    CONSTRAINT fk_disponibilidad_medico FOREIGN KEY (idMedico)
        REFERENCES Medico(idMedico) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_disponibilidad_cita FOREIGN KEY (numeroCita)
        REFERENCES CitaMedica(numeroCita) ON UPDATE CASCADE ON DELETE SET NULL,
    UNIQUE KEY uq_disponibilidad_medico_fecha (idMedico, fechaHora),
    INDEX idx_disponibilidad_fecha_estado (fechaHora, estado)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Pago (
    idPago INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numeroCita INT UNSIGNED NOT NULL UNIQUE,
    metodo ENUM('Efectivo', 'Tarjeta', 'Transferencia', 'Seguro', 'Otro') NOT NULL,
    estado ENUM('Pendiente', 'Registrado', 'Fallido') NOT NULL DEFAULT 'Pendiente',
    importe DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    referencia VARCHAR(120) NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_pago_importe CHECK (importe >= 0),
    CONSTRAINT fk_pago_cita FOREIGN KEY (numeroCita)
        REFERENCES CitaMedica(numeroCita) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO Especialidad (nombre) VALUES
    ('Medicina general'),
    ('Medicina interna'),
    ('Pediatría'),
    ('Ginecología'),
    ('Cardiología'),
    ('Dermatología'),
    ('Oftalmología'),
    ('Odontología')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);