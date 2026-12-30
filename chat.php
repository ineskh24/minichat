<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_once __DIR__ . '/config/database.php';

$user = current_user();
$initials = mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1));
$rooms = $pdo->query(
    "SELECT id, name FROM rooms ORDER BY CASE WHEN name = 'Salon général' THEN 0 ELSE 1 END, name ASC"
)->fetchAll();
$defaultRoomId = 0;
foreach ($rooms as $room) {
    if ($room['name'] === 'Salon général') {
        $defaultRoomId = (int) $room['id'];
        break;
    }
}
$requestedRoomId = filter_input(INPUT_GET, 'room', FILTER_VALIDATE_INT);
$requestedRoomId = $requestedRoomId === false || $requestedRoomId === null ? $defaultRoomId : (int) $requestedRoomId;
$currentRoom = null;
foreach ($rooms as $room) {
    if ((int) $room['id'] === $requestedRoomId) {
        $currentRoom = $room;
        break;
    }
}
if ($currentRoom === null && $rooms) {
    $currentRoom = $rooms[0];
}
if ($currentRoom === null) {
    http_response_code(500);
    exit('Aucun salon disponible. Importez schema.sql ou migration_rooms.sql.');
}
$currentRoomId = (int) $currentRoom['id'];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($currentRoom['name']) ?> — MiniChat</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/chat.js" defer></script>
</head>
<body class="chat-page" data-csrf-token="<?= e(csrf_token()) ?>" data-messages-url="api/messages.php" data-rooms-url="api/rooms.php" data-user-id="<?= (int) $user['id'] ?>" data-room-id="<?= $currentRoomId ?>">
  <div class="app-shell">
    <aside class="sidebar" aria-label="Navigation MiniChat">
      <a class="brand" href="chat.php" aria-label="MiniChat, accueil">
        <span class="brand-mark" aria-hidden="true"><span></span><span></span></span>
        <span>mini<span class="brand-accent">chat</span></span>
      </a>

      <div class="sidebar-section-heading">
        <p class="sidebar-kicker">MES SALONS PUBLICS</p>
        <button id="create-room-button" class="create-room-button" type="button" aria-label="Créer un salon" title="Créer un salon">+</button>
      </div>
      <nav id="rooms-list" class="rooms-list" aria-label="Salons publics">
        <?php foreach ($rooms as $room): ?>
          <?php $isCurrentRoom = (int) $room['id'] === $currentRoomId; ?>
          <a class="room-link<?= $isCurrentRoom ? ' active' : '' ?>" href="chat.php?room=<?= (int) $room['id'] ?>"<?= $isCurrentRoom ? ' aria-current="page"' : '' ?>>
            <span class="room-icon" aria-hidden="true">#</span>
            <span class="room-copy"><strong><?= e($room['name']) ?></strong><small>Salon public</small></span>
            <?php if ($isCurrentRoom): ?><span class="room-indicator" aria-label="Salon ouvert"></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="sidebar-note">
        <span class="note-icon" aria-hidden="true">✦</span>
        <p><strong>Explore les salons</strong><br>Choisis un salon dans la liste ou crée-en un avec le bouton +.</p>
      </div>

      <div class="sidebar-bottom">
        <div class="profile-avatar" aria-hidden="true"><?= e($initials) ?></div>
        <div class="profile-copy"><strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong><span>Membre du salon</span></div>
        <form method="post" action="deconnexion.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button class="logout-button" type="submit" aria-label="Se déconnecter" title="Se déconnecter">↗</button>
        </form>
      </div>
    </aside>

    <main class="conversation">
      <header class="conversation-header">
        <div class="conversation-title">
          <p class="eyebrow"><span class="eyebrow-dot"></span> MINICHAT <span class="eyebrow-slash">/</span> SALON PUBLIC</p>
          <h1><?= e($currentRoom['name']) ?></h1>
          <p class="conversation-subtitle">La conversation commence ici.</p>
        </div>
        <div class="open-badge"><span></span> Ouvert à tous les membres</div>
      </header>

      <section id="messages" class="messages" aria-live="polite" aria-label="Messages du salon">
        <div class="empty-state" id="empty-state">
          <div class="empty-icon" aria-hidden="true">✧</div>
          <h2>Bienvenue dans <?= e($currentRoom['name']) ?></h2>
          <p>Écris le premier message ou réponds à la conversation.</p>
        </div>
      </section>

      <footer class="composer-area">
        <form id="message-form" class="message-form">
          <label class="visually-hidden" for="message-input">Votre message</label>
          <textarea id="message-input" name="content" rows="1" maxlength="1000" placeholder="Écris ton message…" required></textarea>
          <button class="send-button" type="submit"><span>Envoyer</span><span class="send-arrow" aria-hidden="true">↑</span></button>
        </form>
        <div class="composer-footer"><span>Reste respectueux avec les autres membres.</span><span id="char-count">0 / 1000</span></div>
        <p id="chat-status" class="chat-status" role="status" aria-live="polite"></p>
      </footer>
    </main>
  </div>

  <div id="room-modal" class="modal-backdrop" hidden>
    <section class="room-modal" role="dialog" aria-modal="true" aria-labelledby="room-modal-title">
      <button id="close-room-modal" class="modal-close" type="button" aria-label="Fermer">×</button>
      <div class="modal-icon" aria-hidden="true">#</div>
      <p class="modal-eyebrow">NOUVEL ESPACE</p>
      <h2 id="room-modal-title">Créer un salon</h2>
      <p class="modal-description">Ton salon sera public et accessible aux membres de MiniChat.</p>
      <form id="room-form" class="room-form">
        <label for="room-name">Nom du salon</label>
        <input id="room-name" name="name" type="text" minlength="2" maxlength="40" placeholder="Ex. Musique, Informatique…" required>
        <p id="room-status" class="room-status" role="status" aria-live="polite"></p>
        <button class="send-button modal-submit" type="submit"><span>Créer le salon</span><span aria-hidden="true">→</span></button>
      </form>
    </section>
  </div>
</body>
</html>
