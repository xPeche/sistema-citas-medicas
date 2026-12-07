<?php

class ConsultaMedicaModel extends BaseModel
{
    protected string $table = 'ConsultaMedica';

    public function contarHoy(?int $idMedico = null, ?int $idPaciente = null): int
    {
        $sql = 'SELECT COUNT(*) FROM ConsultaMedica cm INNER JOIN CitaMedica c ON c.numeroCita = cm.numeroCita WHERE DATE(cm.fechaConsulta) = CURRENT_DATE()';
        $params = [];
        if ($idMedico !== null) {
            $sql .= ' AND c.idMedico = :idMedico';
            $params['idMedico'] = $idMedico;
        }
        if ($idPaciente !== null) {
            $sql .= ' AND c.idPaciente = :idPaciente';
            $params['idPaciente'] = $idPaciente;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function contar(?int $idMedico = null, ?int $idPaciente = null): int
    {
        $sql = 'SELECT COUNT(*) FROM ConsultaMedica cm INNER JOIN CitaMedica c ON c.numeroCita = cm.numeroCita';
        $filters = [];
        $params = [];
        if ($idMedico !== null) {
            $filters[] = 'c.idMedico = :idMedico';
            $params['idMedico'] = $idMedico;
        }
        if ($idPaciente !== null) {
            $filters[] = 'c.idPaciente = :idPaciente';
            $params['idPaciente'] = $idPaciente;
        }
        if ($filters !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $filters);
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function listarRecientes(int $limit = 50, ?int $idMedico = null, ?int $idPaciente = null): array
    {
        $sql = 'SELECT cm.idConsultaMedica, cm.fechaConsulta, cm.diagnostico, cm.observaciones,
                       c.numeroCita, c.estado,
                       CONCAT(pp.nombre, " ", pp.appPaterno) AS paciente,
                       CONCAT(pm.nombre, " ", pm.appPaterno) AS medico
                FROM ConsultaMedica cm
                INNER JOIN CitaMedica c ON c.numeroCita = cm.numeroCita
                INNER JOIN Paciente p ON p.idPaciente = c.idPaciente
                INNER JOIN Persona pp ON pp.codigo = p.codigo
                INNER JOIN Medico m ON m.idMedico = c.idMedico
                INNER JOIN Persona pm ON pm.codigo = m.codigo';
        $filters = [];
        if ($idMedico !== null) {
            $filters[] = 'c.idMedico = :idMedico';
        }
        if ($idPaciente !== null) {
            $filters[] = 'c.idPaciente = :idPaciente';
        }
        if ($filters !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $filters);
        }
        $sql .= ' ORDER BY cm.fechaConsulta DESC
                LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        if ($idMedico !== null) {
            $stmt->bindValue(':idMedico', $idMedico, PDO::PARAM_INT);
        }
        if ($idPaciente !== null) {
            $stmt->bindValue(':idPaciente', $idPaciente, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function crear(int $numeroCita, string $diagnostico, ?string $observaciones = null, ?string $medicamento = null, ?string $dosis = null, ?string $frecuencia = null, ?string $duracion = null, ?string $indicaciones = null, ?int $idMedico = null): int
    {
        $diagnostico = trim($diagnostico);
        if ($diagnostico === '') {
            throw new InvalidArgumentException('El diagnóstico es obligatorio.');
        }
        if ($idMedico === null || $idMedico <= 0) {
            throw new RuntimeException('Se requiere un médico autenticado para registrar una consulta.');
        }

        $this->pdo->beginTransaction();
        try {
            $citaStmt = $this->pdo->prepare(
                'SELECT idPaciente, idMedico, estado
                 FROM CitaMedica
                 WHERE numeroCita = :numeroCita
                 LIMIT 1 FOR UPDATE'
            );
            $citaStmt->execute(['numeroCita' => $numeroCita]);
            $cita = $citaStmt->fetch();
            if (!$cita) {
                throw new RuntimeException('La cita seleccionada no existe.');
            }
            if ($idMedico !== null && (int) $cita['idMedico'] !== $idMedico) {
                throw new RuntimeException('No tienes acceso a esta cita.');
            }
            if (!in_array($cita['estado'], ['Pendiente', 'Confirmada', 'En curso'], true)) {
                throw new RuntimeException('La cita no está disponible para registrar una consulta.');
            }
            $existsStmt = $this->pdo->prepare(
                'SELECT 1 FROM ConsultaMedica WHERE numeroCita = :numeroCita LIMIT 1'
            );
            $existsStmt->execute(['numeroCita' => $numeroCita]);
            if ($existsStmt->fetchColumn() !== false) {
                throw new RuntimeException('Esta cita ya tiene una consulta registrada.');
            }

            $consultaStmt = $this->pdo->prepare('INSERT INTO ConsultaMedica (numeroCita, diagnostico, fechaConsulta, observaciones) VALUES (:numeroCita, :diagnostico, NOW(), :observaciones)');
            $consultaStmt->execute([
                'numeroCita' => $numeroCita,
                'diagnostico' => $diagnostico,
                'observaciones' => $observaciones !== null ? trim($observaciones) : null,
            ]);

            $idConsulta = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare('UPDATE CitaMedica SET estado = "Finalizada" WHERE numeroCita = :numeroCita')
                ->execute(['numeroCita' => $numeroCita]);

            if ($medicamento !== null && trim($medicamento) !== '') {
                $this->pdo->prepare('INSERT INTO Receta (idPaciente, numeroCita, medicamento, dosis, frecuencia, duracion, indicaciones, fechaEmision) VALUES (:idPaciente, :numeroCita, :medicamento, :dosis, :frecuencia, :duracion, :indicaciones, NOW())')
                    ->execute([
                        'idPaciente' => (int) $cita['idPaciente'],
                        'numeroCita' => $numeroCita,
                        'medicamento' => trim($medicamento),
                        'dosis' => trim((string) ($dosis ?? '')) !== '' ? trim($dosis) : null,
                        'frecuencia' => trim((string) ($frecuencia ?? '')) !== '' ? trim($frecuencia) : null,
                        'duracion' => trim((string) ($duracion ?? '')) !== '' ? trim($duracion) : null,
                        'indicaciones' => trim((string) ($indicaciones ?? '')) !== '' ? trim($indicaciones) : null,
                    ]);
            }

            AuditLogger::record('clinical.consultation.created', 'CitaMedica', $numeroCita);
            $this->pdo->commit();
            return $idConsulta;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}