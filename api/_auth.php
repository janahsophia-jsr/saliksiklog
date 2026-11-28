<?php
// Session + role helpers. Never called directly by React/Postman.
// Include it from any endpoint that needs a logged-in user.
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// --- CORS: allow the React dev server (and Postman) to talk to this API ---
$allowed_origins = [
    'http://localhost:5173',   // Vite default
    'http://127.0.0.1:5173',
    'http://localhost',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
} elseif ($origin !== '') {
    // Unknown origin: still echo it so your own testing isn't blocked, but no credentials.
    // (Remove this elseif block for stricter production behavior.)
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Vary: Origin');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// --- Session cookie setup (works cross-origin during dev) ---
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => false,      // localhost is http
    'httponly' => true,
    'samesite' => 'Lax',    // change to 'None' + secure=true if you ever deploy over https
]);
session_start();

// --- Helpers --------------------------------------------------------------

/** Return the logged-in user row, or null. */
function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = db()->prepare('SELECT id, email, role, department, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Kill the request with 401 if nobody is logged in. */
function require_login(): array {
    $u = current_user();
    if (!$u) json_out(['error' => 'Not logged in'], 401);
    return $u;
}

/** Kill the request with 403 if the logged-in user's role isn't allowed. */
function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        json_out(['error' => 'Forbidden: role not allowed'], 403);
    }
    return $u;
}