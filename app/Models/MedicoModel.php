<?php

class MedicoModel extends BaseModel
{
    protected string $table = 'Medico';

    public function listarTodos(): array
    {
        $sql = 'SELECT m.*, pe.nombre, pe.appPaterno, pe.appMaterno, pe.telefono, pe.email,
                       GROUP_CONCAT(e.nombre ORDER BY e.nombre SEPARATOR ", ") AS especialidades
                FROM Medico m
                INNER JOIN Persona pe ON pe.codigo = m.codigo
                LEFT JOIN MedicoEspecialidad me ON me.idMedico = m.idMedico
                LEFT JOIN Especialidad e ON e.idEspecialidad = me.idEspecialidad
                GROUP BY m.idMedico
                ORDER BY pe.appPaterno, pe.nombre';

        return $this->pdo->query($sql)->fetchAll();
    }

    public function listarEspecialidades(bool $incluirInactivas = false): array
    {
        $sql = 'SELECT idEspecialidad, nombre FROM Especialidad';
        if (!$incluirInactivas) {
            $sql .= ' WHERE activa = 1';
        }
        $sql .= ' ORDER BY nombre';

        return $this->pdo->query($sql)->fetchAll();
    }

    public function obtenerPorId(int $idMedico): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.idMedico, m.noCedula, m.cp, m.horarioAtencion,
                    pe.nombre, pe.appPaterno, pe.appMaterno, pe.telefono,
                    COALESCE(u.email, pe.email) AS email,
                    GROUP_CONCAT(DISTINCT e.nombre ORDER BY e.nombre SEPARATOR ", ") AS especialidades,
                    GROUP_CONCAT(DISTINCT me.idEspecialidad ORDER BY me.idEspecialidad) AS idEspecialidades
             FROM Medico m
             INNER JOIN Persona pe ON pe.codigo = m.codigo
             LEFT JOIN Usuario u ON u.idMedico = m.idMedico AND u.rol = "medico"
             LEFT JOIN MedicoEspecialidad me ON me.idMedico = m.idMedico
             LEFT JOIN Especialidad e ON e.idEspecialidad = me.idEspecialidad
             WHERE m.idMedico = :idMedico
             GROUP BY m.idMedico
             LIMIT 1'
        );
        $stmt->execute(['idMedico' => $idMedico]);
        $medico = $stmt->fetch();

        if (!$medico) {
            return null;
        }

        $medico['idEspecialidades'] = $medico['idEspecialidades'] === null
            ? []
            : array_map('intval', explode(',', $medico['idEspecialidades']));

        return $medico;
    }

    public function listarSelect(?int $idMedico = null): array
    {
        $sql = 'SELECT m.idMedico, pe.nombre, pe.appPaterno, pe.appMaterno, m.horarioAtencion
                FROM Medico m
                INNER JOIN Persona pe ON pe.codigo = m.codigo';
        if ($idMedico !== null) {
            $sql .= ' WHERE m.idMedico = :idMedico';
        }
        $sql .= ' ORDER BY pe.appPaterno, pe.nombre';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($idMedico === null ? [] : ['idMedico' => $idMedico]);
        return $stmt->fetchAll();
    }

    public function buscar(string $termino): array
    {
        $sql = 'SELECT m.*, pe.nombre, pe.appPaterno, pe.appMaterno, pe.telefono, pe.email
                FROM Medico m
                INNER JOIN Persona pe ON pe.codigo = m.codigo
                WHERE pe.nombre LIKE :term
                   OR pe.appPaterno LIKE :term
                   OR pe.appMaterno LIKE :term
                   OR pe.email LIKE :term
                   OR m.noCedula LIKE :term
                   OR m.cp LIKE :term
                ORDER BY pe.appPaterno, pe.nombre';

        $stmt = $this->pdo->prepare($sql);
        $like = '%' . trim($termino) . '%';
        $stmt->execute(['term' => $like]);

        return $stmt->fetchAll();
    }

    public function crear(array $data): int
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

            $medicoStmt = $this->pdo->prepare('INSERT INTO Medico (codigo, noCedula, cp, horarioAtencion) VALUES (:codigo, :noCedula, :cp, :horarioAtencion)');
            $medicoStmt->execute([
                'codigo' => $codigo,
                'noCedula' => $data['noCedula'],
                'cp' => $data['cp'] ?? null,
                'horarioAtencion' => $data['horarioAtencion'],
            ]);
            $idMedico = (int) $this->pdo->lastInsertId();

            $especialidadStmt = $this->pdo->prepare('INSERT INTO MedicoEspecialidad (idMedico, idEspecialidad) VALUES (:idMedico, :idEspecialidad)');
            $especialidadStmt->execute([
                'idMedico' => $idMedico,
                'idEspecialidad' => $data['idEspecialidad'],
            ]);

            $usuarioStmt = $this->pdo->prepare('INSERT INTO Usuario (email, passwordHash, rol, idMedico) VALUES (:email, :passwordHash, "medico", :idMedico)');
            $usuarioStmt->execute([
                'email' => strtolower(trim((string) $data['email'])),
                'passwordHash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                'idMedico' => $idMedico,
            ]);

            AuditLogger::record('doctor.created', 'Medico', $idMedico);
            $this->pdo->commit();
            return $idMedico;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function actualizar(int $idMedico, array $data): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE Persona pe
                 INNER JOIN Medico m ON m.codigo = pe.codigo
                 SET pe.nombre = :nombre,
                     pe.appPaterno = :appPaterno,
                     pe.appMaterno = :appMaterno,
                     pe.telefono = :telefono,
                     pe.email = :email
                 WHERE m.idMedico = :idMedico'
            );
            $stmt->execute([
                'nombre' => trim((string) $data['nombre']),
                'appPaterno' => trim((string) $data['appPaterno']),
                'appMaterno' => $data['appMaterno'] !== '' ? $data['appMaterno'] : null,
                'telefono' => $data['telefono'] !== '' ? $data['telefono'] : null,
                'email' => strtolower(trim((string) $data['email'])),
                'idMedico' => $idMedico,
            ]);

            $stmt = $this->pdo->prepare(
                'UPDATE Medico
                 SET noCedula = :noCedula, cp = :cp, horarioAtencion = :horarioAtencion
                 WHERE idMedico = :idMedico'
            );
            $stmt->execute([
                'noCedula' => trim((string) $data['noCedula']),
                'cp' => $data['cp'] !== '' ? $data['cp'] : null,
                'horarioAtencion' => trim((string) $data['horarioAtencion']),
                'idMedico' => $idMedico,
            ]);

            $stmt = $this->pdo->prepare('UPDATE Usuario SET email = :email WHERE idMedico = :idMedico AND rol = "medico"');
            $stmt->execute([
                'email' => strtolower(trim((string) $data['email'])),
                'idMedico' => $idMedico,
            ]);

            if ($data['password'] !== '') {
                $stmt = $this->pdo->prepare(
                    'UPDATE Usuario SET passwordHash = :passwordHash WHERE idMedico = :idMedico AND rol = "medico"'
                );
                $stmt->execute([
                    'passwordHash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                    'idMedico' => $idMedico,
                ]);
            }

            $stmt = $this->pdo->prepare('DELETE FROM MedicoEspecialidad WHERE idMedico = :idMedico');
            $stmt->execute(['idMedico' => $idMedico]);

            $stmt = $this->pdo->prepare(
                'INSERT INTO MedicoEspecialidad (idMedico, idEspecialidad) VALUES (:idMedico, :idEspecialidad)'
            );
            foreach ($data['idEspecialidades'] as $idEspecialidad) {
                $stmt->execute([
                    'idMedico' => $idMedico,
                    'idEspecialidad' => $idEspecialidad,
                ]);
            }

            AuditLogger::record('doctor.updated', 'Medico', $idMedico);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
