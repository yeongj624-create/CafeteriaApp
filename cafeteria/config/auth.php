<?php
// config/auth.php
// Incluir este archivo en CADA página que requiera login o rol específico
// Uso: require_once $_SERVER['DOCUMENT_ROOT'] . '/cafeteria/config/auth.php';
//      soloAdmin(); // si la página es solo para administrador

if (session_status() === PHP_SESSION_NONE) session_start();

function requireLogin() {
    if (!isset($_SESSION['id'])) {
        header("Location: /cafeteria/auth/login.php");
        exit;
    }
}

function soloAdmin() {
    requireLogin();
    if ($_SESSION['rol'] !== 'administrador') {
        header("Location: /cafeteria/dashboard/index.php?error=acceso");
        exit;
    }
}

function esAdmin() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'administrador';
}

function esPersonal() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'personal';
}
