<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function checkAdminLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit;
    }
    if (($_SESSION['role'] ?? '') === 'pelaku') {
        header("Location: ../pelaku/dashboard.php");
        exit;
    }
    if (($_SESSION['role'] ?? '') !== 'admin') {
        header("Location: ../login.php");
        exit;
    }
}

function checkPelakuLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit;
    }
    if (($_SESSION['role'] ?? '') === 'admin') {
        header("Location: ../admin/dashboard.php");
        exit;
    }
    if (($_SESSION['role'] ?? '') !== 'pelaku') {
        header("Location: ../login.php");
        exit;
    }
}
