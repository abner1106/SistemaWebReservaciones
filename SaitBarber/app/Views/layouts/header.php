<?php
/** @var string $titulo */
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($titulo ?? APP_NAME) ?> · <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logoB.png">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>

<body>
    <header class="topbar">
        <a class="brand" href="<?= APP_URL ?>/">
            <img src="<?= APP_URL ?>/assets/img/logoB.png" alt="SaitBarber" class="logo">
            <span><?= htmlspecialchars(APP_NAME) ?></span>
        </a>
        <nav class="nav">
            <a href="<?= APP_URL ?>/">Inicio</a>
        </nav>
    </header>
    <main class="container">