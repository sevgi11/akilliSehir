<?php
require_once 'inc/config.php';
$pass = password_hash('admin123', PASSWORD_DEFAULT);
$db->exec("INSERT IGNORE INTO users (name, email, password, role) VALUES ('Admin', 'admin@akillisehir.com', '$pass', 'admin')");
echo "Admin created!";
?>
