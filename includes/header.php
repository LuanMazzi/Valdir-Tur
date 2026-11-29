<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ValdirTur</title>
    <link rel="stylesheet" href="/ValdirTur/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="/ValdirTur/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="/ValdirTur/assets/css/style-cadastro.css?v=<?= filemtime(__DIR__ . '/../assets/css/style-cadastro.css') ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/ValdirTur/assets/logos/logo-menor.png">
    <link rel="icon" type="image/svg+xml" href="/ValdirTur/assets/logos/logo-vt.svg">
</head>
<body>

<!-- Menu do topo do site (parte pública) -->
<header class="p-3 bg-white border-bottom shadow-sm">
    <div class="container">
        <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start">

            <a href="/ValdirTur/index.php" class="d-flex align-items-center mb-2 mb-lg-0 text-dark text-decoration-none">
                <img src="/ValdirTur/assets/logos/logo-vt.svg" width="auto" height="64px" alt="Valdir Tur">
            </a>

            <ul class="nav col-12 col-lg-auto me-lg-auto mb-2 justify-content-center mb-md-0">
                <li><a href="/ValdirTur/index.php" class="nav-link px-2 text-secondary">Início</a></li>
                <li><a href="/ValdirTur/frota/frota.php" class="nav-link px-2 text-dark">Frota</a></li>
                <li><a href="/ValdirTur/pacotes/pacotes.php" class="nav-link px-2 text-dark">Pacotes</a></li>
                <li><a href="/ValdirTur/contato.php" class="nav-link px-2 text-dark">Contato</a></li>
            </ul>

        </div>
    </div>
</header>
