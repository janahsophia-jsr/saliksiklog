<?php
// /api/faculty_profiles.php
// GET -> view profile(s)
// PUT -> update own profile (or Director updates any)
require __DIR__ . '/_auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$user = require_login();

switch ($method) {
    case 'GET':
        if ($user['role'] === 'research_director') {
            // Director sees all profiles
            $stmt = db()->query('
                SELECT f.*, u.email, u.department, u.role 
                FROM faculty_profiles f 
                JOIN users u ON f.user_id = u.id 
                ORDER BY f.last_name ASC
            ');
        } else {
            // Faculty sees only their own
            $stmt = db()->prepare('SELECT * FROM faculty_profiles WHERE user_id = ?');
            $stmt->execute([$user['id']]);
        }
        json_out($stmt->fetchAll());

    case 'PUT':
        $id = isset($_GET['id']) ? (int)$_GET['id'] : $user['id']; // Default to self
        
        // Rule: Faculty can only edit their own profile
        if ($user['role'] !== 'research_director' && $id !== (int)$user['id']) {
            json_out(['error' => 'Forbidden: You can only edit your own profile.'], 403);
        }

        $in = json_in();
        $first_name = trim((string)($in['first_name'] ?? ''));
        $last_name = trim((string)($in['last_name'] ?? ''));
        $rank = trim((string)($in['rank_or_title'] ?? ''));
        $contact = trim((string)($in['contact_number'] ?? ''));

        if (!$first_name || !$last_name || !$rank) {
            json_out(['error' => 'First name, last name, and rank are required'], 422);
        }

        // Check if profile exists
        $stmt = db()->prepare('SELECT id FROM faculty_profiles WHERE user_id = ?');
        $stmt->execute([$id]);
        $profile = $stmt->fetch();

        if ($profile) {
            // Update
            $update = db()->prepare('UPDATE faculty_profiles SET first_name=?, last_name=?, rank_or_title=?, contact_number=? WHERE user_id=?');
            $update->execute([$first_name, $last_name, $rank, $contact, $id]);
        } else {
            // Create if it doesn't exist yet
            $insert = db()->prepare('INSERT INTO faculty_profiles (user_id, first_name, last_name, rank_or_title, contact_number) VALUES (?, ?, ?, ?, ?)');
            $insert->execute([$id, $first_name, $last_name, $rank, $contact]);
        }

        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}