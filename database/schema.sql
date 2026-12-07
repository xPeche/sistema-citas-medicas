-- =====================================================
-- BASE DE DATOS: SISTEMA DE CITAS MEDICAS
-- Motor: MySQL / MariaDB (XAMPP)
-- =====================================================

CREATE DATABASE IF NOT EXISTS sistema_citas_medicas
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE sistema_citas_medicas;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS CitaMedicaDetallada;
DROP TABLE IF EXISTS FacturaDetallada;
DROP TABLE IF EXISTS HistorialClinico;
DROP TABLE IF EXISTS ConsultaMedica;
DROP TABLE IF EXISTS Calendario;
DROP TABLE IF EXISTS Receta;
DROP TABLE IF EXISTS Factura;
DROP TABLE IF EXISTS CitaMedica;
DROP TABLE IF EXISTS Enfermedad;
DROP TABLE IF EXISTS Medico;
DROP TABLE IF EXISTS Paciente;
DROP TABLE IF EXISTS Persona;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- 1. PERSONA
-- Clase padre de Paciente y Medico
-- =====================================================

CREATE TABLE Persona (
    codigo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    appPaterno VARCHAR(60) NOT NULL,
    appMaterno VARCHAR(60),
    telefono VARCHAR(20),
    email VARCHAR(120) UNIQUE
) ENGINE=InnoDB;

-- =====================================================
-- 2. PACIENTE
-- =====================================================

CREATE TABLE Paciente (
    idPaciente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo INT UNSIGNED NOT NULL UNIQUE,
    sintomas TEXT,
    fechaNacimiento DATE NOT NULL,

    CONSTRAINT fk_paciente_persona
        FOREIGN KEY (codigo)
        REFERENCES Persona(codigo)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- 3. MEDICO
-- =====================================================

CREATE TABLE Medico (
    idMedico INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo INT UNSIGNED NOT NULL UNIQUE,
    noCedula VARCHAR(30) NOT NULL UNIQUE,
    cp VARCHAR(10),
    horarioAtencion VARCHAR(150) NOT NULL,

    CONSTRAINT fk_medico_persona
        FOREIGN KEY (codigo)
        REFERENCES Persona(codigo)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- 4. CITAMEDICA
-- Relacionada con Paciente y Medico
-- =====================================================

CREATE TABLE CitaMedica (
    numeroCita INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fechaCita DATETIME NOT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    idPaciente INT UNSIGNED NOT NULL,
    idMedico INT UNSIGNED NOT NULL,
    estado ENUM(
        'Pendiente',
        'Confirmada',
        'En curso',
        'Finalizada',
        'Cancelada'
    ) NOT NULL DEFAULT 'Pendiente',
    motivo VARCHAR(255),

    CONSTRAINT chk_cita_precio
        CHECK (precio >= 0),

    CONSTRAINT fk_cita_paciente
        FOREIGN KEY (idPaciente)
        REFERENCES Paciente(idPaciente)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_cita_medico
        FOREIGN KEY (idMedico)
        REFERENCES Medico(idMedico)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_cita_fecha (fechaCita),
    INDEX idx_cita_paciente (idPaciente),
    INDEX idx_cita_medico (idMedico)
) ENGINE=InnoDB;

-- =====================================================
-- 5. CALENDARIO
-- Relacionado directamente con CitaMedica
-- NO se relaciona con Receta
-- =====================================================

CREATE TABLE Calendario (
    citaId INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numeroCita INT UNSIGNED NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    estado ENUM(
        'Disponible',
        'Reservado',
        'Ocupado',
        'Cancelado'
    ) NOT NULL DEFAULT 'Reservado',
    descripcion VARCHAR(255),

    CONSTRAINT fk_calendario_cita
        FOREIGN KEY (numeroCita)
        REFERENCES CitaMedica(numeroCita)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    INDEX idx_calendario_fecha_hora (fecha, hora)
) ENGINE=InnoDB;

-- =====================================================
-- 6. CONSULTAMEDICA
-- Relacionada directamente con CitaMedica
-- =====================================================

CREATE TABLE ConsultaMedica (
    idConsultaMedica INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numeroCita INT UNSIGNED NOT NULL,
    diagnostico TEXT NOT NULL,
    fechaConsulta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    observaciones TEXT,

    CONSTRAINT fk_consulta_cita
        FOREIGN KEY (numeroCita)
        REFERENCES CitaMedica(numeroCita)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_consulta_cita (numeroCita)
) ENGINE=InnoDB;

-- =====================================================
-- 7. ENFERMEDAD
-- =====================================================

CREATE TABLE Enfermedad (
    idEnfermedad INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    descripcion TEXT,

    CONSTRAINT uq_enfermedad_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

-- =====================================================
-- 8. HISTORIALCLINICO
-- Relacionado con Paciente y Enfermedad
-- =====================================================

CREATE TABLE HistorialClinico (
    idHistorial INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idPaciente INT UNSIGNED NOT NULL,
    idEnfermedad INT UNSIGNED NOT NULL,
    fecha DATE NOT NULL,
    descripcion TEXT,
    notas TEXT,

    CONSTRAINT fk_historial_paciente
        FOREIGN KEY (idPaciente)
        REFERENCES Paciente(idPaciente)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_historial_enfermedad
        FOREIGN KEY (idEnfermedad)
        REFERENCES Enfermedad(idEnfermedad)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_historial_paciente (idPaciente),
    INDEX idx_historial_enfermedad (idEnfermedad)
) ENGINE=InnoDB;

-- =====================================================
-- 9. RECETA
-- Conserva el medicamento como texto.
-- No se crea AlmacenMedicina.
-- =====================================================

CREATE TABLE Receta (
    idReceta INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idPaciente INT UNSIGNED NOT NULL,
    numeroCita INT UNSIGNED NOT NULL,
    medicamento VARCHAR(200) NOT NULL,
    dosis VARCHAR(120),
    frecuencia VARCHAR(120),
    duracion VARCHAR(120),
    indicaciones TEXT,
    fechaEmision DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_receta_paciente
        FOREIGN KEY (idPaciente)
        REFERENCES Paciente(idPaciente)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_receta_cita
        FOREIGN KEY (numeroCita)
        REFERENCES CitaMedica(numeroCita)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_receta_paciente (idPaciente),
    INDEX idx_receta_cita (numeroCita)
) ENGINE=InnoDB;

-- =====================================================
-- 10. FACTURA
-- =====================================================

CREATE TABLE Factura (
    idFactura INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numeroCita INT UNSIGNED NOT NULL UNIQUE,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    iva DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10,2)
        GENERATED ALWAYS AS (subtotal + iva) STORED,

    CONSTRAINT chk_factura_subtotal
        CHECK (subtotal >= 0),

    CONSTRAINT chk_factura_iva
        CHECK (iva >= 0),

    CONSTRAINT fk_factura_cita
        FOREIGN KEY (numeroCita)
        REFERENCES CitaMedica(numeroCita)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- 11. FACTURADETALLADA
-- Cada detalle pertenece a una factura.
-- =====================================================

CREATE TABLE FacturaDetallada (
    idDetalleFactura INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idFactura INT UNSIGNED NOT NULL,
    concepto VARCHAR(200) NOT NULL,
    cantidad INT UNSIGNED NOT NULL DEFAULT 1,
    precioUnitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2)
        GENERATED ALWAYS AS (cantidad * precioUnitario) STORED,

    CONSTRAINT chk_detalle_cantidad
        CHECK (cantidad > 0),

    CONSTRAINT chk_detalle_precio
        CHECK (precioUnitario >= 0),

    CONSTRAINT fk_detalle_factura
        FOREIGN KEY (idFactura)
        REFERENCES Factura(idFactura)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 12. CITAMEDICADETALLADA
-- Detalles clínicos asociados a una consulta.
-- =====================================================

CREATE TABLE CitaMedicaDetallada (
    idDetalleConsulta INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idConsultaMedica INT UNSIGNED NOT NULL,
    diagnostico TEXT NOT NULL,
    idReceta INT UNSIGNED NULL,
    observaciones TEXT,

    CONSTRAINT fk_detalle_consulta
        FOREIGN KEY (idConsultaMedica)
        REFERENCES ConsultaMedica(idConsultaMedica)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_detalle_receta
        FOREIGN KEY (idReceta)
        REFERENCES Receta(idReceta)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- FIN DEL SCRIPT
-- =====================================================
