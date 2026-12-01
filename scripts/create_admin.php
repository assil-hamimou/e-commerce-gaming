<?php
// Bootstrap or rotate the first administrator using private .env values; this is CLI-only.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config.php';

$email = trim(envValue('A2SIL_ADMIN_EMAIL'));
$username = trim(envValue('A2SIL_ADMIN_USERNAME'));
$password = envValue('A2SIL_ADMIN_PASSWORD');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $username === '' || strlen($password) < 14) {
    fwrite(STDERR, "Set A2SIL_ADMIN_EMAIL, A2SIL_ADMIN_USERNAME, and a 14+ character A2SIL_ADMIN_PASSWORD in .env first.\n");
    exit(1);
}

$db = getDB();
$conflict = $db->prepare("SELECT id, role FROM users WHERE email = ? OR username = ? ORDER BY role = 'admin' DESC LIMIT 1");
$conflict->execute([$email, $username]);
$existing = $conflict->fetch();
if ($existing && $existing['role'] !== 'admin') {
    fwrite(STDERR, "That email or username already belongs to a client account. Choose another admin username/email.\n");
    exit(1);
}

$currentAdmin = $db->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetchColumn();
$hash = password_hash($password, PASSWORD_DEFAULT);
if ($currentAdmin) {
    $stmt = $db->prepare("UPDATE users SET username=?, email=?, password=?, role='admin' WHERE id=?");
    $stmt->execute([$username, $email, $hash, $currentAdmin]);
} else {
    $stmt = $db->prepare("INSERT INTO users (username,email,password,role) VALUES (?,?,?,'admin')");
    $stmt->execute([$username, $email, $hash]);
}

echo "Administrator credentials saved for {$email}.\n";
