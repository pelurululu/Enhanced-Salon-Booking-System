<?php

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../models/Admin.php';

session_start();
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $admin = (new Admin($conn))->findByUsername($username);

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['admin_id'];
        header('Location: services.php');
        exit;
    }
die($admin ? 'Wrong password. Hash length: ' . strlen($admin['password_hash']) : 'Username not found');
    $errorMessage = "Invalid username or password.";
}
