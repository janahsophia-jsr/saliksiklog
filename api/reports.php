<?php
// /api/reports.php
// Key Feature: Output count per department per year, split by type
// GET -> Returns aggregated stats
require __DIR__ . '/_auth.php'; // Only logged-in users can see reports

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['error' => 'Method not allowed'], 405);
}

$user = require_login();

// We use SQL UNION to combine both publications and presentations into one list,
// then we GROUP BY department and year to count them.
$sql = "
    SELECT 
        department, 
        pub_year AS year, 
        type, 
        COUNT(*) AS total_count
    FROM (
        -- Get publications
        SELECT u.department, p.publication_year AS pub_year, p.type
        FROM publications p
        JOIN users u ON p.user_id = u.id
        
        UNION ALL
        
        -- Get presentations
        SELECT u.department, YEAR(pr.presentation_date) AS pub_year, pr.type
        FROM presentations pr
        JOIN users u ON pr.user_id = u.id
    ) AS combined_records
    GROUP BY department, year, type
    ORDER BY department ASC, year DESC, type ASC
";

$stmt = db()->query($sql);
$results = $stmt->fetchAll();

// Format it nicely for the React frontend
// We group it by Department -> Year -> Type -> Count
$report = [];
foreach ($results as $row) {
    $dept = $row['department'];
    $year = $row['year'];
    $type = $row['type'];
    
    if (!isset($report[$dept])) $report[$dept] = [];
    if (!isset($report[$dept][$year])) $report[$dept][$year] = [];
    
    $report[$dept][$year][$type] = (int)$row['total_count'];
}

json_out([
    'ok' => true,
    'report' => $report,
    'raw' => $results // Sent in case the frontend wants to loop through it differently
]);