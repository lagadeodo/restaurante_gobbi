<?php
function database_create_fresh_file(string $databasePath): void
{
  $temporaryPath = $databasePath . '.init-' . bin2hex(random_bytes(8)) . '.tmp';
  $pdo = null;

  $schema = [
    <<<'SQL'
CREATE TABLE MESA (
  id_mesa INTEGER PRIMARY KEY AUTOINCREMENT,
  numero_mesa INTEGER NOT NULL,
  capacidade INTEGER NOT NULL,
  estado_mesa VARCHAR(20) NOT NULL DEFAULT 'LIVRE',
  CONSTRAINT uq_mesa_numero UNIQUE (numero_mesa),
  CONSTRAINT ck_mesa_capacidade CHECK (capacidade > 0),
  CONSTRAINT ck_mesa_estado CHECK (estado_mesa IN ('LIVRE', 'OCUPADA', 'INDISPONIVEL'))
)
SQL,
    <<<'SQL'
CREATE TABLE CATEGORIA (
  id_categoria INTEGER PRIMARY KEY AUTOINCREMENT,
  nome_categoria VARCHAR(60) NOT NULL,
  descricao VARCHAR(255) NULL,
  CONSTRAINT uq_categoria_nome UNIQUE (nome_categoria)
)
SQL,
    <<<'SQL'
CREATE TABLE ATENDENTE (
  id_atendente INTEGER PRIMARY KEY AUTOINCREMENT,
  codigo_atendente VARCHAR(20) NOT NULL,
  nome VARCHAR(120) NOT NULL,
  ativo BOOLEAN NOT NULL DEFAULT 1,
  CONSTRAINT uq_atendente_codigo UNIQUE (codigo_atendente)
)
SQL,
    <<<'SQL'
CREATE TABLE ITEM_EMENTA (
  id_item INTEGER PRIMARY KEY AUTOINCREMENT,
  codigo_item VARCHAR(20) NOT NULL,
  id_categoria INTEGER NOT NULL,
  nome_item VARCHAR(120) NOT NULL,
  descricao VARCHAR(255) NULL,
  preco_atual DECIMAL(10,2) NOT NULL,
  taxa_iva_vigente DECIMAL(5,2) NOT NULL,
  disponivel BOOLEAN NOT NULL DEFAULT 1,
  CONSTRAINT uq_item_codigo UNIQUE (codigo_item),
  CONSTRAINT ck_item_preco CHECK (preco_atual >= 0),
  CONSTRAINT ck_item_iva CHECK (taxa_iva_vigente >= 0 AND taxa_iva_vigente <= 100),
  CONSTRAINT fk_item_categoria FOREIGN KEY (id_categoria)
    REFERENCES CATEGORIA (id_categoria)
    ON UPDATE CASCADE ON DELETE RESTRICT
)
SQL,
    <<<'SQL'
CREATE TABLE ENCOMENDA (
  id_encomenda INTEGER PRIMARY KEY AUTOINCREMENT,
  numero_encomenda VARCHAR(25) NOT NULL,
  data_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tipo_servico VARCHAR(12) NOT NULL,
  id_mesa INTEGER NULL,
  id_atendente INTEGER NOT NULL,
  estado_encomenda VARCHAR(25) NOT NULL DEFAULT 'PENDENTE',
  CONSTRAINT uq_encomenda_numero UNIQUE (numero_encomenda),
  CONSTRAINT ck_encomenda_tipo CHECK (tipo_servico IN ('MESA', 'TAKEAWAY')),
  CONSTRAINT ck_encomenda_mesa CHECK (
    (tipo_servico = 'MESA' AND id_mesa IS NOT NULL)
    OR (tipo_servico = 'TAKEAWAY' AND id_mesa IS NULL)
  ),
  CONSTRAINT ck_encomenda_estado CHECK (
    estado_encomenda IN ('PENDENTE', 'EM_PREPARACAO', 'PRONTA', 'ENTREGUE', 'FECHADA', 'CANCELADA')
  ),
  CONSTRAINT fk_encomenda_mesa FOREIGN KEY (id_mesa)
    REFERENCES MESA (id_mesa)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_encomenda_atendente FOREIGN KEY (id_atendente)
    REFERENCES ATENDENTE (id_atendente)
    ON UPDATE CASCADE ON DELETE RESTRICT
)
SQL,
    <<<'SQL'
CREATE TABLE LINHA_ENCOMENDA (
  id_linha INTEGER PRIMARY KEY AUTOINCREMENT,
  id_encomenda INTEGER NOT NULL,
  numero_linha INTEGER NOT NULL,
  id_item INTEGER NOT NULL,
  quantidade INTEGER NOT NULL,
  preco_unitario_praticado DECIMAL(10,2) NOT NULL,
  taxa_iva_aplicada DECIMAL(5,2) NOT NULL,
  estado_linha VARCHAR(12) NOT NULL DEFAULT 'ATIVA',
  CONSTRAINT uq_linha_numero UNIQUE (id_encomenda, numero_linha),
  CONSTRAINT ck_linha_numero CHECK (numero_linha > 0),
  CONSTRAINT ck_linha_quantidade CHECK (quantidade > 0),
  CONSTRAINT ck_linha_preco CHECK (preco_unitario_praticado >= 0),
  CONSTRAINT ck_linha_iva CHECK (taxa_iva_aplicada >= 0 AND taxa_iva_aplicada <= 100),
  CONSTRAINT ck_linha_estado CHECK (estado_linha IN ('ATIVA', 'CANCELADA')),
  CONSTRAINT fk_linha_encomenda FOREIGN KEY (id_encomenda)
    REFERENCES ENCOMENDA (id_encomenda)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_linha_item FOREIGN KEY (id_item)
    REFERENCES ITEM_EMENTA (id_item)
    ON UPDATE CASCADE ON DELETE RESTRICT
)
SQL,
    <<<'SQL'
CREATE TABLE DOCUMENTO_FATURACAO (
  id_documento INTEGER PRIMARY KEY AUTOINCREMENT,
  numero_documento VARCHAR(40) NOT NULL,
  id_encomenda INTEGER NOT NULL,
  data_emissao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_documento_numero UNIQUE (numero_documento),
  CONSTRAINT uq_documento_encomenda UNIQUE (id_encomenda),
  CONSTRAINT fk_documento_encomenda FOREIGN KEY (id_encomenda)
    REFERENCES ENCOMENDA (id_encomenda)
    ON UPDATE CASCADE ON DELETE RESTRICT
)
SQL,
    <<<'SQL'
CREATE TABLE PAGAMENTO (
  id_pagamento INTEGER PRIMARY KEY AUTOINCREMENT,
  id_documento INTEGER NOT NULL,
  data_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  metodo_pagamento VARCHAR(15) NOT NULL,
  valor_pago DECIMAL(10,2) NOT NULL,
  estado_pagamento VARCHAR(15) NOT NULL DEFAULT 'REGISTADO',
  CONSTRAINT uq_pagamento_documento UNIQUE (id_documento),
  CONSTRAINT ck_pagamento_metodo CHECK (metodo_pagamento IN ('DINHEIRO', 'CARTAO', 'MBWAY')),
  CONSTRAINT ck_pagamento_valor CHECK (valor_pago > 0),
  CONSTRAINT ck_pagamento_estado CHECK (estado_pagamento IN ('REGISTADO', 'ANULADO')),
  CONSTRAINT fk_pagamento_documento FOREIGN KEY (id_documento)
    REFERENCES DOCUMENTO_FATURACAO (id_documento)
    ON UPDATE CASCADE ON DELETE RESTRICT
)
SQL,
    <<<'SQL'
CREATE TABLE UTILIZADOR (
  id_utilizador INTEGER PRIMARY KEY AUTOINCREMENT,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL COLLATE NOCASE UNIQUE,
  password_hash TEXT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eh_admin INTEGER NOT NULL DEFAULT 0 CHECK (eh_admin IN (0, 1))
)
SQL,
    <<<'SQL'
CREATE TABLE TOKEN_SESSAO (
  selector CHAR(32) PRIMARY KEY,
  validator_hash CHAR(64) NOT NULL,
  id_utilizador INTEGER NOT NULL,
  expira_em DATETIME NOT NULL,
  FOREIGN KEY (id_utilizador) REFERENCES UTILIZADOR (id_utilizador) ON DELETE CASCADE
)
SQL,
    <<<'SQL'
CREATE TABLE RESERVA (
  id_reserva INTEGER PRIMARY KEY AUTOINCREMENT,
  nome_cliente VARCHAR(120) NOT NULL,
  email_cliente VARCHAR(254) NOT NULL,
  telefone_cliente VARCHAR(30) NOT NULL,
  data_reserva DATE NOT NULL,
  hora_reserva TIME NOT NULL,
  numero_pessoas INTEGER NOT NULL CHECK (numero_pessoas > 0),
  mensagem TEXT NULL,
  estado_reserva VARCHAR(20) NOT NULL DEFAULT 'PENDENTE'
    CHECK (estado_reserva IN ('PENDENTE', 'CONFIRMADA', 'CANCELADA')),
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)
SQL,
    <<<'SQL'
CREATE INDEX idx_reserva_data_hora ON RESERVA (data_reserva, hora_reserva)
SQL,
  ];

  try {
    $pdo = new PDO('sqlite:' . $temporaryPath, null, null, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->beginTransaction();

    foreach ($schema as $statement) {
      $pdo->exec($statement);
    }

    $pdo->commit();
    $pdo = null;

    if (!rename($temporaryPath, $databasePath)) {
      throw new RuntimeException('Não foi possível instalar o ficheiro da base de dados.');
    }
  } catch (Throwable $exception) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
      $pdo->rollBack();
    }
    $pdo = null;
    if (is_file($temporaryPath) && !unlink($temporaryPath)) {
      throw new RuntimeException('Não foi possível limpar o ficheiro temporário da base de dados.', 0, $exception);
    }
    throw $exception;
  }
}

function database_connection(): PDO
{
  $databasePath = __DIR__ . DIRECTORY_SEPARATOR . 'bd.db';

  if (!is_file($databasePath)) {
    $lockPath = $databasePath . '.init.lock';
    $lock = fopen($lockPath, 'c');
    if ($lock === false) {
      throw new RuntimeException('Não foi possível abrir o bloqueio de inicialização da base de dados.');
    }

    if (!flock($lock, LOCK_EX)) {
      fclose($lock);
      throw new RuntimeException('Não foi possível bloquear a inicialização da base de dados.');
    }

    try {
      if (!is_file($databasePath)) {
        database_create_fresh_file($databasePath);
      }
    } finally {
      flock($lock, LOCK_UN);
      fclose($lock);
    }
  }

  $pdo = new PDO('sqlite:' . $databasePath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  $pdo->exec('PRAGMA foreign_keys = ON');
  $pdo->exec('PRAGMA busy_timeout = 5000');
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS UTILIZADOR (
      id_utilizador INTEGER PRIMARY KEY AUTOINCREMENT,
      nome VARCHAR(100) NOT NULL,
      email VARCHAR(254) NOT NULL COLLATE NOCASE UNIQUE,
      password_hash TEXT NOT NULL,
      criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      eh_admin INTEGER NOT NULL DEFAULT 0 CHECK (eh_admin IN (0, 1))
    )
  ");
  $accountColumns = $pdo->query('PRAGMA table_info(UTILIZADOR)')->fetchAll();
  $hasAdminColumn = false;
  foreach ($accountColumns as $column) {
    if ($column['name'] === 'eh_admin') {
      $hasAdminColumn = true;
      break;
    }
  }
  if (!$hasAdminColumn) {
    try {
      $pdo->exec('ALTER TABLE UTILIZADOR ADD COLUMN eh_admin INTEGER NOT NULL DEFAULT 0 CHECK (eh_admin IN (0, 1))');
    } catch (PDOException $exception) {
      $accountColumns = $pdo->query('PRAGMA table_info(UTILIZADOR)')->fetchAll();
      $hasAdminColumn = false;
      foreach ($accountColumns as $column) {
        if ($column['name'] === 'eh_admin') {
          $hasAdminColumn = true;
          break;
        }
      }
      if (!$hasAdminColumn) {
        throw $exception;
      }
    }
  }
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS TOKEN_SESSAO (
      selector CHAR(32) PRIMARY KEY,
      validator_hash CHAR(64) NOT NULL,
      id_utilizador INTEGER NOT NULL,
      expira_em DATETIME NOT NULL,
      FOREIGN KEY (id_utilizador) REFERENCES UTILIZADOR (id_utilizador) ON DELETE CASCADE
    )
  ");
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS RESERVA (
      id_reserva INTEGER PRIMARY KEY AUTOINCREMENT,
      nome_cliente VARCHAR(120) NOT NULL,
      email_cliente VARCHAR(254) NOT NULL,
      telefone_cliente VARCHAR(30) NOT NULL,
      data_reserva DATE NOT NULL,
      hora_reserva TIME NOT NULL,
      numero_pessoas INTEGER NOT NULL CHECK (numero_pessoas > 0),
      mensagem TEXT NULL,
      estado_reserva VARCHAR(20) NOT NULL DEFAULT 'PENDENTE'
        CHECK (estado_reserva IN ('PENDENTE', 'CONFIRMADA', 'CANCELADA')),
      criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )
  ");
  $pdo->exec('CREATE INDEX IF NOT EXISTS idx_reserva_data_hora ON RESERVA (data_reserva, hora_reserva)');
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS CONFIG_SITE (
      chave VARCHAR(100) PRIMARY KEY,
      valor TEXT NOT NULL
    )
  ");

  $defaultSettings = [
    'site_address' => 'Glicínias Plaza, Aveiro, Portugal',
    'site_map_query' => 'Glicínias Plaza, Aveiro, Portugal',
    'site_phone' => '974663137',
    'site_email' => 'restaurantgobbi@email.com',
    'site_opening_hours' => 'Segunda-feira a sábado: 11:00 - 23:00',
  ];
  $settingInsert = $pdo->prepare(
    'INSERT OR IGNORE INTO CONFIG_SITE (chave, valor) VALUES (:chave, :valor)'
  );
  foreach ($defaultSettings as $key => $value) {
    $settingInsert->execute(['chave' => $key, 'valor' => $value]);
  }

  return $pdo;
}

function site_setting(PDO $pdo, string $key, string $default = ''): string
{
  $statement = $pdo->prepare('SELECT valor FROM CONFIG_SITE WHERE chave = :chave');
  $statement->execute(['chave' => $key]);
  $value = $statement->fetchColumn();
  return $value === false ? $default : (string) $value;
}
