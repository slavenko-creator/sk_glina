<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['username'])) {
    header("Location: /hss-web/src/admin/login.php");
    exit;
}

$_SESSION['user_role'] ??= 'admin';
