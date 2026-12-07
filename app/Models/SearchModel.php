<?php

class SearchModel extends BaseModel
{
    protected string $table = 'Paciente';

    public function buscar(string $termino, string $role, ?int $idMedico = null, ?int $idPaciente = null): array
    {
        $like = '%' . trim($termino) . '%';
        $resultados = [
            'pacientes' => [],
            'medicos' => [],
            'citas' => [],
        ];

        if ($role === 'admin' || $role === 'medico') {
            $sql = 'SELECT p.idPaciente, pe.nombre, pe.appPaterno, pe.appMaterno
                    FROM Paciente p
                    INNER JOIN Persona pe ON pe.codigo = p.codigo
                    WHERE (pe.nombre LIKE :nombre
                       OR pe.appPaterno LIKE :paterno
                       OR pe.appMaterno LIKE :materno
                       OR pe.email LIKE :email
                       OR p.curp LIKE :curp
                       OR CAST(p.idPaciente AS CHAR) LIKE :id)';
            $params = [
                'nombre' => $like,
                'paterno' => $like,
                'materno' => $like,
                'email' => $like,
                'curp' => $like,
                'id' => $like,
            ];
            if ($role === 'medico') {
                $sql .= ' AND EXISTS (
                    SELECT 1 FROM PacienteMedico pm
                    WHERE pm.idPaciente = p.idPaciente AND pm.idMedico = :idMedico
                )';
                $params['idMedico'] = $idMedico;
            }
            $sql .= ' ORDER BY pe.appPaterno, pe.nombre LIMIT 10';
            $resultados['pacientes'] = $this->query($sql, $params);
        } elseif ($role === 'paciente') {
            $resultados['pacientes'] = $this->query(
                'SELECT p.idPaciente, pe.nombre, pe.appPaterno, pe.appMaterno
                 FROM Paciente p
                 INNER JOIN Persona pe ON pe.codigo = p.codigo
                 WHERE p.idPaciente = :idPaciente
                   AND (pe.nombre LIKE :nombre OR pe.appPaterno LIKE :paterno
                        OR pe.appMaterno LIKE :materno OR pe.email LIKE :email
                        OR p.curp LIKE :curp OR CAST(p.idPaciente AS CHAR) LIKE :id)
                 LIMIT 1',
                [
                    'idPaciente' => $idPaciente,
                    'nombre' => $like,
                    'paterno' => $like,
                    'materno' => $like,
                    'email' => $like,
                    'curp' => $like,
                    'id' => $like,
                ]
            );
        }

        if ($role === 'admin') {
            $resultados['medicos'] = $this->query(
                'SELECT m.idMedico, m.noCedula, pe.nombre, pe.appPaterno, pe.appMaterno
                 FROM Medico m
                 INNER JOIN Persona pe ON pe.codigo = m.codigo
                 WHERE pe.nombre LIKE :nombre
                    OR pe.appPaterno LIKE :paterno
                    OR pe.appMaterno LIKE :materno
                    OR pe.email LIKE :email
                    OR m.noCedula LIKE :cedula
                    OR CAST(m.idMedico AS CHAR) LIKE :id
                 ORDER BY pe.appPaterno, pe.nombre
                 LIMIT 10',
                [
                    'nombre' => $like,
                    'paterno' => $like,
                    'materno' => $like,
                    'email' => $like,
                    'cedula' => $like,
                    'id' => $like,
                ]
            );
        }

        if (in_array($role, ['admin', 'medico', 'paciente'], true)) {
            $sql = 'SELECT c.numeroCita, c.fechaCita, c.estado,
                           CONCAT(pp.nombre, " ", pp.appPaterno) AS paciente,
                           CONCAT(pm.nombre, " ", pm.appPaterno) AS medico
                    FROM CitaMedica c
                    INNER JOIN Paciente p ON p.idPaciente = c.idPaciente
                    INNER JOIN Persona pp ON pp.codigo = p.codigo
                    INNER JOIN Medico m ON m.idMedico = c.idMedico
                    INNER JOIN Persona pm ON pm.codigo = m.codigo
                    WHERE (CAST(c.numeroCita AS CHAR) LIKE :numero
                       OR CAST(c.fechaCita AS CHAR) LIKE :fecha
                       OR c.estado LIKE :estado
                       OR c.motivo LIKE :motivo
                       OR pp.nombre LIKE :pacienteNombre
                       OR pp.appPaterno LIKE :pacientePaterno
                       OR pm.nombre LIKE :medicoNombre
                       OR pm.appPaterno LIKE :medicoPaterno)';
            $params = [
                'numero' => $like,
                'fecha' => $like,
                'estado' => $like,
                'motivo' => $like,
                'pacienteNombre' => $like,
                'pacientePaterno' => $like,
                'medicoNombre' => $like,
                'medicoPaterno' => $like,
            ];
            if ($role === 'medico') {
                $sql .= ' AND c.idMedico = :idMedico';
                $params['idMedico'] = $idMedico;
            } elseif ($role === 'paciente') {
                $sql .= ' AND c.idPaciente = :idPaciente';
                $params['idPaciente'] = $idPaciente;
            }
            $sql .= ' ORDER BY c.fechaCita DESC LIMIT 10';
            $resultados['citas'] = $this->query($sql, $params);
        }

        return $resultados;
    }

    private function query(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
