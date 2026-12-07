<?php

class AuthController
{
    public static function registerPatient(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $error = $_SESSION['error'] ?? null;
            unset($_SESSION['error']);
            require __DIR__ . '/../../views/auth/register.php';
            return;
        }

        $data = [
            'nombre' => trim((string) ($_POST['nombre'] ?? '')),
            'appPaterno' => trim((string) ($_POST['appPaterno'] ?? '')),
            'appMaterno' => trim((string) ($_POST['appMaterno'] ?? '')),
            'telefono' => trim((string) ($_POST['telefono'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'fechaNacimiento' => trim((string) ($_POST['fechaNacimiento'] ?? '')),
            'curp' => strtoupper(trim((string) ($_POST['curp'] ?? ''))),
            'password' => (string) ($_POST['password'] ?? ''),
            'passwordConfirm' => (string) ($_POST['passwordConfirm'] ?? ''),
        ];
        $birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $data['fechaNacimiento']);
        $errors = [];
        if ($data['nombre'] === '' || strlen($data['nombre']) > 80) {
            $errors[] = 'Escribe un nombre válido (máximo 80 caracteres).';
        }
        if ($data['appPaterno'] === '' || strlen($data['appPaterno']) > 60) {
            $errors[] = 'Escribe un apellido paterno válido (máximo 60 caracteres).';
        }
        if (strlen($data['appMaterno']) > 60 || strlen($data['telefono']) > 20) {
            $errors[] = 'Revisa la longitud del apellido materno o del teléfono.';
        }
        if (!ValidationService::email($data['email']) || strlen($data['email']) > 120) {
            $errors[] = 'El correo electrónico no es válido.';
        }
        if (
            !$birthDate
            || $birthDate->format('Y-m-d') !== $data['fechaNacimiento']
            || $birthDate > new DateTimeImmutable('today')
        ) {
            $errors[] = 'La fecha de nacimiento no es válida.';
        } elseif (!ValidationService::curp($data['curp'], $data['fechaNacimiento'])) {
            $errors[] = 'La CURP no tiene un formato válido o no coincide con la fecha de nacimiento.';
        }
        if (strlen($data['password']) < 10 || strlen($data['password']) > 72) {
            $errors[] = 'La contraseña debe tener entre 10 y 72 caracteres.';
        }
        if ($data['password'] !== $data['passwordConfirm']) {
            $errors[] = 'Las contraseñas no coinciden.';
        }
        if ($errors !== []) {
            $_SESSION['error'] = implode(' ', $errors);
            header('Location: /?page=registro');
            exit;
        }

        try {
            (new UsuarioModel())->registrarPaciente($data);
            $_SESSION['flash'] = 'Tu cuenta se creó correctamente. Ya puedes iniciar sesión.';
            header('Location: /?page=login');
        } catch (Throwable $e) {
            error_log('Patient self-registration failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudo crear la cuenta. Es posible que el correo ya esté registrado.';
            header('Location: /?page=registro');
        }
        exit;
    }

    public static function forgotPassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $flash = $_SESSION['flash'] ?? null;
            $error = $_SESSION['error'] ?? null;
            $resetLink = $_SESSION['reset_link'] ?? null;
            unset($_SESSION['flash'], $_SESSION['error'], $_SESSION['reset_link']);
            require __DIR__ . '/../../views/auth/forgot_password.php';
            return;
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!ValidationService::email($email)) {
            $_SESSION['error'] = 'Ingresa un correo electrónico válido.';
            header('Location: /?page=recuperar');
            exit;
        }

        try {
            if (self::localRecoveryEnabled()) {
                $token = (new UsuarioModel())->solicitarRestablecimientoPaciente($email);
                $_SESSION['flash'] = 'Si existe una cuenta de paciente con ese correo, aparecerá abajo un enlace local de recuperación.';
                if ($token !== null) {
                    $_SESSION['reset_link'] = '/?page=restablecer&token=' . rawurlencode($token);
                }
            } else {
                $_SESSION['flash'] = 'La recuperación por correo todavía no está configurada. Contacta a la clínica para recuperar tu acceso.';
            }
        } catch (Throwable $e) {
            error_log('Password reset request failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No fue posible procesar la solicitud. Intenta de nuevo más tarde.';
        }
        header('Location: /?page=recuperar');
        exit;
    }

    private static function localRecoveryEnabled(): bool
    {
        return getenv('APP_ENV') === 'local' || PHP_SAPI === 'cli-server';
    }

    public static function resetPassword(): void
    {
        $token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $token = '';
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $error = $_SESSION['error'] ?? null;
            unset($_SESSION['error']);
            if ($token !== '') {
                try {
                    if (!(new UsuarioModel())->restablecimientoValido($token)) {
                        $token = '';
                        $error = 'El enlace expiró o ya fue utilizado. Solicita uno nuevo.';
                    }
                } catch (Throwable $e) {
                    error_log('Password reset token validation failed: ' . $e->getMessage());
                    $token = '';
                    $error = 'No fue posible validar el enlace. Solicita uno nuevo.';
                }
            }
            require __DIR__ . '/../../views/auth/reset_password.php';
            return;
        }

        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['passwordConfirm'] ?? '');
        if ($token === '') {
            $_SESSION['error'] = 'El enlace de recuperación no es válido.';
            header('Location: /?page=recuperar');
            exit;
        }
        if (strlen($password) < 10 || strlen($password) > 72 || $password !== $passwordConfirm) {
            $_SESSION['error'] = $password !== $passwordConfirm
                ? 'Las contraseñas no coinciden.'
                : 'La contraseña debe tener entre 10 y 72 caracteres.';
            header('Location: /?page=restablecer&token=' . rawurlencode($token));
            exit;
        }

        try {
            if (!(new UsuarioModel())->restablecerPasswordPaciente($token, $password)) {
                $_SESSION['error'] = 'El enlace expiró o ya fue utilizado. Solicita uno nuevo.';
                header('Location: /?page=recuperar');
                exit;
            }
            $_SESSION['flash'] = 'Tu contraseña se actualizó. Ya puedes iniciar sesión.';
            header('Location: /?page=login');
        } catch (Throwable $e) {
            error_log('Password reset completion failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No fue posible actualizar la contraseña. Solicita un enlace nuevo.';
            header('Location: /?page=recuperar');
        }
        exit;
    }

    public static function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $flash = $_SESSION['flash'] ?? null;
            unset($_SESSION['flash']);
            require __DIR__ . '/../../views/auth/login.php';
            return;
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        try {
            $account = (new UsuarioModel())->autenticar((string) $email, (string) $password);
        } catch (Throwable $e) {
            error_log('Login validation failed: ' . $e->getMessage());
            $_SESSION['error'] = 'No fue posible validar el acceso en este momento. Intenta de nuevo más tarde.';
            header('Location: /?page=login');
            exit;
        }

        if ($account !== null) {
            $user = UsuarioModel::desdeCuenta($account);
            try {
                AuditLogger::record('auth.login', 'Usuario', (int) $account['idUsuario'], $user);
            } catch (Throwable $e) {
                error_log('Login audit failed: ' . $e->getMessage());
                $_SESSION['error'] = 'No fue posible iniciar sesión de forma segura. Intenta de nuevo más tarde.';
                header('Location: /?page=login');
                exit;
            }
            SessionManager::setUser($user);
            header('Location: /?page=dashboard');
            exit;
        }

        $_SESSION['error'] = 'Correo o contraseña incorrectos.';
        header('Location: /?page=login');
        exit;
    }

    public static function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }

        $auditFailed = false;
        try {
            AuditLogger::record('auth.logout', 'Usuario', (int) ($_SESSION['user']['id'] ?? 0));
        } catch (Throwable $e) {
            error_log('Logout audit failed: ' . $e->getMessage());
            $auditFailed = true;
        }
        SessionManager::logout();
        if ($auditFailed) {
            SessionManager::start();
            $_SESSION['error'] = 'La sesión se cerró, pero no fue posible guardar el evento de auditoría.';
        }
        header('Location: /?page=login');
        exit;
    }
}
