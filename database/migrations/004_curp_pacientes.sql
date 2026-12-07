USE sistema_citas_medicas;

ALTER TABLE Paciente
    ADD COLUMN curp CHAR(18) NULL UNIQUE AFTER fechaNacimiento;
