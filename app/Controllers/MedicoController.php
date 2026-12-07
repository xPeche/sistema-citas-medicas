<?php

class MedicoController
{
    public static function index(): void
    {
        $model = new MedicoModel();
        $especialidades = $model->listarEspecialidades();
        $flash = $_SESSION['flash'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['flash'], $_SESSION['error']);

        require __DIR__ . '/../../views/medicos/index.php';
    }

    public static function directory(): void
    {
        $model = new MedicoModel();
        $termino = trim((string) ($_GET['q'] ?? ''));
        $medicos = $termino !== '' ? $model->buscar($termino) : $model->listarTodos();
        $flash = $_SESSION['flash'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['flash'], $_SESSION['error']);

        require __DIR__ . '/../../views/medicos/directory.php';
    }

    public static function show(): void
    {
        $medico = self::obtenerMedicoSolicitado();
        AuditLogger::record('doctor.profile.viewed', 'Medico', (int) $medico['idMedico']);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        require __DIR__ . '/../../views/medicos/show.php';
    }

    public static function edit(): void
    {
        $model = new MedicoModel();
        $medico = self::obtenerMedicoSolicitado($model);
        AuditLogger::record('doctor.edit.opened', 'Medico', (int) $medico['idMedico']);
        $especialidades = $model->listarEspecialidades(true);
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['error']);

        require __DIR__ . '/../../views/medicos/edit.php';
    }

    public static function store(): void
    {
        $required = ['nombre', 'appPaterno', 'email', 'password', 'noCedula', 'horarioAtencion', 'idEspecialidad'];
        $errors = ValidationService::required($required, $_POST);
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (!ValidationService::email($email)) {
            $errors['email'] = 'El correo electrónico no es válido.';
        }
        if (strlen($password) < 10) {
            $errors['password'] = 'La contraseña debe tener al menos 10 caracteres.';
        }

        if (!empty($errors)) {
            $_SESSION['error'] = implode(' ', array_values($errors));
            header('Location: /?page=medicos');
            exit;
        }

        $data = [
            'nombre' => $_POST['nombre'] ?? '',
            'appPaterno' => $_POST['appPaterno'] ?? '',
            'appMaterno' => $_POST['appMaterno'] ?? null,
            'telefono' => $_POST['telefono'] ?? null,
            'email' => $email,
            'password' => $password,
            'noCedula' => $_POST['noCedula'] ?? null,
            'cp' => $_POST['cp'] ?? null,
            'horarioAtencion' => $_POST['horarioAtencion'] ?? null,
            'idEspecialidad' => $_POST['idEspecialidad'] ?? null,
        ];

        try {
            $model = new MedicoModel();
            $model->crear($data);
            $_SESSION['flash'] = 'Médico registrado correctamente.';
        } catch (Throwable $e) {
            error_log('Doctor creation failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudo registrar el médico. Verifica que el correo o cédula no estén en uso.';
        }

        header('Location: /?page=medicos');
        exit;
    }

    public static function update(): void
    {
        $idMedico = filter_input(INPUT_POST, 'idMedico', FILTER_VALIDATE_INT);
        if (!$idMedico || $idMedico <= 0) {
            $_SESSION['error'] = 'Médico no válido.';
            header('Location: /?page=medicos');
            exit;
        }

        $idEspecialidades = $_POST['idEspecialidades'] ?? [];
        if (!is_array($idEspecialidades)) {
            $idEspecialidades = [];
        }
        $idEspecialidades = array_values(array_unique(array_filter(
            array_map('intval', $idEspecialidades),
            static fn (int $id): bool => $id > 0
        )));

        $data = [
            'nombre' => trim((string) ($_POST['nombre'] ?? '')),
            'appPaterno' => trim((string) ($_POST['appPaterno'] ?? '')),
            'appMaterno' => trim((string) ($_POST['appMaterno'] ?? '')),
            'telefono' => trim((string) ($_POST['telefono'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'password' => (string) ($_POST['password'] ?? ''),
            'noCedula' => trim((string) ($_POST['noCedula'] ?? '')),
            'cp' => trim((string) ($_POST['cp'] ?? '')),
            'horarioAtencion' => trim((string) ($_POST['horarioAtencion'] ?? '')),
            'idEspecialidades' => $idEspecialidades,
        ];

        $required = ['nombre', 'appPaterno', 'email', 'noCedula', 'horarioAtencion'];
        $errors = ValidationService::required($required, $data);
        if (!ValidationService::email($data['email'])) {
            $errors['email'] = 'El correo electrónico no es válido.';
        }
        if ($data['password'] !== '' && strlen($data['password']) < 10) {
            $errors['password'] = 'La contraseña debe tener al menos 10 caracteres.';
        }
        if (empty($idEspecialidades)) {
            $errors['idEspecialidades'] = 'Selecciona al menos una especialidad.';
        }

        if (!empty($errors)) {
            $_SESSION['error'] = implode(' ', array_values($errors));
            header('Location: /?page=medicos&action=edit&idMedico=' . $idMedico);
            exit;
        }

        try {
            (new MedicoModel())->actualizar((int) $idMedico, $data);
            $_SESSION['flash'] = 'Datos del médico actualizados correctamente.';
            header('Location: /?page=medicos&action=show&idMedico=' . $idMedico);
        } catch (Throwable $e) {
            error_log('Doctor update failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudieron guardar los cambios. Verifica que el correo o cédula no estén en uso.';
            header('Location: /?page=medicos&action=edit&idMedico=' . $idMedico);
        }
        exit;
    }

    private static function obtenerMedicoSolicitado(?MedicoModel $model = null): array
    {
        $idMedico = filter_input(INPUT_GET, 'idMedico', FILTER_VALIDATE_INT);
        if (!$idMedico || $idMedico <= 0) {
            http_response_code(400);
            echo 'Médico no válido.';
            exit;
        }

        $medico = ($model ?? new MedicoModel())->obtenerPorId((int) $idMedico);
        if ($medico === null) {
            http_response_code(404);
            echo 'Médico no encontrado.';
            exit;
        }

        return $medico;
    }
}
