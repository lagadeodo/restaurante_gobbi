<?php
require_once __DIR__ . '/idioma.php';
require_once __DIR__ . '/auth.php';

$user = auth_current_user($pdo);
if ($user === null) {
  header('Location: conta.php');
  exit;
}

$adminCheck = $pdo->prepare('SELECT eh_admin FROM UTILIZADOR WHERE id_utilizador = :id');
$adminCheck->execute(['id' => $user['id']]);
if ((int) $adminCheck->fetchColumn() !== 1) {
  http_response_code(403);
  exit(site_t('Acesso reservado ao administrador.', 'Administrator access only.'));
}

$reservas = $pdo->query("
  SELECT id_reserva, nome_cliente, email_cliente, telefone_cliente,
         data_reserva, hora_reserva, numero_pessoas, mensagem,
         estado_reserva, criado_em
  FROM RESERVA
  ORDER BY data_reserva DESC, hora_reserva DESC, id_reserva DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($siteLanguage, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= site_t('Reservas - Gobbi', 'Bookings - Gobbi') ?></title>
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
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
        <a href="conta.php"><?= site_t('A minha conta', 'My account') ?></a>
      </div>
    </div>
  </header>

  <main class="container py-5" style="margin-top: 100px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
      <div>
        <h1><?= site_t('Reservas', 'Bookings') ?></h1>
        <p class="mb-0"><?= site_t('Dados enviados pelos clientes através do formulário do site.', 'Details submitted by customers through the website form.') ?></p>
      </div>
      <span class="badge text-bg-secondary">
        <?= count($reservas) ?>
        <?= count($reservas) === 1 ? site_t('reserva', 'booking') : site_t('reservas', 'bookings') ?>
      </span>
    </div>

    <?php if (!$reservas): ?>
      <div class="alert alert-info"><?= site_t('Ainda não foram recebidas reservas.', 'No bookings have been received yet.') ?></div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle">
          <thead>
            <tr>
              <th scope="col"><?= site_t('Data e hora', 'Date and time') ?></th>
              <th scope="col"><?= site_t('Cliente', 'Customer') ?></th>
              <th scope="col"><?= site_t('Contacto', 'Contact') ?></th>
              <th scope="col"><?= site_t('Pessoas', 'Guests') ?></th>
              <th scope="col"><?= site_t('Mensagem', 'Message') ?></th>
              <th scope="col"><?= site_t('Estado', 'Status') ?></th>
              <th scope="col"><?= site_t('Recebida em', 'Received at') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reservas as $reserva): ?>
              <tr>
                <td>
                  <?= htmlspecialchars(
                    DateTimeImmutable::createFromFormat('!Y-m-d', $reserva['data_reserva'])->format($siteLanguage === 'en' ? 'm/d/Y' : 'd/m/Y'),
                    ENT_QUOTES,
                    'UTF-8'
                  ) ?>
                  <br>
                  <?= htmlspecialchars(substr($reserva['hora_reserva'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td><?= htmlspecialchars($reserva['nome_cliente'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <a href="mailto:<?= htmlspecialchars($reserva['email_cliente'], ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($reserva['email_cliente'], ENT_QUOTES, 'UTF-8') ?>
                  </a>
                  <br>
                  <a href="tel:<?= htmlspecialchars($reserva['telefone_cliente'], ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($reserva['telefone_cliente'], ENT_QUOTES, 'UTF-8') ?>
                  </a>
                </td>
                <td><?= (int) $reserva['numero_pessoas'] ?></td>
                <td><?= nl2br(htmlspecialchars($reserva['mensagem'] ?? '', ENT_QUOTES, 'UTF-8')) ?></td>
                <td>
                  <?php
                  $status = [
                    'PENDENTE' => site_t('Pendente', 'Pending'),
                    'CONFIRMADA' => site_t('Confirmada', 'Confirmed'),
                    'CANCELADA' => site_t('Cancelada', 'Cancelled'),
                  ];
                  echo htmlspecialchars($status[$reserva['estado_reserva']] ?? $reserva['estado_reserva'], ENT_QUOTES, 'UTF-8');
                  ?>
                </td>
                <td><?= htmlspecialchars($reserva['criado_em'], ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
