<?php

class CitaMedicaModel extends BaseModel
{
    protected string $table = 'CitaMedica';

    public function listarTodo(?int $idMedico = null, ?int $idPaciente = null): array
    {
        $sql = 'SELECT c.numeroCita, c.fechaCita, c.estado, c.precio, c.motivo, pg.metodo AS metodoPago, pg.estado AS estadoPago,
                       p.idPaciente, CONCAT(peNombre.nombre, " ", peNombre.appPaterno) AS paciente,
                       m.idMedico, CONCAT(peMedico.nombre, " ", peMedico.appPaterno) AS medico
                FROM CitaMedica c
                INNER JOIN Paciente p ON p.idPaciente = c.idPaciente
                INNER JOIN Persona peNombre ON peNombre.codigo = p.codigo
                INNER JOIN Medico m ON m.idMedico = c.idMedico
                INNER JOIN Persona peMedico ON peMedico.codigo = m.codigo
                LEFT JOIN Pago pg ON pg.numeroCita = c.numeroCita';
        $params = [];
        if ($idMedico !== null) {
            $sql .= ' WHERE c.idMedico = :idMedico';
            $params['idMedico'] = $idMedico;
        } elseif ($idPaciente !== null) {
            $sql .= ' WHERE c.idPaciente = :idPaciente';
            $params['idPaciente'] = $idPaciente;
        }
        $sql .= ' ORDER BY c.fechaCita ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listarProximas(int $limit = 10): array
    {
        $sql = 'SELECT c.numeroCita, c.fechaCita, c.estado, c.precio, c.motivo,
                       p.idPaciente, CONCAT(peNombre.nombre, " ", peNombre.appPaterno) AS paciente,
                       m.idMedico, CONCAT(peMedico.nombre, " ", peMedico.appPaterno) AS medico
                FROM CitaMedica c
                INNER JOIN Paciente p ON p.idPaciente = c.idPaciente
                INNER JOIN Persona peNombre ON peNombre.codigo = p.codigo
                INNER JOIN Medico m ON m.idMedico = c.idMedico
                INNER JOIN Persona peMedico ON peMedico.codigo = m.codigo
                ORDER BY c.fechaCita ASC
                LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function countByEstado(string $estado, ?int $idMedico = null): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM CitaMedica WHERE estado = :estado';
        $params = ['estado' => $estado];
        if ($idMedico !== null) {
            $sql .= ' AND idMedico = :idMedico';
            $params['idMedico'] = $idMedico;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return (int) ($row['total'] ?? 0);
    }

    public function countByDate(string $fecha): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) AS total FROM CitaMedica WHERE DATE(fechaCita) = :fecha');
        $stmt->execute(['fecha' => $fecha]);
        $row = $stmt->fetch();

        return (int) ($row['total'] ?? 0);
    }

    public static function intervalosSeCruzan(
        DateTimeImmutable $inicioA,
        int $duracionA,
        DateTimeImmutable $inicioB,
        int $duracionB
    ): bool {
        return $inicioA < $inicioB->modify('+' . $duracionB . ' minutes')
            && $inicioB < $inicioA->modify('+' . $duracionA . ' minutes');
    }

    public function existeConflicto(
        int $idMedico,
        string $fechaCita,
        int $idPaciente,
        int $duracionMinutos = 30,
        ?int $ignorarNumeroCita = null
    ): bool
    {
        $inicio = self::normalizarFecha($fechaCita);
        $fin = $inicio->modify('+' . $duracionMinutos . ' minutes')->format('Y-m-d H:i:s');
        $inicioSql = $inicio->format('Y-m-d H:i:s');

        foreach (['idMedico' => $idMedico, 'idPaciente' => $idPaciente] as $campo => $id) {
            $sql = 'SELECT 1
                    FROM CitaMedica c
                    LEFT JOIN DisponibilidadMedico d ON d.numeroCita = c.numeroCita
                    WHERE c.' . $campo . ' = :identificador
                      AND c.estado <> "Cancelada"
                      AND c.fechaCita < :nuevaFechaFin
                      AND TIMESTAMPADD(MINUTE, COALESCE(d.duracionMinutos, 30), c.fechaCita) > :nuevaFecha';
            $params = [
                'identificador' => $id,
                'nuevaFechaFin' => $fin,
                'nuevaFecha' => $inicioSql,
            ];
            if ($ignorarNumeroCita !== null) {
                $sql .= ' AND c.numeroCita <> :ignorarNumeroCita';
                $params['ignorarNumeroCita'] = $ignorarNumeroCita;
            }
            $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
            $stmt->execute($params);
            if ($stmt->fetchColumn() !== false) {
                return true;
            }
        }

        return false;
    }

    public function crear(array $data): int
    {
        $required = ['fechaCita', 'idPaciente', 'idMedico'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new InvalidArgumentException('Faltan datos requeridos para crear la cita.');
            }
        }

        $fecha = self::normalizarFecha((string) $data['fechaCita']);
        if ($fecha <= new DateTimeImmutable()) {
            throw new InvalidArgumentException('La cita debe programarse en el futuro.');
        }
        $data['fechaCita'] = $fecha->format('Y-m-d H:i:s');
        $estados = ['Pendiente', 'Confirmada', 'En curso', 'Finalizada', 'Cancelada'];
        if (!in_array($data['estado'] ?? 'Pendiente', $estados, true)) {
            throw new InvalidArgumentException('El estado de la cita no es válido.');
        }

        $this->pdo->beginTransaction();
        try {
            $medicoStmt = $this->pdo->prepare('SELECT idMedico FROM Medico WHERE idMedico = :idMedico FOR UPDATE');
            $medicoStmt->execute(['idMedico' => $data['idMedico']]);
            if (!$medicoStmt->fetch()) {
                throw new RuntimeException('El médico seleccionado no existe.');
            }

            $pacienteStmt = $this->pdo->prepare('SELECT idPaciente FROM Paciente WHERE idPaciente = :idPaciente FOR UPDATE');
            $pacienteStmt->execute(['idPaciente' => $data['idPaciente']]);
            if (!$pacienteStmt->fetch()) {
                throw new RuntimeException('El paciente seleccionado no existe.');
            }

            $slot = null;
            $duracion = 30;
            if (($data['estado'] ?? 'Pendiente') !== 'Cancelada') {
                $fechaFinBase = (new DateTimeImmutable($data['fechaCita']))
                    ->modify('+30 minutes')
                    ->format('Y-m-d H:i:s');
                $slotStmt = $this->pdo->prepare(
                    'SELECT idDisponibilidad, fechaHora, duracionMinutos, estado
                     FROM DisponibilidadMedico
                     WHERE idMedico = :idMedico
                       AND fechaHora < :fechaFin
                       AND TIMESTAMPADD(MINUTE, duracionMinutos, fechaHora) > :fechaInicio
                     FOR UPDATE'
                );
                $slotStmt->execute([
                    'idMedico' => $data['idMedico'],
                    'fechaFin' => $fechaFinBase,
                    'fechaInicio' => $data['fechaCita'],
                ]);
                $slots = $slotStmt->fetchAll();
                if (count($slots) > 1) {
                    throw new RuntimeException('El horario se cruza con más de una disponibilidad.');
                }
                if (!empty($slots)) {
                    $slot = $slots[0];
                    if ($slot['estado'] !== 'Disponible' || $slot['fechaHora'] !== $data['fechaCita']) {
                        throw new RuntimeException('El horario se cruza con otra disponibilidad del médico.');
                    }
                    $duracion = (int) $slot['duracionMinutos'];
                }

                if ($this->existeConflicto(
                    (int) $data['idMedico'],
                    $data['fechaCita'],
                    (int) $data['idPaciente'],
                    $duracion
                )) {
                    throw new RuntimeException('El horario se cruza con otra cita del médico o del paciente.');
                }
            }

            $insert = $this->pdo->prepare('INSERT INTO CitaMedica (fechaCita, precio, idPaciente, idMedico, estado, motivo) VALUES (:fechaCita, :precio, :idPaciente, :idMedico, :estado, :motivo)');
            $insert->execute([
                'fechaCita' => $data['fechaCita'],
                'precio' => (float) ($data['precio'] ?? 0),
                'idPaciente' => $data['idPaciente'],
                'idMedico' => $data['idMedico'],
                'estado' => $data['estado'] ?? 'Pendiente',
                'motivo' => $data['motivo'] ?? null,
            ]);

            $numeroCita = (int) $this->pdo->lastInsertId();
            if ($slot !== null) {
                $slotUpdate = $this->pdo->prepare(
                    'UPDATE DisponibilidadMedico
                     SET estado = "Reservado", numeroCita = :numeroCita
                     WHERE idDisponibilidad = :idDisponibilidad AND estado = "Disponible"'
                );
                $slotUpdate->execute([
                    'numeroCita' => $numeroCita,
                    'idDisponibilidad' => $slot['idDisponibilidad'],
                ]);
                if ($slotUpdate->rowCount() !== 1) {
                    throw new RuntimeException('El horario fue reservado por otra persona.');
                }
            }
            AuditLogger::record('appointment.created', 'CitaMedica', $numeroCita);
            $this->pdo->commit();
            return $numeroCita;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function cancelar(int $numeroCita, ?int $idMedico = null, ?int $idPaciente = null): void
    {
        $this->pdo->beginTransaction();
        try {
            $sql = 'SELECT c.idMedico, c.idPaciente, c.fechaCita FROM CitaMedica c
                    WHERE c.numeroCita = :numeroCita';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['numeroCita' => $numeroCita]);
            $cita = $stmt->fetch();
            if (
                !$cita
                || ($idMedico !== null && (int) $cita['idMedico'] !== $idMedico)
                || ($idPaciente !== null && (int) $cita['idPaciente'] !== $idPaciente)
            ) {
                throw new RuntimeException('No tienes acceso a esta cita.');
            }

            $doctorLock = $this->pdo->prepare('SELECT idMedico FROM Medico WHERE idMedico = :idMedico FOR UPDATE');
            $doctorLock->execute(['idMedico' => $cita['idMedico']]);
            $patientLock = $this->pdo->prepare('SELECT idPaciente FROM Paciente WHERE idPaciente = :idPaciente FOR UPDATE');
            $patientLock->execute(['idPaciente' => $cita['idPaciente']]);

            $stmt = $this->pdo->prepare(
                'SELECT estado, fechaCita
                 FROM CitaMedica
                 WHERE numeroCita = :numeroCita
                 FOR UPDATE'
            );
            $stmt->execute(['numeroCita' => $numeroCita]);
            $estado = $stmt->fetch();
            if (!$estado || !in_array($estado['estado'], ['Pendiente', 'Confirmada'], true)) {
                throw new RuntimeException('Solo se pueden cancelar citas pendientes o confirmadas.');
            }
            if ($idPaciente !== null) {
                $fechaCita = new DateTimeImmutable($estado['fechaCita']);
                if ($fechaCita <= (new DateTimeImmutable())->modify('+24 hours')) {
                    throw new RuntimeException('Debes cancelar con al menos 24 horas de anticipación.');
                }
                $pagoStmt = $this->pdo->prepare(
                    'SELECT estado FROM Pago WHERE numeroCita = :numeroCita FOR UPDATE'
                );
                $pagoStmt->execute(['numeroCita' => $numeroCita]);
                if ($pagoStmt->fetchColumn() === 'Registrado') {
                    throw new RuntimeException('Esta cita tiene un pago registrado. Contacta a la clínica para gestionarlo.');
                }
            }

            $stmt = $this->pdo->prepare('UPDATE CitaMedica SET estado = "Cancelada" WHERE numeroCita = :numeroCita');
            $stmt->execute(['numeroCita' => $numeroCita]);
            $stmt = $this->pdo->prepare(
                'UPDATE DisponibilidadMedico d
                 LEFT JOIN Pago p ON p.numeroCita = d.numeroCita
                 SET d.estado = IF(p.estado = "Registrado", "Reservado", "Disponible"),
                     d.numeroCita = IF(p.estado = "Registrado", d.numeroCita, NULL)
                 WHERE d.numeroCita = :numeroCita'
            );
            $stmt->execute(['numeroCita' => $numeroCita]);
            AuditLogger::record('appointment.cancelled', 'CitaMedica', $numeroCita);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function reagendar(int $numeroCita, string $nuevaFecha, ?int $idMedico = null): void
    {
        $fecha = self::normalizarFecha($nuevaFecha);
        if ($fecha <= new DateTimeImmutable()) {
            throw new InvalidArgumentException('La nueva fecha debe estar en el futuro.');
        }
        $fechaSql = $fecha->format('Y-m-d H:i:s');

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT c.estado, c.idMedico, c.idPaciente, d.idDisponibilidad, d.duracionMinutos
                 FROM CitaMedica c
                 LEFT JOIN DisponibilidadMedico d ON d.numeroCita = c.numeroCita
                 WHERE c.numeroCita = :numeroCita'
            );
            $stmt->execute(['numeroCita' => $numeroCita]);
            $cita = $stmt->fetch();
            if (!$cita || ($idMedico !== null && (int) $cita['idMedico'] !== $idMedico)) {
                throw new RuntimeException('No tienes acceso a esta cita.');
            }
            $doctorLock = $this->pdo->prepare('SELECT idMedico FROM Medico WHERE idMedico = :idMedico FOR UPDATE');
            $doctorLock->execute(['idMedico' => $cita['idMedico']]);
            $patientLock = $this->pdo->prepare('SELECT idPaciente FROM Paciente WHERE idPaciente = :idPaciente FOR UPDATE');
            $patientLock->execute(['idPaciente' => $cita['idPaciente']]);
            $lockStmt = $this->pdo->prepare('SELECT estado FROM CitaMedica WHERE numeroCita = :numeroCita FOR UPDATE');
            $lockStmt->execute(['numeroCita' => $numeroCita]);
            $cita['estado'] = $lockStmt->fetchColumn();
            if (!in_array($cita['estado'], ['Pendiente', 'Confirmada'], true)) {
                throw new RuntimeException('Solo se pueden reagendar citas pendientes o confirmadas.');
            }
            $duracion = (int) ($cita['duracionMinutos'] ?? 30);
            $fechaFin = $fecha->modify('+' . $duracion . ' minutes')->format('Y-m-d H:i:s');
            $slotStmt = $this->pdo->prepare(
                'SELECT idDisponibilidad FROM DisponibilidadMedico
                 WHERE idMedico = :idMedico
                   AND idDisponibilidad <> :idDisponibilidad
                   AND fechaHora < :fechaFin
                   AND TIMESTAMPADD(MINUTE, duracionMinutos, fechaHora) > :fechaInicio
                 LIMIT 1 FOR UPDATE'
            );
            $slotStmt->execute([
                'idMedico' => $cita['idMedico'],
                'idDisponibilidad' => $cita['idDisponibilidad'] ?? 0,
                'fechaFin' => $fechaFin,
                'fechaInicio' => $fechaSql,
            ]);
            if ($slotStmt->fetchColumn() !== false) {
                throw new RuntimeException('La nueva hora se cruza con otra disponibilidad del médico.');
            }
            if ($this->existeConflicto(
                (int) $cita['idMedico'],
                $fechaSql,
                (int) $cita['idPaciente'],
                $duracion,
                $numeroCita
            )) {
                throw new RuntimeException('La nueva hora se cruza con otra cita del médico o del paciente.');
            }

            $stmt = $this->pdo->prepare(
                'UPDATE CitaMedica SET fechaCita = :fechaCita, estado = "Confirmada"
                 WHERE numeroCita = :numeroCita'
            );
            $stmt->execute(['fechaCita' => $fechaSql, 'numeroCita' => $numeroCita]);
            if ($cita['idDisponibilidad'] !== null) {
                $stmt = $this->pdo->prepare(
                    'UPDATE DisponibilidadMedico SET fechaHora = :fechaHora WHERE idDisponibilidad = :idDisponibilidad'
                );
                $stmt->execute([
                    'fechaHora' => $fechaSql,
                    'idDisponibilidad' => $cita['idDisponibilidad'],
                ]);
            }
            AuditLogger::record('appointment.rescheduled', 'CitaMedica', $numeroCita);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function normalizarFecha(string $fecha): DateTimeImmutable
    {
        $format = str_contains($fecha, 'T') ? '!Y-m-d\TH:i' : '!Y-m-d H:i:s';
        $date = DateTimeImmutable::createFromFormat($format, $fecha);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new InvalidArgumentException('La fecha y hora de la cita no son válidas.');
        }

        return $date;
    }
}
