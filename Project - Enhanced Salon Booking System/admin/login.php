<?php

if (($_GET['action'] ?? '') === 'logout') {
    session_start();
    $_SESSION = [];
    session_destroy();

    header('Location: ' . $_SERVER['SCRIPT_NAME']);
    exit;
}

require_once __DIR__ . '/../controllers/ServiceController.php';
