<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambiar contraseña | Sistema Médico</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="login-body">
    <main class="login-panel">
        <section class="login-card">
            <div class="login-brand">
                <div class="brand-mark">+</div>
                <div><h1>Nueva contraseña</h1><p>Elige una contraseña segura</p></div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($token !== ''): ?>
                <form method="POST" action="/?page=restablecer" class="login-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionManager::csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                    <label><span>Nueva contraseña (10 a 72 caracteres)</span><input type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required></label>
                    <label><span>Confirmar contraseña</span><input type="password" name="passwordConfirm" minlength="10" maxlength="72" autocomplete="new-password" required></label>
                    <button type="submit" class="btn btn-primary btn-block">Guardar nueva contraseña</button>
                </form>
            <?php else: ?>
                <p class="login-note">El enlace no es válido, expiró o ya fue usado. <a href="/?page=recuperar">Solicita otro enlace</a>.</p>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
