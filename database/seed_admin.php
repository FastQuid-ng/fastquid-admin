<?php
// Usage: php database/seed_admin.php "Full Name" admin@fastquid.ng "TempPassw0rd!"
require_once __DIR__ . '/../config/db.php';

[$name, $email, $password] = array_pad(array_slice($argv, 1, 3), 3, null);

if (!$name || !$email || !$password) {
    fwrite(STDERR, "Usage: php seed_admin.php <name> <email> <password>\n");
    exit(1);
}

$stmt = $pdo->prepare("INSERT INTO admins (name, email, password, role, status) VALUES (?, ?, ?, 'super_admin', 'active')");
$stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

echo "Admin created: {$email}\n";
