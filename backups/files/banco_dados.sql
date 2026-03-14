-- ============================================================
--  DiTech - Sistema de Gestão de Serviços de Informática
--  Banco de Dados: MariaDB
--  Ambiente: XAMPP / Laragon
--  Versão: 1.0
--  Encoding: UTF-8
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "-03:00";

CREATE DATABASE IF NOT EXISTS `ditech`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ditech`;

-- ============================================================
-- TABELA: configuracoes_sistema
-- Armazena parâmetros globais do sistema (tema, logotipo, etc.)
-- ============================================================
CREATE TABLE `configuracoes_sistema` (
  `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `chave`               VARCHAR(100)  NOT NULL UNIQUE COMMENT 'Identificador único do parâmetro',
  `valor`               TEXT          NOT NULL COMMENT 'Valor do parâmetro',
  `descricao`           VARCHAR(255)  DEFAULT NULL,
  `atualizado_em`       DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Configurações gerais do sistema';

INSERT INTO `configuracoes_sistema` (`chave`, `valor`, `descricao`) VALUES
('empresa_nome',          'DiTech',                           'Nome da empresa'),
('empresa_cnpj',          '',                                 'CNPJ da empresa'),
('empresa_telefone',      '',                                 'Telefone principal'),
('empresa_email',         '',                                 'E-mail de contato'),
('empresa_endereco',      '',                                 'Endereço completo'),
('cor_primaria',          '#0d6efd',                         'Cor primária do tema'),
('cor_secundaria',        '#6c757d',                         'Cor secundária do tema'),
('cor_fundo_menu',        '#212529',                         'Cor de fundo do menu lateral'),
('cor_texto_menu',        '#ffffff',                         'Cor dos textos do menu'),
('backup_alerta_dias',    '3',                               'Alertar após N dias sem backup'),
('estoque_minimo_alerta', '1',                               'Alertar quando estoque atingir o mínimo'),
('logo_path',             'assets/img/logo_ditech.png',      'Caminho do logotipo');

-- ============================================================
-- TABELA: perfis
-- Níveis de acesso (Administrador, Técnico, Atendente, etc.)
-- ============================================================
CREATE TABLE `perfis` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nome`        VARCHAR(60)   NOT NULL UNIQUE,
  `descricao`   VARCHAR(255)  DEFAULT NULL,
  `criado_em`   DATETIME      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Perfis de acesso dos usuários';

INSERT INTO `perfis` (`nome`, `descricao`) VALUES
('Administrador', 'Acesso total ao sistema'),
('Gerente',       'Acesso a relatórios e financeiro, sem manutenção do sistema'),
('Técnico',       'Acesso a OS, agendamentos e clientes'),
('Atendente',     'Abertura de OS e cadastro de clientes'),
('Financeiro',    'Acesso restrito ao módulo financeiro');

-- ============================================================
-- TABELA: permissoes
-- Módulos disponíveis para controle de acesso por perfil
-- ============================================================
CREATE TABLE `permissoes` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `perfil_id`   INT UNSIGNED NOT NULL,
  `modulo`      VARCHAR(60)  NOT NULL COMMENT 'Ex: clientes, os, financeiro, relatorios...',
  `visualizar`  TINYINT(1)   DEFAULT 0,
  `criar`       TINYINT(1)   DEFAULT 0,
  `editar`      TINYINT(1)   DEFAULT 0,
  `excluir`     TINYINT(1)   DEFAULT 0,
  FOREIGN KEY (`perfil_id`) REFERENCES `perfis`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Permissões por módulo e perfil';

-- ============================================================
-- TABELA: usuarios
-- Usuários do sistema com autenticação e perfil de acesso
-- ============================================================
CREATE TABLE `usuarios` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nome`            VARCHAR(120)  NOT NULL,
  `email`           VARCHAR(120)  NOT NULL UNIQUE,
  `login`           VARCHAR(60)   NOT NULL UNIQUE,
  `senha_hash`      VARCHAR(255)  NOT NULL COMMENT 'Senha com password_hash() PHP',
  `perfil_id`       INT UNSIGNED  NOT NULL,
  `ativo`           TINYINT(1)    DEFAULT 1,
  `foto`            VARCHAR(255)  DEFAULT NULL,
  `ultimo_acesso`   DATETIME      DEFAULT NULL,
  `token_reset`     VARCHAR(100)  DEFAULT NULL COMMENT 'Token para redefinição de senha',
  `token_expira`    DATETIME      DEFAULT NULL,
  `criado_em`       DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`   DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`perfil_id`) REFERENCES `perfis`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Usuários do sistema';

-- Usuário administrador padrão  (senha: ditech@2025)
INSERT INTO `usuarios` (`nome`, `email`, `login`, `senha_hash`, `perfil_id`) VALUES
('Administrador DiTech', 'admin@ditech.com.br', 'admin',
 '$2y$12$H7Xy8KpQ1mNz3vR6tW9uJeOdFgLkMnPqSaVbIcXhEjYwZrTuA0B2C', 1);
-- ATENÇÃO: Gere um novo hash com password_hash('ditech@2025', PASSWORD_BCRYPT) no PHP.

-- ============================================================
-- TABELA: log_acesso
-- Auditoria de login, logout e ações sensíveis
-- ============================================================
CREATE TABLE `log_acesso` (
  `id`          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `usuario_id`  INT UNSIGNED  DEFAULT NULL,
  `login`       VARCHAR(60)   DEFAULT NULL COMMENT 'Login tentado',
  `ip`          VARCHAR(45)   NOT NULL,
  `acao`        VARCHAR(60)   NOT NULL COMMENT 'login_ok, login_erro, logout, senha_alterada...',
  `detalhes`    TEXT          DEFAULT NULL,
  `criado_em`   DATETIME      DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Log de acessos e ações de auditoria';

-- ============================================================
-- TABELA: tecnicos
-- Técnicos vinculados às Ordens de Serviço
-- ============================================================
CREATE TABLE `tecnicos` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `usuario_id`      INT UNSIGNED  DEFAULT NULL COMMENT 'Vínculo com usuário do sistema (opcional)',
  `nome`            VARCHAR(120)  NOT NULL,
  `cpf`             VARCHAR(14)   DEFAULT NULL UNIQUE,
  `telefone`        VARCHAR(20)   DEFAULT NULL,
  `celular`         VARCHAR(20)   DEFAULT NULL,
  `email`           VARCHAR(120)  DEFAULT NULL,
  `especialidade`   VARCHAR(120)  DEFAULT NULL COMMENT 'Ex: Redes, Hardware, Software',
  `ativo`           TINYINT(1)    DEFAULT 1,
  `criado_em`       DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`   DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Técnicos da DiTech';

-- ============================================================
-- TABELA: clientes
-- Pessoa Física e Jurídica
-- ============================================================
CREATE TABLE `clientes` (
  `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `tipo`                  ENUM('PF','PJ')     NOT NULL DEFAULT 'PF',
  -- Pessoa Física
  `nome`                  VARCHAR(120)        DEFAULT NULL,
  `cpf`                   VARCHAR(14)         DEFAULT NULL UNIQUE,
  `rg`                    VARCHAR(20)         DEFAULT NULL,
  `data_nascimento`       DATE                DEFAULT NULL,
  -- Pessoa Jurídica
  `razao_social`          VARCHAR(150)        DEFAULT NULL,
  `nome_fantasia`         VARCHAR(150)        DEFAULT NULL,
  `cnpj`                  VARCHAR(18)         DEFAULT NULL UNIQUE,
  `inscricao_estadual`    VARCHAR(30)         DEFAULT NULL,
  `contato_responsavel`   VARCHAR(120)        DEFAULT NULL COMMENT 'Nome do contato na empresa',
  -- Dados comuns
  `telefone`              VARCHAR(20)         DEFAULT NULL,
  `celular`               VARCHAR(20)         DEFAULT NULL,
  `email`                 VARCHAR(120)        DEFAULT NULL,
  `cep`                   VARCHAR(9)          DEFAULT NULL,
  `logradouro`            VARCHAR(200)        DEFAULT NULL,
  `numero`                VARCHAR(20)         DEFAULT NULL,
  `complemento`           VARCHAR(100)        DEFAULT NULL,
  `bairro`                VARCHAR(100)        DEFAULT NULL,
  `cidade`                VARCHAR(100)        DEFAULT NULL,
  `estado`                CHAR(2)             DEFAULT NULL,
  `observacoes`           TEXT                DEFAULT NULL,
  `ativo`                 TINYINT(1)          DEFAULT 1,
  `criado_em`             DATETIME            DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`         DATETIME            DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Clientes PF e PJ da DiTech';

-- ============================================================
-- TABELA: fornecedores
-- Fornecedores de peças e equipamentos
-- ============================================================
CREATE TABLE `fornecedores` (
  `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `tipo`                  ENUM('PF','PJ')     NOT NULL DEFAULT 'PJ',
  `razao_social`          VARCHAR(150)        NOT NULL,
  `nome_fantasia`         VARCHAR(150)        DEFAULT NULL,
  `cnpj`                  VARCHAR(18)         DEFAULT NULL UNIQUE,
  `cpf`                   VARCHAR(14)         DEFAULT NULL UNIQUE,
  `inscricao_estadual`    VARCHAR(30)         DEFAULT NULL,
  `contato`               VARCHAR(120)        DEFAULT NULL,
  `telefone`              VARCHAR(20)         DEFAULT NULL,
  `celular`               VARCHAR(20)         DEFAULT NULL,
  `email`                 VARCHAR(120)        DEFAULT NULL,
  `site`                  VARCHAR(200)        DEFAULT NULL,
  `cep`                   VARCHAR(9)          DEFAULT NULL,
  `logradouro`            VARCHAR(200)        DEFAULT NULL,
  `numero`                VARCHAR(20)         DEFAULT NULL,
  `complemento`           VARCHAR(100)        DEFAULT NULL,
  `bairro`                VARCHAR(100)        DEFAULT NULL,
  `cidade`                VARCHAR(100)        DEFAULT NULL,
  `estado`                CHAR(2)             DEFAULT NULL,
  `observacoes`           TEXT                DEFAULT NULL,
  `ativo`                 TINYINT(1)          DEFAULT 1,
  `criado_em`             DATETIME            DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`         DATETIME            DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fornecedores de peças e equipamentos';

-- ============================================================
-- TABELA: categorias_produto
-- Categorias dos produtos no estoque
-- ============================================================
CREATE TABLE `categorias_produto` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nome`        VARCHAR(80)   NOT NULL UNIQUE,
  `descricao`   VARCHAR(255)  DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Categorias de produtos';

INSERT INTO `categorias_produto` (`nome`) VALUES
('Memória RAM'),('Processador'),('HD / SSD'),('Placa-mãe'),
('Fonte de alimentação'),('Placa de vídeo'),('Periféricos'),
('Cabos e conectores'),('Redes'),('Impressora'),('Notebook'),
('Desktop'),('Outros');

-- ============================================================
-- TABELA: produtos
-- Estoque de peças, periféricos e equipamentos
-- ============================================================
CREATE TABLE `produtos` (
  `id`                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `categoria_id`      INT UNSIGNED  NOT NULL,
  `fornecedor_id`     INT UNSIGNED  DEFAULT NULL,
  `codigo`            VARCHAR(50)   NOT NULL UNIQUE COMMENT 'Código interno / SKU',
  `codigo_barras`     VARCHAR(50)   DEFAULT NULL,
  `nome`              VARCHAR(150)  NOT NULL,
  `descricao`         TEXT          DEFAULT NULL,
  `unidade`           VARCHAR(20)   DEFAULT 'UN' COMMENT 'UN, CX, M, KG...',
  `preco_custo`       DECIMAL(10,2) DEFAULT 0.00,
  `preco_venda`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `margem_lucro`      DECIMAL(5,2)  DEFAULT NULL COMMENT 'Margem em %',
  `estoque_atual`     DECIMAL(10,2) DEFAULT 0.00,
  `estoque_minimo`    DECIMAL(10,2) DEFAULT 1.00 COMMENT 'Gatilho de alerta de estoque baixo',
  `estoque_maximo`    DECIMAL(10,2) DEFAULT NULL,
  `localizacao`       VARCHAR(80)   DEFAULT NULL COMMENT 'Prateleira / gaveta',
  `ativo`             TINYINT(1)    DEFAULT 1,
  `imagem`            VARCHAR(255)  DEFAULT NULL,
  `criado_em`         DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`     DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`categoria_id`) REFERENCES `categorias_produto`(`id`),
  FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Produtos em estoque';

-- ============================================================
-- TABELA: movimentacoes_estoque
-- Histórico de entradas e saídas de produtos
-- ============================================================
CREATE TABLE `movimentacoes_estoque` (
  `id`              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `produto_id`      INT UNSIGNED    NOT NULL,
  `usuario_id`      INT UNSIGNED    DEFAULT NULL,
  `tipo`            ENUM('entrada','saida','ajuste','devolucao') NOT NULL,
  `quantidade`      DECIMAL(10,2)   NOT NULL,
  `saldo_anterior`  DECIMAL(10,2)   NOT NULL,
  `saldo_posterior` DECIMAL(10,2)   NOT NULL,
  `preco_unitario`  DECIMAL(10,2)   DEFAULT NULL,
  `documento`       VARCHAR(80)     DEFAULT NULL COMMENT 'Nota fiscal, nº OS, nº Venda...',
  `observacao`      TEXT            DEFAULT NULL,
  `criado_em`       DATETIME        DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`produto_id`)  REFERENCES `produtos`(`id`),
  FOREIGN KEY (`usuario_id`)  REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Movimentações de estoque';

-- ============================================================
-- TABELA: categorias_servico
-- Agrupamento dos tipos de serviço
-- ============================================================
CREATE TABLE `categorias_servico` (
  `id`        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nome`      VARCHAR(80)  NOT NULL UNIQUE,
  `descricao` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categorias_servico` (`nome`) VALUES
('Manutenção de Hardware'),('Formatação / S.O.'),('Redes'),
('Suporte Remoto'),('Suporte Presencial'),('Consultoria TI'),('Outros');

-- ============================================================
-- TABELA: servicos
-- Catálogo de serviços prestados pela DiTech
-- ============================================================
CREATE TABLE `servicos` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `categoria_id`    INT UNSIGNED  NOT NULL,
  `nome`            VARCHAR(150)  NOT NULL,
  `descricao`       TEXT          DEFAULT NULL,
  `valor`           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `prazo_dias`      SMALLINT      DEFAULT NULL COMMENT 'Prazo padrão de execução em dias',
  `garantia_dias`   SMALLINT      DEFAULT NULL COMMENT 'Dias de garantia do serviço',
  `ativo`           TINYINT(1)    DEFAULT 1,
  `criado_em`       DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`   DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`categoria_id`) REFERENCES `categorias_servico`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Catálogo de serviços';

-- ============================================================
-- TABELA: ordens_servico (OS)
-- Núcleo do sistema - controla todo o ciclo de atendimento
-- ============================================================
CREATE TABLE `ordens_servico` (
  `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `numero`                VARCHAR(20)   NOT NULL UNIQUE COMMENT 'Número legível da OS (ex: OS-2025-00001)',
  `cliente_id`            INT UNSIGNED  NOT NULL,
  `tecnico_id`            INT UNSIGNED  DEFAULT NULL,
  `usuario_abertura_id`   INT UNSIGNED  NOT NULL COMMENT 'Usuário que abriu a OS',
  `usuario_fechamento_id` INT UNSIGNED  DEFAULT NULL,
  -- Equipamento
  `equipamento_tipo`      VARCHAR(80)   DEFAULT NULL COMMENT 'Notebook, Desktop, Impressora...',
  `equipamento_marca`     VARCHAR(60)   DEFAULT NULL,
  `equipamento_modelo`    VARCHAR(100)  DEFAULT NULL,
  `equipamento_serie`     VARCHAR(80)   DEFAULT NULL,
  `equipamento_descricao` TEXT          DEFAULT NULL COMMENT 'Acessórios entregues, estado geral',
  -- Diagnóstico e execução
  `problema_relatado`     TEXT          NOT NULL COMMENT 'Descrição do cliente sobre o problema',
  `diagnostico_tecnico`   TEXT          DEFAULT NULL,
  `servicos_executados`   TEXT          DEFAULT NULL,
  `observacoes_internas`  TEXT          DEFAULT NULL COMMENT 'Notas internas (não aparecem no PDF do cliente)',
  -- Datas e prazos
  `data_abertura`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_previsao`         DATE          DEFAULT NULL,
  `data_inicio`           DATETIME      DEFAULT NULL,
  `data_conclusao`        DATETIME      DEFAULT NULL,
  `data_entrega`          DATETIME      DEFAULT NULL COMMENT 'Data real de entrega ao cliente',
  -- Status
  `status`                ENUM('aberta','em_andamento','aguardando_peca','aguardando_aprovacao','finalizada','cancelada','entregue')
                          NOT NULL DEFAULT 'aberta',
  `prioridade`            ENUM('baixa','normal','alta','urgente') DEFAULT 'normal',
  -- Valores
  `valor_servicos`        DECIMAL(10,2) DEFAULT 0.00,
  `valor_pecas`           DECIMAL(10,2) DEFAULT 0.00,
  `desconto`              DECIMAL(10,2) DEFAULT 0.00,
  `valor_total`           DECIMAL(10,2) DEFAULT 0.00,
  -- Garantia
  `garantia_dias`         SMALLINT      DEFAULT NULL,
  `data_garantia_expira`  DATE          DEFAULT NULL,
  -- Assinatura do cliente
  `cliente_assinou`       TINYINT(1)    DEFAULT 0,
  `criado_em`             DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`         DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`cliente_id`)            REFERENCES `clientes`(`id`),
  FOREIGN KEY (`tecnico_id`)            REFERENCES `tecnicos`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`usuario_abertura_id`)   REFERENCES `usuarios`(`id`),
  FOREIGN KEY (`usuario_fechamento_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Ordens de Serviço';

-- Índices para buscas frequentes
CREATE INDEX `idx_os_status`    ON `ordens_servico`(`status`);
CREATE INDEX `idx_os_cliente`   ON `ordens_servico`(`cliente_id`);
CREATE INDEX `idx_os_tecnico`   ON `ordens_servico`(`tecnico_id`);
CREATE INDEX `idx_os_abertura`  ON `ordens_servico`(`data_abertura`);

-- ============================================================
-- TABELA: os_servicos
-- Serviços vinculados a uma OS (pode ter vários)
-- ============================================================
CREATE TABLE `os_servicos` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `os_id`           INT UNSIGNED  NOT NULL,
  `servico_id`      INT UNSIGNED  NOT NULL,
  `descricao`       TEXT          DEFAULT NULL COMMENT 'Descrição customizada para essa OS',
  `quantidade`      DECIMAL(8,2)  DEFAULT 1.00,
  `valor_unitario`  DECIMAL(10,2) NOT NULL,
  `desconto`        DECIMAL(10,2) DEFAULT 0.00,
  `valor_total`     DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`os_id`)      REFERENCES `ordens_servico`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`servico_id`) REFERENCES `servicos`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Serviços de uma OS';

-- ============================================================
-- TABELA: os_produtos
-- Peças / produtos utilizados em uma OS
-- ============================================================
CREATE TABLE `os_produtos` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `os_id`           INT UNSIGNED  NOT NULL,
  `produto_id`      INT UNSIGNED  NOT NULL,
  `descricao`       VARCHAR(200)  DEFAULT NULL,
  `quantidade`      DECIMAL(8,2)  NOT NULL DEFAULT 1.00,
  `valor_unitario`  DECIMAL(10,2) NOT NULL,
  `desconto`        DECIMAL(10,2) DEFAULT 0.00,
  `valor_total`     DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`os_id`)      REFERENCES `ordens_servico`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Produtos/peças utilizados em uma OS';

-- ============================================================
-- TABELA: os_historico
-- Histórico de alterações de status e anotações da OS
-- ============================================================
CREATE TABLE `os_historico` (
  `id`              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `os_id`           INT UNSIGNED  NOT NULL,
  `usuario_id`      INT UNSIGNED  DEFAULT NULL,
  `status_anterior` VARCHAR(30)   DEFAULT NULL,
  `status_novo`     VARCHAR(30)   DEFAULT NULL,
  `descricao`       TEXT          NOT NULL,
  `criado_em`       DATETIME      DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`os_id`)      REFERENCES `ordens_servico`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Histórico de atendimentos e mudanças de status da OS';

-- ============================================================
-- TABELA: agendamentos
-- Agendamentos de visitas técnicas e atendimentos
-- ============================================================
CREATE TABLE `agendamentos` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `cliente_id`    INT UNSIGNED  NOT NULL,
  `tecnico_id`    INT UNSIGNED  DEFAULT NULL,
  `os_id`         INT UNSIGNED  DEFAULT NULL COMMENT 'OS gerada a partir do agendamento',
  `usuario_id`    INT UNSIGNED  NOT NULL COMMENT 'Quem criou o agendamento',
  `titulo`        VARCHAR(150)  NOT NULL,
  `descricao`     TEXT          DEFAULT NULL,
  `tipo`          ENUM('visita_tecnica','suporte_remoto','entrega','outros') DEFAULT 'visita_tecnica',
  `data_inicio`   DATETIME      NOT NULL,
  `data_fim`      DATETIME      DEFAULT NULL,
  `status`        ENUM('agendado','confirmado','em_andamento','concluido','cancelado','reagendado')
                  DEFAULT 'agendado',
  `endereco`      TEXT          DEFAULT NULL COMMENT 'Endereço se diferente do cliente',
  `observacoes`   TEXT          DEFAULT NULL,
  `lembrete_enviado` TINYINT(1) DEFAULT 0,
  `criado_em`     DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em` DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`),
  FOREIGN KEY (`tecnico_id`) REFERENCES `tecnicos`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`os_id`)      REFERENCES `ordens_servico`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Agendamentos de atendimentos';

CREATE INDEX `idx_agenda_data`   ON `agendamentos`(`data_inicio`);
CREATE INDEX `idx_agenda_status` ON `agendamentos`(`status`);

-- ============================================================
-- TABELA: vendas
-- Venda direta de produtos (balcão / loja)
-- ============================================================
CREATE TABLE `vendas` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `numero`          VARCHAR(20)   NOT NULL UNIQUE COMMENT 'Ex: VD-2025-00001',
  `cliente_id`      INT UNSIGNED  DEFAULT NULL COMMENT 'Venda pode ser anônima',
  `usuario_id`      INT UNSIGNED  NOT NULL,
  `status`          ENUM('orcamento','confirmada','cancelada','devolvida') DEFAULT 'confirmada',
  `subtotal`        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `desconto`        DECIMAL(10,2) DEFAULT 0.00,
  `valor_total`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `observacoes`     TEXT          DEFAULT NULL,
  `criado_em`       DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`   DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Vendas de produtos';

-- ============================================================
-- TABELA: venda_itens
-- Itens de cada venda
-- ============================================================
CREATE TABLE `venda_itens` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `venda_id`        INT UNSIGNED  NOT NULL,
  `produto_id`      INT UNSIGNED  NOT NULL,
  `quantidade`      DECIMAL(8,2)  NOT NULL,
  `valor_unitario`  DECIMAL(10,2) NOT NULL,
  `desconto`        DECIMAL(10,2) DEFAULT 0.00,
  `valor_total`     DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`venda_id`)   REFERENCES `vendas`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Itens de venda';

-- ============================================================
-- TABELA: formas_pagamento
-- Formas de pagamento disponíveis
-- ============================================================
CREATE TABLE `formas_pagamento` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nome`        VARCHAR(60)  NOT NULL UNIQUE,
  `tipo`        ENUM('dinheiro','pix','cartao_credito','cartao_debito','boleto','a_prazo','transferencia','outro') NOT NULL,
  `ativo`       TINYINT(1)   DEFAULT 1,
  `taxa`        DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Taxa em % (ex: 2.50 para cartão)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Formas de pagamento';

INSERT INTO `formas_pagamento` (`nome`, `tipo`) VALUES
('Dinheiro',         'dinheiro'),
('PIX',              'pix'),
('Cartão de Crédito','cartao_credito'),
('Cartão de Débito', 'cartao_debito'),
('Boleto Bancário',  'boleto'),
('A Prazo',          'a_prazo'),
('Transferência',    'transferencia');

-- ============================================================
-- TABELA: contas_receber
-- Parcelas e recebimentos (OS, Vendas, Contratos)
-- ============================================================
CREATE TABLE `contas_receber` (
  `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `descricao`           VARCHAR(200)  NOT NULL,
  `origem`              ENUM('os','venda','contrato','outro') DEFAULT 'outro',
  `origem_id`           INT UNSIGNED  DEFAULT NULL COMMENT 'ID do documento de origem',
  `cliente_id`          INT UNSIGNED  DEFAULT NULL,
  `forma_pagamento_id`  INT UNSIGNED  DEFAULT NULL,
  `valor`               DECIMAL(10,2) NOT NULL,
  `valor_pago`          DECIMAL(10,2) DEFAULT 0.00,
  `desconto`            DECIMAL(10,2) DEFAULT 0.00,
  `juros`               DECIMAL(10,2) DEFAULT 0.00,
  `data_emissao`        DATE          NOT NULL DEFAULT (CURRENT_DATE),
  `data_vencimento`     DATE          NOT NULL,
  `data_pagamento`      DATE          DEFAULT NULL,
  `parcela_numero`      TINYINT       DEFAULT 1,
  `parcela_total`       TINYINT       DEFAULT 1,
  `status`              ENUM('aberta','parcial','paga','cancelada','vencida') DEFAULT 'aberta',
  `comprovante`         VARCHAR(255)  DEFAULT NULL,
  `observacoes`         TEXT          DEFAULT NULL,
  `usuario_id`          INT UNSIGNED  DEFAULT NULL COMMENT 'Quem lançou',
  `criado_em`           DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`       DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`cliente_id`)         REFERENCES `clientes`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`usuario_id`)         REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Contas a receber';

CREATE INDEX `idx_cr_vencimento` ON `contas_receber`(`data_vencimento`);
CREATE INDEX `idx_cr_status`     ON `contas_receber`(`status`);

-- ============================================================
-- TABELA: contas_pagar
-- Despesas e obrigações financeiras da DiTech
-- ============================================================
CREATE TABLE `contas_pagar` (
  `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `descricao`           VARCHAR(200)  NOT NULL,
  `categoria`           VARCHAR(80)   DEFAULT NULL COMMENT 'Ex: Aluguel, Telefone, Peças, Salários',
  `fornecedor_id`       INT UNSIGNED  DEFAULT NULL,
  `forma_pagamento_id`  INT UNSIGNED  DEFAULT NULL,
  `valor`               DECIMAL(10,2) NOT NULL,
  `valor_pago`          DECIMAL(10,2) DEFAULT 0.00,
  `desconto`            DECIMAL(10,2) DEFAULT 0.00,
  `juros`               DECIMAL(10,2) DEFAULT 0.00,
  `data_emissao`        DATE          NOT NULL DEFAULT (CURRENT_DATE),
  `data_vencimento`     DATE          NOT NULL,
  `data_pagamento`      DATE          DEFAULT NULL,
  `parcela_numero`      TINYINT       DEFAULT 1,
  `parcela_total`       TINYINT       DEFAULT 1,
  `status`              ENUM('aberta','parcial','paga','cancelada','vencida') DEFAULT 'aberta',
  `comprovante`         VARCHAR(255)  DEFAULT NULL,
  `nota_fiscal`         VARCHAR(60)   DEFAULT NULL,
  `observacoes`         TEXT          DEFAULT NULL,
  `usuario_id`          INT UNSIGNED  DEFAULT NULL,
  `criado_em`           DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`       DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`fornecedor_id`)      REFERENCES `fornecedores`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`usuario_id`)         REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Contas a pagar';

CREATE INDEX `idx_cp_vencimento` ON `contas_pagar`(`data_vencimento`);
CREATE INDEX `idx_cp_status`     ON `contas_pagar`(`status`);

-- ============================================================
-- TABELA: pagamentos_os
-- Formas de pagamento mistas aplicadas a uma OS
-- Permite combinar dinheiro + PIX + cartão em uma mesma OS
-- ============================================================
CREATE TABLE `pagamentos_os` (
  `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `os_id`               INT UNSIGNED  NOT NULL,
  `conta_receber_id`    INT UNSIGNED  DEFAULT NULL,
  `forma_pagamento_id`  INT UNSIGNED  NOT NULL,
  `valor`               DECIMAL(10,2) NOT NULL,
  `parcelas`            TINYINT       DEFAULT 1,
  `observacao`          VARCHAR(200)  DEFAULT NULL,
  `criado_em`           DATETIME      DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`os_id`)              REFERENCES `ordens_servico`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`conta_receber_id`)   REFERENCES `contas_receber`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Pagamentos vinculados a uma OS (múltiplas formas)';

-- ============================================================
-- TABELA: pagamentos_venda
-- Formas de pagamento aplicadas a uma venda (pode ser misto)
-- ============================================================
CREATE TABLE `pagamentos_venda` (
  `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `venda_id`            INT UNSIGNED  NOT NULL,
  `conta_receber_id`    INT UNSIGNED  DEFAULT NULL,
  `forma_pagamento_id`  INT UNSIGNED  NOT NULL,
  `valor`               DECIMAL(10,2) NOT NULL,
  `parcelas`            TINYINT       DEFAULT 1,
  `observacao`          VARCHAR(200)  DEFAULT NULL,
  `criado_em`           DATETIME      DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`venda_id`)           REFERENCES `vendas`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`conta_receber_id`)   REFERENCES `contas_receber`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Pagamentos vinculados a uma venda (múltiplas formas)';

-- ============================================================
-- TABELA: contratos
-- Contratos de prestação de serviços gerados pela DiTech
-- ============================================================
CREATE TABLE `contratos` (
  `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `numero`              VARCHAR(20)   NOT NULL UNIQUE COMMENT 'Ex: CT-2025-00001',
  `cliente_id`          INT UNSIGNED  NOT NULL,
  `titulo`              VARCHAR(200)  NOT NULL,
  `tipo`                ENUM('avulso','mensal','trimestral','semestral','anual') DEFAULT 'avulso',
  -- Cláusulas e conteúdo (editável)
  `objeto`              TEXT          NOT NULL COMMENT 'Objeto/escopo do contrato',
  `clausulas`           LONGTEXT      DEFAULT NULL COMMENT 'JSON com cláusulas editáveis',
  -- Valores e datas
  `valor_total`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `valor_parcela`       DECIMAL(10,2) DEFAULT NULL,
  `num_parcelas`        TINYINT       DEFAULT 1,
  `data_inicio`         DATE          NOT NULL,
  `data_fim`            DATE          DEFAULT NULL,
  `data_assinatura`     DATE          DEFAULT NULL,
  -- Responsáveis
  `tecnico_id`          INT UNSIGNED  DEFAULT NULL,
  `usuario_id`          INT UNSIGNED  NOT NULL COMMENT 'Usuário que criou o contrato',
  -- Status
  `status`              ENUM('rascunho','ativo','encerrado','cancelado','renovado') DEFAULT 'rascunho',
  -- OS vinculada
  `os_id`               INT UNSIGNED  DEFAULT NULL,
  `observacoes`         TEXT          DEFAULT NULL,
  `pdf_path`            VARCHAR(255)  DEFAULT NULL COMMENT 'Caminho do PDF gerado',
  `criado_em`           DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`       DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`cliente_id`)  REFERENCES `clientes`(`id`),
  FOREIGN KEY (`tecnico_id`)  REFERENCES `tecnicos`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`usuario_id`)  REFERENCES `usuarios`(`id`),
  FOREIGN KEY (`os_id`)       REFERENCES `ordens_servico`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Contratos de prestação de serviços';

-- ============================================================
-- TABELA: clausulas_padrao
-- Biblioteca de cláusulas reutilizáveis nos contratos
-- ============================================================
CREATE TABLE `clausulas_padrao` (
  `id`        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `titulo`    VARCHAR(150) NOT NULL,
  `conteudo`  LONGTEXT     NOT NULL,
  `ordem`     SMALLINT     DEFAULT 0,
  `ativo`     TINYINT(1)   DEFAULT 1,
  `criado_em` DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Modelos de cláusulas para contratos';

INSERT INTO `clausulas_padrao` (`titulo`, `conteudo`, `ordem`) VALUES
('DO OBJETO',
 'O presente contrato tem por objeto a prestação de serviços de informática pela DiTech, conforme especificado na Ordem de Serviço vinculada.', 1),
('DAS OBRIGAÇÕES DA DiTech',
 'A DiTech compromete-se a executar os serviços contratados com qualidade, dentro do prazo acordado, utilizando técnicos qualificados e peças homologadas.', 2),
('DAS OBRIGAÇÕES DO CONTRATANTE',
 'O CONTRATANTE compromete-se a efetuar o pagamento nas datas acordadas, fornecer acesso ao equipamento e informar corretamente todos os dados necessários à execução dos serviços.', 3),
('DA GARANTIA',
 'Os serviços prestados pela DiTech possuem garantia conforme definido na Ordem de Serviço correspondente, cobrindo defeitos de execução, excluídos danos causados por mau uso, acidentes ou terceiros.', 4),
('DO SIGILO',
 'As partes comprometem-se a manter sigilo sobre informações confidenciais acessadas durante a prestação dos serviços, sob pena das sanções legais cabíveis.', 5),
('DO FORO',
 'As partes elegem o foro da comarca onde a DiTech está sediada para dirimir quaisquer controvérsias decorrentes deste contrato.', 6);

-- ============================================================
-- TABELA: notificacoes
-- Alertas internos do sistema (agendamentos, vencimentos, backup)
-- ============================================================
CREATE TABLE `notificacoes` (
  `id`          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `usuario_id`  INT UNSIGNED  DEFAULT NULL COMMENT 'NULL = para todos os usuários',
  `tipo`        ENUM('agendamento','conta_vencer','conta_vencida','estoque_baixo','backup','os_atraso','sistema','outro') NOT NULL,
  `titulo`      VARCHAR(150)  NOT NULL,
  `mensagem`    TEXT          NOT NULL,
  `link`        VARCHAR(255)  DEFAULT NULL COMMENT 'URL de ação rápida',
  `lida`        TINYINT(1)    DEFAULT 0,
  `criado_em`   DATETIME      DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Notificações e alertas internos';

CREATE INDEX `idx_notif_usuario` ON `notificacoes`(`usuario_id`, `lida`);

-- ============================================================
-- TABELA: backups_registro
-- Registro das operações de backup do banco de dados
-- ============================================================
CREATE TABLE `backups_registro` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `usuario_id`  INT UNSIGNED  DEFAULT NULL,
  `tipo`        ENUM('manual','automatico') DEFAULT 'manual',
  `status`      ENUM('sucesso','falha') NOT NULL,
  `arquivo`     VARCHAR(255)  DEFAULT NULL COMMENT 'Nome do arquivo gerado',
  `tamanho_kb`  INT           DEFAULT NULL,
  `mensagem`    TEXT          DEFAULT NULL COMMENT 'Detalhes de erros se houver',
  `criado_em`   DATETIME      DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Histórico de backups realizados';

-- ============================================================
-- VIEWS ÚTEIS PARA RELATÓRIOS
-- ============================================================

-- View: OS com informações completas para listagem
CREATE OR REPLACE VIEW `view_os_completa` AS
SELECT
  os.id,
  os.numero,
  os.status,
  os.prioridade,
  os.data_abertura,
  os.data_previsao,
  os.data_conclusao,
  os.valor_total,
  COALESCE(c.nome, c.razao_social) AS cliente_nome,
  c.celular                         AS cliente_celular,
  t.nome                            AS tecnico_nome,
  u.nome                            AS usuario_abertura,
  os.problema_relatado,
  os.equipamento_tipo,
  os.equipamento_marca,
  os.equipamento_modelo
FROM `ordens_servico` os
LEFT JOIN `clientes`  c ON c.id = os.cliente_id
LEFT JOIN `tecnicos`  t ON t.id = os.tecnico_id
LEFT JOIN `usuarios`  u ON u.id = os.usuario_abertura_id;

-- View: Financeiro resumido por mês
CREATE OR REPLACE VIEW `view_financeiro_mensal` AS
SELECT
  DATE_FORMAT(data_vencimento, '%Y-%m') AS mes_ano,
  'receber'                              AS tipo,
  SUM(valor)                             AS valor_previsto,
  SUM(valor_pago)                        AS valor_recebido
FROM `contas_receber`
WHERE status != 'cancelada'
GROUP BY mes_ano
UNION ALL
SELECT
  DATE_FORMAT(data_vencimento, '%Y-%m') AS mes_ano,
  'pagar'                                AS tipo,
  SUM(valor)                             AS valor_previsto,
  SUM(valor_pago)                        AS valor_pago
FROM `contas_pagar`
WHERE status != 'cancelada'
GROUP BY mes_ano
ORDER BY mes_ano DESC;

-- View: Produtos com estoque abaixo do mínimo
CREATE OR REPLACE VIEW `view_estoque_critico` AS
SELECT
  p.id,
  p.codigo,
  p.nome,
  cp.nome       AS categoria,
  p.estoque_atual,
  p.estoque_minimo,
  (p.estoque_minimo - p.estoque_atual) AS quantidade_faltante,
  p.preco_venda,
  f.razao_social AS fornecedor
FROM `produtos` p
LEFT JOIN `categorias_produto` cp ON cp.id = p.categoria_id
LEFT JOIN `fornecedores`       f  ON f.id  = p.fornecedor_id
WHERE p.estoque_atual <= p.estoque_minimo
  AND p.ativo = 1;

-- View: Agendamentos futuros e atrasados (para notificações)
CREATE OR REPLACE VIEW `view_agendamentos_pendentes` AS
SELECT
  a.id,
  a.titulo,
  a.data_inicio,
  a.status,
  a.tipo,
  COALESCE(c.nome, c.razao_social) AS cliente_nome,
  t.nome AS tecnico_nome,
  CASE
    WHEN a.data_inicio < NOW() AND a.status IN ('agendado','confirmado') THEN 'atrasado'
    ELSE 'pendente'
  END AS situacao
FROM `agendamentos` a
LEFT JOIN `clientes` c ON c.id = a.cliente_id
LEFT JOIN `tecnicos` t ON t.id = a.tecnico_id
WHERE a.status IN ('agendado','confirmado','em_andamento');

-- ============================================================
-- PROCEDURES
-- ============================================================

DELIMITER $$

-- Procedure: Gerar número sequencial de OS
CREATE PROCEDURE `sp_proximo_numero_os`(OUT p_numero VARCHAR(20))
BEGIN
  DECLARE v_seq INT;
  SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero, '-', -1) AS UNSIGNED)), 0) + 1
  INTO v_seq FROM ordens_servico;
  SET p_numero = CONCAT('OS-', YEAR(NOW()), '-', LPAD(v_seq, 5, '0'));
END$$

-- Procedure: Gerar número sequencial de Venda
CREATE PROCEDURE `sp_proximo_numero_venda`(OUT p_numero VARCHAR(20))
BEGIN
  DECLARE v_seq INT;
  SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero, '-', -1) AS UNSIGNED)), 0) + 1
  INTO v_seq FROM vendas;
  SET p_numero = CONCAT('VD-', YEAR(NOW()), '-', LPAD(v_seq, 5, '0'));
END$$

-- Procedure: Gerar número sequencial de Contrato
CREATE PROCEDURE `sp_proximo_numero_contrato`(OUT p_numero VARCHAR(20))
BEGIN
  DECLARE v_seq INT;
  SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero, '-', -1) AS UNSIGNED)), 0) + 1
  INTO v_seq FROM contratos;
  SET p_numero = CONCAT('CT-', YEAR(NOW()), '-', LPAD(v_seq, 5, '0'));
END$$

-- Procedure: Baixar estoque ao usar produto em OS ou Venda
CREATE PROCEDURE `sp_baixar_estoque`(
  IN p_produto_id  INT UNSIGNED,
  IN p_quantidade  DECIMAL(10,2),
  IN p_usuario_id  INT UNSIGNED,
  IN p_documento   VARCHAR(80)
)
BEGIN
  DECLARE v_saldo_anterior DECIMAL(10,2);
  DECLARE v_saldo_novo     DECIMAL(10,2);
  DECLARE v_preco          DECIMAL(10,2);

  SELECT estoque_atual, preco_venda
  INTO   v_saldo_anterior, v_preco
  FROM   produtos WHERE id = p_produto_id FOR UPDATE;

  SET v_saldo_novo = v_saldo_anterior - p_quantidade;

  UPDATE produtos SET estoque_atual = v_saldo_novo WHERE id = p_produto_id;

  INSERT INTO movimentacoes_estoque
    (produto_id, usuario_id, tipo, quantidade, saldo_anterior, saldo_posterior, preco_unitario, documento)
  VALUES
    (p_produto_id, p_usuario_id, 'saida', p_quantidade, v_saldo_anterior, v_saldo_novo, v_preco, p_documento);
END$$

DELIMITER ;

-- ============================================================
-- FIM DO SCRIPT
-- ============================================================
-- Total de tabelas: 26
-- Total de views:    4
-- Total de procedures: 3
--
-- Como importar no XAMPP / Laragon:
--   1. Abra o phpMyAdmin (http://localhost/phpmyadmin)
--   2. Clique em "Importar"
--   3. Selecione este arquivo ditech.sql
--   4. Clique em "Executar"
--
-- ATENÇÃO: Altere o hash da senha do usuário admin antes de ir para produção!
--   Execute no PHP: echo password_hash('sua_senha', PASSWORD_BCRYPT);
--   E atualize com: UPDATE usuarios SET senha_hash='...' WHERE login='admin';
-- ============================================================
