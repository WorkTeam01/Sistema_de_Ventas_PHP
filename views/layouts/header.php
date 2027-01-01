<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/lib/fontawesome/all.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/lib/adminlte/adminlte.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/core/components.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/core/a11y-contrast.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/core/dark-mode.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/core/theme-toggle.css?v=<?= APP_VERSION ?>">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/plugins/sweetalert2/sweetalert2.min.css">
    <script src="<?= BASE_URL ?>/js/plugins/sweetalert2/sweetalert2.min.js"></script>
    <script src="<?= BASE_URL ?>/js/core/sweetalert-utils.js?v=<?= APP_VERSION ?>"></script>
    <?php if (in_array('datatable', $assets ?? [])) : ?>
        <!-- DataTables -->
        <link rel="stylesheet"
            href="<?= BASE_URL ?>/css/plugins/datatables/dataTables.bootstrap4.min.css">
        <link rel="stylesheet"
            href="<?= BASE_URL ?>/css/plugins/datatables/responsive.bootstrap4.min.css">
        <link rel="stylesheet"
            href="<?= BASE_URL ?>/css/plugins/datatables/buttons.bootstrap4.min.css">
    <?php endif; ?>
    <?php if (in_array('select2', $assets ?? [])) : ?>
        <!-- Select2 -->
        <link rel="stylesheet" href="<?= BASE_URL ?>/css/plugins/select2/select2.min.css">
        <link rel="stylesheet"
            href="<?= BASE_URL ?>/css/plugins/select2/select2-bootstrap4.min.css">
    <?php endif; ?>
    <?php if (in_array('chart', $assets ?? [])) : ?>
        <!-- Chart.js -->
        <link rel="stylesheet" href="<?= BASE_URL ?>/css/plugins/chart/Chart.min.css">
    <?php endif; ?>
    <!-- jQuery -->
    <script src="<?= BASE_URL ?>/js/lib/jquery/jquery.min.js"></script>
    <!-- Icono del sitio -->
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/img/operta-mark.svg">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/img/operta-favicon.png">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>/img/apple-touch-icon.png">

    <!-- Page specific styles -->
    <?php if (isset($pageStyles)): ?>
        <?php foreach ($pageStyles as $style): ?>
            <link rel="stylesheet" href="<?= BASE_URL; ?><?= $style ?>?v=<?= APP_VERSION ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <script>
        const BASE_URL = <?= json_encode(BASE_URL, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const APP_NAME = <?= json_encode(APP_NAME, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
</head>

<body class="hold-transition sidebar-mini">
    <script>
        // Aplica el tema antes de pintar para evitar el parpadeo. Migra la preferencia del antiguo panel de configuración.
        (function() {
            try {
                var theme = localStorage.getItem('app-theme');
                if (theme === null) {
                    var legacy = JSON.parse(localStorage.getItem('controlSidebarSettings') || 'null');
                    theme = legacy && /\bdark-mode\b/.test(legacy.body_class || '') ? 'dark' : 'light';
                    localStorage.setItem('app-theme', theme);
                    localStorage.removeItem('controlSidebarSettings');
                }
                if (theme === 'dark') document.body.classList.add('dark-mode');
            } catch (e) {}
        })();
    </script>
    <div class="wrapper">

        <!-- Navbar -->
        <nav class="main-header navbar navbar-expand navbar-white navbar-light" aria-label="Barra superior">
            <!-- Left navbar links -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Abrir o cerrar menú lateral"><i class="fas fa-bars"></i></a>
                </li>
                <!-- Logo visible solo en móvil -->
                <li class="nav-item d-sm-none">
                    <a href="<?= $homeUrl ?>" class="nav-link d-flex align-items-center">
                        <img src="<?= BASE_URL ?>/img/operta-mark.png" alt="" class="brand-mark"
                            style="width: 25px; height: 25px; margin-right: 8px;">
                        <span class="brand-text inter-brand-text"><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                </li>
            </ul>
            <!-- Right navbar links -->
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a class="nav-link" data-widget="fullscreen" href="#" role="button" aria-label="Alternar pantalla completa">
                        <i class="fas fa-expand-arrows-alt"></i>
                    </a>
                </li>
                <li class="nav-item">
                    <button type="button" id="themeToggle" class="nav-link btn btn-link theme-toggle-nav" aria-label="Cambiar a modo oscuro" aria-pressed="false">
                        <i class="fas fa-moon" aria-hidden="true"></i>
                    </button>
                </li>

                <!-- Separador visible solo en desktop -->
                <li class="nav-item d-none d-md-block">
                    <div class="border-left mt-2" style="height: 24px;"></div>
                </li>

                <li class="nav-item dropdown user-menu">
                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Menú de usuario: <?= htmlspecialchars($nombres_sesion ?? '') ?>">
                        <span class="d-none d-md-inline"><?= htmlspecialchars($nombres_sesion ?? '') ?></span>
                        <i class="fas fa-caret-down"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                        <li class="user-header">
                            <img src="<?= BASE_URL ?>/img/user2-160x160.jpg" class="img-circle elevation-2" alt="User Image">
                            <p>
                                <?= htmlspecialchars($nombres_sesion ?? '') ?>
                                <small><?= htmlspecialchars($rol_sesion ?? '') ?></small>
                            </p>
                        </li>
                        <li class="user-footer">
                            <a href="<?= BASE_URL ?>/profile" class="btn btn-default btn-flat">Ver perfil</a>
                            <form action="<?= BASE_URL ?>/auth/logout" method="post" class="float-right">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($layoutCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn btn-default btn-flat">Cerrar sesión</button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </nav>
        <!-- /.navbar -->

        <?php require __DIR__ . '/partials/_sidebar.php'; ?>
        <main>