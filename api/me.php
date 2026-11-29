<?php
// GET /api/me.php
// 200 + { user }  -> session is valid
// 401             -> not logged in
require __DIR__ . '/_auth.php';

$u = require_login();

json_out([
    'ok' => true,
    'user' => [
        'id' => (int)$u['id'],
        'email' => $u['email'],
        'role' => $u['role'],
        'department' => $u['department'],
    ],
]);
