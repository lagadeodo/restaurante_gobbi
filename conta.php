//comentario
<?php
require_once __DIR__ . '/idioma.php';
require_once __DIR__ . '/auth.php';

$user = auth_current_user($pdo);
$errors = [];
$csrfToken = auth_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submittedToken = $_POST['csrf_token'] ?? '';
  if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
    http_response_code(400);
    $errors[] = site_t('O formulário expirou. Atualize a página e tente novamente.', 'The form expired. Refresh the page and try again.');
  } else {
    $action = $_POST['action'] ?? '';

    if ($action === 'logout') {
      auth_end_session($pdo);
      header('Location: index.php');
      exit;
    }

    if ($user !== null) {
      $errors[] = site_t('Já tem uma sessão iniciada.', 'You are already signed in.');
    } elseif ($action === 'register') {
      $name = trim((string) ($_POST['nome'] ?? ''));
      $email = strtolower(trim((string) ($_POST['email'] ?? '')));
      $password = (string) ($_POST['password'] ?? '');
      $confirmation = (string) ($_POST['password_confirmation'] ?? '');

      if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
        $errors[] = site_t('Indique um nome com até 100 caracteres.', 'Enter a name of up to 100 characters.');
      }
      if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $errors[] = site_t('Indique um endereço de e-mail válido.', 'Enter a valid email address.');
      }
      if (strlen($password) < 8) {
        $errors[] = site_t('A palavra-passe deve ter pelo menos 8 caracteres.', 'The password must be at least 8 characters long.');
      } elseif (strlen($password) > 4096) {
        $errors[] = site_t('A palavra-passe é demasiado longa.', 'The password is too long.');
      }
      if ($password !== $confirmation) {
        $errors[] = site_t('As palavras-passe não coincidem.', 'The passwords do not match.');
      }

      if (!$errors) {
        $statement = $pdo->prepare("
          INSERT INTO UTILIZADOR (nome, email, password_hash)
          VALUES (:nome, :email, :password_hash)
        ");

        try {
          $statement->execute([
            'nome' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
          ]);
        } catch (PDOException $exception) {
          if ((string) $exception->getCode() === '23000') {
            $errors[] = site_t('Já existe uma conta com esse e-mail.', 'An account with this email already exists.');
          } else {
            throw $exception;
          }
        }

        if (!$errors) {
          $user = [
            'id' => (int) $pdo->lastInsertId(),
            'nome' => $name,
            'email' => $email,
            'eh_admin' => 0,
          ];
          session_regenerate_id(true);
          $_SESSION['auth_user'] = $user;
          auth_issue_remember_token($pdo, $user['id']);
          header('Location: index.php');
          exit;
        }
      }
    } elseif ($action === 'login') {
      $email = strtolower(trim((string) ($_POST['email'] ?? '')));
      $password = (string) ($_POST['password'] ?? '');

      $statement = $pdo->prepare("
        SELECT id_utilizador, nome, email, password_hash, eh_admin
        FROM UTILIZADOR
        WHERE email = :email
      ");
      $statement->execute(['email' => $email]);
      $account = $statement->fetch();

      if (!$account || !password_verify($password, $account['password_hash'])) {
        $errors[] = site_t('E-mail ou palavra-passe incorretos.', 'Incorrect email or password.');
      } else {
        session_regenerate_id(true);
        $user = [
          'id' => (int) $account['id_utilizador'],
          'nome' => $account['nome'],
          'email' => $account['email'],
          'eh_admin' => (int) $account['eh_admin'],
        ];
        $_SESSION['auth_user'] = $user;

        if (isset($_POST['remember']) && $_POST['remember'] === '1') {
          auth_issue_remember_token($pdo, $user['id']);
        } else {
          auth_revoke_remember_token($pdo);
        }

        header('Location: index.php');
        exit;
      }
    } else {
      http_response_code(400);
      $errors[] = site_t('A ação solicitada não é válida.', 'The requested action is invalid.');
    }
  }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($siteLanguage, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= site_t('Conta - Gobbi', 'Account - Gobbi') ?></title>
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
</head>
<body>
  <header class="header">
    <div class="branding">
      <div class="container d-flex align-items-center justify-content-between">
        <a href="index.php" class="logo d-flex align-items-center">
          <h1 class="sitename">Gobbi</h1>
        </a>
        <?php site_language_switcher(); ?>
        <a href="index.php" class="btn-book-a-table"><?= site_t('Voltar ao início', 'Back to home') ?></a>
      </div>
    </div>
  </header>

  <main class="container py-5" style="margin-top: 100px; max-width: 960px;">
    <div class="section-title">
      <h2><?= site_t('Conta', 'Account') ?></h2>
      <p><?= site_t('Aceda ou crie a sua conta', 'Sign in or create an account') ?></p>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
          <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($user !== null): ?>
      <div class="card shadow-sm">
        <div class="card-body text-center p-4">
          <h3><?= site_t('Olá', 'Hello') ?>, <?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?>!</h3>
          <p><?= site_t('Tem sessão iniciada como', 'You are signed in as') ?> <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>.</p>
          <?php if (!empty($user['eh_admin'])): ?>
            <p><a href="admin-reservas.php"><?= site_t('Consultar reservas', 'View bookings') ?></a></p>
          <?php endif; ?>
          <form method="post" action="conta.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="btn btn-outline-danger"><?= site_t('Terminar sessão', 'Sign out') ?></button>
          </form>
        </div>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <div class="col-lg-6">
          <div class="card h-100 shadow-sm">
            <div class="card-body p-4">
              <h3 class="card-title mb-4"><?= site_t('Iniciar sessão', 'Sign in') ?></h3>
              <form method="post" action="conta.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="login">
                <div class="mb-3">
                  <label for="login-email" class="form-label"><?= site_t('E-mail', 'Email') ?></label>
                  <input id="login-email" class="form-control" type="email" name="email" autocomplete="username" required>
                </div>
                <div class="mb-3">
                  <label for="login-password" class="form-label"><?= site_t('Palavra-passe', 'Password') ?></label>
                  <input id="login-password" class="form-control" type="password" name="password" autocomplete="current-password" required>
                </div>
                <div class="form-check mb-3">
                  <input id="remember" class="form-check-input" type="checkbox" name="remember" value="1" checked>
                  <label class="form-check-label" for="remember"><?= site_t('Manter sessão iniciada neste dispositivo', 'Keep me signed in on this device') ?></label>
                </div>
                <button type="submit" class="btn btn-primary"><?= site_t('Entrar', 'Sign in') ?></button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card h-100 shadow-sm">
            <div class="card-body p-4">
              <h3 class="card-title mb-4"><?= site_t('Criar conta', 'Create account') ?></h3>
              <form method="post" action="conta.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="register">
                <div class="mb-3">
                  <label for="register-name" class="form-label"><?= site_t('Nome', 'Name') ?></label>
                  <input id="register-name" class="form-control" type="text" name="nome" maxlength="100" autocomplete="name" required>
                </div>
                <div class="mb-3">
                  <label for="register-email" class="form-label"><?= site_t('E-mail', 'Email') ?></label>
                  <input id="register-email" class="form-control" type="email" name="email" maxlength="254" autocomplete="email" required>
                </div>
                <div class="mb-3">
                  <label for="register-password" class="form-label"><?= site_t('Palavra-passe (mínimo 8 caracteres)', 'Password (minimum 8 characters)') ?></label>
                  <input id="register-password" class="form-control" type="password" name="password" minlength="8" autocomplete="new-password" required>
                </div>
                <div class="mb-3">
                  <label for="password-confirmation" class="form-label"><?= site_t('Repetir palavra-passe', 'Confirm password') ?></label>
                  <input id="password-confirmation" class="form-control" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn btn-primary"><?= site_t('Criar conta', 'Create account') ?></button>
              </form>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
