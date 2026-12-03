<!DOCTYPE html>
<html class="documento" lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapar($tituloPagina) ?></title>
    <!-- El timestamp invalida la caché del navegador cuando cambia la hoja de estilos. -->
    <link rel="stylesheet" href="<?= $rutaInicio ?? '' ?>assets/css/style.css?v=<?= filemtime(($rutaInicio ?? '') . 'assets/css/style.css') ?>">
</head>
<body class="pagina">
