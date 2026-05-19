<?php
declare(strict_types=1);
$pageTitle = $pageTitle ?? 'NYC TaxiTrack';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= h($basePath ?? '') ?>assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
<header class="bg-dark text-white py-3 mb-4">
    <div class="container">
        <h1 class="h3 mb-0"><a href="<?= h($basePath ?? '') ?>index.php" class="text-white text-decoration-none">NYC TaxiTrack</a></h1>
        <p class="text-white-50 small mb-0">NYC Yellow Taxi trip data (TLC)</p>
    </div>
</header>
<?php require __DIR__ . '/nav.php'; ?>
<main class="container flex-grow-1 pb-5">
