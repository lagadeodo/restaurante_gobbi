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

$databaseTables = $pdo->query("
  SELECT name
  FROM sqlite_master
  WHERE type = 'table'
    AND name NOT LIKE 'sqlite_%'
  ORDER BY name
")->fetchAll(PDO::FETCH_COLUMN);

$selectedTable = $_GET['tabela'] ?? '';
$validTable = is_string($selectedTable)
  && preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $selectedTable)
  && in_array($selectedTable, $databaseTables, true);

$tableRows = [];
$tableColumns = [];
$tableRowCount = 0;

if ($validTable) {
  $hiddenColumns = ['password_hash', 'validator_hash', 'selector'];
  $allTableColumns = $pdo->query('PRAGMA table_info("' . str_replace('"', '""', $selectedTable) . '")')
    ->fetchAll(PDO::FETCH_ASSOC);
  $tableColumns = array_values(array_filter(
    $allTableColumns,
    static fn(array $column): bool => !in_array(strtolower($column['name']), $hiddenColumns, true)
  ));

  $countStatement = $pdo->query(
    'SELECT COUNT(*) FROM "' . str_replace('"', '""', $selectedTable) . '"'
  );
  $tableRowCount = (int) $countStatement->fetchColumn();

  if ($tableColumns) {
    $columnList = implode(', ', array_map(
      static fn(array $column): string => '"' . str_replace('"', '""', $column['name']) . '"',
      $tableColumns
    ));
    $tableRows = $pdo->query(
      'SELECT ' . $columnList . ' FROM "' . str_replace('"', '""', $selectedTable) . '" LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
  }
}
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

    <hr class="my-5">

    <section aria-labelledby="database-title">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
          <h2 id="database-title"><?= site_t('Base de dados', 'Database') ?></h2>
          <p class="mb-0"><?= site_t('Consulta apenas de leitura das tabelas disponíveis.', 'Read-only view of the available tables.') ?></p>
        </div>
      </div>

      <form method="get" class="row g-2 align-items-center mb-4">
        <div class="col-sm-6 col-md-4">
          <label for="database-table" class="form-label"><?= site_t('Tabela', 'Table') ?></label>
          <select id="database-table" name="tabela" class="form-select" onchange="this.form.submit()">
            <option value=""><?= site_t('Selecionar tabela...', 'Select table...') ?></option>
            <?php foreach ($databaseTables as $tableName): ?>
              <option value="<?= htmlspecialchars($tableName, ENT_QUOTES, 'UTF-8') ?>" <?= $validTable && $selectedTable === $tableName ? 'selected' : '' ?>>
                <?= htmlspecialchars($tableName, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>

      <?php if ($validTable): ?>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h3 class="h5 mb-0"><?= htmlspecialchars($selectedTable, ENT_QUOTES, 'UTF-8') ?></h3>
          <span class="badge text-bg-secondary">
            <?= $tableRowCount ?>
            <?= $tableRowCount === 1 ? site_t('registo', 'record') : site_t('registos', 'records') ?>
          </span>
        </div>

        <?php if (!$tableRows): ?>
          <div class="alert alert-info"><?= site_t('Esta tabela não contém registos.', 'This table contains no records.') ?></div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped table-bordered align-middle">
              <thead>
                <tr>
                  <?php foreach ($tableColumns as $column): ?>
                    <th scope="col"><?= htmlspecialchars($column['name'], ENT_QUOTES, 'UTF-8') ?></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($tableRows as $row): ?>
                  <tr>
                    <?php foreach ($tableColumns as $column): ?>
                      <?php $columnName = $column['name']; ?>
                      <td>
                        <?php if ($row[$columnName] === null): ?>
                          <span class="text-muted">NULL</span>
                        <?php else: ?>
                          <?= nl2br(htmlspecialchars((string) $row[$columnName], ENT_QUOTES, 'UTF-8')) ?>
                        <?php endif; ?>
                      </td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php if ($tableRowCount > 200): ?>
            <p class="text-muted"><?= site_t('São apresentados os primeiros 200 registos.', 'The first 200 records are shown.') ?></p>
          <?php endif; ?>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
