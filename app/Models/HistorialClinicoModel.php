<?php

class HistorialClinicoModel extends BaseModel
{
    protected string $table = 'HistorialClinico';

    public function obtenerIndicadores(?int $idMedico = null, ?int $idPaciente = null): array
    {
        $sql = 'SELECT COUNT(*) AS registros,
                       COUNT(DISTINCT idPaciente) AS pacientes,
                       COUNT(DISTINCT idEnfermedad) AS enfermedades
                FROM HistorialClinico h WHERE 1 = 1';
        $params = [];
        if ($idPaciente !== null) {
            $sql .= ' AND h.idPaciente = :idPaciente';
            $params['idPaciente'] = $idPaciente;
        }
        if ($idMedico !== null) {
            $sql .= ' AND (EXISTS (SELECT 1 FROM PacienteMedico pm WHERE pm.idPaciente = h.idPaciente AND pm.idMedico = :idMedicoRelacion)
                           OR EXISTS (SELECT 1 FROM CitaMedica c WHERE c.idPaciente = h.idPaciente AND c.idMedico = :idMedicoCita))';
            $params['idMedicoRelacion'] = $idMedico;
            $params['idMedicoCita'] = $idMedico;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: ['registros' => 0, 'pacientes' => 0, 'enfermedades' => 0];
    }

    public function listarRecientes(int $limit = 100, ?int $idMedico = null, ?int $idPaciente = null): array
    {
        $sql = 'SELECT h.idHistorial, h.fecha, h.descripcion, h.notas,
                       e.nombre AS enfermedad,
                       CONCAT(pe.nombre, " ", pe.appPaterno) AS paciente
                FROM HistorialClinico h
                INNER JOIN Enfermedad e ON e.idEnfermedad = h.idEnfermedad
                INNER JOIN Paciente p ON p.idPaciente = h.idPaciente
                INNER JOIN Persona pe ON pe.codigo = p.codigo
                WHERE 1 = 1';
        $params = [];
        if ($idPaciente !== null) {
            $sql .= ' AND h.idPaciente = :idPaciente';
            $params['idPaciente'] = $idPaciente;
        }
        if ($idMedico !== null) {
            $sql .= ' AND (EXISTS (SELECT 1 FROM PacienteMedico pm WHERE pm.idPaciente = h.idPaciente AND pm.idMedico = :idMedicoRelacion)
                           OR EXISTS (SELECT 1 FROM CitaMedica c WHERE c.idPaciente = h.idPaciente AND c.idMedico = :idMedicoCita))';
            $params['idMedicoRelacion'] = $idMedico;
            $params['idMedicoCita'] = $idMedico;
        }
        $sql .= ' ORDER BY h.fecha DESC, h.idHistorial DESC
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