<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function verificar_login() {

    if (!isset($_SESSION['id'])) {

        header("Location: /cafeteria/auth/login.php");
        exit;

    }

}

function solo_admin() {

    verificar_login();

    if ($_SESSION['rol'] !== 'administrador') {

        header("Location: /cafeteria/modules/mesas/index.php?error=acceso");
        exit;

    }

}

function es_admin() {

    return isset($_SESSION['rol']) &&
           $_SESSION['rol'] === 'administrador';

}

verificar_login();