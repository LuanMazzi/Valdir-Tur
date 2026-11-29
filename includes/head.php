<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Cabeçalho das páginas: título, fontes, Bootstrap, nosso CSS e ícones -->
    <title><?= $titulo ?? 'ValdirTur' ?></title>

    <!-- Fonte Montserrat (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/ValdirTur/vendor/bootstrap/css/bootstrap.min.css">
    <!-- O ?v= muda quando o arquivo muda, assim o navegador não usa o CSS velho -->
    <link rel="stylesheet" href="/ValdirTur/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="/ValdirTur/assets/css/style-cadastro.css?v=<?= filemtime(__DIR__ . '/../assets/css/style-cadastro.css') ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/ValdirTur/assets/logos/logo-menor.png">
    <link rel="icon" type="image/svg+xml" href="/ValdirTur/assets/logos/logo-vt.svg">
</head>
