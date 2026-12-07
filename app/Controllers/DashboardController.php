<?php

class DashboardController
{
    public static function index(): void
    {
        $role = $_SESSION['user']['role'] ?? 'admin';
        if ($role === 'medico') {
            $stats = (new PortalModel())->dashboardMedico((int) $_SESSION['user']['idMedico']);
            require __DIR__ . '/../../views/dashboard/medico.php';
            return;
        }

        if ($role === 'paciente') {
            $stats = (new PortalModel())->dashboardPaciente((int) $_SESSION['user']['idPaciente']);
            require __DIR__ . '/../../views/dashboard/paciente.php';
            return;
        }

        $pacienteModel = new PacienteModel();
        $citaModel = new CitaMedicaModel();

        $citas = $citaModel->listarTodo();
        $stats = [
            'pacientes' => $pacienteModel->count(),
            'citas_hoy' => $citaModel->countByDate(date('Y-m-d')),
            'pendientes' => $citaModel->countByEstado('Pendiente'),
            'canceladas' => $citaModel->countByEstado('Cancelada'),
            'citas_proximas' => $citaModel->listarProximas(6),
            'citas_todas' => $citas,
        ];

        $calendarMap = self::buildCalendarMap($citas);
        $calendarDays = self::buildCalendarMonth($calendarMap);

        require __DIR__ . '/../../views/dashboard/index.php';
    }

    public static function consultas(): void
    {
        $consultaModel = new ConsultaMedicaModel();
        $citaModel = new CitaMedicaModel();
        $role = $_SESSION['user']['role'] ?? '';
        $idMedico = $role === 'medico' ? (int) $_SESSION['user']['idMedico'] : null;
        $idPaciente = $role === 'paciente' ? (int) $_SESSION['user']['idPaciente'] : null;
        $consultaCount = $consultaModel->contar($idMedico, $idPaciente);
        $consultaRows = $consultaModel->listarRecientes(50, $idMedico, $idPaciente);
        $consultaItems = [
            ['label' => 'Consultas hoy', 'value' => (string) $consultaModel->contarHoy($idMedico, $idPaciente), 'detail' => 'Fecha actual'],
            [
                'label' => $role === 'paciente' ? 'Consultas registradas' : 'Citas pendientes',
                'value' => $role === 'paciente'
                    ? (string) $consultaCount
                    : (string) $citaModel->countByEstado('Pendiente', $idMedico),
                'detail' => $role === 'paciente' ? 'Tu historial' : 'Mi agenda',
            ],
        ];
        if ($role !== 'paciente') {
            $consultaItems[] = [
                'label' => 'Consultas registradas',
                'value' => (string) $consultaCount,
                'detail' => 'Mi actividad',
            ];
        }
        $stats = [
            'title' => $role === 'paciente' ? 'Mis consultas' : 'Consultas médicas',
            'subtitle' => $role === 'paciente' ? 'Diagnósticos y recetas de tus consultas' : 'Registro clínico y evolución del paciente',
            'items' => $consultaItems,
            'rows' => $consultaRows,
        ];
        AuditLogger::record('clinical.consultations.listed', 'ConsultaMedica');

        $detalleNumeroCita = isset($_GET['numeroCita']) ? (int) $_GET['numeroCita'] : 0;
        if ($detalleNumeroCita > 0) {
            $stats['detalleConsulta'] = self::detalleConsulta((int) $detalleNumeroCita, $idMedico, $idPaciente);
        }

        $doctorAppointments = [];
        if ($role === 'medico' && $idMedico !== null) {
            $doctorAppointments = array_values(array_filter(
                $citaModel->listarTodo($idMedico),
                static fn(array $cita): bool => ($cita['estado'] ?? 'Pendiente') !== 'Finalizada'
            ));
        }

        $stats['doctorAppointments'] = $doctorAppointments;
        $stats['flash'] = $_SESSION['flash'] ?? null;
        $stats['error'] = $_SESSION['error'] ?? null;
        unset($_SESSION['flash'], $_SESSION['error']);

        require __DIR__ . '/../../views/consultas/index.php';
    }

    public static function cancelarCita(): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        if (!in_array($role, ['admin', 'medico'], true)) {
            http_response_code(403);
            exit;
        }

        $numeroCita = (int) ($_POST['numeroCita'] ?? 0);
        if ($numeroCita <= 0) {
            $_SESSION['error'] = 'No se pudo identificar la cita.';
            header('Location: /?page=consultas');
            exit;
        }

        try {
            $idMedico = $role === 'medico' ? (int) ($_SESSION['user']['idMedico'] ?? 0) : null;
            (new CitaMedicaModel())->cancelar($numeroCita, $idMedico);
            $_SESSION['flash'] = 'La cita fue cancelada correctamente.';
        } catch (Throwable $e) {
            error_log('Appointment cancellation failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudo cancelar la cita. Verifica que siga pendiente o confirmada y que tengas acceso.';
        }
        header('Location: /?page=consultas');
        exit;
    }

    public static function reagendarCita(): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        if (!in_array($role, ['admin', 'medico'], true)) {
            http_response_code(403);
            exit;
        }

        $numeroCita = (int) ($_POST['numeroCita'] ?? 0);
        $nuevaFecha = trim((string) ($_POST['nuevaFechaCita'] ?? ''));
        if ($numeroCita <= 0 || $nuevaFecha === '') {
            $_SESSION['error'] = 'Debes seleccionar una nueva fecha para reagendar la cita.';
            header('Location: /?page=consultas');
            exit;
        }

        try {
            $idMedico = $role === 'medico' ? (int) ($_SESSION['user']['idMedico'] ?? 0) : null;
            (new CitaMedicaModel())->reagendar($numeroCita, $nuevaFecha, $idMedico);
            $_SESSION['flash'] = 'La cita fue reagendada correctamente.';
        } catch (Throwable $e) {
            error_log('Appointment rescheduling failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudo reagendar la cita. Verifica la fecha, los conflictos de horario y tus permisos.';
        }
        header('Location: /?page=consultas');
        exit;
    }

    public static function detalleConsulta(int $numeroCita, ?int $idMedico = null, ?int $idPaciente = null): ?array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT cm.idConsultaMedica, cm.fechaConsulta, cm.diagnostico, cm.observaciones,
                       c.numeroCita, c.fechaCita, c.estado AS estadoCita,
                       CONCAT(pp.nombre, " ", pp.appPaterno) AS paciente,
                       CONCAT(pm.nombre, " ", pm.appPaterno) AS medico,
                       r.medicamento, r.dosis, r.frecuencia, r.duracion, r.indicaciones
                FROM ConsultaMedica cm
                INNER JOIN CitaMedica c ON c.numeroCita = cm.numeroCita
                INNER JOIN Paciente p ON p.idPaciente = c.idPaciente
                INNER JOIN Persona pp ON pp.codigo = p.codigo
                INNER JOIN Medico m ON m.idMedico = c.idMedico
                INNER JOIN Persona pm ON pm.codigo = m.codigo
                LEFT JOIN Receta r ON r.numeroCita = cm.numeroCita
                WHERE cm.numeroCita = :numeroCita';
        $params = ['numeroCita' => $numeroCita];

        if ($idMedico !== null) {
            $sql .= ' AND c.idMedico = :idMedico';
            $params['idMedico'] = $idMedico;
        }
        if ($idPaciente !== null) {
            $sql .= ' AND c.idPaciente = :idPaciente';
            $params['idPaciente'] = $idPaciente;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $detalle = $stmt->fetch();

        if ($detalle) {
            AuditLogger::record('clinical.consultation.viewed', 'CitaMedica', $numeroCita);
        }
        return $detalle ?: null;
    }

    public static function storeConsulta(): void
    {
        if (($_SESSION['user']['role'] ?? '') !== 'medico') {
            http_response_code(403);
            exit;
        }

        $numeroCita = (int) ($_POST['numeroCita'] ?? 0);
        $diagnostico = trim((string) ($_POST['diagnostico'] ?? ''));
        $observaciones = trim((string) ($_POST['observaciones'] ?? '')) !== '' ? trim((string) ($_POST['observaciones'] ?? '')) : null;

        if ($numeroCita <= 0 || $diagnostico === '') {
            $_SESSION['error'] = 'Debes seleccionar una cita y escribir un diagnóstico.';
            header('Location: /?page=consultas');
            exit;
        }

        try {
            (new ConsultaMedicaModel())->crear(
                $numeroCita,
                $diagnostico,
                $observaciones,
                $_POST['medicamento'] ?? null,
                $_POST['dosis'] ?? null,
                $_POST['frecuencia'] ?? null,
                $_POST['duracion'] ?? null,
                $_POST['indicaciones'] ?? null,
                (int) ($_SESSION['user']['idMedico'] ?? 0)
            );
            $_SESSION['flash'] = 'Consulta registrada correctamente.';
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudo registrar la consulta: ' . $e->getMessage();
        }

        header('Location: /?page=consultas');
        exit;
    }

    public static function historias(): void
    {
        $historialModel = new HistorialClinicoModel();
        $role = $_SESSION['user']['role'] ?? 'admin';
        $idMedico = $role === 'medico' ? (int) $_SESSION['user']['idMedico'] : null;
        $idPaciente = $role === 'paciente' ? (int) $_SESSION['user']['idPaciente'] : null;
        $indicadores = $historialModel->obtenerIndicadores($idMedico, $idPaciente);
        $stats = [
            'title' => 'Historial clínico',
            'subtitle' => 'Seguimiento integral de antecedentes y evoluciones',
            'items' => [
                ['label' => 'Registros clínicos', 'value' => (string) $indicadores['registros'], 'detail' => 'Acumulado'],
                ['label' => 'Pacientes con historial', 'value' => (string) $indicadores['pacientes'], 'detail' => 'Acumulado'],
                ['label' => 'Enfermedades registradas', 'value' => (string) $indicadores['enfermedades'], 'detail' => 'Acumulado'],
            ],
            'rows' => $historialModel->listarRecientes(100, $idMedico, $idPaciente),
        ];

        AuditLogger::record('clinical.history.listed', 'HistorialClinico', $idPaciente);
        require __DIR__ . '/../../views/historial/index.php';
    }

    public static function facturacion(): void
    {
        $facturaModel = new FacturaModel();
        $role = $_SESSION['user']['role'] ?? 'admin';
        $idMedico = $role === 'medico' ? (int) $_SESSION['user']['idMedico'] : null;
        $idPaciente = $role === 'paciente' ? (int) $_SESSION['user']['idPaciente'] : null;

        if ($role === 'paciente' && $idPaciente !== null) {
            $indicadores = $facturaModel->obtenerIndicadoresPaciente($idPaciente);
            $stats = [
                'title' => 'Mis pagos',
                'subtitle' => 'Resumen de tus citas y cobros pendientes',
                'items' => [
                    ['label' => 'Pagado este mes', 'value' => '$' . number_format((float) $indicadores['totalMes'], 2), 'detail' => 'Mes en curso'],
                    ['label' => 'Facturas de este mes', 'value' => (string) $indicadores['facturasMes'], 'detail' => 'Mes en curso'],
                    ['label' => 'Pendiente por pagar', 'value' => '$' . number_format((float) $indicadores['pendientePago'], 2), 'detail' => 'Cobros aún abiertos'],
                ],
                'rows' => $facturaModel->listarRecientes(100, null, $idPaciente),
            ];
        } else {
            $indicadores = $facturaModel->obtenerIndicadores($idMedico, $idPaciente);
            $stats = [
                'title' => 'Facturación',
                'subtitle' => 'Facturas emitidas y desglose de importes',
                'items' => [
                    ['label' => 'Facturado este mes', 'value' => '$' . number_format((float) $indicadores['totalMes'], 2), 'detail' => 'Mes en curso'],
                    ['label' => 'Facturas este mes', 'value' => (string) $indicadores['facturasMes'], 'detail' => 'Mes en curso'],
                    ['label' => 'Facturado hoy', 'value' => '$' . number_format((float) $indicadores['totalHoy'], 2), 'detail' => 'Fecha actual'],
                ],
                'rows' => $facturaModel->listarRecientes(100, $idMedico, $idPaciente),
            ];
        }

        AuditLogger::record('billing.records.viewed', 'Factura');
        require __DIR__ . '/../../views/facturacion/index.php';
    }

    public static function reportes(): void
    {
        $reporteModel = new ReporteModel();
        $indicadores = $reporteModel->obtenerIndicadoresMensuales();
        $stats = [
            'title' => 'Reportes y analítica',
            'subtitle' => 'Indicadores clínicos y rendimiento operativo',
            'items' => [
                ['label' => 'Citas del mes', 'value' => (string) $indicadores['citas'], 'detail' => 'Mes en curso'],
                ['label' => 'Citas finalizadas', 'value' => (string) $indicadores['finalizadas'], 'detail' => 'Mes en curso'],
                ['label' => 'Facturado este mes', 'value' => '$' . number_format($indicadores['facturado'], 2), 'detail' => 'Facturas emitidas'],
            ],
            'rows' => $reporteModel->contarPorEstadoDelMes(),
        ];

        require __DIR__ . '/../../views/reportes/index.php';
    }

    private static function buildCalendarMap(array $citas): array
    {
        $map = [];

        foreach ($citas as $cita) {
            $dateKey = date('Y-m-d', strtotime($cita['fechaCita']));
            $map[$dateKey][] = $cita;
        }

        return $map;
    }

    private static function buildCalendarMonth(array $calendarMap): array
    {
        $monthDate = new DateTimeImmutable('first day of this month');
        $monthStart = (clone $monthDate)->modify('monday this week');
        $days = [];

        for ($i = 0; $i < 42; $i++) {
            $date = (clone $monthStart)->modify('+' . $i . ' days');
            $dateKey = $date->format('Y-m-d');
            $days[] = [
                'date' => $date,
                'day' => (int) $date->format('d'),
                'isCurrentMonth' => $date->format('n') === $monthDate->format('n'),
                'isToday' => $dateKey === date('Y-m-d'),
                'items' => $calendarMap[$dateKey] ?? [],
            ];
        }

        return $days;
    }
}
