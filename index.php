<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Location: ' . (current_user() ? 'chat.php' : 'connexion.php'));
exit;
