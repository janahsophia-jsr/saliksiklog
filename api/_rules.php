<?php
// Shared business rules for SaliksikLog.
// Include this wherever you need to check permissions.
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

/**
 * Checks if the current user is allowed to edit/delete a specific record.
 * Rules:
 * 1. Research directors can edit anything.
 * 2. Faculty can ONLY edit their OWN records.
 * 3. NOBODY can edit a record if its status is 'verified'.
 * 
 * @param array $record The database row (must have 'user_id' and 'status')
 * @param array $currentUser The logged-in user array
 */
function can_edit_record(array $record, array $currentUser): void {
    // Rule: Cannot edit if already verified
    if ($record['status'] === 'verified') {
        json_out(['error' => 'This record is already verified and cannot be edited.'], 409); // 409 Conflict
    }

    // Rule: Faculty can only edit their own. Directors bypass this.
    if ($currentUser['role'] === 'faculty' && (int)$record['user_id'] !== (int)$currentUser['id']) {
        json_out(['error' => 'Forbidden: You can only edit your own records.'], 403);
    }
}