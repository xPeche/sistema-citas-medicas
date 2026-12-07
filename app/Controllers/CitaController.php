<?php

class CitaController
{
    public static function index(): void
    {
        $role = $_SESSION['user']['role'] ?? 'admin';
        $idMedico = $role === 'medico' ? (int) $_SESSION['user']['idMedico'] : null;
        $idPaciente = $role === 'paciente' ? (int) $_SESSION['user']['idPaciente'] : null;
        $model = new CitaMedicaModel();
        $citas = $model->listarTodo($idMedico, $idPaciente);
        AuditLogger::record('appointment.directory.viewed', 'CitaMedica');
        $pacientes = $role === 'admin'
            ? (new PacienteModel())->listarSelect()
            : ($role === 'medico' ? (new PacienteModel())->listarTodos($idMedico) : []);
        $medicos = (new MedicoModel())->listarSelect($idMedico);
        $medicoModel = new MedicoModel();
        $especialidades = $medicoModel->listarEspecialidades();
        $filtroEspecialidad = filter_input(INPUT_GET, 'especialidad', FILTER_VALIDATE_INT) ?: null;
        $disponibilidadModel = new DisponibilidadMedicoModel();
        $slots = $role === 'paciente'
            ? $disponibilidadModel->listarDisponibles($filtroEspecialidad)
            : ($role === 'medico' ? $disponibilidadModel->listarPorMedico((int) $idMedico) : []);
        $flash = $_SESSION['flash'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['flash'], $_SESSION['error']);

        require __DIR__ . '/../../views/citas/index.php';
    }

    public static function store(): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        if ($role === 'paciente') {
            if (($_POST['action'] ?? '') === 'cancel_appointment') {
                try {
                    (new CitaMedicaModel())->cancelar(
                        (int) ($_POST['numeroCita'] ?? 0),
                        null,
                        (int) ($_SESSION['user']['idPaciente'] ?? 0)
                    );
                    $_SESSION['flash'] = 'La cita fue cancelada correctamente.';
                } catch (Throwable $e) {
                    error_log('Patient appointment cancellation failed: ' . $e->getMessage());
                    $publicErrors = [
                        'No tienes acceso a esta cita.',
                        'Solo se pueden cancelar citas pendientes o confirmadas.',
                        'Debes cancelar con al menos 24 horas de anticipación.',
                        'Esta cita tiene un pago registrado. Contacta a la clínica para gestionarlo.',
                    ];
                    $_SESSION['error'] = in_array($e->getMessage(), $publicErrors, true)
                        ? $e->getMessage()
                        : 'No se pudo cancelar la cita. Inténtalo nuevamente o contacta a la clínica.';
                }
                header('Location: /?page=citas');
                exit;
            }

            try {
                (new DisponibilidadMedicoModel())->reservar(
                    (int) ($_POST['idDisponibilidad'] ?? 0),
                    (int) $_SESSION['user']['idPaciente'],
                    (string) ($_POST['metodoPago'] ?? ''),
                    trim((string) ($_POST['motivo'] ?? '')) ?: null
                );
                $_SESSION['flash'] = 'Cita solicitada. El pago queda pendiente de confirmación.';
            } catch (Throwable $e) {
                error_log('Appointment booking failed: ' . $e->getMessage());
                $_SESSION['error'] = $e instanceof InvalidArgumentException
                    ? $e->getMessage()
                    : 'No se pudo reservar el horario. Actualiza la agenda e inténtalo con otro horario.';
            }
            header('Location: /?page=citas');
            exit;
        }

        if ($role === 'medico') {
            if (($_POST['action'] ?? '') !== 'create_slot') {
                http_response_code(403);
                exit;
            }
            try {
                (new DisponibilidadMedicoModel())->crear(
                    (int) $_SESSION['user']['idMedico'],
                    (string) ($_POST['fechaHora'] ?? ''),
                    max(5, (int) ($_POST['duracionMinutos'] ?? 30)),
                    max(0, (float) ($_POST['precio'] ?? 0))
                );
                $_SESSION['flash'] = 'Horario publicado para reservar.';
            } catch (Throwable $e) {
                error_log('Availability creation failed: ' . $e->getMessage());
                $_SESSION['error'] = $e instanceof InvalidArgumentException
                    ? $e->getMessage()
                    : 'No se pudo publicar el horario. Revisa si se cruza con otra disponibilidad o cita.';
            }
            header('Location: /?page=citas');
            exit;
        }

        if ($role !== 'admin') {
            http_response_code(403);
            exit;
        }

        $required = ['fechaCita', 'idPaciente', 'idMedico'];
        $errors = ValidationService::required($required, $_POST);

        if (!empty($errors)) {
            $_SESSION['error'] = 'Faltan campos obligatorios: ' . implode(', ', array_keys($errors));
            header('Location: /?page=citas');
            exit;
        }

        $data = [
            'fechaCita' => $_POST['fechaCita'] ?? null,
            'idPaciente' => $_POST['idPaciente'] ?? null,
            'idMedico' => $_POST['idMedico'] ?? null,
            'precio' => $_POST['precio'] ?? 0,
            'estado' => $_POST['estado'] ?? 'Pendiente',
            'motivo' => $_POST['motivo'] ?? null,
        ];

        try {
            $model = new CitaMedicaModel();
            $model->crear($data);
            $_SESSION['flash'] = 'Cita creada correctamente.';
        } catch (Throwable $e) {
            error_log('Appointment creation failed: ' . $e->getMessage());
            $_SESSION['error'] = $e instanceof InvalidArgumentException
                ? $e->getMessage()
                : 'No se pudo registrar la cita. Verifica los horarios y que el médico y paciente sigan activos.';
        }

        header('Location: /?page=citas');
        exit;
    }
}
