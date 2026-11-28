<?php
// /api/users.php
// GET  -> List all users (Director only)
// POST -> Create new user (Director only)
require __DIR__ . '/_auth.php';

// Rule: Only the research director can access this file
$user = require_role('research_director');
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = db()->query('SELECT id, email, role, department, created_at FROM users ORDER BY role ASC, email ASC');
        json_out($stmt->fetchAll());

    case 'POST':
        $in = json_in();
        $email = trim((string)($in['email'] ?? ''));
        $password = (string)($in['password'] ?? '');
        $role = $in['role'] ?? 'faculty';
        $department = trim((string)($in['department'] ?? ''));

        if (!$email || !$password || !$department || !in_array($role, ['faculty', 'research_director'])) {
            json_out(['error' => 'Missing or invalid fields'], 422);
        }

        // Check if email already exists
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            json_out(['error' => 'Email already exists'], 409);
        }

        // Hash the password securely
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $insert = db()->prepare('INSERT INTO users (email, password_hash, role, department) VALUES (?, ?, ?, ?)');
        $insert->execute([$email, $hash, $role, $department]);

        json_out(['ok' => true, 'id' => (int)db()->lastInsertId()], 201);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}