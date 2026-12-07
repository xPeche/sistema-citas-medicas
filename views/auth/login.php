<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso | Sistema Médico</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="login-body">
    <main class="login-panel">
        <section class="login-card">
            <div class="login-brand">
                <div class="brand-mark">+</div>
                <div>
                    <h1>Centro Médico</h1>
                    <p>Gestión integral de citas</p>
                </div>
            </div>

            <?php if (!empty($flash)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <form method="POST" action="/?page=login" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <label>
                    <span>Correo electrónico</span>
                    <input type="email" name="email" required autocomplete="username">
                </label>

                <label>
                    <span>Contraseña</span>
                    <input type="password" name="password" required autocomplete="current-password">
                </label>

                <button type="submit" class="btn btn-primary btn-block">Iniciar sesión</button>
            </form>

            <p class="login-note">¿Aún no tienes cuenta? <a href="/?page=registro">Regístrate como paciente</a></p>
            <p class="login-note"><a href="/?page=recuperar">Olvidé mi contraseña</a></p>
        </section>
    </main>
</body>
</html>
