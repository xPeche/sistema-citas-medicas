<?php

class PortalModel extends BaseModel
{
    protected string $table = 'CitaMedica';

    public function dashboardMedico(int $idMedico): array
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) AS citas,
                                            COALESCE(SUM(DATE(fechaCita) = CURRENT_DATE()), 0) AS hoy,
                                            COALESCE(SUM(estado = "Pendiente"), 0) AS pendientes
                                     FROM CitaMedica WHERE idMedico = :idMedico');
        $stmt->execute(['idMedico' => $idMedico]);
        $citas = $stmt->fetch() ?: ['citas' => 0, 'hoy' => 0, 'pendientes' => 0];

        $facturaStmt = $this->pdo->prepare('SELECT COALESCE(SUM(f.total), 0)
                                            FROM Factura f
                                            INNER JOIN CitaMedica c ON c.numeroCita = f.numeroCita
                                            WHERE c.idMedico = :idMedico');
        $facturaStmt->execute(['idMedico' => $idMedico]);

        return [
            'citas' => (int) $citas['citas'],
            'hoy' => (int) $citas['hoy'],
            'pendientes' => (int) $citas['pendientes'],
            'facturado' => (float) $facturaStmt->fetchColumn(),
            'proximas' => $this->listarProximasMedico($idMedico),
        ];
    }

    public function dashboardPaciente(int $idPaciente): array
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) AS citas,
                                            COALESCE(SUM(fechaCita >= NOW() AND estado <> "Cancelada"), 0) AS proximas
                                     FROM CitaMedica WHERE idPaciente = :idPaciente');
        $stmt->execute(['idPaciente' => $idPaciente]);
        $citas = $stmt->fetch() ?: ['citas' => 0, 'proximas' => 0];

        $pagoStmt = $this->pdo->prepare('SELECT COALESCE(SUM(CASE WHEN p.estado = "Pendiente" THEN p.importe ELSE 0 END), 0)
                                         FROM Pago p
                                         INNER JOIN CitaMedica c ON c.numeroCita = p.numeroCita
                                         WHERE c.idPaciente = :idPaciente');
        $pagoStmt->execute(['idPaciente' => $idPaciente]);

        return [
            'citas' => (int) $citas['citas'],
            'proximasCount' => (int) $citas['proximas'],
            'pendientePago' => (float) $pagoStmt->fetchColumn(),
            'proximas' => $this->listarProximasPaciente($idPaciente),
        ];
    }

    private function listarProximasMedico(int $idMedico): array
    {
        $stmt = $this->pdo->prepare('SELECT c.numeroCita, c.fechaCita, c.estado,
                                            CONCAT(pe.nombre, " ", pe.appPaterno) AS paciente
                                     FROM CitaMedica c
                                     INNER JOIN Paciente p ON p.idPaciente = c.idPaciente
                                     INNER JOIN Persona pe ON pe.codigo = p.codigo
                                     WHERE c.idMedico = :idMedico AND c.fechaCita >= NOW() AND c.estado <> "Cancelada"
                                     ORDER BY c.fechaCita LIMIT 8');
        $stmt->execute(['idMedico' => $idMedico]);
        return $stmt->fetchAll();
    }

    private function listarProximasPaciente(int $idPaciente): array
    {
        $stmt = $this->pdo->prepare('SELECT c.numeroCita, c.fechaCita, c.estado,
                                            CONCAT(pe.nombre, " ", pe.appPaterno) AS medico
                                     FROM CitaMedica c
                                     INNER JOIN Medico m ON m.idMedico = c.idMedico
                                     INNER JOIN Persona pe ON pe.codigo = m.codigo
                                     WHERE c.idPaciente = :idPaciente AND c.fechaCita >= NOW() AND c.estado <> "Cancelada"
                                     ORDER BY c.fechaCita LIMIT 8');
        $stmt->execute(['idPaciente' => $idPaciente]);
        return $stmt->fetchAll();
    }
}