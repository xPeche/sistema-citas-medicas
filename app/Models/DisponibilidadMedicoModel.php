<?php

class DisponibilidadMedicoModel extends BaseModel
{
    protected string $table = 'DisponibilidadMedico';

    public function listarDisponibles(?int $idEspecialidad = null): array
    {
        $sql = 'SELECT d.idDisponibilidad, d.fechaHora, d.duracionMinutos, d.precio,
                       m.idMedico, CONCAT(pe.nombre, " ", pe.appPaterno) AS medico,
                       GROUP_CONCAT(e.nombre ORDER BY e.nombre SEPARATOR ", ") AS especialidades
                FROM DisponibilidadMedico d
                INNER JOIN Medico m ON m.idMedico = d.idMedico
                INNER JOIN Persona pe ON pe.codigo = m.codigo
                LEFT JOIN MedicoEspecialidad me ON me.idMedico = m.idMedico
                LEFT JOIN Especialidad e ON e.idEspecialidad = me.idEspecialidad
                WHERE d.estado = "Disponible" AND d.fechaHora > NOW()';
        $params = [];
        if ($idEspecialidad !== null) {
            $sql .= ' AND EXISTS (SELECT 1 FROM MedicoEspecialidad mx WHERE mx.idMedico = m.idMedico AND mx.idEspecialidad = :idEspecialidad)';
            $params['idEspecialidad'] = $idEspecialidad;
        }
        $sql .= ' GROUP BY d.idDisponibilidad ORDER BY d.fechaHora LIMIT 100';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listarPorMedico(int $idMedico): array
    {
        $stmt = $this->pdo->prepare('SELECT idDisponibilidad, fechaHora, duracionMinutos, precio, estado
                                     FROM DisponibilidadMedico
                                     WHERE idMedico = :idMedico AND fechaHora >= NOW()
                                     ORDER BY fechaHora LIMIT 100');
        $stmt->execute(['idMedico' => $idMedico]);
        return $stmt->fetchAll();
    }

    public function crear(int $idMedico, string $fechaHora, int $duracion, float $precio): void
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $fechaHora);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$fecha || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new InvalidArgumentException('La fecha y hora del horario no son válidas.');
        }
        if ($fecha <= new DateTimeImmutable()) {
            throw new InvalidArgumentException('El horario debe estar en el futuro.');
        }
        if ($duracion < 5 || $duracion > 480) {
            throw new InvalidArgumentException('La duración debe estar entre 5 minutos y 8 horas.');
        }
        if ($precio < 0) {
            throw new InvalidArgumentException('El precio no puede ser negativo.');
        }

        $fechaSql = $fecha->format('Y-m-d H:i:s');
        $fechaFin = $fecha->modify('+' . $duracion . ' minutes')->format('Y-m-d H:i:s');
        $this->pdo->beginTransaction();
        try {
            $doctorStmt = $this->pdo->prepare('SELECT idMedico FROM Medico WHERE idMedico = :idMedico FOR UPDATE');
            $doctorStmt->execute(['idMedico' => $idMedico]);
            if (!$doctorStmt->fetch()) {
                throw new RuntimeException('El médico seleccionado no existe.');
            }

            $stmt = $this->pdo->prepare(
                'SELECT 1 FROM DisponibilidadMedico
                 WHERE idMedico = :idMedico
                   AND fechaHora < :fechaFin
                   AND TIMESTAMPADD(MINUTE, duracionMinutos, fechaHora) > :fechaInicio
                 LIMIT 1'
            );
            $stmt->execute([
                'idMedico' => $idMedico,
                'fechaFin' => $fechaFin,
                'fechaInicio' => $fechaSql,
            ]);
            if ($stmt->fetchColumn() !== false) {
                throw new RuntimeException('El horario se cruza con otra disponibilidad del médico.');
            }

            $stmt = $this->pdo->prepare(
                'SELECT 1 FROM CitaMedica c
                 LEFT JOIN DisponibilidadMedico d ON d.numeroCita = c.numeroCita
                 WHERE c.idMedico = :idMedico AND c.estado <> "Cancelada"
                   AND c.fechaCita < :fechaFin
                   AND TIMESTAMPADD(MINUTE, COALESCE(d.duracionMinutos, 30), c.fechaCita) > :fechaInicio
                 LIMIT 1'
            );
            $stmt->execute([
                'idMedico' => $idMedico,
                'fechaFin' => $fechaFin,
                'fechaInicio' => $fechaSql,
            ]);
            if ($stmt->fetchColumn() !== false) {
                throw new RuntimeException('El horario se cruza con una cita existente del médico.');
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO DisponibilidadMedico (idMedico, fechaHora, duracionMinutos, precio)
                 VALUES (:idMedico, :fechaHora, :duracion, :precio)'
            );
            $stmt->execute([
                'idMedico' => $idMedico,
                'fechaHora' => $fechaSql,
                'duracion' => $duracion,
                'precio' => $precio,
            ]);
            AuditLogger::record('availability.created', 'DisponibilidadMedico', (int) $this->pdo->lastInsertId());
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function reservar(int $idDisponibilidad, int $idPaciente, string $metodoPago, ?string $motivo = null): int
    {
        $metodos = ['Efectivo', 'Tarjeta', 'Transferencia', 'Seguro', 'Otro'];
        if (!in_array($metodoPago, $metodos, true)) {
            throw new InvalidArgumentException('Seleccione un método de pago válido.');
        }

        $this->pdo->beginTransaction();
        try {
            $slotStmt = $this->pdo->prepare('SELECT idMedico, fechaHora, duracionMinutos, precio FROM DisponibilidadMedico
                                             WHERE idDisponibilidad = :idDisponibilidad AND estado = "Disponible" AND fechaHora > NOW()
                                             FOR UPDATE');
            $slotStmt->execute(['idDisponibilidad' => $idDisponibilidad]);
            $slot = $slotStmt->fetch();
            if (!$slot) {
                throw new RuntimeException('El horario ya no está disponible. Actualice la agenda y elija otro.');
            }

            $doctorLock = $this->pdo->prepare('SELECT idMedico FROM Medico WHERE idMedico = :idMedico FOR UPDATE');
            $doctorLock->execute(['idMedico' => $slot['idMedico']]);
            $patientLock = $this->pdo->prepare('SELECT idPaciente FROM Paciente WHERE idPaciente = :idPaciente FOR UPDATE');
            $patientLock->execute(['idPaciente' => $idPaciente]);
            if (!$patientLock->fetch()) {
                throw new RuntimeException('El paciente seleccionado no existe.');
            }

            if ((new CitaMedicaModel())->existeConflicto(
                (int) $slot['idMedico'],
                (string) $slot['fechaHora'],
                $idPaciente,
                (int) $slot['duracionMinutos']
            )) {
                throw new RuntimeException('El horario se cruza con otra cita tuya o del médico.');
            }

            $citaStmt = $this->pdo->prepare('INSERT INTO CitaMedica (fechaCita, precio, idPaciente, idMedico, estado, motivo)
                                             VALUES (:fechaHora, :precio, :idPaciente, :idMedico, "Pendiente", :motivo)');
            $citaStmt->execute([
                'fechaHora' => $slot['fechaHora'],
                'precio' => $slot['precio'],
                'idPaciente' => $idPaciente,
                'idMedico' => $slot['idMedico'],
                'motivo' => $motivo,
            ]);
            $numeroCita = (int) $this->pdo->lastInsertId();

            $slotUpdate = $this->pdo->prepare('UPDATE DisponibilidadMedico SET estado = "Reservado", numeroCita = :numeroCita
                                               WHERE idDisponibilidad = :idDisponibilidad AND estado = "Disponible"');
            $slotUpdate->execute(['numeroCita' => $numeroCita, 'idDisponibilidad' => $idDisponibilidad]);
            if ($slotUpdate->rowCount() !== 1) {
                throw new RuntimeException('El horario fue reservado por otra persona.');
            }

            $pagoStmt = $this->pdo->prepare('INSERT INTO Pago (numeroCita, metodo, estado, importe) VALUES (:numeroCita, :metodo, "Pendiente", :importe)');
            $pagoStmt->execute([
                'numeroCita' => $numeroCita,
                'metodo' => $metodoPago,
                'importe' => $slot['precio'],
            ]);

            AuditLogger::record('appointment.booked', 'CitaMedica', $numeroCita);
            $this->pdo->commit();
            return $numeroCita;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}