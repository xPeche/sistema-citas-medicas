-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 06-12-2026 a las 23:57:30
-- Versión del servidor: 10.4.32-MariaDB-log
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sistema_citas_medicas`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditlog`
--

CREATE TABLE `auditlog` (
  `idAudit` bigint(20) UNSIGNED NOT NULL,
  `idUsuario` int(10) UNSIGNED DEFAULT NULL,
  `rol` varchar(20) NOT NULL,
  `accion` varchar(60) NOT NULL,
  `entidad` varchar(40) NOT NULL,
  `idEntidad` bigint(20) UNSIGNED DEFAULT NULL,
  `creadoEn` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `auditlog`
--

INSERT INTO `auditlog` (`idAudit`, `idUsuario`, `rol`, `accion`, `entidad`, `idEntidad`, `creadoEn`) VALUES
(7, 3, 'medico', 'auth.login', 'Usuario', 3, '2026-12-05 21:25:41'),
(9, 3, 'medico', 'auth.login', 'Usuario', 3, '2026-12-05 21:26:23'),
(11, 3, 'medico', 'auth.logout', 'Usuario', 3, '2026-12-05 21:26:52'),
(13, 5, 'paciente', 'auth.login', 'Usuario', 5, '2026-12-05 21:27:16'),
(15, 5, 'paciente', 'auth.logout', 'Usuario', 5, '2026-12-05 21:28:13'),
(17, 1, 'admin', 'auth.login', 'Usuario', 1, '2026-12-05 21:28:20'),
(19, 1, 'admin', 'auth.logout', 'Usuario', 1, '2026-12-05 21:28:31'),
(21, 3, 'medico', 'auth.login', 'Usuario', 3, '2026-12-05 21:29:33'),
(23, 3, 'medico', 'auth.logout', 'Usuario', 3, '2026-12-05 22:26:40'),
(25, 3, 'medico', 'auth.login', 'Usuario', 3, '2026-12-05 22:27:04'),
(27, 3, 'medico', 'clinical.consultations.listed', 'ConsultaMedica', NULL, '2026-12-05 22:28:31'),
(29, 3, 'medico', 'appointment.directory.viewed', 'CitaMedica', NULL, '2026-12-05 22:28:55'),
(31, 3, 'medico', 'auth.logout', 'Usuario', 3, '2026-12-05 22:30:01'),
(33, 5, 'paciente', 'auth.login', 'Usuario', 5, '2026-12-05 22:30:41'),
(35, 5, 'paciente', 'appointment.directory.viewed', 'CitaMedica', NULL, '2026-12-05 22:32:52'),
(37, 5, 'paciente', 'auth.logout', 'Usuario', 5, '2026-12-05 22:33:15'),
(39, 1, 'admin', 'auth.login', 'Usuario', 1, '2026-12-05 22:33:33'),
(41, 1, 'admin', 'appointment.directory.viewed', 'CitaMedica', NULL, '2026-12-05 22:33:51'),
(43, 1, 'admin', 'auth.logout', 'Usuario', 1, '2026-12-05 22:34:09'),
(45, 1, 'admin', 'auth.login', 'Usuario', 1, '2026-12-05 22:35:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `calendario`
--

CREATE TABLE `calendario` (
  `citaId` int(10) UNSIGNED NOT NULL,
  `numeroCita` int(10) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `estado` enum('Disponible','Reservado','Ocupado','Cancelado') NOT NULL DEFAULT 'Reservado',
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citamedica`
--

CREATE TABLE `citamedica` (
  `numeroCita` int(10) UNSIGNED NOT NULL,
  `fechaCita` datetime NOT NULL,
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `idPaciente` int(10) UNSIGNED NOT NULL,
  `idMedico` int(10) UNSIGNED NOT NULL,
  `estado` enum('Pendiente','Confirmada','En curso','Finalizada','Cancelada') NOT NULL DEFAULT 'Pendiente',
  `motivo` varchar(255) DEFAULT NULL
) ;

--
-- Volcado de datos para la tabla `citamedica`
--

INSERT INTO `citamedica` (`numeroCita`, `fechaCita`, `precio`, `idPaciente`, `idMedico`, `estado`, `motivo`) VALUES
(1, '2026-12-07 06:24:07', 350.00, 1, 1, 'Pendiente', 'Consulta general'),
(3, '2026-12-08 08:24:07', 420.00, 3, 1, 'Confirmada', 'Control de seguimiento'),
(5, '2026-12-05 07:24:07', 500.00, 1, 1, 'Finalizada', 'Valoraci?n cardiaca');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citamedicadetallada`
--

CREATE TABLE `citamedicadetallada` (
  `idDetalleConsulta` int(10) UNSIGNED NOT NULL,
  `idConsultaMedica` int(10) UNSIGNED NOT NULL,
  `diagnostico` text NOT NULL,
  `idReceta` int(10) UNSIGNED DEFAULT NULL,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `consultamedica`
--

CREATE TABLE `consultamedica` (
  `idConsultaMedica` int(10) UNSIGNED NOT NULL,
  `numeroCita` int(10) UNSIGNED NOT NULL,
  `diagnostico` text NOT NULL,
  `fechaConsulta` datetime NOT NULL DEFAULT current_timestamp(),
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `consultamedica`
--

INSERT INTO `consultamedica` (`idConsultaMedica`, `numeroCita`, `diagnostico`, `fechaConsulta`, `observaciones`) VALUES
(1, 1, 'Migra?a leve con fatiga', '2026-12-05 21:24:07', 'Paciente responde bien al descanso.'),
(3, 3, 'Lumbalgia sin compromiso neurol?gico', '2026-12-05 21:24:07', 'Se recomienda rehidrataci?n y ejercicio moderado.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `disponibilidadmedico`
--

CREATE TABLE `disponibilidadmedico` (
  `idDisponibilidad` int(10) UNSIGNED NOT NULL,
  `idMedico` int(10) UNSIGNED NOT NULL,
  `fechaHora` datetime NOT NULL,
  `duracionMinutos` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estado` enum('Disponible','Reservado','Bloqueado') NOT NULL DEFAULT 'Disponible',
  `numeroCita` int(10) UNSIGNED DEFAULT NULL,
  `creadoEn` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Volcado de datos para la tabla `disponibilidadmedico`
--

INSERT INTO `disponibilidadmedico` (`idDisponibilidad`, `idMedico`, `fechaHora`, `duracionMinutos`, `precio`, `estado`, `numeroCita`, `creadoEn`) VALUES
(1, 1, '2026-12-07 06:24:07', 30, 350.00, 'Disponible', NULL, '2026-12-05 21:24:07'),
(3, 1, '2026-12-08 08:24:07', 30, 420.00, 'Disponible', NULL, '2026-12-05 21:24:07'),
(5, 1, '2026-12-10 12:24:07', 60, 600.00, 'Disponible', NULL, '2026-12-05 21:24:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `enfermedad`
--

CREATE TABLE `enfermedad` (
  `idEnfermedad` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `enfermedad`
--

INSERT INTO `enfermedad` (`idEnfermedad`, `nombre`, `descripcion`) VALUES
(1, 'Migra?a', 'Dolor de cabeza recurrente'),
(3, 'Lumbalgia', 'Dolor lumbar de intensidad variable'),
(5, 'Hipertensi?n', 'Presi?n arterial elevada');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `especialidad`
--

CREATE TABLE `especialidad` (
  `idEspecialidad` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `especialidad`
--

INSERT INTO `especialidad` (`idEspecialidad`, `nombre`, `activa`) VALUES
(1, 'Medicina general', 1),
(3, 'Medicina interna', 1),
(5, 'Pediatr?a', 1),
(7, 'Ginecolog?a', 1),
(9, 'Cardiolog?a', 1),
(11, 'Dermatolog?a', 1),
(13, 'Oftalmolog?a', 1),
(15, 'Odontolog?a', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `factura`
--

CREATE TABLE `factura` (
  `idFactura` int(10) UNSIGNED NOT NULL,
  `numeroCita` int(10) UNSIGNED NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `iva` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) GENERATED ALWAYS AS (`subtotal` + `iva`) STORED
) ;

--
-- Volcado de datos para la tabla `factura`
--

INSERT INTO `factura` (`idFactura`, `numeroCita`, `fecha`, `subtotal`, `iva`) VALUES
(1, 1, '2026-12-05 21:24:07', 350.00, 35.00),
(3, 3, '2026-12-05 21:24:07', 420.00, 42.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facturadetallada`
--

CREATE TABLE `facturadetallada` (
  `idDetalleFactura` int(10) UNSIGNED NOT NULL,
  `idFactura` int(10) UNSIGNED NOT NULL,
  `concepto` varchar(200) NOT NULL,
  `cantidad` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `precioUnitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) GENERATED ALWAYS AS (`cantidad` * `precioUnitario`) STORED
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historialclinico`
--

CREATE TABLE `historialclinico` (
  `idHistorial` int(10) UNSIGNED NOT NULL,
  `idPaciente` int(10) UNSIGNED NOT NULL,
  `idEnfermedad` int(10) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `descripcion` text DEFAULT NULL,
  `notas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `historialclinico`
--

INSERT INTO `historialclinico` (`idHistorial`, `idPaciente`, `idEnfermedad`, `fecha`, `descripcion`, `notas`) VALUES
(1, 1, 1, '2026-11-15', 'Dolor de cabeza recurrente', 'Se recomienda control y hidrataci?n.'),
(3, 3, 3, '2026-11-23', 'Dolor lumbar', 'Revisi?n de postura y actividad f?sica.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `medico`
--

CREATE TABLE `medico` (
  `idMedico` int(10) UNSIGNED NOT NULL,
  `codigo` int(10) UNSIGNED NOT NULL,
  `noCedula` varchar(30) NOT NULL,
  `cp` varchar(10) DEFAULT NULL,
  `horarioAtencion` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `medico`
--

INSERT INTO `medico` (`idMedico`, `codigo`, `noCedula`, `cp`, `horarioAtencion`) VALUES
(1, 3, 'CED-001', '45010', 'Lunes a viernes 09:00-18:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `medicoespecialidad`
--

CREATE TABLE `medicoespecialidad` (
  `idMedico` int(10) UNSIGNED NOT NULL,
  `idEspecialidad` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `medicoespecialidad`
--

INSERT INTO `medicoespecialidad` (`idMedico`, `idEspecialidad`) VALUES
(1, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `paciente`
--

CREATE TABLE `paciente` (
  `idPaciente` int(10) UNSIGNED NOT NULL,
  `codigo` int(10) UNSIGNED NOT NULL,
  `sintomas` text DEFAULT NULL,
  `fechaNacimiento` date NOT NULL,
  `curp` char(18) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `paciente`
--

INSERT INTO `paciente` (`idPaciente`, `codigo`, `sintomas`, `fechaNacimiento`, `curp`) VALUES
(1, 5, 'Dolor de cabeza y cansancio', '1992-03-15', 'PERV920315MJCPLR01'),
(3, 7, 'Dolor lumbar intermitente', '1987-11-20', 'RATM871120HJCRMS02');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pacientemedico`
--

CREATE TABLE `pacientemedico` (
  `idPaciente` int(10) UNSIGNED NOT NULL,
  `idMedico` int(10) UNSIGNED NOT NULL,
  `fechaRegistro` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pacientemedico`
--

INSERT INTO `pacientemedico` (`idPaciente`, `idMedico`, `fechaRegistro`) VALUES
(1, 1, '2026-12-05 21:24:07'),
(3, 1, '2026-12-05 21:24:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pago`
--

CREATE TABLE `pago` (
  `idPago` int(10) UNSIGNED NOT NULL,
  `numeroCita` int(10) UNSIGNED NOT NULL,
  `metodo` enum('Efectivo','Tarjeta','Transferencia','Seguro','Otro') NOT NULL,
  `estado` enum('Pendiente','Registrado','Fallido') NOT NULL DEFAULT 'Pendiente',
  `importe` decimal(10,2) NOT NULL DEFAULT 0.00,
  `referencia` varchar(120) DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Volcado de datos para la tabla `pago`
--

INSERT INTO `pago` (`idPago`, `numeroCita`, `metodo`, `estado`, `importe`, `referencia`, `fecha`) VALUES
(1, 1, 'Tarjeta', 'Registrado', 350.00, NULL, '2026-12-05 21:24:07'),
(3, 3, 'Transferencia', 'Pendiente', 420.00, NULL, '2026-12-05 21:24:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `passwordresettoken`
--

CREATE TABLE `passwordresettoken` (
  `idToken` bigint(20) UNSIGNED NOT NULL,
  `idUsuario` int(10) UNSIGNED NOT NULL,
  `tokenHash` char(64) NOT NULL,
  `expiraEn` datetime NOT NULL,
  `creadoEn` datetime NOT NULL DEFAULT current_timestamp(),
  `usadoEn` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `persona`
--

CREATE TABLE `persona` (
  `codigo` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `appPaterno` varchar(60) NOT NULL,
  `appMaterno` varchar(60) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `persona`
--

INSERT INTO `persona` (`codigo`, `nombre`, `appPaterno`, `appMaterno`, `telefono`, `email`) VALUES
(1, 'Administrador', 'Demo', '', '55500000', 'admin@sistema.local'),
(3, 'Carlos', 'Mendoza', 'Salazar', '55501001', 'doctor@sistema.local'),
(5, 'Laura', 'Pérez', 'Vega', '55501002', 'laura.perez@demo.local'),
(7, 'Mateo', 'Ramos', 'Torres', '55501003', 'mateo.ramos@demo.local'),
(9, 'Sof?a', 'D?az', 'Cruz', '55501004', 'sofia.diaz@demo.local');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `receta`
--

CREATE TABLE `receta` (
  `idReceta` int(10) UNSIGNED NOT NULL,
  `idPaciente` int(10) UNSIGNED NOT NULL,
  `numeroCita` int(10) UNSIGNED NOT NULL,
  `medicamento` varchar(200) NOT NULL,
  `dosis` varchar(120) DEFAULT NULL,
  `frecuencia` varchar(120) DEFAULT NULL,
  `duracion` varchar(120) DEFAULT NULL,
  `indicaciones` text DEFAULT NULL,
  `fechaEmision` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `receta`
--

INSERT INTO `receta` (`idReceta`, `idPaciente`, `numeroCita`, `medicamento`, `dosis`, `frecuencia`, `duracion`, `indicaciones`, `fechaEmision`) VALUES
(1, 1, 1, 'Paracetamol', '500 mg', 'Cada 8 horas', '3 d?as', 'Tomar con agua y evitar exceso', '2026-12-05 21:24:07');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `idUsuario` int(10) UNSIGNED NOT NULL,
  `email` varchar(120) NOT NULL,
  `passwordHash` varchar(255) NOT NULL,
  `rol` enum('admin','medico','paciente') NOT NULL,
  `idMedico` int(10) UNSIGNED DEFAULT NULL,
  `idPaciente` int(10) UNSIGNED DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creadoEn` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`idUsuario`, `email`, `passwordHash`, `rol`, `idMedico`, `idPaciente`, `activo`, `creadoEn`) VALUES
(1, 'admin@sistema.local', '$2y$10$eQx9MyYvjnplK6ibDmIKOOvRiFz7VbYpLh7Ahs6kgn8bfTjb0RK3u', 'admin', NULL, NULL, 1, '2026-12-05 21:24:07'),
(3, 'doctor@sistema.local', '$2y$10$eQx9MyYvjnplK6ibDmIKOOvRiFz7VbYpLh7Ahs6kgn8bfTjb0RK3u', 'medico', 1, NULL, 1, '2026-12-05 21:24:07'),
(5, 'paciente@sistema.local', '$2y$10$eQx9MyYvjnplK6ibDmIKOOvRiFz7VbYpLh7Ahs6kgn8bfTjb0RK3u', 'paciente', NULL, 1, 1, '2026-12-05 21:24:07');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `auditlog`
--
ALTER TABLE `auditlog`
  ADD PRIMARY KEY (`idAudit`),
  ADD KEY `idx_audit_entidad` (`entidad`,`idEntidad`,`creadoEn`),
  ADD KEY `idx_audit_usuario` (`idUsuario`,`creadoEn`);

--
-- Indices de la tabla `calendario`
--
ALTER TABLE `calendario`
  ADD PRIMARY KEY (`citaId`),
  ADD KEY `fk_calendario_cita` (`numeroCita`),
  ADD KEY `idx_calendario_fecha_hora` (`fecha`,`hora`);

--
-- Indices de la tabla `citamedica`
--
ALTER TABLE `citamedica`
  ADD PRIMARY KEY (`numeroCita`),
  ADD KEY `idx_cita_fecha` (`fechaCita`),
  ADD KEY `idx_cita_paciente` (`idPaciente`),
  ADD KEY `idx_cita_medico` (`idMedico`);

--
-- Indices de la tabla `citamedicadetallada`
--
ALTER TABLE `citamedicadetallada`
  ADD PRIMARY KEY (`idDetalleConsulta`),
  ADD KEY `fk_detalle_consulta` (`idConsultaMedica`),
  ADD KEY `fk_detalle_receta` (`idReceta`);

--
-- Indices de la tabla `consultamedica`
--
ALTER TABLE `consultamedica`
  ADD PRIMARY KEY (`idConsultaMedica`),
  ADD KEY `idx_consulta_cita` (`numeroCita`);

--
-- Indices de la tabla `disponibilidadmedico`
--
ALTER TABLE `disponibilidadmedico`
  ADD PRIMARY KEY (`idDisponibilidad`),
  ADD UNIQUE KEY `uq_disponibilidad_medico_fecha` (`idMedico`,`fechaHora`),
  ADD UNIQUE KEY `numeroCita` (`numeroCita`),
  ADD KEY `idx_disponibilidad_fecha_estado` (`fechaHora`,`estado`);

--
-- Indices de la tabla `enfermedad`
--
ALTER TABLE `enfermedad`
  ADD PRIMARY KEY (`idEnfermedad`),
  ADD UNIQUE KEY `uq_enfermedad_nombre` (`nombre`);

--
-- Indices de la tabla `especialidad`
--
ALTER TABLE `especialidad`
  ADD PRIMARY KEY (`idEspecialidad`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `factura`
--
ALTER TABLE `factura`
  ADD PRIMARY KEY (`idFactura`),
  ADD UNIQUE KEY `numeroCita` (`numeroCita`);

--
-- Indices de la tabla `facturadetallada`
--
ALTER TABLE `facturadetallada`
  ADD PRIMARY KEY (`idDetalleFactura`),
  ADD KEY `fk_detalle_factura` (`idFactura`);

--
-- Indices de la tabla `historialclinico`
--
ALTER TABLE `historialclinico`
  ADD PRIMARY KEY (`idHistorial`),
  ADD KEY `idx_historial_paciente` (`idPaciente`),
  ADD KEY `idx_historial_enfermedad` (`idEnfermedad`);

--
-- Indices de la tabla `medico`
--
ALTER TABLE `medico`
  ADD PRIMARY KEY (`idMedico`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD UNIQUE KEY `noCedula` (`noCedula`);

--
-- Indices de la tabla `medicoespecialidad`
--
ALTER TABLE `medicoespecialidad`
  ADD PRIMARY KEY (`idMedico`,`idEspecialidad`),
  ADD KEY `fk_medico_especialidad_especialidad` (`idEspecialidad`);

--
-- Indices de la tabla `paciente`
--
ALTER TABLE `paciente`
  ADD PRIMARY KEY (`idPaciente`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD UNIQUE KEY `curp` (`curp`);

--
-- Indices de la tabla `pacientemedico`
--
ALTER TABLE `pacientemedico`
  ADD PRIMARY KEY (`idPaciente`,`idMedico`),
  ADD KEY `fk_paciente_medico_medico` (`idMedico`);

--
-- Indices de la tabla `pago`
--
ALTER TABLE `pago`
  ADD PRIMARY KEY (`idPago`),
  ADD UNIQUE KEY `numeroCita` (`numeroCita`);

--
-- Indices de la tabla `passwordresettoken`
--
ALTER TABLE `passwordresettoken`
  ADD PRIMARY KEY (`idToken`),
  ADD UNIQUE KEY `tokenHash` (`tokenHash`),
  ADD KEY `idx_password_reset_usuario_estado` (`idUsuario`,`usadoEn`,`expiraEn`);

--
-- Indices de la tabla `persona`
--
ALTER TABLE `persona`
  ADD PRIMARY KEY (`codigo`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indices de la tabla `receta`
--
ALTER TABLE `receta`
  ADD PRIMARY KEY (`idReceta`),
  ADD KEY `idx_receta_paciente` (`idPaciente`),
  ADD KEY `idx_receta_cita` (`numeroCita`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`idUsuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `idMedico` (`idMedico`),
  ADD UNIQUE KEY `idPaciente` (`idPaciente`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditlog`
--
ALTER TABLE `auditlog`
  MODIFY `idAudit` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT de la tabla `calendario`
--
ALTER TABLE `calendario`
  MODIFY `citaId` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `citamedica`
--
ALTER TABLE `citamedica`
  MODIFY `numeroCita` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `citamedicadetallada`
--
ALTER TABLE `citamedicadetallada`
  MODIFY `idDetalleConsulta` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `consultamedica`
--
ALTER TABLE `consultamedica`
  MODIFY `idConsultaMedica` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `disponibilidadmedico`
--
ALTER TABLE `disponibilidadmedico`
  MODIFY `idDisponibilidad` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `enfermedad`
--
ALTER TABLE `enfermedad`
  MODIFY `idEnfermedad` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `especialidad`
--
ALTER TABLE `especialidad`
  MODIFY `idEspecialidad` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `factura`
--
ALTER TABLE `factura`
  MODIFY `idFactura` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `facturadetallada`
--
ALTER TABLE `facturadetallada`
  MODIFY `idDetalleFactura` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `historialclinico`
--
ALTER TABLE `historialclinico`
  MODIFY `idHistorial` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `medico`
--
ALTER TABLE `medico`
  MODIFY `idMedico` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `paciente`
--
ALTER TABLE `paciente`
  MODIFY `idPaciente` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `pago`
--
ALTER TABLE `pago`
  MODIFY `idPago` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `passwordresettoken`
--
ALTER TABLE `passwordresettoken`
  MODIFY `idToken` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `persona`
--
ALTER TABLE `persona`
  MODIFY `codigo` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `receta`
--
ALTER TABLE `receta`
  MODIFY `idReceta` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `idUsuario` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditlog`
--
ALTER TABLE `auditlog`
  ADD CONSTRAINT `fk_audit_usuario` FOREIGN KEY (`idUsuario`) REFERENCES `usuario` (`idUsuario`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `calendario`
--
ALTER TABLE `calendario`
  ADD CONSTRAINT `fk_calendario_cita` FOREIGN KEY (`numeroCita`) REFERENCES `citamedica` (`numeroCita`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `citamedica`
--
ALTER TABLE `citamedica`
  ADD CONSTRAINT `fk_cita_medico` FOREIGN KEY (`idMedico`) REFERENCES `medico` (`idMedico`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cita_paciente` FOREIGN KEY (`idPaciente`) REFERENCES `paciente` (`idPaciente`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `citamedicadetallada`
--
ALTER TABLE `citamedicadetallada`
  ADD CONSTRAINT `fk_detalle_consulta` FOREIGN KEY (`idConsultaMedica`) REFERENCES `consultamedica` (`idConsultaMedica`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detalle_receta` FOREIGN KEY (`idReceta`) REFERENCES `receta` (`idReceta`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `consultamedica`
--
ALTER TABLE `consultamedica`
  ADD CONSTRAINT `fk_consulta_cita` FOREIGN KEY (`numeroCita`) REFERENCES `citamedica` (`numeroCita`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `disponibilidadmedico`
--
ALTER TABLE `disponibilidadmedico`
  ADD CONSTRAINT `fk_disponibilidad_cita` FOREIGN KEY (`numeroCita`) REFERENCES `citamedica` (`numeroCita`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_disponibilidad_medico` FOREIGN KEY (`idMedico`) REFERENCES `medico` (`idMedico`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `factura`
--
ALTER TABLE `factura`
  ADD CONSTRAINT `fk_factura_cita` FOREIGN KEY (`numeroCita`) REFERENCES `citamedica` (`numeroCita`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `facturadetallada`
--
ALTER TABLE `facturadetallada`
  ADD CONSTRAINT `fk_detalle_factura` FOREIGN KEY (`idFactura`) REFERENCES `factura` (`idFactura`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `historialclinico`
--
ALTER TABLE `historialclinico`
  ADD CONSTRAINT `fk_historial_enfermedad` FOREIGN KEY (`idEnfermedad`) REFERENCES `enfermedad` (`idEnfermedad`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_historial_paciente` FOREIGN KEY (`idPaciente`) REFERENCES `paciente` (`idPaciente`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `medico`
--
ALTER TABLE `medico`
  ADD CONSTRAINT `fk_medico_persona` FOREIGN KEY (`codigo`) REFERENCES `persona` (`codigo`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `medicoespecialidad`
--
ALTER TABLE `medicoespecialidad`
  ADD CONSTRAINT `fk_medico_especialidad_especialidad` FOREIGN KEY (`idEspecialidad`) REFERENCES `especialidad` (`idEspecialidad`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_medico_especialidad_medico` FOREIGN KEY (`idMedico`) REFERENCES `medico` (`idMedico`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `paciente`
--
ALTER TABLE `paciente`
  ADD CONSTRAINT `fk_paciente_persona` FOREIGN KEY (`codigo`) REFERENCES `persona` (`codigo`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `pacientemedico`
--
ALTER TABLE `pacientemedico`
  ADD CONSTRAINT `fk_paciente_medico_medico` FOREIGN KEY (`idMedico`) REFERENCES `medico` (`idMedico`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_paciente_medico_paciente` FOREIGN KEY (`idPaciente`) REFERENCES `paciente` (`idPaciente`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `pago`
--
ALTER TABLE `pago`
  ADD CONSTRAINT `fk_pago_cita` FOREIGN KEY (`numeroCita`) REFERENCES `citamedica` (`numeroCita`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `passwordresettoken`
--
ALTER TABLE `passwordresettoken`
  ADD CONSTRAINT `fk_password_reset_usuario` FOREIGN KEY (`idUsuario`) REFERENCES `usuario` (`idUsuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `receta`
--
ALTER TABLE `receta`
  ADD CONSTRAINT `fk_receta_cita` FOREIGN KEY (`numeroCita`) REFERENCES `citamedica` (`numeroCita`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_receta_paciente` FOREIGN KEY (`idPaciente`) REFERENCES `paciente` (`idPaciente`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_usuario_medico` FOREIGN KEY (`idMedico`) REFERENCES `medico` (`idMedico`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usuario_paciente` FOREIGN KEY (`idPaciente`) REFERENCES `paciente` (`idPaciente`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
