<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (current_user() === null) {
    json_response(['error' => 'Connexion requise.'], 401);
}
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rooms = $pdo->query(
        "SELECT id, name FROM rooms ORDER BY CASE WHEN name = 'Salon général' THEN 0 ELSE 1 END, name ASC"
    )->fetchAll();
    json_response(['rooms' => $rooms]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        json_response(['error' => 'Session expirée. Recharge la page.'], 403);
    }
    $name = trim((string) ($_POST['name'] ?? ''));
    $length = mb_strlen($name);
    if ($length < 2 || $length > 40) {
        json_response(['error' => 'Le nom doit contenir entre 2 et 40 caractères.'], 422);
    }

    try {
        $statement = $pdo->prepare('INSERT INTO rooms (name, created_by) VALUES (:name, :created_by)');
        $statement->execute(['name' => $name, 'created_by' => current_user()['id']]);
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            json_response(['error' => 'Un salon porte déjà ce nom. Choisis un autre nom.'], 409);
        }
        throw $exception;
    }

    json_response(['ok' => true, 'id' => (int) $pdo->lastInsertId(), 'name' => $name], 201);
}

header('Allow: GET, POST');
json_response(['error' => 'Méthode non autorisée.'], 405);
