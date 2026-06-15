<?php
require_once 'config.php';

header('Content-Type: application/json');

try {
    $stmt = $db->query("SELECT id, title, description, event_date as date, type FROM events");
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Map colors based on event type
    foreach($events as &$event) {
        switch($event['type']) {
            case 'concert':
                $event['backgroundColor'] = 'rgba(168, 85, 247, 0.8)';
                $event['borderColor'] = '#a855f7';
                break;
            case 'festival':
                $event['backgroundColor'] = 'rgba(236, 72, 153, 0.8)';
                $event['borderColor'] = '#ec4899';
                break;
            case 'road_work':
                $event['backgroundColor'] = 'rgba(245, 158, 11, 0.8)';
                $event['borderColor'] = '#f59e0b';
                break;
            default:
                $event['backgroundColor'] = 'rgba(148, 163, 184, 0.8)';
                $event['borderColor'] = '#94a3b8';
                break;
        }
    }
    
    echo json_encode($events);
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
