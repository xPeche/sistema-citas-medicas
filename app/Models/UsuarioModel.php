<?php

class UsuarioModel extends BaseModel
{
    protected string $table = 'Usuario';

    public function autenticar(string $email, string $password): ?array
    {
        $sql = 'SELECT u.idUsuario, u.email, u.passwordHash, u.rol, u.idMedico, u.idPaciente,
                       CONCAT(pe.nombre, " ", pe.appPaterno) AS nombre
                FROM Usuario u
                LEFT JOIN Medico m ON m.idMedico = u.idMedico
                LEFT JOIN Paciente p ON p.idPaciente = u.idPaciente
                LEFT JOIN Persona pe ON pe.codigo = COALESCE(m.codigo, p.codigo)
                WHERE u.email = :email AND u.activo = 1
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => strtolower(trim($email))]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['passwordHash'])) {
            return null;
        }

        unset($user['passwordHash']);
        return $user;
    }

    public function registrarPaciente(array $data): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO Persona (nombre, appPaterno, appMaterno, telefono, email)
                 VALUES (:nombre, :appPaterno, :appMaterno, :telefono, :email)'
            );
            $stmt->execute([
                'nombre' => trim($data['nombre']),
                'appPaterno' => trim($data['appPaterno']),
                'appMaterno' => trim($data['appMaterno']) !== '' ? trim($data['appMaterno']) : null,
                'telefono' => trim($data['telefono']) !== '' ? trim($data['telefono']) : null,
                'email' => strtolower(trim($data['email'])),
            ]);
            $codigo = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                'INSERT INTO Paciente (codigo, fechaNacimiento, curp) VALUES (:codigo, :fechaNacimiento, :curp)'
            );
            $stmt->execute([
                'codigo' => $codigo,
                'fechaNacimiento' => $data['fechaNacimiento'],
                'curp' => strtoupper(trim($data['curp'])),
            ]);
            $idPaciente = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                'INSERT INTO Usuario (email, passwordHash, rol, idPaciente)
                 VALUES (:email, :passwordHash, "paciente", :idPaciente)'
            );
            $stmt->execute([
                'email' => strtolower(trim($data['email'])),
                'passwordHash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'idPaciente' => $idPaciente,
            ]);

            AuditLogger::record('patient.self_registered', 'Paciente', $idPaciente);
            $this->pdo->commit();
            return $idPaciente;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function solicitarRestablecimientoPaciente(string $email): ?string
    {
        $stmt = $this->pdo->prepare(
            'SELECT idUsuario
             FROM Usuario
             WHERE email = :email AND rol = "paciente" AND activo = 1
             LIMIT 1'
        );
        $stmt->execute(['email' => strtolower(trim($email))]);
        $idUsuario = $stmt->fetchColumn();
        if ($idUsuario === false) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $this->pdo->beginTransaction();
        try {
            $lockStmt = $this->pdo->prepare(
                'SELECT idUsuario FROM Usuario
                 WHERE idUsuario = :idUsuario AND rol = "paciente" AND activo = 1
                 FOR UPDATE'
            );
            $lockStmt->execute(['idUsuario' => $idUsuario]);
            if ($lockStmt->fetchColumn() === false) {
                $this->pdo->commit();
                return null;
            }

            $this->pdo->exec(
                'DELETE FROM PasswordResetToken
                 WHERE expiraEn < CURRENT_TIMESTAMP
                    OR (usadoEn IS NOT NULL AND usadoEn < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 DAY))'
            );
            $stmt = $this->pdo->prepare(
                'UPDATE PasswordResetToken
                 SET usadoEn = CURRENT_TIMESTAMP
                 WHERE idUsuario = :idUsuario AND usadoEn IS NULL'
            );
            $stmt->execute(['idUsuario' => $idUsuario]);

            $stmt = $this->pdo->prepare(
                'INSERT INTO PasswordResetToken (idUsuario, tokenHash, expiraEn)
                 VALUES (:idUsuario, :tokenHash, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 30 MINUTE))'
            );
            $stmt->execute([
                'idUsuario' => $idUsuario,
                'tokenHash' => hash('sha256', $token),
            ]);

            AuditLogger::record(
                'auth.password_reset.requested',
                'Usuario',
                (int) $idUsuario,
                ['role' => 'anonymous']
            );
            $this->pdo->commit();
            return $token;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function restablecerPasswordPaciente(string $token, string $password): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT t.idToken, t.idUsuario
                 FROM PasswordResetToken t
                 INNER JOIN Usuario u ON u.idUsuario = t.idUsuario
                 WHERE t.tokenHash = :tokenHash
                   AND t.usadoEn IS NULL
                   AND t.expiraEn > CURRENT_TIMESTAMP
                   AND u.rol = "paciente"
                   AND u.activo = 1
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute(['tokenHash' => hash('sha256', $token)]);
            $reset = $stmt->fetch();
            if (!$reset) {
                $this->pdo->rollBack();
                return false;
            }

            $stmt = $this->pdo->prepare(
                'UPDATE Usuario SET passwordHash = :passwordHash WHERE idUsuario = :idUsuario'
            );
            $stmt->execute([
                'passwordHash' => password_hash($password, PASSWORD_DEFAULT),
                'idUsuario' => $reset['idUsuario'],
            ]);
            $stmt = $this->pdo->prepare(
                'UPDATE PasswordResetToken SET usadoEn = CURRENT_TIMESTAMP WHERE idToken = :idToken'
            );
            $stmt->execute(['idToken' => $reset['idToken']]);

            AuditLogger::record(
                'auth.password_reset.completed',
                'Usuario',
                (int) $reset['idUsuario'],
                ['role' => 'anonymous']
            );
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function restablecimientoValido(string $token): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM PasswordResetToken t
             INNER JOIN Usuario u ON u.idUsuario = t.idUsuario
             WHERE t.tokenHash = :tokenHash
               AND t.usadoEn IS NULL
               AND t.expiraEn > CURRENT_TIMESTAMP
               AND u.rol = "paciente"
               AND u.activo = 1
             LIMIT 1'
        );
        $stmt->execute(['tokenHash' => hash('sha256', $token)]);
        return $stmt->fetchColumn() !== false;
    }

    public static function desdeCuenta(array $account): array
    {
        return [
            'id' => (int) $account['idUsuario'],
            'name' => $account['nombre'] ?: $account['email'],
            'email' => $account['email'],
            'role' => SessionManager::normalizeRole($account['rol']),
            'idMedico' => $account['idMedico'] !== null ? (int) $account['idMedico'] : null,
            'idPaciente' => $account['idPaciente'] !== null ? (int) $account['idPaciente'] : null,
        ];
    }
}