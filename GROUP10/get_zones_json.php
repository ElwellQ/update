<?php
/**
 * Get all zones with current noise levels as JSON
 * Used for real-time updates on the dashboard
 */

header('Content-Type: application/json');
// Allow 5-second client-side cache to reduce server load
// Avoid stale data to keep UI in sync
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

require_once __DIR__ . '/db.php';

try {
    $stmt = $pdo->query("SELECT id, location, current_db FROM zones ORDER BY id DESC");
    if (!$stmt) {
        echo json_encode(['error' => 'Query failed']);
        http_response_code(500);
        exit;
    }
    
    $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $THRESHOLD = 75;
    
    // Add status to each zone
    foreach ($zones as &$zone) {
        $noise = $zone['current_db'] ?? 0;
        if ($noise >= $THRESHOLD) {
            $zone['status'] = 'Loud';
            $zone['color'] = 'red';
        } else {
            $zone['status'] = 'Quiet';
            $zone['color'] = 'green';
        }
    }
    
    echo json_encode($zones);
    
} catch (PDOException $e) {
    error_log("Get Zones Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log("Get Zones General Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>
