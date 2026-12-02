<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/validation.php';

$method = $_SERVER['REQUEST_METHOD'];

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

switch ($method) {
    case 'GET':
        getComments($pdo);
        break;
    case 'POST':
        createComment($pdo);
        break;
    case 'DELETE':
        deleteComment($pdo);
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
}

function getComments($pdo) {
    try {
        $comments = $pdo->query("SELECT id, author, content, created_at FROM comments ORDER BY created_at DESC, id DESC")
            ->fetchAll(PDO::FETCH_ASSOC);

        $repliesByComment = [];
        if (!empty($comments)) {
            $stmt = $pdo->query("SELECT id, comment_id, author, content, created_at FROM replies ORDER BY created_at ASC, id ASC");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $reply) {
                $repliesByComment[$reply['comment_id']][] = $reply;
            }
        }

        foreach ($comments as &$comment) {
            $comment['replies'] = $repliesByComment[$comment['id']] ?? [];
        }
        unset($comment);

        echo json_encode(['success' => true, 'comments' => $comments]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']);
    }
}

function createComment($pdo) {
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
            'El comentario no puede estar vacío',
            'El comentario debe tener al menos 3 caracteres',
            'El comentario no puede superar los 500 caracteres'
        );
    }

    if ($error !== null) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => $error]);
        return;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO comments (author, content, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$author, $content]);

        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'No se pudo completar la operación. Intentá de nuevo más tarde']);
    }
}

function deleteComment($pdo) {
    $id = $_GET['id'] ?? null;
    
    if (!$id || !is_numeric($id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID inválido']);
        return;
    }
    
    $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true]);
}
