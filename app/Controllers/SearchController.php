<?php

class SearchController
{
    public static function index(): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        $termino = trim((string) ($_GET['q'] ?? ''));
        $resultados = [
            'pacientes' => [],
            'medicos' => [],
            'citas' => [],
        ];
        if ($termino !== '') {
            $idMedico = $role === 'medico' ? (int) ($_SESSION['user']['idMedico'] ?? 0) : null;
            $idPaciente = $role === 'paciente' ? (int) ($_SESSION['user']['idPaciente'] ?? 0) : null;
            $resultados = (new SearchModel())->buscar($termino, $role, $idMedico, $idPaciente);
            AuditLogger::record('global.search', 'Search');
        }

        require __DIR__ . '/../../views/search/index.php';
    }
}
