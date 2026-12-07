USE sistema_citas_medicas;

INSERT IGNORE INTO Especialidad (idEspecialidad, nombre, activa)
VALUES
(1, 'Medicina general', 1),
(2, 'Cardiología', 1),
(3, 'Pediatría', 1),
(4, 'Dermatología', 1);

INSERT IGNORE INTO Persona (nombre, appPaterno, appMaterno, telefono, email)
VALUES
('Administrador', 'Demo', '', '55500000', 'admin@sistema.local'),
('Carlos', 'Mendoza', 'Salazar', '55501001', 'doctor@sistema.local'),
('Laura', 'Pérez', 'Vega', '55501002', 'laura.perez@demo.local'),
('Mateo', 'Ramos', 'Torres', '55501003', 'mateo.ramos@demo.local'),
('Sofía', 'Díaz', 'Cruz', '55501004', 'sofia.diaz@demo.local');

INSERT IGNORE INTO Medico (codigo, noCedula, cp, horarioAtencion)
VALUES
((SELECT codigo FROM Persona WHERE email = 'doctor@sistema.local'), 'CED-001', '45010', 'Lunes a viernes 09:00-18:00');

INSERT INTO Paciente (codigo, sintomas, fechaNacimiento, curp)
VALUES
((SELECT codigo FROM Persona WHERE email = 'laura.perez@demo.local'), 'Dolor de cabeza y cansancio', '1992-03-15', 'PERV920315MJCPLR01'),
((SELECT codigo FROM Persona WHERE email = 'mateo.ramos@demo.local'), 'Dolor lumbar intermitente', '1987-11-20', 'RATM871120HJCRMS02')
ON DUPLICATE KEY UPDATE curp = VALUES(curp);

INSERT IGNORE INTO MedicoEspecialidad (idMedico, idEspecialidad)
VALUES
((SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'), 1),
((SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'), 2);

INSERT IGNORE INTO PacienteMedico (idPaciente, idMedico)
VALUES
((SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01'), (SELECT idMedico FROM Medico WHERE noCedula = 'CED-001')),
((SELECT idPaciente FROM Paciente WHERE curp = 'RATM871120HJCRMS02'), (SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'));

INSERT IGNORE INTO DisponibilidadMedico (idMedico, fechaHora, duracionMinutos, precio, estado)
VALUES
((SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'), DATE_ADD(NOW(), INTERVAL 1 DAY) + INTERVAL 9 HOUR, 30, 350.00, 'Disponible'),
((SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'), DATE_ADD(NOW(), INTERVAL 2 DAY) + INTERVAL 11 HOUR, 30, 420.00, 'Disponible'),
((SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'), DATE_ADD(NOW(), INTERVAL 4 DAY) + INTERVAL 15 HOUR, 60, 600.00, 'Disponible');

INSERT IGNORE INTO CitaMedica (fechaCita, precio, idPaciente, idMedico, estado, motivo)
VALUES
(DATE_ADD(NOW(), INTERVAL 1 DAY) + INTERVAL 9 HOUR, 350.00,
 (SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01'),
 (SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'),
 'Pendiente', 'Consulta general'),
(DATE_ADD(NOW(), INTERVAL 2 DAY) + INTERVAL 11 HOUR, 420.00,
 (SELECT idPaciente FROM Paciente WHERE curp = 'RATM871120HJCRMS02'),
 (SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'),
 'Confirmada', 'Control de seguimiento'),
(DATE_ADD(NOW(), INTERVAL -1 DAY) + INTERVAL 10 HOUR, 500.00,
 (SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01'),
 (SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'),
 'Finalizada', 'Valoración cardiaca');

INSERT IGNORE INTO Pago (numeroCita, metodo, estado, importe)
VALUES
((SELECT numeroCita FROM CitaMedica WHERE idPaciente = (SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01') ORDER BY fechaCita DESC LIMIT 1), 'Tarjeta', 'Registrado', 350.00),
((SELECT numeroCita FROM CitaMedica WHERE idPaciente = (SELECT idPaciente FROM Paciente WHERE curp = 'RATM871120HJCRMS02') ORDER BY fechaCita DESC LIMIT 1), 'Transferencia', 'Pendiente', 420.00);

INSERT IGNORE INTO Enfermedad (nombre, descripcion)
VALUES
('Migraña', 'Dolor de cabeza recurrente'),
('Lumbalgia', 'Dolor lumbar de intensidad variable'),
('Hipertensión', 'Presión arterial elevada');

INSERT IGNORE INTO HistorialClinico (idPaciente, idEnfermedad, fecha, descripcion, notas)
VALUES
((SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01'),
 (SELECT idEnfermedad FROM Enfermedad WHERE nombre = 'Migraña'),
 DATE_SUB(CURDATE(), INTERVAL 20 DAY),
 'Dolor de cabeza recurrente',
 'Se recomienda control y hidratación.'),
((SELECT idPaciente FROM Paciente WHERE curp = 'RATM871120HJCRMS02'),
 (SELECT idEnfermedad FROM Enfermedad WHERE nombre = 'Lumbalgia'),
 DATE_SUB(CURDATE(), INTERVAL 12 DAY),
 'Dolor lumbar',
 'Revisión de postura y actividad física.');

INSERT IGNORE INTO ConsultaMedica (numeroCita, diagnostico, fechaConsulta, observaciones)
VALUES
((SELECT numeroCita FROM CitaMedica WHERE idPaciente = (SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01') ORDER BY fechaCita DESC LIMIT 1),
 'Migraña leve con fatiga', NOW(), 'Paciente responde bien al descanso.'),
((SELECT numeroCita FROM CitaMedica WHERE idPaciente = (SELECT idPaciente FROM Paciente WHERE curp = 'RATM871120HJCRMS02') ORDER BY fechaCita DESC LIMIT 1),
 'Lumbalgia sin compromiso neurológico', NOW(), 'Se recomienda rehidratación y ejercicio moderado.');

INSERT IGNORE INTO Receta (idPaciente, numeroCita, medicamento, dosis, frecuencia, duracion, indicaciones, fechaEmision)
VALUES
((SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01'),
 (SELECT numeroCita FROM CitaMedica WHERE idPaciente = (SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01') ORDER BY fechaCita DESC LIMIT 1),
 'Paracetamol', '500 mg', 'Cada 8 horas', '3 días', 'Tomar con agua y evitar exceso', NOW());

INSERT IGNORE INTO Factura (numeroCita, fecha, subtotal, iva)
VALUES
((SELECT numeroCita FROM CitaMedica WHERE idPaciente = (SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01') ORDER BY fechaCita DESC LIMIT 1), NOW(), 350.00, 35.00),
((SELECT numeroCita FROM CitaMedica WHERE idPaciente = (SELECT idPaciente FROM Paciente WHERE curp = 'RATM871120HJCRMS02') ORDER BY fechaCita DESC LIMIT 1), NOW(), 420.00, 42.00);

INSERT IGNORE INTO Usuario (email, passwordHash, rol, idMedico, idPaciente, activo)
VALUES
('admin@sistema.local', '$2y$10$BCwrM/Cg3it1Lk9EM9WYVOc9Igoq4qeSgAALYBp4F/K/AVKrVauWi', 'admin', NULL, NULL, 1),
('doctor@sistema.local', '$2y$10$BCwrM/Cg3it1Lk9EM9WYVOc9Igoq4qeSgAALYBp4F/K/AVKrVauWi', 'medico', (SELECT idMedico FROM Medico WHERE noCedula = 'CED-001'), NULL, 1),
('paciente@sistema.local', '$2y$10$BCwrM/Cg3it1Lk9EM9WYVOc9Igoq4qeSgAALYBp4F/K/AVKrVauWi', 'paciente', NULL, (SELECT idPaciente FROM Paciente WHERE curp = 'PERV920315MJCPLR01'), 1);
