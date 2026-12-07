<?php

class PacienteController
{
    public static function index(): void
    {
        $role = $_SESSION['user']['role'] ?? 'admin';
        if ($role === 'paciente') {
            $idPaciente = (int) ($_SESSION['user']['idPaciente'] ?? 0);
            if ($idPaciente <= 0) {
                http_response_code(403);
                exit;
            }

            header('Location: /?page=pacientes&action=show&idPaciente=' . $idPaciente);
            exit;
        }

        $canCreate = true;
        $flash = $_SESSION['flash'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['flash'], $_SESSION['error']);

        require __DIR__ . '/../../views/pacientes/index.php';
    }

    public static function directory(): void
    {
        $model = new PacienteModel();
        $role = $_SESSION['user']['role'] ?? 'admin';
        $termino = trim((string) ($_GET['q'] ?? ''));
        $pacientes = $role === 'medico'
            ? ($termino !== ''
                ? $model->buscar($termino, (int) $_SESSION['user']['idMedico'])
                : $model->listarTodos((int) $_SESSION['user']['idMedico']))
            : ($role === 'paciente'
                ? $model->listarTodos(null, (int) $_SESSION['user']['idPaciente'])
                : ($termino !== '' ? $model->buscar($termino) : $model->listarTodos()));
        AuditLogger::record('patient.directory.viewed', 'Paciente');
        $flash = $_SESSION['flash'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['flash'], $_SESSION['error']);

        require __DIR__ . '/../../views/pacientes/directory.php';
    }

    public static function show(): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        $idPaciente = (int) ($_GET['idPaciente'] ?? 0);
        $usuarioIdPaciente = (int) ($_SESSION['user']['idPaciente'] ?? 0);

        if ($idPaciente <= 0) {
            header('Location: ' . ($role === 'paciente' ? '/?page=dashboard' : '/?page=pacientes'));
            exit;
        }

        if ($role === 'paciente' && $idPaciente !== $usuarioIdPaciente) {
            http_response_code(403);
            exit;
        }

        $model = new PacienteModel();
        $paciente = $model->obtenerDetalle($idPaciente, $role === 'medico' ? (int) $_SESSION['user']['idMedico'] : null);
        if ($paciente === null) {
            http_response_code(404);
            echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Paciente no encontrado</title><h1>Paciente no encontrado</h1><p>No tienes acceso a este perfil.</p></html>';
            exit;
        }

        AuditLogger::record('patient.profile.viewed', 'Paciente', $idPaciente);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $backUrl = $role === 'paciente' ? '/?page=dashboard' : '/?page=pacientes&action=directory';
        $backLabel = $role === 'paciente' ? 'Volver al panel' : 'Volver al directorio';
        require __DIR__ . '/../../views/pacientes/show.php';
    }

    public static function edit(): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        if (!in_array($role, ['admin', 'medico'], true)) {
            http_response_code(403);
            exit;
        }

        $idPaciente = filter_input(INPUT_GET, 'idPaciente', FILTER_VALIDATE_INT);
        $idMedico = $role === 'medico' ? (int) ($_SESSION['user']['idMedico'] ?? 0) : null;
        if (!$idPaciente || $idPaciente <= 0 || ($role === 'medico' && $idMedico <= 0)) {
            http_response_code(400);
            echo 'Paciente no válido.';
            exit;
        }

        $model = new PacienteModel();
        $paciente = $model->obtenerParaEditar((int) $idPaciente, $idMedico);
        if ($paciente === null) {
            http_response_code(404);
            echo 'Paciente no encontrado o no tienes acceso a este perfil.';
            exit;
        }

        AuditLogger::record('patient.edit.opened', 'Paciente', (int) $idPaciente);
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['error']);
        require __DIR__ . '/../../views/pacientes/edit.php';
    }

    public static function editContact(): void
    {
        if (($_SESSION['user']['role'] ?? '') !== 'paciente') {
            http_response_code(403);
            exit;
        }

        $idPaciente = (int) ($_SESSION['user']['idPaciente'] ?? 0);
        $paciente = $idPaciente > 0 ? (new PacienteModel())->obtenerContacto($idPaciente) : null;
        if ($paciente === null) {
            http_response_code(404);
            echo 'No se encontró tu perfil.';
            exit;
        }

        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['error']);
        require __DIR__ . '/../../views/pacientes/edit_contact.php';
    }

    public static function store(): void
    {
        if (($_SESSION['user']['role'] ?? '') === 'paciente') {
            http_response_code(403);
            exit;
        }

        $required = ['nombre', 'appPaterno', 'email', 'password', 'fechaNacimiento', 'curp'];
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
            header('Location: /?page=pacientes');
            exit;
        }

        $data = [
            'nombre' => $_POST['nombre'] ?? '',
            'appPaterno' => $_POST['appPaterno'] ?? '',
            'appMaterno' => $_POST['appMaterno'] ?? null,
            'telefono' => $_POST['telefono'] ?? null,
            'email' => $email,
            'password' => $password,
            'fechaNacimiento' => $_POST['fechaNacimiento'] ?? null,
            'curp' => strtoupper(trim((string) ($_POST['curp'] ?? ''))),
            'sintomas' => $_POST['sintomas'] ?? null,
        ];
        if (!ValidationService::curp($data['curp'], (string) $data['fechaNacimiento'])) {
            $errors['curp'] = 'La CURP no tiene un formato válido o no coincide con la fecha de nacimiento.';
        }

        try {
            if ($errors !== []) {
                throw new InvalidArgumentException(implode(' ', array_values($errors)));
            }
            $model = new PacienteModel();
            $idMedico = ($_SESSION['user']['role'] ?? '') === 'medico'
                ? (int) $_SESSION['user']['idMedico']
                : null;
            $model->crear($data, $idMedico);
            $_SESSION['flash'] = 'Paciente registrado correctamente.';
        } catch (Throwable $e) {
            error_log('Patient creation failed: ' . $e->getMessage());
            $_SESSION['error'] = $e instanceof InvalidArgumentException
                ? $e->getMessage()
                : 'No se pudo registrar el paciente. Verifica que el correo o la CURP no estén en uso.';
        }

        header('Location: /?page=pacientes');
        exit;
    }

    public static function update(): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        if (!in_array($role, ['admin', 'medico'], true)) {
            http_response_code(403);
            exit;
        }

        $idPaciente = filter_input(INPUT_POST, 'idPaciente', FILTER_VALIDATE_INT);
        if (!$idPaciente || $idPaciente <= 0) {
            $_SESSION['error'] = 'Paciente no válido.';
            header('Location: /?page=pacientes&action=directory');
            exit;
        }

        $data = [
            'nombre' => trim((string) ($_POST['nombre'] ?? '')),
            'appPaterno' => trim((string) ($_POST['appPaterno'] ?? '')),
            'appMaterno' => trim((string) ($_POST['appMaterno'] ?? '')),
            'telefono' => trim((string) ($_POST['telefono'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'fechaNacimiento' => trim((string) ($_POST['fechaNacimiento'] ?? '')),
            'curp' => strtoupper(trim((string) ($_POST['curp'] ?? ''))),
            'sintomas' => trim((string) ($_POST['sintomas'] ?? '')),
        ];
        $errors = ValidationService::required(
            ['nombre', 'appPaterno', 'email', 'fechaNacimiento'],
            $data
        );
        if (!ValidationService::email($data['email'])) {
            $errors['email'] = 'El correo electrónico no es válido.';
        }
        if (!ValidationService::curp($data['curp'], $data['fechaNacimiento'])) {
            $errors['curp'] = 'La CURP no tiene un formato válido o no coincide con la fecha de nacimiento.';
        }
        $birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $data['fechaNacimiento']);
        if (!$birthDate || $birthDate->format('Y-m-d') !== $data['fechaNacimiento'] || $birthDate > new DateTimeImmutable('today')) {
            $errors['fechaNacimiento'] = 'La fecha de nacimiento no es válida.';
        }
        if (!empty($errors)) {
            $_SESSION['error'] = implode(' ', array_values($errors));
            header('Location: /?page=pacientes&action=edit&idPaciente=' . $idPaciente);
            exit;
        }

        try {
            $idMedico = $role === 'medico' ? (int) ($_SESSION['user']['idMedico'] ?? 0) : null;
            (new PacienteModel())->actualizar((int) $idPaciente, $data, $idMedico);
            $_SESSION['flash'] = 'Datos del paciente actualizados correctamente.';
            header('Location: /?page=pacientes&action=show&idPaciente=' . $idPaciente);
        } catch (Throwable $e) {
            error_log('Patient update failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudieron guardar los cambios. Verifica que el correo y la CURP no estén en uso.';
            header('Location: /?page=pacientes&action=edit&idPaciente=' . $idPaciente);
        }
        exit;
    }

    public static function updateContact(): void
    {
        if (($_SESSION['user']['role'] ?? '') !== 'paciente') {
            http_response_code(403);
            exit;
        }

        $idPaciente = (int) ($_SESSION['user']['idPaciente'] ?? 0);
        $email = trim((string) ($_POST['email'] ?? ''));
        $telefono = trim((string) ($_POST['telefono'] ?? ''));
        $errors = [];
        if (!ValidationService::email($email)) {
            $errors[] = 'El correo electrónico no es válido.';
        }
        if (strlen($telefono) > 20) {
            $errors[] = 'El teléfono no puede exceder 20 caracteres.';
        }
        if ($idPaciente <= 0) {
            http_response_code(403);
            exit;
        }
        if ($errors !== []) {
            $_SESSION['error'] = implode(' ', $errors);
            header('Location: /?page=pacientes&action=edit-contact');
            exit;
        }

        try {
            (new PacienteModel())->actualizarContacto($idPaciente, $email, $telefono);
            $_SESSION['user']['email'] = strtolower($email);
            $_SESSION['flash'] = 'Tus datos de contacto se actualizaron correctamente.';
            header('Location: /?page=pacientes&action=show&idPaciente=' . $idPaciente);
        } catch (Throwable $e) {
            error_log('Patient contact update failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudieron guardar los cambios. Verifica que el correo no esté en uso.';
            header('Location: /?page=pacientes&action=edit-contact');
        }
        exit;
    }
}
