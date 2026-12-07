<?php

class PacienteModel extends BaseModel
{
    protected string $table = 'Paciente';

    public function listarTodos(?int $idMedico = null, ?int $idPaciente = null): array
    {
        $sql = 'SELECT p.*, pe.nombre, pe.appPaterno, pe.appMaterno, pe.telefono, pe.email
                FROM Paciente p
                INNER JOIN Persona pe ON pe.codigo = p.codigo';
        $params = [];
        if ($idMedico !== null) {
            $sql .= ' WHERE EXISTS (SELECT 1 FROM PacienteMedico pm WHERE pm.idPaciente = p.idPaciente AND pm.idMedico = :idMedico)';
            $params['idMedico'] = $idMedico;
        } elseif ($idPaciente !== null) {
            $sql .= ' WHERE p.idPaciente = :idPaciente';
            $params['idPaciente'] = $idPaciente;
        }
        $sql .= ' ORDER BY pe.appPaterno, pe.nombre';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerDetalle(int $idPaciente, ?int $idMedico = null): ?array
    {
        $sql = 'SELECT p.idPaciente,
                       pe.nombre,
                       pe.appPaterno,
                       pe.appMaterno,
                       pe.telefono,
                       pe.email,
                       p.fechaNacimiento,
                       p.curp,
                       p.sintomas,
                       TIMESTAMPDIFF(YEAR, p.fechaNacimiento, CURDATE()) AS edad,
                       (SELECT COUNT(*) FROM CitaMedica c WHERE c.idPaciente = p.idPaciente) AS totalCitas,
                       (SELECT MIN(c.fechaCita) FROM CitaMedica c WHERE c.idPaciente = p.idPaciente AND c.fechaCita >= NOW() AND c.estado <> "Cancelada") AS proximaCita
                FROM Paciente p
                INNER JOIN Persona pe ON pe.codigo = p.codigo
                WHERE p.idPaciente = :idPaciente';

        $params = ['idPaciente' => $idPaciente];
        if ($idMedico !== null) {
            $sql .= ' AND EXISTS (SELECT 1 FROM PacienteMedico pm WHERE pm.idPaciente = p.idPaciente AND pm.idMedico = :idMedico)';
            $params['idMedico'] = $idMedico;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $paciente = $stmt->fetch();
        if (!$paciente) {
            return null;
        }

        $paciente['citas'] = $this->obtenerCitasRecientes($idPaciente);
        $paciente['historial'] = $this->obtenerHistorialPaciente($idPaciente);
        $paciente['medicos'] = $this->obtenerMedicosPaciente($idPaciente);

        return $paciente;
    }

    public function obtenerParaEditar(int $idPaciente, ?int $idMedico = null): ?array
    {
        $sql = 'SELECT p.idPaciente, p.codigo, p.fechaNacimiento, p.curp, p.sintomas,
                       pe.nombre, pe.appPaterno, pe.appMaterno, pe.telefono,
                       COALESCE(u.email, pe.email) AS email
                FROM Paciente p
                INNER JOIN Persona pe ON pe.codigo = p.codigo
                LEFT JOIN Usuario u ON u.idPaciente = p.idPaciente AND u.rol = "paciente"
                WHERE p.idPaciente = :idPaciente';
        $params = ['idPaciente' => $idPaciente];
        if ($idMedico !== null) {
            $sql .= ' AND EXISTS (
                SELECT 1 FROM PacienteMedico pm
                WHERE pm.idPaciente = p.idPaciente AND pm.idMedico = :idMedico
            )';
            $params['idMedico'] = $idMedico;
        }

        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        $paciente = $stmt->fetch();

        return $paciente ?: null;
    }

    public function obtenerContacto(int $idPaciente): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.idPaciente, pe.telefono, COALESCE(u.email, pe.email) AS email
             FROM Paciente p
             INNER JOIN Persona pe ON pe.codigo = p.codigo
             LEFT JOIN Usuario u ON u.idPaciente = p.idPaciente AND u.rol = "paciente"
             WHERE p.idPaciente = :idPaciente
             LIMIT 1'
        );
        $stmt->execute(['idPaciente' => $idPaciente]);
        $contacto = $stmt->fetch();

        return $contacto ?: null;
    }

    public function actualizarContacto(int $idPaciente, string $email, string $telefono): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE Persona pe
                 INNER JOIN Paciente p ON p.codigo = pe.codigo
                 SET pe.email = :email, pe.telefono = :telefono
                 WHERE p.idPaciente = :idPaciente'
            );
            $stmt->execute([
                'email' => strtolower(trim($email)),
                'telefono' => trim($telefono) !== '' ? trim($telefono) : null,
                'idPaciente' => $idPaciente,
            ]);
            if ($stmt->rowCount() === 0 && $this->obtenerContacto($idPaciente) === null) {
                throw new RuntimeException('No se encontró el perfil del paciente.');
            }

            $stmt = $this->pdo->prepare(
                'UPDATE Usuario SET email = :email WHERE idPaciente = :idPaciente AND rol = "paciente"'
            );
            $stmt->execute([
                'email' => strtolower(trim($email)),
                'idPaciente' => $idPaciente,
            ]);

            AuditLogger::record('patient.contact.updated', 'Paciente', $idPaciente);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function actualizar(int $idPaciente, array $data, ?int $idMedico = null): void
    {
        $this->pdo->beginTransaction();
        try {
            $sql = 'UPDATE Paciente p
                    INNER JOIN Persona pe ON pe.codigo = p.codigo
                    SET pe.nombre = :nombre,
                        pe.appPaterno = :appPaterno,
                        pe.appMaterno = :appMaterno,
                        pe.telefono = :telefono,
                        pe.email = :email,
                        p.fechaNacimiento = :fechaNacimiento,
                        p.curp = :curp,
                        p.sintomas = :sintomas
                    WHERE p.idPaciente = :idPaciente';
            $params = [
                'nombre' => $data['nombre'],
                'appPaterno' => $data['appPaterno'],
                'appMaterno' => $data['appMaterno'] !== '' ? $data['appMaterno'] : null,
                'telefono' => $data['telefono'] !== '' ? $data['telefono'] : null,
                'email' => strtolower($data['email']),
                'fechaNacimiento' => $data['fechaNacimiento'],
                'curp' => strtoupper(trim($data['curp'])),
                'sintomas' => $data['sintomas'] !== '' ? $data['sintomas'] : null,
                'idPaciente' => $idPaciente,
            ];
            if ($idMedico !== null) {
                $sql .= ' AND EXISTS (
                    SELECT 1 FROM PacienteMedico pm
                    WHERE pm.idPaciente = p.idPaciente AND pm.idMedico = :idMedico
                )';
                $params['idMedico'] = $idMedico;
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            if ($stmt->rowCount() === 0 && $this->obtenerParaEditar($idPaciente, $idMedico) === null) {
                throw new RuntimeException('No tienes acceso a editar este paciente.');
            }

            $stmt = $this->pdo->prepare(
                'UPDATE Usuario SET email = :email WHERE idPaciente = :idPaciente AND rol = "paciente"'
            );
            $stmt->execute([
                'email' => strtolower($data['email']),
                'idPaciente' => $idPaciente,
            ]);

            AuditLogger::record('patient.updated', 'Paciente', $idPaciente);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function obtenerCitasRecientes(int $idPaciente, int $limit = 10): array
    {
        $sql = 'SELECT c.numeroCita, c.fechaCita, c.estado, c.precio,
                       CONCAT(peMedico.nombre, " ", peMedico.appPaterno) AS medico
                FROM CitaMedica c
                INNER JOIN Medico m ON m.idMedico = c.idMedico
                INNER JOIN Persona peMedico ON peMedico.codigo = m.codigo
                WHERE c.idPaciente = :idPaciente
                ORDER BY c.fechaCita DESC
                LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function obtenerHistorialPaciente(int $idPaciente, int $limit = 8): array
    {
        $sql = 'SELECT h.idHistorial, h.fecha, h.descripcion, h.notas,
                       e.nombre AS enfermedad
                FROM HistorialClinico h
                INNER JOIN Enfermedad e ON e.idEnfermedad = h.idEnfermedad
                WHERE h.idPaciente = :idPaciente
                ORDER BY h.fecha DESC, h.idHistorial DESC
                LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function obtenerMedicosPaciente(int $idPaciente): array
    {
        $sql = 'SELECT m.idMedico,
                       CONCAT(pe.nombre, " ", pe.appPaterno) AS medico,
                       GROUP_CONCAT(e.nombre ORDER BY e.nombre SEPARATOR ", ") AS especialidades
                FROM PacienteMedico pm
                INNER JOIN Medico m ON m.idMedico = pm.idMedico
                INNER JOIN Persona pe ON pe.codigo = m.codigo
                LEFT JOIN MedicoEspecialidad me ON me.idMedico = m.idMedico
                LEFT JOIN Especialidad e ON e.idEspecialidad = me.idEspecialidad
                WHERE pm.idPaciente = :idPaciente
                GROUP BY m.idMedico, pe.nombre, pe.appPaterno';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['idPaciente' => $idPaciente]);

        return $stmt->fetchAll();
    }

    public function listarSelect(): array
    {
        $sql = 'SELECT p.idPaciente, pe.nombre, pe.appPaterno, pe.appMaterno
                FROM Paciente p
                INNER JOIN Persona pe ON pe.codigo = p.codigo
                ORDER BY pe.appPaterno, pe.nombre';

        return $this->pdo->query($sql)->fetchAll();
    }

    public function buscar(string $termino, ?int $idMedico = null): array
    {
        $sql = 'SELECT p.*, pe.nombre, pe.appPaterno, pe.appMaterno, pe.telefono, pe.email
                FROM Paciente p
                INNER JOIN Persona pe ON pe.codigo = p.codigo
                WHERE (pe.nombre LIKE :termNombre
                   OR pe.appPaterno LIKE :termPaterno
                   OR pe.appMaterno LIKE :termMaterno
                   OR pe.email LIKE :termEmail
                   OR p.curp LIKE :termCurp
                   OR CAST(p.idPaciente AS CHAR) LIKE :termId)';

        $like = '%' . trim($termino) . '%';
        $params = [
            'termNombre' => $like,
            'termPaterno' => $like,
            'termMaterno' => $like,
            'termEmail' => $like,
            'termCurp' => $like,
            'termId' => $like,
        ];
        if ($idMedico !== null) {
            $sql .= ' AND EXISTS (
                SELECT 1 FROM PacienteMedico pm
                WHERE pm.idPaciente = p.idPaciente AND pm.idMedico = :idMedico
            )';
            $params['idMedico'] = $idMedico;
        }
        $sql .= ' ORDER BY pe.appPaterno, pe.nombre';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function crear(array $data, ?int $idMedicoRegistro = null): int
    {
        $this->pdo->beginTransaction();
        try {
            $personaStmt = $this->pdo->prepare('INSERT INTO Persona (nombre, appPaterno, appMaterno, telefono, email) VALUES (:nombre, :appPaterno, :appMaterno, :telefono, :email)');
            $personaStmt->execute([
                'nombre' => trim((string) ($data['nombre'] ?? '')),
                'appPaterno' => trim((string) ($data['appPaterno'] ?? '')),
                'appMaterno' => $data['appMaterno'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'email' => $data['email'] ?? null,
            ]);

            $codigo = (int) $this->pdo->lastInsertId();

            $pacienteStmt = $this->pdo->prepare('INSERT INTO Paciente (codigo, sintomas, fechaNacimiento, curp) VALUES (:codigo, :sintomas, :fechaNacimiento, :curp)');
            $pacienteStmt->execute([
                'codigo' => $codigo,
                'sintomas' => $data['sintomas'] ?? null,
                'fechaNacimiento' => $data['fechaNacimiento'],
                'curp' => strtoupper(trim((string) $data['curp'])),
            ]);
            $idPaciente = (int) $this->pdo->lastInsertId();

            if ($idMedicoRegistro !== null) {
                $linkStmt = $this->pdo->prepare('INSERT INTO PacienteMedico (idPaciente, idMedico) VALUES (:idPaciente, :idMedico)');
                $linkStmt->execute(['idPaciente' => $idPaciente, 'idMedico' => $idMedicoRegistro]);
            }

            $usuarioStmt = $this->pdo->prepare('INSERT INTO Usuario (email, passwordHash, rol, idPaciente) VALUES (:email, :passwordHash, "paciente", :idPaciente)');
            $usuarioStmt->execute([
                'email' => strtolower(trim((string) $data['email'])),
                'passwordHash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                'idPaciente' => $idPaciente,
            ]);

            AuditLogger::record('patient.created', 'Paciente', $idPaciente);
            $this->pdo->commit();
            return $idPaciente;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
