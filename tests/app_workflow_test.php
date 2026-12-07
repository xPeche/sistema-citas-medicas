<?php

require __DIR__ . '/../app/Core/Database.php';
require __DIR__ . '/../app/Core/SessionManager.php';
require __DIR__ . '/../app/Core/AuditLogger.php';
require __DIR__ . '/../app/Services/ValidationService.php';
require __DIR__ . '/../app/Models/BaseModel.php';
require __DIR__ . '/../app/Models/UsuarioModel.php';
require __DIR__ . '/../app/Models/PacienteModel.php';
require __DIR__ . '/../app/Models/CitaMedicaModel.php';
require __DIR__ . '/../app/Models/ConsultaMedicaModel.php';
require __DIR__ . '/../app/Models/SearchModel.php';

SessionManager::start();

function assertWorkflow(bool $condition, string $name): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL={$name}\n");
        exit(1);
    }

    echo "PASS={$name}\n";
}

$account = (new UsuarioModel())->autenticar('admin@sistema.local', 'Demo123!');
assertWorkflow($account !== null && $account['rol'] === 'admin', 'database authentication');
assertWorkflow((new UsuarioModel())->autenticar('admin@sistema.local', 'incorrecta') === null, 'invalid credentials rejected');
assertWorkflow(ValidationService::curp('GARC900101HJCGRLA0', '1990-01-01'), 'valid CURP accepted');
assertWorkflow(!ValidationService::curp('GARC900101HJCGRLA0', '1991-01-01'), 'CURP birth date mismatch rejected');
assertWorkflow(!ValidationService::curp('NOT-A-CURP'), 'invalid CURP format rejected');

$tables = Database::getConnection()->query('SHOW TABLES LIKE "AuditLog"')->fetchColumn();
assertWorkflow(strtolower((string) $tables) === 'auditlog', 'audit table installed');
$resetTable = Database::getConnection()->query('SHOW TABLES LIKE "PasswordResetToken"')->fetchColumn();
assertWorkflow(strtolower((string) $resetTable) === 'passwordresettoken', 'password reset table installed');

if ($resetTable !== false) {
    $testEmail = 'workflow-' . bin2hex(random_bytes(6)) . '@example.com';
    $testPatientId = null;
    $testUserId = null;
    try {
        $testPatientId = (new UsuarioModel())->registrarPaciente([
            'nombre' => 'Flujo',
            'appPaterno' => 'Prueba',
            'appMaterno' => '',
            'telefono' => '',
            'email' => $testEmail,
            'fechaNacimiento' => '1990-01-01',
            'curp' => 'GARC900101HJCGRLA0',
            'password' => 'Original123!',
        ]);
        assertWorkflow($testPatientId > 0, 'patient self-registration');
        $testPatient = (new PacienteModel())->obtenerParaEditar($testPatientId);
        assertWorkflow(($testPatient['curp'] ?? null) === 'GARC900101HJCGRLA0', 'patient CURP stored in uppercase');
        $curpSearch = (new SearchModel())->buscar('GARC900101HJCGRLA0', 'admin');
        assertWorkflow(
            count(array_filter(
                $curpSearch['pacientes'],
                static fn(array $patient): bool => (int) $patient['idPaciente'] === $testPatientId
            )) === 1,
            'patient directory searchable by CURP'
        );

        $stmt = Database::getConnection()->prepare('SELECT idUsuario FROM Usuario WHERE email = :email');
        $stmt->execute(['email' => $testEmail]);
        $testUserId = (int) $stmt->fetchColumn();
        $userModel = new UsuarioModel();
        $resetToken = $userModel->solicitarRestablecimientoPaciente($testEmail);
        assertWorkflow(is_string($resetToken) && strlen($resetToken) === 64, 'patient password reset token issued');
        assertWorkflow($userModel->restablecimientoValido($resetToken), 'password reset token is valid before use');
        assertWorkflow($userModel->restablecerPasswordPaciente($resetToken, 'NuevaClave123!'), 'patient password reset succeeds');
        assertWorkflow(
            $userModel->autenticar($testEmail, 'NuevaClave123!') !== null,
            'patient can authenticate with reset password'
        );
        assertWorkflow(
            !$userModel->restablecimientoValido($resetToken)
                && !$userModel->restablecerPasswordPaciente($resetToken, 'OtraClave123!'),
            'password reset token is single use'
        );
    } finally {
        $pdo = Database::getConnection();
        if ($testUserId !== null) {
            $stmt = $pdo->prepare('DELETE FROM AuditLog WHERE entidad = "Usuario" AND idEntidad = :idUsuario');
            $stmt->execute(['idUsuario' => $testUserId]);
        }
        if ($testPatientId !== null) {
            $stmt = $pdo->prepare('DELETE FROM AuditLog WHERE entidad = "Paciente" AND idEntidad = :idPaciente');
            $stmt->execute(['idPaciente' => $testPatientId]);
            $stmt = $pdo->prepare('DELETE FROM Usuario WHERE email = :email');
            $stmt->execute(['email' => $testEmail]);
            $stmt = $pdo->prepare('DELETE FROM Paciente WHERE idPaciente = :idPaciente');
            $stmt->execute(['idPaciente' => $testPatientId]);
            $stmt = $pdo->prepare('DELETE FROM Persona WHERE email = :email');
            $stmt->execute(['email' => $testEmail]);
        }
    }
}

$patientModel = new PacienteModel();
$patientId = (int) Database::getConnection()->query('SELECT MIN(idPaciente) FROM Paciente')->fetchColumn();
if ($patientId > 0) {
    assertWorkflow($patientModel->obtenerParaEditar($patientId) !== null, 'patient edit data lookup');
    assertWorkflow($patientModel->obtenerContacto($patientId) !== null, 'patient contact lookup');
}

$doctorId = (int) Database::getConnection()->query('SELECT MIN(idMedico) FROM Medico')->fetchColumn();
if ($doctorId > 0) {
    $scopedPatients = $patientModel->buscar('%', $doctorId);
    foreach ($scopedPatients as $patient) {
        $stmt = Database::getConnection()->prepare(
            'SELECT 1 FROM PacienteMedico WHERE idPaciente = :idPaciente AND idMedico = :idMedico'
        );
        $stmt->execute(['idPaciente' => $patient['idPaciente'], 'idMedico' => $doctorId]);
        assertWorkflow($stmt->fetchColumn() !== false, 'doctor patient scope');
    }

    $doctorSearch = (new SearchModel())->buscar('%', 'medico', $doctorId);
    assertWorkflow($doctorSearch['medicos'] === [], 'doctor search does not expose doctor directory');
    foreach ($doctorSearch['pacientes'] as $patient) {
        $stmt = Database::getConnection()->prepare(
            'SELECT 1 FROM PacienteMedico WHERE idPaciente = :idPaciente AND idMedico = :idMedico'
        );
        $stmt->execute(['idPaciente' => $patient['idPaciente'], 'idMedico' => $doctorId]);
        assertWorkflow($stmt->fetchColumn() !== false, 'doctor global search patient scope');
    }
    foreach ($doctorSearch['citas'] as $appointment) {
        $stmt = Database::getConnection()->prepare(
            'SELECT 1 FROM CitaMedica WHERE numeroCita = :numeroCita AND idMedico = :idMedico'
        );
        $stmt->execute(['numeroCita' => $appointment['numeroCita'], 'idMedico' => $doctorId]);
        assertWorkflow($stmt->fetchColumn() !== false, 'doctor global search appointment scope');
    }
}

$consultationModel = new ConsultaMedicaModel();
$searchModel = new SearchModel();
if ($patientId > 0) {
    $patientSearch = $searchModel->buscar('%', 'paciente', null, $patientId);
    foreach ($patientSearch['pacientes'] as $patient) {
        assertWorkflow((int) $patient['idPaciente'] === $patientId, 'patient global search profile scope');
    }
    foreach ($patientSearch['citas'] as $appointment) {
        $stmt = Database::getConnection()->prepare(
            'SELECT 1 FROM CitaMedica WHERE numeroCita = :numeroCita AND idPaciente = :idPaciente'
        );
        $stmt->execute([
            'numeroCita' => $appointment['numeroCita'],
            'idPaciente' => $patientId,
        ]);
        assertWorkflow($stmt->fetchColumn() !== false, 'patient global search appointment scope');
    }
}
if ($patientId > 0) {
    foreach ($consultationModel->listarRecientes(100, null, $patientId) as $consultation) {
        $stmt = Database::getConnection()->prepare(
            'SELECT 1 FROM CitaMedica WHERE numeroCita = :numeroCita AND idPaciente = :idPaciente'
        );
        $stmt->execute([
            'numeroCita' => $consultation['numeroCita'],
            'idPaciente' => $patientId,
        ]);
        assertWorkflow($stmt->fetchColumn() !== false, 'patient consultation scope');
    }
}

$scopedAppointment = Database::getConnection()->query(
    'SELECT numeroCita, idPaciente, idMedico, estado
     FROM CitaMedica
     ORDER BY numeroCita
     LIMIT 1'
)->fetch();
if ($scopedAppointment) {
    $otherPatientId = (int) Database::getConnection()->query(
        'SELECT MIN(idPaciente) FROM Paciente WHERE idPaciente <> ' . (int) $scopedAppointment['idPaciente']
    )->fetchColumn();
    if ($otherPatientId > 0) {
        $rejected = false;
        try {
            (new CitaMedicaModel())->cancelar(
                (int) $scopedAppointment['numeroCita'],
                null,
                $otherPatientId
            );
        } catch (RuntimeException $e) {
            $rejected = true;
        }
        assertWorkflow($rejected, 'patient cannot cancel another patient appointment');
        $stmt = Database::getConnection()->prepare('SELECT estado FROM CitaMedica WHERE numeroCita = :numeroCita');
        $stmt->execute(['numeroCita' => $scopedAppointment['numeroCita']]);
        assertWorkflow($stmt->fetchColumn() === $scopedAppointment['estado'], 'rejected cancellation leaves appointment unchanged');
    }

    $otherDoctorId = (int) Database::getConnection()->query(
        'SELECT MIN(idMedico) FROM Medico WHERE idMedico <> ' . (int) $scopedAppointment['idMedico']
    )->fetchColumn();
    if ($otherDoctorId > 0 && in_array($scopedAppointment['estado'], ['Pendiente', 'Confirmada', 'En curso'], true)) {
        $rejected = false;
        try {
            $consultationModel->crear(
                (int) $scopedAppointment['numeroCita'],
                'Prueba de autorización',
                null,
                null,
                null,
                null,
                null,
                null,
                $otherDoctorId
            );
        } catch (RuntimeException $e) {
            $rejected = true;
        }
        assertWorkflow($rejected, 'doctor cannot create consultation for another doctor appointment');
    }
}

$activeAppointment = Database::getConnection()->query(
    'SELECT idMedico, idPaciente, fechaCita
     FROM CitaMedica
     WHERE estado <> "Cancelada"
     ORDER BY numeroCita
     LIMIT 1'
)->fetch();
if ($activeAppointment) {
    assertWorkflow(
        (new CitaMedicaModel())->existeConflicto(
            (int) $activeAppointment['idMedico'],
            (string) $activeAppointment['fechaCita'],
            (int) $activeAppointment['idPaciente']
        ),
        'stored appointment overlap query'
    );
}

$start = new DateTimeImmutable('2030-01-01 10:00:00');
assertWorkflow(
    CitaMedicaModel::intervalosSeCruzan($start, 30, $start->modify('+29 minutes'), 30),
    'overlapping appointments rejected'
);
assertWorkflow(
    !CitaMedicaModel::intervalosSeCruzan($start, 30, $start->modify('+30 minutes'), 30),
    'appointments may be back to back'
);
assertWorkflow(
    CitaMedicaModel::intervalosSeCruzan($start, 60, $start->modify('+30 minutes'), 30),
    'long availability overlap detected'
);

$_SESSION['csrf_token'] = str_repeat('a', 64);
$_POST['csrf_token'] = $_SESSION['csrf_token'];
SessionManager::validateCsrf();
assertWorkflow(true, 'valid CSRF token accepted');
$_POST['csrf_token'] = str_repeat('b', 64);
$rejected = false;
try {
    SessionManager::validateCsrf();
} catch (RuntimeException $e) {
    $rejected = true;
}
assertWorkflow($rejected, 'invalid CSRF token rejected');

echo "WORKFLOW_TESTS_OK\n";
