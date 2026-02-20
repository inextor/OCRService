<?php
require_once __DIR__ . '/db.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_next':
        getNextImage();
        break;
    case 'save_detections':
        saveDetections();
        break;
    case 'mark_processed':
        markProcessed();
        break;
    case 'serve':
        serveImage();
        break;
    default:
        error_response('Unknown action: ' . $action);
}

function getNextImage(): void {
    $projectId = (int)($_GET['project_id'] ?? 0);

    if ($projectId <= 0) {
        error_response('project_id is required');
    }

    $db = getDb();
    
    $stmt = $db->prepare('SELECT p.image_directory, i.id, i.filename FROM images i JOIN projects p ON i.project_id = p.id WHERE i.project_id = ? AND i.processed = 0 ORDER BY i.id ASC LIMIT 1');
    $stmt->execute([$projectId]);
    $image = $stmt->fetch();

    if (!$image) {
        json_response(['image' => null]);
        return;
    }

    $imagePath = rtrim($image['image_directory'], '/') . '/' . $image['filename'];
    if (!file_exists($imagePath)) {
        error_response('Image file not found: ' . $imagePath);
    }

    $imageData = base64_encode(file_get_contents($imagePath));
    $mimeType = mime_content_type($imagePath);

    json_response([
        'image' => [
            'id' => (int)$image['id'],
            'filename' => $image['filename'],
            'data' => 'data:' . $mimeType . ';base64,' . $imageData
        ]
    ]);
}

function saveDetections(): void {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $imageId = (int)($input['image_id'] ?? 0);
    $detections = $input['detections'] ?? [];

    if ($imageId <= 0) {
        error_response('image_id is required');
    }

    $db = getDb();

    $stmt = $db->prepare('SELECT id FROM images WHERE id = ?');
    $stmt->execute([$imageId]);
    if (!$stmt->fetch()) {
        error_response('Image not found');
    }

    $insertStmt = $db->prepare('INSERT INTO detections (image_id, x, y, width, height, detected_text, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');

    $inserted = 0;
    foreach ($detections as $d) {
        $x = (float)($d['x'] ?? 0);
        $y = (float)($d['y'] ?? 0);
        $width = (float)($d['width'] ?? 0);
        $height = (float)($d['height'] ?? 0);
        $text = $d['text'] ?? null;

        $insertStmt->execute([$imageId, $x, $y, $width, $height, $text]);
        $inserted++;
    }

    json_response(['success' => true, 'inserted' => $inserted]);
}

function markProcessed(): void {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $imageId = (int)($input['image_id'] ?? 0);
    $detectionsJson = $input['detections_json'] ?? null;

    if ($imageId <= 0) {
        error_response('image_id is required');
    }

    $db = getDb();

    $stmt = $db->prepare('SELECT id FROM images WHERE id = ?');
    $stmt->execute([$imageId]);
    if (!$stmt->fetch()) {
        error_response('Image not found');
    }

    $stmt = $db->prepare('UPDATE images SET processed = 1, detections_json = ?, processed_at = NOW() WHERE id = ?');
    $stmt->execute([$detectionsJson ? json_encode($detectionsJson) : null, $imageId]);

    json_response(['success' => true]);
}

function serveImage(): void {
    $imageId = (int)($_GET['image_id'] ?? 0);

    if ($imageId <= 0) {
        error_response('image_id is required');
    }

    $db = getDb();
    
    $stmt = $db->prepare('SELECT p.image_directory, i.filename FROM images i JOIN projects p ON i.project_id = p.id WHERE i.id = ?');
    $stmt->execute([$imageId]);
    $image = $stmt->fetch();

    if (!$image) {
        error_response('Image not found', 404);
    }

    $imagePath = rtrim($image['image_directory'], '/') . '/' . $image['filename'];
    if (!file_exists($imagePath)) {
        error_response('File not found', 404);
    }

    $mimeType = mime_content_type($imagePath);
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($imagePath));
    readfile($imagePath);
    exit;
}
