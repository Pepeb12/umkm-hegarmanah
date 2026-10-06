<?php
session_start();

// Hapus semua session
$_SESSION = [];
session_unset();
session_destroy();

// Redirect ke halaman login atau beranda
header("Location: index.php");
exit;
?>
