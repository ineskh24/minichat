<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (current_user() === null) {
    json_response(['error' => 'Connexion requise.'], 401);
}
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $roomId = filter_input(INPUT_GET, 'room_id', FILTER_VALIDATE_INT);
    $after = filter_input(INPUT_GET, 'after', FILTER_VALIDATE_INT);
    if (!$roomId || $roomId < 1) {
        json_response(['error' => 'Salon invalide.'], 422);
    }
    $after = $after === false || $after === null ? 0 : max(0, $after);

    $roomCheck = $pdo->prepare('SELECT id FROM rooms WHERE id = :id');
    $roomCheck->execute(['id' => $roomId]);
    if (!$roomCheck->fetch()) {
        json_response(['error' => 'Ce salon n’existe plus.'], 404);
    }

    $statement = $pdo->prepare(
        'SELECT m.id, m.user_id, m.content, DATE_FORMAT(m.created_at, "%H:%i") AS time, u.first_name, u.last_name '
        . 'FROM messages m INNER JOIN users u ON u.id = m.user_id '
        . 'WHERE m.room_id = :room_id AND m.id > :after ORDER BY m.id ASC LIMIT 100'
    );
    $statement->execute(['room_id' => $roomId, 'after' => $after]);
    json_response(['messages' => $statement->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        json_response(['error' => 'Session expirée. Recharge la page.'], 403);
    }
    $roomId = filter_var($_POST['room_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$roomId || $roomId < 1) {
        json_response(['error' => 'Salon invalide.'], 422);
    }
    $content = trim((string) ($_POST['content'] ?? ''));
    if ($content === '' || mb_strlen($content) > 1000) {
        json_response(['error' => 'Le message doit contenir de 1 à 1000 caractères.'], 422);
    }

    $roomCheck = $pdo->prepare('SELECT id FROM rooms WHERE id = :id');
    $roomCheck->execute(['id' => $roomId]);
    if (!$roomCheck->fetch()) {
        json_response(['error' => 'Ce salon n’existe plus.'], 404);
    }

    $statement = $pdo->prepare('INSERT INTO messages (room_id, user_id, content) VALUES (:room_id, :user_id, :content)');
    $statement->execute([
        'room_id' => $roomId,
        'user_id' => current_user()['id'],
        'content' => $content,
    ]);
    json_response(['ok' => true, 'id' => (int) $pdo->lastInsertId()], 201);
}

header('Allow: GET, POST');
json_response(['error' => 'Méthode non autorisée.'], 405);
