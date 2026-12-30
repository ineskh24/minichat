<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_guest();
require_once __DIR__ . '/config/database.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Le formulaire a expiré. Rechargez la page et réessayez.';
    } else {
        $statement = $pdo->prepare('SELECT id, first_name, last_name, email, password_hash FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Adresse e-mail ou mot de passe incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'email' => $user['email'],
            ];
            header('Location: chat.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion — MiniChat</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
  <main class="auth-card">
    <a class="brand" href="index.php">MiniChat</a>
    <h1>Se connecter</h1>
    <p class="muted">Retrouvez votre salon de discussion.</p>
    <?php if ($error !== ''): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="connexion.php" class="form-stack">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label>Adresse e-mail<input type="email" name="email" autocomplete="email" required value="<?= e($email) ?>"></label>
      <label>Mot de passe<input type="password" name="password" autocomplete="current-password" required></label>
      <button class="button primary" type="submit">Connexion</button>
    </form>
    <p class="switch-link">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
  </main>
</body>
</html>
