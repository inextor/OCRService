<?php
require_once __DIR__ . '/db.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        createProject();
        break;
    case 'scan':
        scanDirectory();
        break;
    case 'list':
        listProjects();
        break;
    case 'get':
        getProject();
        break;
    default:
        error_response('Unknown action: ' . $action);
}

function createProject(): void {
    $name = $_POST['name'] ?? '';
    $imageDirectory = $_POST['image_directory'] ?? '';

    if (empty($name) || empty($imageDirectory)) {
        error_response('Name and image_directory are required');
    }

    if (!is_dir($imageDirectory)) {
        error_response('Directory does not exist: ' . $imageDirectory);
    }

    $db = getDb();
    $stmt = $db->prepare('INSERT INTO projects (name, image_directory, created_at) VALUES (?, ?, NOW())');
    $stmt->execute([$name, $imageDirectory]);

    json_response(['success' => true, 'id' => (int)$db->lastInsertId()]);
}

function scanDirectory(): void {
    $projectId = (int)($_GET['project_id'] ?? 0);

    if ($projectId <= 0) {
        error_response('project_id is required');
    }

    $db = getDb();
    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    if (!$project) {
        error_response('Project not found');
    }

    $directory = $project['image_directory'];
    if (!is_dir($directory)) {
        error_response('Directory does not exist: ' . $directory);
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
    $files = scandir($directory);
    $inserted = 0;
    $skipped = 0;

    $insertStmt = $db->prepare('INSERT IGNORE INTO images (project_id, filename, created_at) VALUES (?, ?, NOW())');

    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions)) {
            continue;
        }

        $insertStmt->execute([$projectId, $file]);
        if ($insertStmt->rowCount() > 0) {
            $inserted++;
        } else {
            $skipped++;
        }
    }

    json_response([
        'success' => true,
        'inserted' => $inserted,
        'skipped' => $skipped
    ]);
}

function listProjects(): void {
    $db = getDb();
    $stmt = $db->query('SELECT * FROM projects ORDER BY created_at DESC');
    $projects = $stmt->fetchAll();

    $result = [];
    foreach ($projects as $p) {
        $countStmt = $db->prepare('SELECT COUNT(*) as total, SUM(processed) as processed FROM images WHERE project_id = ?');
        $countStmt->execute([$p['id']]);
        $counts = $countStmt->fetch();

        $result[] = [
            'id' => (int)$p['id'],
            'name' => $p['name'],
            'image_directory' => $p['image_directory'],
            'created_at' => $p['created_at'],
            'total_images' => (int)$counts['total'],
            'processed_images' => (int)$counts['processed']
        ];
    }

    json_response(['projects' => $result]);
}

function getProject(): void {
    $projectId = (int)($_GET['project_id'] ?? 0);

    if ($projectId <= 0) {
        error_response('project_id is required');
    }

    $db = getDb();
    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    if (!$project) {
        error_response('Project not found');
    }

    json_response([
        'id' => (int)$project['id'],
        'name' => $project['name'],
        'image_directory' => $project['image_directory'],
        'created_at' => $project['created_at']
    ]);
}
