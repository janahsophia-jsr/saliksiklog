<?php
// /api/presentations.php
// GET     -> list (Faculty see only their own; Directors see all)
// POST    -> create (Faculty and Directors)
// PUT     -> update (Uses can_edit_record)
// DELETE  -> delete (Uses can_edit_record)
require __DIR__ . '/_rules.php';

$method = $_SERVER['REQUEST_METHOD'];
$user = require_login(); // Must be logged in to do anything here
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($user['role'] === 'research_director') {
            // Director sees everything
            $stmt = db()->query('
                SELECT p.*, u.department, f.first_name, f.last_name 
                FROM presentations p 
                JOIN users u ON p.user_id = u.id 
                LEFT JOIN faculty_profiles f ON u.id = f.user_id
                ORDER BY p.id DESC
            ');
        } else {
            // Faculty sees only their own
            $stmt = db()->prepare('SELECT * FROM presentations WHERE user_id = ? ORDER BY id DESC');
            $stmt->execute([$user['id']]);
        }
        json_out($stmt->fetchAll());

    case 'POST':
        $in = json_in();
        $title = trim((string)($in['title'] ?? ''));
        $presenter_name = trim((string)($in['presenter_name'] ?? ''));
        $conference_name = trim((string)($in['conference_name'] ?? ''));
        $presentation_date = trim((string)($in['presentation_date'] ?? ''));
        $type = $in['type'] ?? '';

        if (!$title || !$presenter_name || !$conference_name || !$presentation_date || !in_array($type, ['journal', 'conference', 'book_chapter'])) {
            json_out(['error' => 'Missing or invalid fields'], 422);
        }

        // Faculty can only create for themselves. Director must specify user_id, or defaults to themselves.
        $target_user_id = $user['id'];
        if ($user['role'] === 'research_director' && isset($in['user_id'])) {
            $target_user_id = (int)$in['user_id'];
        }

        $stmt = db()->prepare('INSERT INTO presentations (user_id, title, presenter_name, conference_name, presentation_date, type, status) VALUES (?, ?, ?, ?, ?, ?, "pending")');
        $stmt->execute([$target_user_id, $title, $presenter_name, $conference_name, $presentation_date, $type]);
        
        json_out(['ok' => true, 'id' => (int)db()->lastInsertId()], 201);

    case 'PUT':
        if (!$id) json_out(['error' => 'Missing id'], 400);

        // Fetch the record first to check rules
        $stmt = db()->prepare('SELECT * FROM presentations WHERE id = ?');
        $stmt->execute([$id]);
        $record = $stmt->fetch();

        if (!$record) json_out(['error' => 'Presentation not found'], 404);

        // ENFORCE RULES
        can_edit_record($record, $user);

        // If we get here, they are allowed to edit
        $in = json_in();
        $title = trim((string)($in['title'] ?? $record['title']));
        $presenter_name = trim((string)($in['presenter_name'] ?? $record['presenter_name']));
        $conference_name = trim((string)($in['conference_name'] ?? $record['conference_name']));
        $presentation_date = trim((string)($in['presentation_date'] ?? $record['presentation_date']));
        $type = $in['type'] ?? $record['type'];

        // Only directors can change the status
        $status = $record['status'];
        if ($user['role'] === 'research_director' && isset($in['status'])) {
            if (in_array($in['status'], ['pending', 'verified'])) {
                $status = $in['status'];
            }
        }

        $update = db()->prepare('UPDATE presentations SET title=?, presenter_name=?, conference_name=?, presentation_date=?, type=?, status=? WHERE id=?');
        $update->execute([$title, $presenter_name, $conference_name, $presentation_date, $type, $status, $id]);

        json_out(['ok' => true]);

    case 'DELETE':
        if (!$id) json_out(['error' => 'Missing id'], 400);

        $stmt = db()->prepare('SELECT * FROM presentations WHERE id = ?');
        $stmt->execute([$id]);
        $record = $stmt->fetch();

        if (!$record) json_out(['error' => 'Presentation not found'], 404);

        can_edit_record($record, $user);

        db()->prepare('DELETE FROM presentations WHERE id = ?')->execute([$id]);
        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}
