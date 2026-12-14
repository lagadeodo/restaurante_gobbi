<?php
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit;
}

if ($argc !== 2) {
  fwrite(STDERR, "Uso: php promover-admin.php email-da-conta\n");
  exit(2);
}

$email = strtolower(trim($argv[1]));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  fwrite(STDERR, "Indique um endereço de e-mail válido.\n");
  exit(2);
}

require_once __DIR__ . '/database.php';
$pdo = database_connection();
$statement = $pdo->prepare('UPDATE UTILIZADOR SET eh_admin = 1 WHERE email = :email');
$statement->execute(['email' => $email]);

if ($statement->rowCount() !== 1) {
  fwrite(STDERR, "Não foi encontrada nenhuma conta com esse e-mail.\n");
  exit(1);
}

fwrite(STDOUT, "A conta $email agora pode consultar as reservas.\n");
