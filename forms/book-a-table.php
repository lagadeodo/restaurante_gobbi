<?php
require_once dirname(__DIR__) . '/idioma.php';
require_once dirname(__DIR__) . '/auth.php';
header('Content-Type: text/plain; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  header('Allow: POST');
  echo site_t('Este formulário só aceita pedidos de reserva.', 'This form only accepts booking requests.');
  exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!is_string($csrfToken) || !hash_equals(auth_csrf_token(), $csrfToken)) {
  http_response_code(400);
  echo site_t('A sessão expirou. Atualize a página e tente novamente.', 'Your session expired. Refresh the page and try again.');
  exit;
}

$field = static function (string $name): string {
  $value = $_POST[$name] ?? '';
  return is_string($value) ? trim($value) : '';
};

$name = $field('name');
$email = strtolower($field('email'));
$phone = $field('phone');
$dateValue = $field('date');
$timeValue = $field('time');
$peopleValue = $field('people');
$message = $field('message');
$errors = [];

if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
  $errors[] = site_t('Indique o nome do cliente (máximo 120 caracteres).', 'Enter the customer name (up to 120 characters).');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
  $errors[] = site_t('Indique um endereço de e-mail válido.', 'Enter a valid email address.');
}
if (!preg_match('/\A[0-9+().\s-]{6,30}\z/', $phone)) {
  $errors[] = site_t('Indique um número de telefone válido.', 'Enter a valid phone number.');
}

$reservationDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
  !$reservationDate
  || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
  || $reservationDate->format('Y-m-d') !== $dateValue
  || $dateValue < (new DateTimeImmutable('today'))->format('Y-m-d')
) {
  $errors[] = site_t('Escolha uma data de hoje ou futura.', 'Choose today or a future date.');
}

$reservationTime = DateTimeImmutable::createFromFormat('!H:i', $timeValue);
$timeErrors = DateTimeImmutable::getLastErrors();
if (
  !$reservationTime
  || ($timeErrors !== false && ($timeErrors['warning_count'] > 0 || $timeErrors['error_count'] > 0))
  || $reservationTime->format('H:i') !== $timeValue
) {
  $errors[] = site_t('Indique uma hora válida.', 'Enter a valid time.');
}

if (!preg_match('/\A[0-9]{1,3}\z/', $peopleValue) || (int) $peopleValue < 1 || (int) $peopleValue > 100) {
  $errors[] = site_t('O número de pessoas deve estar entre 1 e 100.', 'The number of guests must be between 1 and 100.');
}
if (mb_strlen($message, 'UTF-8') > 2000) {
  $errors[] = site_t('A mensagem não pode exceder 2000 caracteres.', 'The message cannot exceed 2,000 characters.');
}

if ($errors) {
  http_response_code(422);
  echo implode("\n", $errors);
  exit;
}

$statement = $pdo->prepare("
  INSERT INTO RESERVA (
    nome_cliente,
    email_cliente,
    telefone_cliente,
    data_reserva,
    hora_reserva,
    numero_pessoas,
    mensagem
  ) VALUES (
    :nome_cliente,
    :email_cliente,
    :telefone_cliente,
    :data_reserva,
    :hora_reserva,
    :numero_pessoas,
    :mensagem
  )
");
$statement->execute([
  'nome_cliente' => $name,
  'email_cliente' => $email,
  'telefone_cliente' => $phone,
  'data_reserva' => $dateValue,
  'hora_reserva' => $timeValue,
  'numero_pessoas' => (int) $peopleValue,
  'mensagem' => $message === '' ? null : $message,
]);

echo 'OK';
