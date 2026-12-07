<?php

require __DIR__ . '/../app/Core/Database.php';
require __DIR__ . '/../app/Core/SessionManager.php';
require __DIR__ . '/../app/Core/AuditLogger.php';
require __DIR__ . '/../app/Services/ValidationService.php';
require __DIR__ . '/../app/Models/BaseModel.php';
require __DIR__ . '/../app/Models/PacienteModel.php';
require __DIR__ . '/../app/Models/MedicoModel.php';
require __DIR__ . '/../app/Models/CitaMedicaModel.php';
require __DIR__ . '/../app/Controllers/AuthController.php';
require __DIR__ . '/../app/Controllers/DashboardController.php';
require __DIR__ . '/../app/Controllers/PacienteController.php';
require __DIR__ . '/../app/Controllers/MedicoController.php';
require __DIR__ . '/../app/Controllers/CitaController.php';
require __DIR__ . '/../app/Models/ConsultaMedicaModel.php';
require __DIR__ . '/../app/Models/HistorialClinicoModel.php';
require __DIR__ . '/../app/Models/FacturaModel.php';
require __DIR__ . '/../app/Models/ReporteModel.php';
require __DIR__ . '/../app/Models/UsuarioModel.php';
require __DIR__ . '/../app/Models/PortalModel.php';
require __DIR__ . '/../app/Models/DisponibilidadMedicoModel.php';
require __DIR__ . '/../app/Models/SearchModel.php';
require __DIR__ . '/../app/Controllers/SearchController.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store, private');

SessionManager::start();

$page = $_GET['page'] ?? 'dashboard';
$roleRoutes = [
    'admin' => ['dashboard', 'consultas', 'consulta', 'historias', 'facturacion', 'reportes', 'pacientes', 'medicos', 'citas', 'buscar', 'logout'],
    'medico' => ['dashboard', 'consultas', 'consulta', 'historias', 'facturacion', 'pacientes', 'citas', 'buscar', 'logout'],
    'paciente' => ['dashboard', 'consultas', 'consulta', 'historias', 'facturacion', 'citas', 'pacientes', 'buscar', 'logout'],
];

if (!in_array($page, ['login', 'registro', 'recuperar', 'restablecer'], true) && empty($_SESSION['user'])) {
    header('Location: /?page=login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        SessionManager::validateCsrf();
    } catch (RuntimeException $e) {
        http_response_code(419);
        echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Sesión expirada</title>';
        echo '<h1>Sesión expirada</h1><p>Actualiza la página e inténtalo de nuevo.</p></html>';
        exit;
    }
}

if (!in_array($page, ['login', 'logout', 'registro', 'recuperar', 'restablecer'], true)) {
    $role = SessionManager::normalizeRole($_SESSION['user']['role'] ?? '');
    $_SESSION['user']['role'] = $role;

    if (!in_array($page, $roleRoutes[$role] ?? [], true)) {
        http_response_code(403);
        echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Acceso denegado</title>';
        echo '<h1>Acceso denegado</h1><p>Tu perfil no tiene permiso para ver este módulo.</p>';
        echo '<a href="/?page=dashboard">Volver a mi panel</a></html>';
        exit;
    }
    SessionManager::requireRole([$role]);
}

switch ($page) {
    case 'login':
        AuthController::login();
        break;
    case 'registro':
        AuthController::registerPatient();
        break;
    case 'recuperar':
        AuthController::forgotPassword();
        break;
    case 'restablecer':
        AuthController::resetPassword();
        break;
    case 'logout':
        AuthController::logout();
        break;
    case 'dashboard':
        DashboardController::index();
        break;
    case 'buscar':
        SearchController::index();
        break;
    case 'consulta':
    case 'consultas':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'create_consulta') {
                DashboardController::storeConsulta();
            }
            if ($action === 'cancelar_cita') {
                DashboardController::cancelarCita();
            }
            if ($action === 'reagendar_cita') {
                DashboardController::reagendarCita();
            }
        }

        DashboardController::consultas();
        break;
    case 'historias':
        DashboardController::historias();
        break;
    case 'facturacion':
        DashboardController::facturacion();
        break;
    case 'reportes':
        DashboardController::reportes();
        break;
    case 'pacientes':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (($_POST['action'] ?? '') === 'create_paciente') {
                PacienteController::store();
            } elseif (($_POST['action'] ?? '') === 'update_paciente') {
                PacienteController::update();
            } elseif (($_POST['action'] ?? '') === 'update_patient_contact') {
                PacienteController::updateContact();
            } else {
                http_response_code(400);
                echo 'Acción no válida.';
            }
        } elseif (($_GET['action'] ?? '') === 'show') {
            PacienteController::show();
        } elseif (($_GET['action'] ?? '') === 'edit') {
            PacienteController::edit();
        } elseif (($_GET['action'] ?? '') === 'edit-contact') {
            PacienteController::editContact();
        } elseif (($_GET['action'] ?? '') === 'directory') {
            PacienteController::directory();
        } else {
            PacienteController::index();
        }
        break;
    case 'medicos':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (($_POST['action'] ?? '') === 'create_medico') {
                MedicoController::store();
            } elseif (($_POST['action'] ?? '') === 'update_medico') {
                MedicoController::update();
            } else {
                http_response_code(400);
                echo 'Acción no válida.';
            }
        } elseif (($_GET['action'] ?? '') === 'show') {
            MedicoController::show();
        } elseif (($_GET['action'] ?? '') === 'edit') {
            MedicoController::edit();
        } elseif (($_GET['action'] ?? '') === 'directory') {
            MedicoController::directory();
        } else {
            MedicoController::index();
        }
        break;
    case 'citas':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            CitaController::store();
        } else {
            CitaController::index();
        }
        break;
    default:
        DashboardController::index();
        break;
}
