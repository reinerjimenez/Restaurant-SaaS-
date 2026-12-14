<?php
/**
 * index.php — Página de login principal
 * MESORA | Sistema SaaS para restaurantes
 */
require_once __DIR__ . '/config/db.php';

// Si ya está logueado, redirigir a su panel
if (isset($_SESSION['usuario_id'])) {
    $destinos = [
        'superadmin' => BASE_URL . '/roles/superadmin/dashboard.php',
        'admin'      => BASE_URL . '/roles/admin/dashboard.php',
        'encargado'  => BASE_URL . '/roles/admin/dashboard.php',
        'atencion'   => BASE_URL . '/roles/atencion/dashboard.php',
        'cocina'     => BASE_URL . '/roles/cocina/dashboard.php',
    ];
    $destino = $destinos[$_SESSION['rol']] ?? BASE_URL . '/index.php';
    header("Location: $destino");
    exit;
}

$error = $_SESSION['login_error'] ?? (($_GET['sesion'] ?? '') === 'vencida' ? SESION_MENSAJE_VENCIDA : '');
unset($_SESSION['login_error']);
$csrfToken = getCsrfToken();
$identificador = $_POST['email'] ?? '';
$identificador = is_string($identificador) ? $identificador : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="MESORA — Sistema SaaS de gestión para restaurantes. Ingresa a tu cuenta.">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="MESORA">
    <meta property="og:title" content="MESORA | Gestión inteligente para restaurantes">
    <meta property="og:description" content="Gestiona pedidos, cocina, caja y tu restaurante desde MESORA.">
    <meta property="og:url" content="<?= htmlspecialchars(PUBLIC_URL . '/', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars(PUBLIC_URL . BASE_URL . '/assets/mesora-share.jpg?v=2', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image:secure_url" content="<?= htmlspecialchars(PUBLIC_URL . BASE_URL . '/assets/mesora-share.jpg?v=2', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="MESORA, gestión inteligente para restaurantes">
    <meta name="twitter:card" content="summary_large_image">
    <title>Iniciar sesión | MESORA</title>
    <link rel="icon" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/assets/rdv-favicon.png" type="image/png">
    <link rel="icon" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/assets/rdv-favicon-transparent-16.png" type="image/png" sizes="16x16">
    <link rel="icon" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/assets/rdv-favicon-transparent-32.png" type="image/png" sizes="32x32">
    <link rel="icon" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>/assets/rdv-favicon-transparent-48.png" type="image/png" sizes="48x48">
    <meta name="theme-color" content="#011135">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/login.css?v=<?= filemtime(__DIR__ . '/assets/css/login.css') ?>">
    <script defer src="<?= BASE_URL ?>/assets/js/login.js?v=<?= filemtime(__DIR__ . '/assets/js/login.js') ?>"></script>
</head>
<body class="acceso">
<main class="acceso-layout">
    <section class="acceso-marca" aria-label="MESORA">
        <img src="<?= BASE_URL ?>/assets/mesora.webp" alt="MESORA" class="acceso-logo" width="1536" height="1024">
        <div class="acceso-edicion">
            <p class="acceso-etiqueta">Nueva edición</p>
            <p class="acceso-titular">De la mesa a la caja</p>
            <p class="acceso-novedades">Gestiona las mesas de tu restaurante, toma pedidos, coordina con cocina y cobra desde el mismo sistema. Tu equipo de atención, cocina y caja trabaja en un solo lugar.</p>
        </div>
    </section>

    <section class="acceso-panel" aria-labelledby="acceso-titulo">
        <div class="acceso-bloque">
            <div class="acceso-caja">
                <h1 id="acceso-titulo">Inicia sesión</h1>
                <p class="acceso-intro">Accede al panel de tu restaurante.</p>

                <?php if ($error): ?>
                <p class="acceso-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/auth/login.php" method="POST" id="form-login" class="acceso-formulario">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="acceso-campo">
                        <label for="email">
                            <svg class="acceso-icono" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <circle cx="12" cy="7" r="4"/>
                                <path d="M5 21v-2a7 7 0 0 1 14 0v2z"/>
                            </svg>
                            Usuario o correo
                        </label>
                        <div class="acceso-entrada">
                            <span class="acceso-arroba" aria-hidden="true">@</span>
                            <input type="text" id="email" name="email" value="<?= htmlspecialchars($identificador, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                   placeholder="Tu usuario o correo" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="100" required>
                        </div>
                    </div>

                    <div class="acceso-campo">
                        <label for="password">
                            <svg class="acceso-icono" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" fill="none" stroke="currentColor" stroke-width="2"/>
                                <rect x="5" y="10" width="14" height="11" rx="2" fill="currentColor"/>
                            </svg>
                            Contraseña
                        </label>
                        <div class="acceso-entrada acceso-clave">
                            <svg class="acceso-icono acceso-icono-entrada" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" fill="none" stroke="currentColor" stroke-width="2"/>
                                <rect x="5" y="10" width="14" height="11" rx="2" fill="currentColor"/>
                            </svg>
                            <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
                            <button type="button" id="toggle-pass" aria-controls="password" aria-label="Mostrar contraseña" hidden>
                                <span class="acceso-clave-texto">Mostrar</span>
                                <svg class="acceso-clave-ojo" viewBox="0 0 24 24" width="20" height="20" fill="none"
                                     stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="2.75"/>
                                    <path class="acceso-clave-ocultar" d="m3 3 18 18"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="acceso-enviar" id="btn-login">
                        <svg class="acceso-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M3 12h11m-4-4 4 4-4 4"/>
                        </svg>
                        <span id="login-etiqueta">Ingresar al sistema</span>
                    </button>
                    <span class="acceso-solo-lector" id="login-estado" role="status"></span>
                </form>
            </div>

            <footer class="acceso-pie">
                <p>
                    Desarrollado por <a href="https://www.linkedin.com/in/reiner-jairo-jim%C3%A9nez-huaman-9234a9388/" target="_blank" rel="noopener noreferrer"><strong>Reiner Jimenez</strong></a>
                    <a class="acceso-pie-red" href="https://www.facebook.com/share/1FQ3bnNWEf/?mibextid=wwXIfr"
                       target="_blank" rel="noopener noreferrer" aria-label="R.DEV en Facebook"><span>R.DEV</span></a>
                </p>
                <p>© <?= date('Y') ?> MESORA · Todos los derechos reservados</p>
            </footer>
        </div>
    </section>
</main>
</body>
</html>
