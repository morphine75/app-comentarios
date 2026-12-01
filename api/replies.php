<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/validation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

$author = normalizeText($input['author'] ?? '');
$content = normalizeText($input['content'] ?? '');

$error = validateAuthor($author);

if ($error === null) {
    $error = validateContent(
        $content,
        'La respuesta no puede estar vacía',
        'La respuesta debe tener al menos 3 caracteres',
        'La respuesta no puede superar los 500 caracteres'
    );
}

if ($error !== null) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $error]);
    exit;
}

$commentId = $input['comment_id'] ?? null;
if (!is_numeric($commentId) || (int) $commentId <= 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'El comentario que intentas responder no existe']);
    exit;
}
$commentId = (int) $commentId;

try {
    $stmt = $pdo->prepare('SELECT id FROM comments WHERE id = ?');
    $stmt->execute([$commentId]);

    if ($stmt->fetch() === false) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'El comentario que intentas responder no existe']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO replies (comment_id, author, content, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$commentId, $author, $content]);

    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']);
}
