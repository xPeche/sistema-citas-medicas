<?php

class SessionManager
{
    public static function normalizeRole(?string $role): string
    {
        $normalized = strtolower(trim((string) $role));

        return match ($normalized) {
            'doctor' => 'medico',
            'medico', 'admin', 'paciente' => $normalized,
            default => $normalized,
        };
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            $secure = getenv('SESSION_COOKIE_SECURE') === '1'
                || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function requireAuth(): void
    {
        self::start();

        if (empty($_SESSION['user'])) {
            header('Location: /?page=login');
            exit;
        }
    }

    public static function requireRole(array $allowedRoles): void
    {
        self::requireAuth();

        $role = self::normalizeRole($_SESSION['user']['role'] ?? '');
        $_SESSION['user']['role'] = $role;

        if (!in_array($role, array_map([self::class, 'normalizeRole'], $allowedRoles), true)) {
            http_response_code(403);
            echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Acceso denegado</title>';
            echo '<h1>Acceso denegado</h1><p>Tu perfil no tiene permiso para ver este módulo.</p>';
            echo '<a href="/?page=dashboard">Volver a mi panel</a></html>';
            exit;
        }
    }

    public static function setUser(array $user): void
    {
        self::start();
        $_SESSION['user'] = $user;
        session_regenerate_id(true);
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public static function csrfToken(): string
    {
        self::start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function validateCsrf(): void
    {
        self::start();
        $token = $_POST['csrf_token'] ?? '';
        if (!isset($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(419);
            throw new RuntimeException('Token CSRF inválido.');
        }
    }
}
