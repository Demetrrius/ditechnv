-- ============================================================
--  DiTech — Módulo Financeiro (VERSÃO CORRIGIDA)
--  Arquivo: banco_financeiro_ditech_v2.sql
--
--  ✅ Baseado no backup real do banco ditech (06/03/2026)
--  ✅ NÃO recria contas_receber nem contas_pagar
--  ✅ Apenas adiciona campos e tabelas auxiliares
--
--  mysql -u root -p123456 -P3308 ditech < banco_financeiro_ditech_v2.sql
-- ============================================================

USE ditech;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. ADICIONA grupo_id às tabelas existentes
--    Agrupa parcelas da mesma "conta mãe"
--    NULL = registro avulso (compatível com dados existentes)
-- ============================================================
ALTER TABLE `contas_receber`
  ADD COLUMN IF NOT EXISTS `grupo_id` int(10) unsigned DEFAULT NULL
    COMMENT 'Liga parcelas do mesmo lançamento' AFTER `id`;

ALTER TABLE `contas_pagar`
  ADD COLUMN IF NOT EXISTS `grupo_id` int(10) unsigned DEFAULT NULL
    COMMENT 'Liga parcelas do mesmo lançamento' AFTER `id`;

-- ============================================================
-- 2. CONTAS BANCÁRIAS
-- ============================================================
CREATE TABLE IF NOT EXISTS `fin_contas_bancarias` (
  `id`            int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome`          varchar(100) NOT NULL,
  `banco`         varchar(100) DEFAULT NULL,
  `agencia`       varchar(20)  DEFAULT NULL,
  `conta`         varchar(30)  DEFAULT NULL,
  `saldo_inicial` decimal(15,2) NOT NULL DEFAULT 0.00,
  `saldo_atual`   decimal(15,2) NOT NULL DEFAULT 0.00,
  `ativo`         tinyint(1) NOT NULL DEFAULT 1,
  `criado_em`     datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci
  COMMENT='Contas bancárias e caixa';

-- ============================================================
-- 3. FLUXO DE CAIXA (lançamentos automáticos + manuais)
-- ============================================================
CREATE TABLE IF NOT EXISTS `fin_fluxo_caixa` (
  `id`                int(10) unsigned NOT NULL AUTO_INCREMENT,
  `data`              date NOT NULL,
  `tipo`              enum('entrada','saida') NOT NULL,
  `valor`             decimal(15,2) NOT NULL,
  `descricao`         varchar(300) DEFAULT NULL,
  `conta_bancaria_id` int(10) unsigned DEFAULT NULL,
  `origem`            enum('receber','pagar','manual') NOT NULL DEFAULT 'manual',
  `origem_id`         int(10) unsigned DEFAULT NULL
                        COMMENT 'ID do contas_receber ou contas_pagar que gerou este lançamento',
  `criado_em`         datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_data`   (`data`),
  KEY `idx_tipo`   (`tipo`),
  KEY `idx_origem` (`origem`, `origem_id`),
  CONSTRAINT `fk_fc_banco`
    FOREIGN KEY (`conta_bancaria_id`)
    REFERENCES `fin_contas_bancarias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci
  COMMENT='Fluxo de caixa — gerado automaticamente pelas baixas';

-- ============================================================
-- 4. HISTÓRICO / AUDITORIA FINANCEIRA
-- ============================================================
CREATE TABLE IF NOT EXISTS `fin_historico` (
  `id`          int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tabela`      varchar(60)  DEFAULT NULL,
  `registro_id` int(10) unsigned DEFAULT NULL,
  `acao`        enum('criado','editado','baixado','cancelado','estornado') NOT NULL,
  `descricao`   text DEFAULT NULL,
  `valor`       decimal(15,2) DEFAULT 0.00,
  `usuario_id`  int(10) unsigned DEFAULT NULL,
  `criado_em`   datetime DEFAULT current_timestamp(),
  KEY `idx_tab`     (`tabela`, `registro_id`),
  KEY `idx_criado`  (`criado_em`),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci
  COMMENT='Log de operações financeiras';

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DADOS INICIAIS (IF NOT EXISTS via INSERT IGNORE)
-- ============================================================
INSERT IGNORE INTO `fin_contas_bancarias` (`nome`, `banco`, `saldo_inicial`, `saldo_atual`) VALUES
  ('Caixa',          'Caixa Interna', 0.00, 0.00),
  ('Conta Principal','Banco do Brasil',0.00, 0.00),
  ('Nubank',         'Nubank',        0.00, 0.00);
