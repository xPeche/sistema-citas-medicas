<?php

class FacturaModel extends BaseModel
{
    protected string $table = 'Factura';

    public function obtenerIndicadores(?int $idMedico = null, ?int $idPaciente = null): array
    {
        $sql = 'SELECT COALESCE(SUM(CASE WHEN f.fecha >= DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01")
                                               AND f.fecha < DATE_ADD(DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01"), INTERVAL 1 MONTH)
                                          THEN f.total ELSE 0 END), 0) AS totalMes,
                       COALESCE(SUM(CASE WHEN f.fecha >= DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01")
                                               AND f.fecha < DATE_ADD(DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01"), INTERVAL 1 MONTH)
                                          THEN 1 ELSE 0 END), 0) AS facturasMes,
                       COALESCE(SUM(CASE WHEN DATE(f.fecha) = CURRENT_DATE() THEN f.total ELSE 0 END), 0) AS totalHoy
                                FROM Factura f
                                INNER JOIN CitaMedica c ON c.numeroCita = f.numeroCita
                                WHERE 1 = 1';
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
                return $stmt->fetch() ?: ['totalMes' => 0, 'facturasMes' => 0, 'totalHoy' => 0];
    }

    public function obtenerIndicadoresPaciente(int $idPaciente): array
    {
        $sql = 'SELECT COALESCE(SUM(CASE WHEN DATE(f.fecha) >= DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01")
                                               AND DATE(f.fecha) < DATE_ADD(DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01"), INTERVAL 1 MONTH)
                                          THEN f.total ELSE 0 END), 0) AS totalMes,
                       COALESCE(SUM(CASE WHEN DATE(f.fecha) >= DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01")
                                               AND DATE(f.fecha) < DATE_ADD(DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01"), INTERVAL 1 MONTH)
                                          THEN 1 ELSE 0 END), 0) AS facturasMes,
                       COALESCE(SUM(CASE WHEN p.estado = "Pendiente" THEN p.importe ELSE 0 END), 0) AS pendientePago
                FROM CitaMedica c
                INNER JOIN Factura f ON f.numeroCita = c.numeroCita
                LEFT JOIN Pago p ON p.numeroCita = c.numeroCita
                WHERE c.idPaciente = :idPaciente';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['idPaciente' => $idPaciente]);

        return $stmt->fetch() ?: ['totalMes' => 0, 'facturasMes' => 0, 'pendientePago' => 0];
    }

        public function listarRecientes(int $limit = 100, ?int $idMedico = null, ?int $idPaciente = null): array
    {
        $sql = 'SELECT f.idFactura, f.fecha, f.subtotal, f.iva, f.total, f.numeroCita,
                       CONCAT(pe.nombre, " ", pe.appPaterno) AS paciente
                FROM Factura f
                INNER JOIN CitaMedica c ON c.numeroCita = f.numeroCita
                INNER JOIN Paciente p ON p.idPaciente = c.idPaciente
                INNER JOIN Persona pe ON pe.codigo = p.codigo
                WHERE 1 = 1';
        $params = [];
        if ($idMedico !== null) {
            $sql .= ' AND c.idMedico = :idMedico';
            $params['idMedico'] = $idMedico;
        }
        if ($idPaciente !== null) {
            $sql .= ' AND c.idPaciente = :idPaciente';
            $params['idPaciente'] = $idPaciente;
        }
        $sql .= ' ORDER BY f.fecha DESC, f.idFactura DESC
                LIMIT :limit';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}