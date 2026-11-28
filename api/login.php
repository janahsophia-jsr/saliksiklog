<?php
// POST /api/login.php  { "email": "...", "password": "..." }
// 200 + user  -> success (session created)
// 401         -> wrong email/password
// 422         -> missing fields
// 405         -> wrong method
require __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Method not allowed'], 405);
}

$in = json_in();
$email = trim((string)($in['email'] ?? ''));
$password = (string)($in['password'] ?? '');

if ($email === '' || $password === '') {
    json_out(['error' => 'Email and password are required'], 422);
}

$stmt = db()->prepare('SELECT id, email, password_hash, role, department FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_out(['error' => 'Invalid email or password'], 401);
}

// Success: store just the ID in the session.
session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];

json_out([
    'ok' => true,
    'user' => [
        'id' => (int)$user['id'],
        'email' => $user['email'],
        'role' => $user['role'],
        'department' => $user['department'],
    ],
]);