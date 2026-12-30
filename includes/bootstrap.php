<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login(): void
{
    if (current_user() === null) {
        header('Location: connexion.php');
        exit;
    }
}

function require_guest(): void
{
    if (current_user() !== null) {
        header('Location: chat.php');
        exit;
    }
}
