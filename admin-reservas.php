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

$csrfToken = auth_csrf_token();
$adminMessage = '';
$adminError = '';

$quoteIdentifier = static function (string $identifier): string {
  return '"' . str_replace('"', '""', $identifier) . '"';
};

$databaseTables = $pdo->query("
  SELECT name
  FROM sqlite_master
  WHERE type = 'table'
    AND name NOT LIKE 'sqlite_%'
  ORDER BY name
")->fetchAll(PDO::FETCH_COLUMN);
$editableTables = array_values(array_filter(
  $databaseTables,
  static fn(string $table): bool => !in_array($table, ['TOKEN_SESSAO', 'CONFIG_SITE'], true)
));

$imageSlots = [
  ['hero-bg.jpg', 'Imagem principal'],
  ['about.jpg', 'Imagem Sobre'],
  ['bacalhau.jpg', 'Pataniscas de bacalhau'],
  ['sopa.jpg', 'Sopa da casa'],
  ['bife.jpg', 'Bife à Gobbi'],
  ['events-bg.jpg', 'Fundo dos eventos'],
  ['events-slider/events-slider-1.jpg', 'Aniversários'],
  ['gallery/gallery-1.jpg', 'Galeria 1'],
  ['gallery/gallery-2.jpg', 'Galeria 2'],
  ['gallery/gallery-3.jpg', 'Galeria 3'],
  ['gallery/gallery-4.jpg', 'Galeria 4'],
  ['gallery/gallery-5.jpg', 'Galeria 5'],
  ['gallery/gallery-6.jpg', 'Galeria 6'],
  ['gallery/gallery-7.jpg', 'Galeria 7'],
  ['gallery/gallery-8.jpg', 'Galeria 8'],
  ['chefs/chefs-1.jpg', 'Equipa 1'],
  ['chefs/chefs-2.jpg', 'Equipa 2'],
  ['chefs/chefs-3.jpg', 'Equipa 3'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submittedToken = $_POST['csrf_token'] ?? '';
  if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
    http_response_code(400);
    $adminError = site_t('O formulário expirou. Atualize a página e tente novamente.', 'The form expired. Refresh the page and try again.');
  } else {
    $action = $_POST['action'] ?? '';

    if ($action === 'reservation_status') {
      $reservationId = filter_var($_POST['reservation_id'] ?? '', FILTER_VALIDATE_INT);
      $status = (string) ($_POST['status'] ?? '');
      if ($reservationId === false || !in_array($status, ['PENDENTE', 'CONFIRMADA', 'CANCELADA'], true)) {
        $adminError = site_t('Dados da reserva inválidos.', 'Invalid booking data.');
      } else {
        $statement = $pdo->prepare('UPDATE RESERVA SET estado_reserva = :status WHERE id_reserva = :id');
        $statement->execute(['status' => $status, 'id' => $reservationId]);
        $adminMessage = site_t('Estado da reserva atualizado.', 'Booking status updated.');
      }
    }

    if ($action === 'site_settings') {
      $settings = [
        'site_address' => trim((string) ($_POST['site_address'] ?? '')),
        'site_map_query' => trim((string) ($_POST['site_map_query'] ?? '')),
        'site_phone' => trim((string) ($_POST['site_phone'] ?? '')),
        'site_email' => trim((string) ($_POST['site_email'] ?? '')),
        'site_opening_hours' => trim((string) ($_POST['site_opening_hours'] ?? '')),
      ];
      if ($settings['site_address'] === '' || $settings['site_map_query'] === '' || $settings['site_email'] === '') {
        $adminError = site_t('Morada, localização no mapa e e-mail são obrigatórios.', 'Address, map location and email are required.');
      } else {
        $statement = $pdo->prepare(
          'INSERT INTO CONFIG_SITE (chave, valor) VALUES (:chave, :valor)
           ON CONFLICT(chave) DO UPDATE SET valor = excluded.valor'
        );
        foreach ($settings as $key => $value) {
          $statement->execute(['chave' => $key, 'valor' => $value]);
        }
        $adminMessage = site_t('Informações de localização atualizadas.', 'Location information updated.');
      }
    }

    if ($action === 'upload_image') {
      $relativePath = (string) ($_POST['image_slot'] ?? '');
      $allowedSlots = array_column($imageSlots, 0);
      if (!in_array($relativePath, $allowedSlots, true) || empty($_FILES['imagem']['tmp_name'])) {
        $adminError = site_t('Imagem ou localização inválida.', 'Invalid image or location.');
      } else {
        $upload = $_FILES['imagem'];
        if (!is_uploaded_file($upload['tmp_name']) || $upload['error'] !== UPLOAD_ERR_OK) {
          $adminError = site_t('Não foi possível receber a imagem.', 'Could not receive the image.');
        } else {
          $imageInfo = @getimagesize($upload['tmp_name']);
          $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
          $allowedMime = $extension === 'png'
            ? ['image/png']
            : ['image/jpeg', 'image/jpg'];
          $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
          if (!$imageInfo || !in_array($mime, $allowedMime, true)) {
            $adminError = site_t('Envie uma imagem JPG ou PNG válida.', 'Upload a valid JPG or PNG image.');
          } elseif ($upload['size'] > 5 * 1024 * 1024) {
            $adminError = site_t('A imagem não pode ultrapassar 5 MB.', 'The image cannot exceed 5 MB.');
          } else {
            $target = __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR
              . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            $directory = dirname($target);
            if (!is_dir($directory)) {
              mkdir($directory, 0775, true);
            }
            if (!move_uploaded_file($upload['tmp_name'], $target)) {
              $adminError = site_t('Não foi possível guardar a imagem.', 'Could not save the image.');
            } else {
              $adminMessage = site_t('Imagem atualizada.', 'Image updated.');
            }
          }
        }
      }
    }

    if (in_array($action, ['db_insert', 'db_update', 'db_delete'], true)) {
      $selectedTable = (string) ($_POST['tabela'] ?? '');
      if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $selectedTable)
        || !in_array($selectedTable, $editableTables, true)) {
        $adminError = site_t('Tabela inválida.', 'Invalid table.');
      } else {
        $allColumns = $pdo->query('PRAGMA table_info(' . $quoteIdentifier($selectedTable) . ')')->fetchAll(PDO::FETCH_ASSOC);
        $hiddenColumns = ['password_hash', 'validator_hash', 'selector'];
        $columns = array_values(array_filter(
          $allColumns,
          static fn(array $column): bool => !in_array(strtolower($column['name']), $hiddenColumns, true)
        ));
        $primaryColumns = array_values(array_filter(
          $columns,
          static fn(array $column): bool => (int) $column['pk'] > 0
        ));

        try {
          if ($action === 'db_insert') {
            $insertColumns = [];
            $insertValues = [];
            foreach ($columns as $column) {
              $name = $column['name'];
              $postName = 'col_' . $name;
              if (str_ends_with(strtolower($name), '_id') && (int) $column['pk'] === 1) {
                continue;
              }
              if ($column['pk'] === 1 && strtoupper($column['type']) === 'INTEGER') {
                continue;
              }
              if (!array_key_exists($postName, $_POST)) {
                continue;
              }
              $value = trim((string) $_POST[$postName]);
              $insertColumns[] = $name;
              $insertValues[$name] = $value === '' ? null : $value;
            }
            if (!$insertColumns) {
              throw new InvalidArgumentException(site_t('Não existem campos para inserir.', 'There are no fields to insert.'));
            }
            $columnSql = implode(', ', array_map($quoteIdentifier, $insertColumns));
            $placeholders = implode(', ', array_map(static fn(string $name): string => ':' . $name, $insertColumns));
            $statement = $pdo->prepare('INSERT INTO ' . $quoteIdentifier($selectedTable) . ' (' . $columnSql . ') VALUES (' . $placeholders . ')');
            $parameters = [];
            foreach ($insertValues as $name => $value) {
              $parameters[':' . $name] = $value;
            }
            $statement->execute($parameters);
            $adminMessage = site_t('Registo criado.', 'Record created.');
          }

          if ($action === 'db_update') {
            if (!$primaryColumns) {
              throw new InvalidArgumentException(site_t('Esta tabela não possui chave primária editável.', 'This table has no editable primary key.'));
            }
            $setColumns = [];
            $parameters = [];
            foreach ($columns as $column) {
              $name = $column['name'];
              if ((int) $column['pk'] > 0) {
                continue;
              }
              $postName = 'col_' . $name;
              if (!array_key_exists($postName, $_POST)) {
                continue;
              }
              $value = trim((string) $_POST[$postName]);
              $setColumns[] = $quoteIdentifier($name) . ' = :' . $name;
              $parameters[':' . $name] = $value === '' ? null : $value;
            }
            if (!$setColumns) {
              throw new InvalidArgumentException(site_t('Não existem campos para atualizar.', 'There are no fields to update.'));
            }
            $where = [];
            foreach ($primaryColumns as $column) {
              $name = $column['name'];
              $oldName = 'pk_old_' . $name;
              if (!array_key_exists($oldName, $_POST)) {
                throw new InvalidArgumentException(site_t('Chave primária em falta.', 'Primary key missing.'));
              }
              $where[] = $quoteIdentifier($name) . ' = :old_' . $name;
              $parameters[':old_' . $name] = $_POST[$oldName];
            }
            $sql = 'UPDATE ' . $quoteIdentifier($selectedTable) . ' SET ' . implode(', ', $setColumns) . ' WHERE ' . implode(' AND ', $where);
            $pdo->prepare($sql)->execute($parameters);
            $adminMessage = site_t('Registo atualizado.', 'Record updated.');
          }

          if ($action === 'db_delete') {
            if (!$primaryColumns) {
              throw new InvalidArgumentException(site_t('Esta tabela não possui chave primária.', 'This table has no primary key.'));
            }
            if ($selectedTable === 'UTILIZADOR') {
              $idColumn = array_values(array_filter($primaryColumns, static fn(array $column): bool => $column['name'] === 'id_utilizador'));
              if ($idColumn && (string) ($_POST['pk_old_id_utilizador'] ?? '') === (string) $user['id']) {
                throw new InvalidArgumentException(site_t('Não pode eliminar a sua própria conta.', 'You cannot delete your own account.'));
              }
            }
            $where = [];
            $parameters = [];
            foreach ($primaryColumns as $column) {
              $name = $column['name'];
              $oldName = 'pk_old_' . $name;
              if (!array_key_exists($oldName, $_POST)) {
                throw new InvalidArgumentException(site_t('Chave primária em falta.', 'Primary key missing.'));
              }
              $where[] = $quoteIdentifier($name) . ' = :old_' . $name;
              $parameters[':old_' . $name] = $_POST[$oldName];
            }
            $pdo->prepare('DELETE FROM ' . $quoteIdentifier($selectedTable) . ' WHERE ' . implode(' AND ', $where))
              ->execute($parameters);
            $adminMessage = site_t('Registo eliminado.', 'Record deleted.');
          }
        } catch (Throwable $exception) {
          $adminError = site_t('Não foi possível alterar a base de dados: ', 'Could not modify the database: ')
            . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
        }
      }
    }
  }
}

$reservas = $pdo->query("
  SELECT id_reserva, nome_cliente, email_cliente, telefone_cliente,
         data_reserva, hora_reserva, numero_pessoas, mensagem,
         estado_reserva, criado_em
  FROM RESERVA
  ORDER BY data_reserva DESC, hora_reserva DESC, id_reserva DESC
")->fetchAll();

$selectedTable = (string) ($_GET['tabela'] ?? '');
$validTable = preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $selectedTable)
  && in_array($selectedTable, $editableTables, true);

$tableRows = [];
$tableColumns = [];
$primaryColumns = [];
$tableRowCount = 0;
$editRow = null;

if ($validTable) {
  $hiddenColumns = ['password_hash', 'validator_hash', 'selector'];
  $allTableColumns = $pdo->query('PRAGMA table_info(' . $quoteIdentifier($selectedTable) . ')')->fetchAll(PDO::FETCH_ASSOC);
  $tableColumns = array_values(array_filter(
    $allTableColumns,
    static fn(array $column): bool => !in_array(strtolower($column['name']), $hiddenColumns, true)
  ));
  $primaryColumns = array_values(array_filter(
    $tableColumns,
    static fn(array $column): bool => (int) $column['pk'] > 0
  ));
  $tableRowCount = (int) $pdo->query('SELECT COUNT(*) FROM ' . $quoteIdentifier($selectedTable))->fetchColumn();

  if ($tableColumns) {
    $columnList = implode(', ', array_map($quoteIdentifier, array_column($tableColumns, 'name')));
    $tableRows = $pdo->query(
      'SELECT ' . $columnList . ' FROM ' . $quoteIdentifier($selectedTable) . ' LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);

    $editValue = $_GET['editar'] ?? null;
    if ($editValue !== null && $primaryColumns) {
      $pkColumn = $primaryColumns[0]['name'];
      $statement = $pdo->prepare(
        'SELECT ' . $columnList . ' FROM ' . $quoteIdentifier($selectedTable)
        . ' WHERE ' . $quoteIdentifier($pkColumn) . ' = :value LIMIT 1'
      );
      $statement->execute(['value' => $editValue]);
      $editRow = $statement->fetch(PDO::FETCH_ASSOC);
    }
  }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($siteLanguage, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= site_t('Administração - Gobbi', 'Administration - Gobbi') ?></title>
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
</head>
<body>
  <header class="header">
    <div class="branding">
      <div class="container d-flex align-items-center justify-content-between">
        <a href="index.php" class="logo d-flex align-items-center"><h1 class="sitename">Gobbi</h1></a>
        <?php site_language_switcher(); ?>
        <a href="conta.php"><?= site_t('A minha conta', 'My account') ?></a>
      </div>
    </div>
  </header>

  <main class="container py-5" style="margin-top: 100px;">
    <?php if ($adminMessage): ?>
      <div class="alert alert-success"><?= htmlspecialchars($adminMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($adminError): ?>
      <div class="alert alert-danger"><?= $adminError ?></div>
    <?php endif; ?>

    <section class="mb-5">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
          <h1><?= site_t('Reservas', 'Bookings') ?></h1>
          <p class="mb-0"><?= site_t('Confirme ou cancele os pedidos dos clientes.', 'Confirm or cancel customer requests.') ?></p>
        </div>
        <span class="badge text-bg-secondary"><?= count($reservas) ?></span>
      </div>

      <?php if (!$reservas): ?>
        <div class="alert alert-info"><?= site_t('Ainda não foram recebidas reservas.', 'No bookings have been received yet.') ?></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-striped table-bordered align-middle">
            <thead>
              <tr>
                <th><?= site_t('Data e hora', 'Date and time') ?></th>
                <th><?= site_t('Cliente', 'Customer') ?></th>
                <th><?= site_t('Contacto', 'Contact') ?></th>
                <th><?= site_t('Pessoas', 'Guests') ?></th>
                <th><?= site_t('Mensagem', 'Message') ?></th>
                <th><?= site_t('Estado', 'Status') ?></th>
                <th><?= site_t('Ações', 'Actions') ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($reservas as $reserva): ?>
                <tr>
                  <td><?= htmlspecialchars($reserva['data_reserva'], ENT_QUOTES, 'UTF-8') ?><br><?= htmlspecialchars(substr($reserva['hora_reserva'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars($reserva['nome_cliente'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <a href="mailto:<?= htmlspecialchars($reserva['email_cliente'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($reserva['email_cliente'], ENT_QUOTES, 'UTF-8') ?></a><br>
                    <a href="tel:<?= htmlspecialchars($reserva['telefone_cliente'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($reserva['telefone_cliente'], ENT_QUOTES, 'UTF-8') ?></a>
                  </td>
                  <td><?= (int) $reserva['numero_pessoas'] ?></td>
                  <td><?= nl2br(htmlspecialchars($reserva['mensagem'] ?? '', ENT_QUOTES, 'UTF-8')) ?></td>
                  <td>
                    <?php
                    $statusLabels = ['PENDENTE' => site_t('Pendente', 'Pending'), 'CONFIRMADA' => site_t('Confirmada', 'Confirmed'), 'CANCELADA' => site_t('Cancelada', 'Cancelled')];
                    ?>
                    <span class="badge <?= $reserva['estado_reserva'] === 'CONFIRMADA' ? 'text-bg-success' : ($reserva['estado_reserva'] === 'CANCELADA' ? 'text-bg-danger' : 'text-bg-warning') ?>">
                      <?= htmlspecialchars($statusLabels[$reserva['estado_reserva']] ?? $reserva['estado_reserva'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </td>
                  <td>
                    <form method="post" class="d-flex flex-column gap-2">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="action" value="reservation_status">
                      <input type="hidden" name="reservation_id" value="<?= (int) $reserva['id_reserva'] ?>">
                      <button type="submit" name="status" value="CONFIRMADA" class="btn btn-success btn-sm"><?= site_t('Confirmar', 'Confirm') ?></button>
                      <button type="submit" name="status" value="CANCELADA" class="btn btn-outline-danger btn-sm"><?= site_t('Cancelar', 'Cancel') ?></button>
                      <button type="submit" name="status" value="PENDENTE" class="btn btn-outline-secondary btn-sm"><?= site_t('Pendente', 'Pending') ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <hr class="my-5">

    <section class="mb-5">
      <h2><?= site_t('Localização e contacto', 'Location and contact') ?></h2>
      <form method="post" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="site_settings">
        <div class="col-md-6">
          <label class="form-label"><?= site_t('Morada', 'Address') ?></label>
          <input type="text" name="site_address" class="form-control" value="<?= htmlspecialchars(site_setting($pdo, 'site_address'), ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label"><?= site_t('Localização do mapa', 'Map location') ?></label>
          <input type="text" name="site_map_query" class="form-control" value="<?= htmlspecialchars(site_setting($pdo, 'site_map_query'), ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label"><?= site_t('Telefone', 'Phone') ?></label>
          <input type="text" name="site_phone" class="form-control" value="<?= htmlspecialchars(site_setting($pdo, 'site_phone'), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label"><?= site_t('E-mail', 'Email') ?></label>
          <input type="email" name="site_email" class="form-control" value="<?= htmlspecialchars(site_setting($pdo, 'site_email'), ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label"><?= site_t('Horário', 'Opening hours') ?></label>
          <input type="text" name="site_opening_hours" class="form-control" value="<?= htmlspecialchars(site_setting($pdo, 'site_opening_hours'), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-primary"><?= site_t('Guardar localização', 'Save location') ?></button>
        </div>
      </form>
    </section>

    <hr class="my-5">

    <section class="mb-5">
      <h2><?= site_t('Fotos do site', 'Website photos') ?></h2>
      <p><?= site_t('Envie uma imagem JPG ou PNG com até 5 MB.', 'Upload a JPG or PNG image up to 5 MB.') ?></p>
      <div class="row g-4">
        <?php foreach ($imageSlots as [$relativePath, $label]): ?>
          <div class="col-md-4 col-lg-3">
            <div class="card h-100">
              <img src="assets/img/<?= htmlspecialchars($relativePath, ENT_QUOTES, 'UTF-8') ?>" class="card-img-top" alt="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>" style="height: 180px; object-fit: cover;">
              <div class="card-body">
                <h3 class="h6"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></h3>
                <form method="post" enctype="multipart/form-data">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="action" value="upload_image">
                  <input type="hidden" name="image_slot" value="<?= htmlspecialchars($relativePath, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="file" name="imagem" class="form-control form-control-sm mb-2" accept="image/jpeg,image/png" required>
                  <button type="submit" class="btn btn-outline-primary btn-sm"><?= site_t('Substituir', 'Replace') ?></button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <hr class="my-5">

    <section>
      <h2><?= site_t('Base de dados', 'Database') ?></h2>
      <form method="get" class="row g-2 align-items-center mb-4">
        <div class="col-sm-6 col-md-4">
          <label for="database-table" class="form-label"><?= site_t('Tabela', 'Table') ?></label>
          <select id="database-table" name="tabela" class="form-select" onchange="this.form.submit()">
            <option value=""><?= site_t('Selecionar tabela...', 'Select table...') ?></option>
            <?php foreach ($editableTables as $tableName): ?>
              <option value="<?= htmlspecialchars($tableName, ENT_QUOTES, 'UTF-8') ?>" <?= $validTable && $selectedTable === $tableName ? 'selected' : '' ?>>
                <?= htmlspecialchars($tableName, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>

      <?php if ($validTable): ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h3 class="h5 mb-0"><?= htmlspecialchars($selectedTable, ENT_QUOTES, 'UTF-8') ?></h3>
          <span class="badge text-bg-secondary"><?= $tableRowCount ?> <?= $tableRowCount === 1 ? site_t('registo', 'record') : site_t('registos', 'records') ?></span>
        </div>

        <?php if ($editRow): ?>
          <div class="card mb-4">
            <div class="card-body">
              <h3 class="h5"><?= site_t('Editar registo', 'Edit record') ?></h3>
              <form method="post" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="db_update">
                <input type="hidden" name="tabela" value="<?= htmlspecialchars($selectedTable, ENT_QUOTES, 'UTF-8') ?>">
                <?php foreach ($primaryColumns as $column): ?>
                  <input type="hidden" name="pk_old_<?= htmlspecialchars($column['name'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $editRow[$column['name']], ENT_QUOTES, 'UTF-8') ?>">
                <?php endforeach; ?>
                <?php foreach ($tableColumns as $column): ?>
                  <?php if ((int) $column['pk'] > 0): continue; endif; ?>
                  <?php $name = $column['name']; ?>
                  <div class="col-md-4">
                    <label class="form-label"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" name="col_<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" class="form-control" value="<?= htmlspecialchars((string) ($editRow[$name] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                <?php endforeach; ?>
                <div class="col-12">
                  <button type="submit" class="btn btn-primary"><?= site_t('Guardar alterações', 'Save changes') ?></button>
                  <a href="?tabela=<?= urlencode($selectedTable) ?>" class="btn btn-outline-secondary"><?= site_t('Cancelar', 'Cancel') ?></a>
                </div>
              </form>
            </div>
          </div>
        <?php endif; ?>

        <div class="card mb-4">
          <div class="card-body">
            <h3 class="h5"><?= site_t('Adicionar registo', 'Add record') ?></h3>
            <form method="post" class="row g-3">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="action" value="db_insert">
              <input type="hidden" name="tabela" value="<?= htmlspecialchars($selectedTable, ENT_QUOTES, 'UTF-8') ?>">
              <?php foreach ($tableColumns as $column): ?>
                <?php
                $name = $column['name'];
                if ((int) $column['pk'] === 1 || in_array(strtolower($name), ['password_hash', 'validator_hash', 'selector'], true)):
                  continue;
                endif;
                ?>
                <div class="col-md-4">
                  <label class="form-label"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></label>
                  <input type="text" name="col_<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" class="form-control" <?= (int) $column['notnull'] === 1 ? 'required' : '' ?>>
                </div>
              <?php endforeach; ?>
              <div class="col-12">
                <button type="submit" class="btn btn-success"><?= site_t('Adicionar', 'Add') ?></button>
              </div>
            </form>
          </div>
        </div>

        <?php if (!$tableRows): ?>
          <div class="alert alert-info"><?= site_t('Esta tabela não contém registos.', 'This table contains no records.') ?></div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped table-bordered align-middle">
              <thead>
                <tr>
                  <?php foreach ($tableColumns as $column): ?>
                    <th><?= htmlspecialchars($column['name'], ENT_QUOTES, 'UTF-8') ?></th>
                  <?php endforeach; ?>
                  <th><?= site_t('Ações', 'Actions') ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($tableRows as $row): ?>
                  <tr>
                    <?php foreach ($tableColumns as $column): ?>
                      <?php $name = $column['name']; ?>
                      <td>
                        <?php if ($row[$name] === null): ?>
                          <span class="text-muted">NULL</span>
                        <?php else: ?>
                          <?= nl2br(htmlspecialchars((string) $row[$name], ENT_QUOTES, 'UTF-8')) ?>
                        <?php endif; ?>
                      </td>
                    <?php endforeach; ?>
                    <td>
                      <?php if ($primaryColumns): ?>
                        <?php $pk = $primaryColumns[0]['name']; ?>
                        <a class="btn btn-outline-primary btn-sm mb-1" href="?tabela=<?= urlencode($selectedTable) ?>&editar=<?= urlencode((string) $row[$pk]) ?>">
                          <?= site_t('Editar', 'Edit') ?>
                        </a>
                        <form method="post" class="d-inline" onsubmit="return confirm('<?= site_t('Eliminar este registo?', 'Delete this record?') ?>');">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="action" value="db_delete">
                          <input type="hidden" name="tabela" value="<?= htmlspecialchars($selectedTable, ENT_QUOTES, 'UTF-8') ?>">
                          <?php foreach ($primaryColumns as $column): ?>
                            <?php $pkName = $column['name']; ?>
                            <input type="hidden" name="pk_old_<?= htmlspecialchars($pkName, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $row[$pkName], ENT_QUOTES, 'UTF-8') ?>">
                          <?php endforeach; ?>
                          <button type="submit" class="btn btn-outline-danger btn-sm mb-1"><?= site_t('Eliminar', 'Delete') ?></button>
                        </form>
                      <?php endif; ?>
                    </td>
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
