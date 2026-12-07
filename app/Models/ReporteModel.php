<?php

class ReporteModel extends BaseModel
{
    protected string $table = 'CitaMedica';

    public function obtenerIndicadoresMensuales(): array
    {
        $sql = 'SELECT COUNT(*) AS citas,
                       COALESCE(SUM(CASE WHEN estado = "Finalizada" THEN 1 ELSE 0 END), 0) AS finalizadas
                FROM CitaMedica
                WHERE fechaCita >= DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01")
                  AND fechaCita < DATE_ADD(DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01"), INTERVAL 1 MONTH)';
        $citas = $this->pdo->query($sql)->fetch() ?: ['citas' => 0, 'finalizadas' => 0];
        $facturasStmt = $this->pdo->query('SELECT COALESCE(SUM(total), 0) FROM Factura
                                           WHERE fecha >= DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01")
                                             AND fecha < DATE_ADD(DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01"), INTERVAL 1 MONTH)');

        return [
            'citas' => (int) $citas['citas'],
            'finalizadas' => (int) $citas['finalizadas'],
            'facturado' => (float) $facturasStmt->fetchColumn(),
        ];
    }

    public function contarPorEstadoDelMes(): array
    {
        $sql = 'SELECT estado, COUNT(*) AS cantidad, COALESCE(SUM(precio), 0) AS importe
                FROM CitaMedica
                WHERE fechaCita >= DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01")
                  AND fechaCita < DATE_ADD(DATE_FORMAT(CURRENT_DATE(), "%Y-%m-01"), INTERVAL 1 MONTH)
                GROUP BY estado
                ORDER BY cantidad DESC, estado ASC';
        return $this->pdo->query($sql)->fetchAll();
    }
}