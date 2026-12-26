-- FINCONTROL: banco de dados (MySQL 8.0.16+ ou MariaDB 10.4+)
-- Arquivo no projeto: fincontrol/database/banco.sql
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS fincontrol CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fincontrol;

CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Celulares autorizados a usar a API. Guarda só o hash SHA-256 do token.
CREATE TABLE dispositivos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  registro_automatico BOOLEAN NOT NULL DEFAULT FALSE,
  ativo BOOLEAN NOT NULL DEFAULT TRUE,
  ultimo_uso DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE contas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL UNIQUE,
  instituicao VARCHAR(80) NULL,
  tipo ENUM('corrente','poupanca','carteira','investimento') NOT NULL,
  saldo_inicial DECIMAL(12,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE cartoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  instituicao VARCHAR(80) NOT NULL,
  bandeira VARCHAR(30) NOT NULL,
  ultimos_digitos CHAR(4) NOT NULL,
  limite DECIMAL(12,2) NULL,
  dia_fechamento TINYINT UNSIGNED NULL,
  dia_vencimento TINYINT UNSIGNED NULL,
  UNIQUE (instituicao, ultimos_digitos),
  CHECK (ultimos_digitos REGEXP '^[0-9]{4}$'),
  CHECK (dia_fechamento BETWEEN 1 AND 31),
  CHECK (dia_vencimento BETWEEN 1 AND 31)
) ENGINE=InnoDB;

CREATE TABLE categorias (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(60) NOT NULL,
  tipo ENUM('despesa','receita') NOT NULL,
  UNIQUE (nome, tipo)
) ENGINE=InnoDB;

CREATE TABLE regras_classificacao (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  palavra_chave VARCHAR(80) NOT NULL UNIQUE,
  categoria_id INT UNSIGNED NOT NULL,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mensagens_sms (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dispositivo_id INT UNSIGNED NOT NULL,
  hash_mensagem CHAR(64) NOT NULL,
  remetente VARCHAR(100) NOT NULL,
  texto VARCHAR(1000) NULL,          -- apagado depois da revisão
  recebida_em DATETIME NOT NULL,
  status ENUM('revisao','processada','ignorada') NOT NULL DEFAULT 'revisao',
  valor_detectado DECIMAL(12,2) NULL,
  estabelecimento_detectado VARCHAR(150) NULL,
  data_detectada DATE NULL,
  tipo_detectado ENUM('despesa','receita','transferencia') NULL,
  digitos_detectados CHAR(4) NULL,
  categoria_sugerida_id INT UNSIGNED NULL,
  possivel_duplicidade BOOLEAN NOT NULL DEFAULT FALSE,
  UNIQUE (dispositivo_id, hash_mensagem),
  INDEX idx_sms_status (status, recebida_em),
  FOREIGN KEY (dispositivo_id) REFERENCES dispositivos(id),
  FOREIGN KEY (categoria_sugerida_id) REFERENCES categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE movimentacoes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  data_movimentacao DATE NOT NULL,
  descricao VARCHAR(200) NOT NULL,
  estabelecimento VARCHAR(150) NULL,
  categoria_id INT UNSIGNED NULL,
  tipo ENUM('despesa','receita','transferencia') NOT NULL,
  forma_pagamento ENUM('dinheiro','debito','credito','pix','boleto','transferencia') NOT NULL,
  valor DECIMAL(12,2) NOT NULL,
  status ENUM('efetivada','pendente') NOT NULL DEFAULT 'efetivada',
  origem ENUM('manual','sms') NOT NULL DEFAULT 'manual',
  conta_id INT UNSIGNED NULL,
  conta_destino_id INT UNSIGNED NULL,
  cartao_id INT UNSIGNED NULL,
  mensagem_sms_id BIGINT UNSIGNED NULL UNIQUE,  -- um SMS gera no máximo 1 lançamento
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_mov_data (data_movimentacao, tipo),
  FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  FOREIGN KEY (conta_id) REFERENCES contas(id),
  FOREIGN KEY (conta_destino_id) REFERENCES contas(id),
  FOREIGN KEY (cartao_id) REFERENCES cartoes(id),
  FOREIGN KEY (mensagem_sms_id) REFERENCES mensagens_sms(id),
  CHECK (valor > 0),
  CHECK (
    (tipo = 'receita' AND conta_id IS NOT NULL
      AND conta_destino_id IS NULL AND cartao_id IS NULL)
    OR (tipo = 'despesa' AND conta_destino_id IS NULL AND (
         (forma_pagamento = 'credito' AND cartao_id IS NOT NULL AND conta_id IS NULL)
      OR (forma_pagamento <> 'credito' AND conta_id IS NOT NULL)))
    -- transferência: entre contas próprias, ou pagamento de fatura do cartão
    OR (tipo = 'transferencia' AND conta_id IS NOT NULL AND (
         (conta_destino_id IS NOT NULL AND conta_destino_id <> conta_id AND cartao_id IS NULL)
      OR (conta_destino_id IS NULL AND cartao_id IS NOT NULL)))
  )
) ENGINE=InnoDB;

INSERT INTO categorias (nome, tipo) VALUES
('Alimentação','despesa'), ('Mercado','despesa'), ('Combustível','despesa'),
('Transporte','despesa'), ('Saúde','despesa'), ('Educação','despesa'),
('Moradia','despesa'), ('Contas domésticas','despesa'), ('Lazer','despesa'),
('Compras','despesa'), ('Assinaturas','despesa'), ('Outros','despesa'),
('Salário','receita'), ('Rendimentos','receita'),
('Transferências recebidas','receita'), ('Outras receitas','receita');

INSERT INTO regras_classificacao (palavra_chave, categoria_id)
SELECT r.palavra, c.id FROM (
  SELECT 'SUPERMERCADO' AS palavra, 'Alimentação' AS categoria
  UNION ALL SELECT 'POSTO', 'Combustível'
  UNION ALL SELECT 'FARMACIA', 'Saúde'
  UNION ALL SELECT 'UBER', 'Transporte'
  UNION ALL SELECT 'RESTAURANTE', 'Alimentação'
  UNION ALL SELECT 'NETFLIX', 'Assinaturas'
) AS r
JOIN categorias c ON c.nome = r.categoria AND c.tipo = 'despesa';
