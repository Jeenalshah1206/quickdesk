<?php
require_once dirname(__DIR__) . '/config/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this script from the command line only.\n");
}
if ($argc < 3) {
    fwrite(STDERR, "Usage: php scripts/create_admin.php admin@example.com \"StrongPasswordHere\"\n");
    exit(1);
}
$email = strtolower(trim($argv[1]));
$password = $argv[2];
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
    fwrite(STDERR, "Use a valid email and a password of at least 12 characters.\n");
    exit(1);
}
$name = 'Quick Desk Admin';
$stmt = db()->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'admin')");
try {
    $stmt->execute([$name,$email,password_hash($password, PASSWORD_DEFAULT)]);
    echo "Admin created. Sign in at /login.php and change any sample credentials you used.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Could not create admin. The email may already exist or database setup may be incorrect.\n");
    exit(1);
}
