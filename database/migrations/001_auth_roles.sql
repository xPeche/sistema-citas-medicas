-- =====================================================
-- PROPUESTA DE MIGRACION: AUTENTICACION Y ROLES
-- No se ejecuta por defecto; requiere aprobación previa.
-- =====================================================

-- 1) Objetivo:
-- Crear tablas de autenticación para usuarios, roles y permisos,
-- evitando tocar el esquema clínico original.
--
-- 2) Relación que resuelve:
-- Administra quién puede acceder a cada módulo y conserva
-- compatibilidad con Persona / Paciente / Medico.
--
-- 3) Compatibilidad:
-- Mantiene intactas las tablas ya existentes y crea nuevas
-- tablas auxiliares con claves foráneas hacia Persona o un
-- usuario de aplicación.
--
-- 4) Reversión:
-- Ejecutar DROP TABLE IF EXISTS ... para deshacer la migración.

CREATE TABLE Rol (
    idRol INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(40) NOT NULL UNIQUE,
    descripcion VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE Usuario (
    idUsuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigoPersona INT UNSIGNED NULL,
    nombreUsuario VARCHAR(80) NOT NULL UNIQUE,
    passwordHash VARCHAR(255) NOT NULL,
    email VARCHAR(120) UNIQUE,
    estado ENUM('Activo', 'Inactivo', 'Bloqueado') NOT NULL DEFAULT 'Activo',
    ultimoLogin DATETIME NULL,
    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_persona
        FOREIGN KEY (codigoPersona)
        REFERENCES Persona(codigo)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE UsuarioRol (
    idUsuario INT UNSIGNED NOT NULL,
    idRol INT UNSIGNED NOT NULL,
    PRIMARY KEY (idUsuario, idRol),
    CONSTRAINT fk_ur_usuario FOREIGN KEY (idUsuario) REFERENCES Usuario(idUsuario),
    CONSTRAINT fk_ur_rol FOREIGN KEY (idRol) REFERENCES Rol(idRol)
) ENGINE=InnoDB;

INSERT INTO Rol (nombre, descripcion) VALUES
('Administrador', 'Acceso completo al sistema'),
('Recepcion', 'Agenda y pacientes'),
('Medico', 'Acceso a citas y expedientes autorizados');
