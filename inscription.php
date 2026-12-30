<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_guest();
require_once __DIR__ . '/config/database.php';

$errors = [];
$firstName = '';
$lastName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim((string) ($_POST['first_name'] ?? ''));
    $lastName = trim((string) ($_POST['last_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Le formulaire a expiré. Rechargez la page et réessayez.';
    }
    if ($firstName === '' || mb_strlen($firstName) > 80) {
        $errors[] = 'Saisissez un prénom de 1 à 80 caractères.';
    }
    if ($lastName === '' || mb_strlen($lastName) > 80) {
        $errors[] = 'Saisissez un nom de 1 à 80 caractères.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Saisissez une adresse e-mail valide.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if ($password !== $confirmation) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $check->execute(['email' => $email]);
        if ($check->fetch()) {
            $errors[] = 'Un compte existe déjà avec cette adresse e-mail.';
        } else {
            $insert = $pdo->prepare(
                'INSERT INTO users (first_name, last_name, email, password_hash) VALUES (:first_name, :last_name, :email, :password_hash)'
            );
            $insert->execute([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $pdo->lastInsertId(),
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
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
  <title>Créer un compte — MiniChat</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
  <main class="auth-card">
    <a class="brand" href="index.php">MiniChat</a>
    <h1>Créer un compte</h1>
    <p class="muted">Inscrivez-vous pour rejoindre le salon.</p>
    <?php if ($errors): ?>
      <div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" action="inscription.php" class="form-stack">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label>Prénom<input name="first_name" maxlength="80" autocomplete="given-name" required value="<?= e($firstName) ?>"></label>
      <label>Nom<input name="last_name" maxlength="80" autocomplete="family-name" required value="<?= e($lastName) ?>"></label>
      <label>Adresse e-mail<input type="email" name="email" maxlength="190" autocomplete="email" required value="<?= e($email) ?>"></label>
      <label>Mot de passe<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
      <label>Confirmer le mot de passe<input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label>
      <button class="button primary" type="submit">Créer mon compte</button>
    </form>
    <p class="switch-link">Déjà inscrit·e ? <a href="connexion.php">Se connecter</a></p>
  </main>
</body>
</html>
