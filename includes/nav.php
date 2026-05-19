<?php
declare(strict_types=1);
$bp = $basePath ?? '';
$here = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
?>
<nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom mb-4">
    <div class="container">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link<?= $here === 'index.php' ? ' active' : '' ?>" href="<?= h($bp) ?>index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link<?= $here === 'add.php' ? ' active' : '' ?>" href="<?= h($bp) ?>add.php">Add Trip</a></li>
                <li class="nav-item"><a class="nav-link<?= $here === 'delete.php' ? ' active' : '' ?>" href="<?= h($bp) ?>delete.php">Delete Trip</a></li>
                <li class="nav-item"><a class="nav-link<?= $here === 'update.php' ? ' active' : '' ?>" href="<?= h($bp) ?>update.php">Update Trip</a></li>
                <li class="nav-item"><a class="nav-link<?= $here === 'dashboard.php' ? ' active' : '' ?>" href="<?= h($bp) ?>dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link<?= $here === 'docs.php' ? ' active' : '' ?>" href="<?= h($bp) ?>docs.php">Docs</a></li>
            </ul>
        </div>
    </div>
</nav>
