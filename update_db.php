<?php
$pdo = new PDO('mysql:host=localhost;dbname=umkm_hegarmanah', 'root', '');
$pdo->exec('ALTER TABLE umkm ADD COLUMN link_gmaps TEXT NULL AFTER alamat;');
echo "Success";
?>
