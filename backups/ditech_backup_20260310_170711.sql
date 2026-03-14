-- ============================================================
-- DiTech ERP - Backup gerado em 10/03/2026 17:07:11
-- ============================================================

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4;

-- Tabela: `agendamentos`
DROP TABLE IF EXISTS `agendamentos`;
CREATE TABLE `agendamentos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cliente_id` int(10) unsigned NOT NULL,
  `tecnico_id` int(10) unsigned DEFAULT NULL,
  `os_id` int(10) unsigned DEFAULT NULL COMMENT 'OS gerada a partir do agendamento',
  `usuario_id` int(10) unsigned NOT NULL COMMENT 'Quem criou o agendamento',
  `titulo` varchar(150) NOT NULL,
  `descricao` text DEFAULT NULL,
  `tipo` enum('visita_tecnica','suporte_remoto','entrega','outros') DEFAULT 'visita_tecnica',
  `data_inicio` datetime NOT NULL,
  `data_fim` datetime DEFAULT NULL,
  `status` enum('agendado','confirmado','em_andamento','concluido','cancelado','reagendado') DEFAULT 'agendado',
  `endereco` text DEFAULT NULL COMMENT 'Endereço se diferente do cliente',
  `observacoes` text DEFAULT NULL,
  `lembrete_enviado` tinyint(1) DEFAULT 0,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `tecnico_id` (`tecnico_id`),
  KEY `os_id` (`os_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_agenda_data` (`data_inicio`),
  KEY `idx_agenda_status` (`status`),
  CONSTRAINT `1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `2` FOREIGN KEY (`tecnico_id`) REFERENCES `tecnicos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `3` FOREIGN KEY (`os_id`) REFERENCES `ordens_servico` (`id`) ON DELETE SET NULL,
  CONSTRAINT `4` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Agendamentos de atendimentos';

INSERT INTO `agendamentos` (`id`, `cliente_id`, `tecnico_id`, `os_id`, `usuario_id`, `titulo`, `descricao`, `tipo`, `data_inicio`, `data_fim`, `status`, `endereco`, `observacoes`, `lembrete_enviado`, `criado_em`, `atualizado_em`) VALUES
(1, 2, 1, NULL, 1, 'CONFIGURAÇÃO E MANUTENÇÃO DE REDE', NULL, 'outros', '2026-02-10 09:00:00', '2026-02-11 17:00:00', 'agendado', NULL, 'LEVAR TODO EQUIPAMENTO NECESSÁRIO PARA A CONFIGURAÇÃO DA REDE. CHEGAR  ANTES DO HORÁRIO COMBINADO', 0, '2026-03-04 07:25:05', '2026-03-04 07:25:05');

-- Tabela: `backups_registro`
DROP TABLE IF EXISTS `backups_registro`;
CREATE TABLE `backups_registro` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `tipo` enum('manual','automatico') DEFAULT 'manual',
  `status` enum('sucesso','falha') NOT NULL,
  `arquivo` varchar(255) DEFAULT NULL COMMENT 'Nome do arquivo gerado',
  `tamanho_kb` int(11) DEFAULT NULL,
  `mensagem` text DEFAULT NULL COMMENT 'Detalhes de erros se houver',
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Histórico de backups realizados';

-- (sem dados)

-- Tabela: `categorias_produto`
DROP TABLE IF EXISTS `categorias_produto`;
CREATE TABLE `categorias_produto` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(80) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Categorias de produtos';

INSERT INTO `categorias_produto` (`id`, `nome`, `descricao`) VALUES
(1, 'Memória RAM', NULL),
(2, 'Processador', NULL),
(3, 'HD / SSD', NULL),
(4, 'Placa-mãe', NULL),
(5, 'Fonte de alimentação', NULL),
(6, 'Placa de vídeo', NULL),
(7, 'Periféricos', NULL),
(8, 'Cabos e conectores', NULL),
(9, 'Redes', NULL),
(10, 'Impressora', NULL),
(11, 'Notebook', NULL),
(12, 'Desktop', NULL),
(13, 'Outros', NULL);

-- Tabela: `categorias_servico`
DROP TABLE IF EXISTS `categorias_servico`;
CREATE TABLE `categorias_servico` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(80) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

INSERT INTO `categorias_servico` (`id`, `nome`, `descricao`) VALUES
(1, 'MANUTENÇÃO CORRETIVA', 'CONSERTO DE COMPUTADORES, TROCA DE COMPONENTES (MEMÓRIA, HD/SSD)'),
(2, 'FORMATAÇÃO/INSTALAÇÃO', 'BACKUP DE DADOS, INSTALAÇÃO DO SO: INSTALAÇÃO LIMPA DO WINDOWS 10/11 OU LINUX.\r\nDRIVERS E ATUALIZAÇÕES,PACOTE DE SOFTWARES BÁSICOS: INSTALAÇÃO DE NAVEGADORES, LEITORES DE PDF, COMPACTADORES (WINRAR/7-ZIP) E CODECS DE VÍDEO.'),
(3, 'INFRAESTRURA DE REDES', 'INSTALAÇÃO DE REDES: CONFIGURAÇÃO DE ROTEADORES, SWITCHES, CABEAMENTO ESTRUTURADO E REDES WI-FI. \r\nSEGURANÇA DE REDE: CONFIGURAÇÃO DE FIREWALLS E CONTROLE DE ACESSO.'),
(4, 'SUPORTE REMOTO', 'RESOLUÇÃO DE FALHAS VIA  VISITAS TÉCNICAS LOCAIS.'),
(5, 'SUPORTE PRESENCIAL', 'RESOLUÇÃO DE FALHAS VIA ACESSO À DISTÂNCIA. PROGRAMAS(TEAMVIEWER, ANYDESK)'),
(6, 'CONSUTORIA TI', 'DIAGNÓSTICO E PLANEJAMENTO: AVALIA A INFRAESTRUTURA ATUAL, IDENTIFICA GARGALOS DE PERFORMANCE E PLANEJA INVESTIMENTOS ANUAIS PARA EVITAR GASTOS DESNECESSÁRIOS.\r\nAUXILIA NA SELEÇÃO DE NOVOS SOFTWARES (ERPS, CRMS) OU HARDWARES.'),
(7, 'OUTROS SERVIÇOS', 'CASA INTELIGENTE CONFIGURAÇÃO DE ASSISTENTES DE VOZ (ALEXA/GOOGLE), \r\nRECUPERAÇÃO DE DADOS, HDS E PENDRIVES: RECUPERAÇÃO DE ARQUIVOS DELETADOS ACIDENTALMENTE OU DE DISPOSITIVOS QUE PARARAM DE FUNCIONAR.CRIPTOGRAFIA PROTEÇÃO DE PASTAS E ARQUIVOS SENSÍVEIS.'),
(8, 'SEGURANÇA E DADOS', 'MONITORAMENTO DE AMEAÇAS, CIBERSEGURANÇA, FIREWALLS E SERVIÇOS DE BACKUP/RECUPERAÇÃO DE DADOS.'),
(9, 'MANUTENÇÃO PREVENTIVA', 'LIMPEZA INTERNA ,REPARO DE PERIFÉRICOS E RVISÕES PERIÓDICAS.');

-- Tabela: `clausulas_padrao`
DROP TABLE IF EXISTS `clausulas_padrao`;
CREATE TABLE `clausulas_padrao` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `titulo` varchar(150) NOT NULL,
  `conteudo` longtext NOT NULL,
  `ordem` smallint(6) DEFAULT 0,
  `ativo` tinyint(1) DEFAULT 1,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Modelos de cláusulas para contratos';

INSERT INTO `clausulas_padrao` (`id`, `titulo`, `conteudo`, `ordem`, `ativo`, `criado_em`) VALUES
(1, 'DO OBJETO', 'O presente contrato tem por objeto a prestação de serviços de informática pela DiTech, conforme especificado na Ordem de Serviço vinculada.', 1, 1, '2026-02-24 18:55:15'),
(2, 'DAS OBRIGAÇÕES DA DiTech', 'A DiTech compromete-se a executar os serviços contratados com qualidade, dentro do prazo acordado, utilizando técnicos qualificados e peças homologadas.', 2, 1, '2026-02-24 18:55:15'),
(3, 'DAS OBRIGAÇÕES DO CONTRATANTE', 'O CONTRATANTE compromete-se a efetuar o pagamento nas datas acordadas, fornecer acesso ao equipamento e informar corretamente todos os dados necessários à execução dos serviços.', 3, 1, '2026-02-24 18:55:15'),
(4, 'DA GARANTIA', 'Os serviços prestados pela DiTech possuem garantia conforme definido na Ordem de Serviço correspondente, cobrindo defeitos de execução, excluídos danos causados por mau uso, acidentes ou terceiros.', 4, 1, '2026-02-24 18:55:15'),
(5, 'DO SIGILO', 'As partes comprometem-se a manter sigilo sobre informações confidenciais acessadas durante a prestação dos serviços, sob pena das sanções legais cabíveis.', 5, 1, '2026-02-24 18:55:15'),
(6, 'DO FORO', 'As partes elegem o foro da comarca onde a DiTech está sediada para dirimir quaisquer controvérsias decorrentes deste contrato.', 6, 1, '2026-02-24 18:55:15');

-- Tabela: `clientes`
DROP TABLE IF EXISTS `clientes`;
CREATE TABLE `clientes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tipo` enum('PF','PJ') NOT NULL DEFAULT 'PF',
  `nome` varchar(120) DEFAULT NULL,
  `cpf` varchar(14) DEFAULT NULL,
  `rg` varchar(20) DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `razao_social` varchar(150) DEFAULT NULL,
  `nome_fantasia` varchar(150) DEFAULT NULL,
  `cnpj` varchar(18) DEFAULT NULL,
  `inscricao_estadual` varchar(30) DEFAULT NULL,
  `contato_responsavel` varchar(120) DEFAULT NULL COMMENT 'Nome do contato na empresa',
  `telefone` varchar(20) DEFAULT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `cep` varchar(9) DEFAULT NULL,
  `logradouro` varchar(200) DEFAULT NULL,
  `numero` varchar(20) DEFAULT NULL,
  `complemento` varchar(100) DEFAULT NULL,
  `bairro` varchar(100) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `estado` char(2) DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `cpf` (`cpf`),
  UNIQUE KEY `cnpj` (`cnpj`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Clientes PF e PJ da DiTech';

INSERT INTO `clientes` (`id`, `tipo`, `nome`, `cpf`, `rg`, `data_nascimento`, `razao_social`, `nome_fantasia`, `cnpj`, `inscricao_estadual`, `contato_responsavel`, `telefone`, `celular`, `email`, `cep`, `logradouro`, `numero`, `complemento`, `bairro`, `cidade`, `estado`, `observacoes`, `ativo`, `criado_em`, `atualizado_em`) VALUES
(1, 'PF', 'DEMETRIUS TOBIAS', 71023453649, 'M-5-358.422', '1970-02-05', '', '', '', '', '', 35999733844, 35999733844, 'demein@gmail.com', 37440000, 'RUA ARARAQUARA', 93, '', 'JARDIM RECREIO', 'Caxambu', 'MG', 'Clinte para testes do novo sistema DiTech', 1, '2026-02-24 18:47:10', '2026-02-24 18:48:45'),
(2, 'PJ', 'LUNDI SISTEMAS', 25596487000, '', NULL, 'LUNDI SISTEMAS', 'LUNDI SISTEMAS', 25596487000148, '', 'LUIZ', 3533415797, 35997786203, 'lundi@lundi.com.br', 37440000, 'AV. GO. VALADARES', 208, '2º ANDA B', 'CENTROS', 'Caxambu', 'MG', '', 1, '2026-03-02 13:35:02', '2026-03-02 13:35:02');

-- Tabela: `configuracoes_sistema`
DROP TABLE IF EXISTS `configuracoes_sistema`;
CREATE TABLE `configuracoes_sistema` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `chave` varchar(100) NOT NULL COMMENT 'Identificador único do parâmetro',
  `valor` text NOT NULL COMMENT 'Valor do parâmetro',
  `descricao` varchar(255) DEFAULT NULL,
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`)
) ENGINE=InnoDB AUTO_INCREMENT=85 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Configurações gerais do sistema';

INSERT INTO `configuracoes_sistema` (`id`, `chave`, `valor`, `descricao`, `atualizado_em`) VALUES
(1, 'empresa_nome', 'DiTech', 'Nome da empresa', '2026-02-24 18:55:14'),
(2, 'empresa_cnpj', '', 'CNPJ da empresa', '2026-02-24 18:55:14'),
(3, 'empresa_telefone', '(35) 9997-3384', 'Telefone principal', '2026-02-28 12:26:36'),
(4, 'empresa_email', 'demein@gmail.com', 'E-mail de contato', '2026-02-28 12:26:36'),
(5, 'empresa_endereco', '', 'Endereço completo', '2026-02-24 18:55:14'),
(6, 'cor_primaria', '#0d6efd', 'Cor primária do tema', '2026-02-24 18:55:14'),
(7, 'cor_secundaria', '#6c757d', 'Cor secundária do tema', '2026-02-24 18:55:14'),
(8, 'cor_fundo_menu', '#212529', 'Cor de fundo do menu lateral', '2026-02-24 18:55:14'),
(9, 'cor_texto_menu', '#ffffff', 'Cor dos textos do menu', '2026-02-24 18:55:14'),
(10, 'backup_alerta_dias', 3, 'Alertar após N dias sem backup', '2026-02-24 18:55:14'),
(11, 'estoque_minimo_alerta', 1, 'Alertar quando estoque atingir o mínimo', '2026-02-24 18:55:14'),
(12, 'logo_path', 'assets/img/logo_ditech.png', 'Caminho do logotipo', '2026-02-24 18:55:14'),
(15, 'empresa_ie', '', NULL, '2026-02-28 12:26:36'),
(16, 'empresa_im', '', NULL, '2026-02-28 12:26:36'),
(18, 'empresa_celular', '(35) 99973-3844', NULL, '2026-02-28 12:26:36'),
(19, 'empresa_whatsapp', '(35) 99973-3844', NULL, '2026-02-28 12:26:36'),
(21, 'empresa_site', '', NULL, '2026-02-28 12:26:36'),
(22, 'empresa_cep', '37440-000', NULL, '2026-02-28 12:26:36'),
(23, 'empresa_logradouro', 'RUA ARARAQUARA', NULL, '2026-02-28 12:26:36'),
(24, 'empresa_numero', 93, NULL, '2026-02-28 12:26:36'),
(25, 'empresa_complemento', '', NULL, '2026-02-28 12:26:36'),
(26, 'empresa_bairro', 'JARDIM RECREIO', NULL, '2026-02-28 12:26:36'),
(27, 'empresa_cidade', 'Caxambu', NULL, '2026-02-28 12:26:36'),
(28, 'empresa_estado', 'MG', NULL, '2026-02-28 12:26:36'),
(29, 'os_prefixo', '', NULL, '2026-02-28 12:26:36'),
(30, 'os_proximo_numero', '', NULL, '2026-02-28 12:26:36'),
(31, 'venda_prefixo', '', NULL, '2026-02-28 12:26:36'),
(32, 'venda_proximo_numero', '', NULL, '2026-02-28 12:26:36'),
(33, 'contrato_prefixo', '', NULL, '2026-02-28 12:26:36'),
(34, 'contrato_proximo_numero', '', NULL, '2026-02-28 12:26:36'),
(35, 'smtp_host', '', NULL, '2026-02-28 12:26:36'),
(36, 'smtp_porta', '', NULL, '2026-02-28 12:26:36'),
(37, 'smtp_usuario', '', NULL, '2026-02-28 12:26:36'),
(38, 'smtp_de_nome', '', NULL, '2026-02-28 12:26:36'),
(39, 'smtp_criptografia', '', NULL, '2026-02-28 12:26:36'),
(40, 'moeda_simbolo', '', NULL, '2026-02-28 12:26:36'),
(41, 'moeda_decimais', '', NULL, '2026-02-28 12:26:36'),
(42, 'timezone', '', NULL, '2026-02-28 12:26:36'),
(43, 'itens_por_pagina', '', NULL, '2026-02-28 12:26:36'),
(44, 'os_prazo_padrao_dias', '', NULL, '2026-02-28 12:26:36'),
(45, 'garantia_padrao_dias', '', NULL, '2026-02-28 12:26:36'),
(46, 'os_texto_cabecalho', '', NULL, '2026-02-28 12:26:36'),
(47, 'os_texto_rodape', '', NULL, '2026-02-28 12:26:36'),
(48, 'recibo_texto_rodape', '', NULL, '2026-02-28 12:26:36');

-- Tabela: `contas_pagar`
DROP TABLE IF EXISTS `contas_pagar`;
CREATE TABLE `contas_pagar` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `grupo_id` int(10) unsigned DEFAULT NULL COMMENT 'Liga parcelas do mesmo lançamento',
  `descricao` varchar(200) NOT NULL,
  `categoria` varchar(80) DEFAULT NULL COMMENT 'Ex: Aluguel, Telefone, Peças, Salários',
  `fornecedor_id` int(10) unsigned DEFAULT NULL,
  `forma_pagamento_id` int(10) unsigned DEFAULT NULL,
  `valor` decimal(10,2) NOT NULL,
  `valor_pago` decimal(10,2) DEFAULT 0.00,
  `desconto` decimal(10,2) DEFAULT 0.00,
  `juros` decimal(10,2) DEFAULT 0.00,
  `data_emissao` date NOT NULL DEFAULT curdate(),
  `data_vencimento` date NOT NULL,
  `data_pagamento` date DEFAULT NULL,
  `parcela_numero` tinyint(4) DEFAULT 1,
  `parcela_total` tinyint(4) DEFAULT 1,
  `status` enum('aberta','parcial','paga','cancelada','vencida') DEFAULT 'aberta',
  `comprovante` varchar(255) DEFAULT NULL,
  `nota_fiscal` varchar(60) DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fornecedor_id` (`fornecedor_id`),
  KEY `forma_pagamento_id` (`forma_pagamento_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_cp_vencimento` (`data_vencimento`),
  KEY `idx_cp_status` (`status`),
  CONSTRAINT `1` FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `2` FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento` (`id`) ON DELETE SET NULL,
  CONSTRAINT `3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Contas a pagar';

-- (sem dados)

-- Tabela: `contas_receber`
DROP TABLE IF EXISTS `contas_receber`;
CREATE TABLE `contas_receber` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `grupo_id` int(10) unsigned DEFAULT NULL COMMENT 'Liga parcelas do mesmo lançamento',
  `descricao` varchar(200) NOT NULL,
  `origem` enum('os','venda','contrato','outro') DEFAULT 'outro',
  `origem_id` int(10) unsigned DEFAULT NULL COMMENT 'ID do documento de origem',
  `cliente_id` int(10) unsigned DEFAULT NULL,
  `forma_pagamento_id` int(10) unsigned DEFAULT NULL,
  `valor` decimal(10,2) NOT NULL,
  `valor_pago` decimal(10,2) DEFAULT 0.00,
  `desconto` decimal(10,2) DEFAULT 0.00,
  `juros` decimal(10,2) DEFAULT 0.00,
  `data_emissao` date NOT NULL DEFAULT curdate(),
  `data_vencimento` date NOT NULL,
  `data_pagamento` date DEFAULT NULL,
  `parcela_numero` tinyint(4) DEFAULT 1,
  `parcela_total` tinyint(4) DEFAULT 1,
  `status` enum('aberta','parcial','paga','cancelada','vencida') DEFAULT 'aberta',
  `comprovante` varchar(255) DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `usuario_id` int(10) unsigned DEFAULT NULL COMMENT 'Quem lançou',
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `forma_pagamento_id` (`forma_pagamento_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_cr_vencimento` (`data_vencimento`),
  KEY `idx_cr_status` (`status`),
  CONSTRAINT `1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `2` FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento` (`id`) ON DELETE SET NULL,
  CONSTRAINT `3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Contas a receber';

INSERT INTO `contas_receber` (`id`, `grupo_id`, `descricao`, `origem`, `origem_id`, `cliente_id`, `forma_pagamento_id`, `valor`, `valor_pago`, `desconto`, `juros`, `data_emissao`, `data_vencimento`, `data_pagamento`, `parcela_numero`, `parcela_total`, `status`, `comprovante`, `observacoes`, `usuario_id`, `criado_em`, `atualizado_em`) VALUES
(1, NULL, 'Venda VEN20260001', 'outro', NULL, 1, 1, 849.90, 0.00, 0.00, 0.00, '2026-03-02', '2026-03-02', NULL, 1, 1, 'paga', NULL, NULL, 1, '2026-03-02 19:13:55', '2026-03-02 19:13:55'),
(2, NULL, 'Venda VEN202620260002', 'outro', NULL, 1, 1, 850.00, 0.00, 0.00, 0.00, '2026-03-02', '2026-03-02', NULL, 1, 1, 'paga', NULL, NULL, 1, '2026-03-02 19:16:59', '2026-03-02 19:16:59'),
(3, NULL, 'Venda VEN2026202620260003', 'outro', NULL, 1, 1, 850.00, 0.00, 0.00, 0.00, '2026-03-02', '2026-03-02', NULL, 1, 1, 'paga', NULL, NULL, 1, '2026-03-02 19:30:24', '2026-03-02 19:30:24');

-- Tabela: `contratos`
DROP TABLE IF EXISTS `contratos`;
CREATE TABLE `contratos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) NOT NULL COMMENT 'Ex: CT-2025-00001',
  `cliente_id` int(10) unsigned NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `tipo` enum('avulso','mensal','trimestral','semestral','anual') DEFAULT 'avulso',
  `objeto` text NOT NULL COMMENT 'Objeto/escopo do contrato',
  `clausulas` longtext DEFAULT NULL COMMENT 'JSON com cláusulas editáveis',
  `valor_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `descricao` varchar(200) DEFAULT NULL,
  `condicoes` varchar(200) DEFAULT NULL,
  `valor_parcela` decimal(10,2) DEFAULT NULL,
  `num_parcelas` tinyint(4) DEFAULT 1,
  `data_inicio` date NOT NULL,
  `data_fim` date DEFAULT NULL,
  `valor_mensal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `desconto` decimal(10,2) DEFAULT 0.00,
  `data_assinatura` date DEFAULT NULL,
  `tecnico_id` int(10) unsigned DEFAULT NULL,
  `usuario_id` int(10) unsigned NOT NULL COMMENT 'Usuário que criou o contrato',
  `status` enum('rascunho','ativo','encerrado','cancelado','renovado') DEFAULT 'rascunho',
  `os_id` int(10) unsigned DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL COMMENT 'Caminho do PDF gerado',
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `cliente_id` (`cliente_id`),
  KEY `tecnico_id` (`tecnico_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `os_id` (`os_id`),
  CONSTRAINT `1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `2` FOREIGN KEY (`tecnico_id`) REFERENCES `tecnicos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `4` FOREIGN KEY (`os_id`) REFERENCES `ordens_servico` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Contratos de prestação de serviços';

INSERT INTO `contratos` (`id`, `numero`, `cliente_id`, `titulo`, `tipo`, `objeto`, `clausulas`, `valor_total`, `descricao`, `condicoes`, `valor_parcela`, `num_parcelas`, `data_inicio`, `data_fim`, `valor_mensal`, `desconto`, `data_assinatura`, `tecnico_id`, `usuario_id`, `status`, `os_id`, `observacoes`, `pdf_path`, `criado_em`, `atualizado_em`) VALUES
(1, 'CON20260001', 1, 'Formatação e configuração de um computador', 'avulso', 'Formatação e configuração de um computador', NULL, 180.00, 'Formatação, backup e limpeza geal.', 'Pagamento no ato da entrega.', NULL, 1, '2026-02-01', '2026-02-03', 200.00, 20.00, NULL, NULL, 4, 'ativo', NULL, '', NULL, '2026-03-01 16:06:26', '2026-03-02 15:48:52'),
(2, 'CON202620260002', 2, 'Formatação e configuração de um computador', 'mensal', 'Formatação e configuração de um computador', NULL, 200.00, 'Formataçao e configuração da rede e impressora', 'Todo dia 10 de cadas me~es', NULL, 1, '2026-02-01', '2026-02-03', 220.00, 20.00, NULL, NULL, 1, 'ativo', NULL, '', NULL, '2026-03-02 15:39:53', '2026-03-02 15:39:53');

-- Tabela: `fin_contas_bancarias`
DROP TABLE IF EXISTS `fin_contas_bancarias`;
CREATE TABLE `fin_contas_bancarias` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `banco` varchar(100) DEFAULT NULL,
  `agencia` varchar(20) DEFAULT NULL,
  `conta` varchar(30) DEFAULT NULL,
  `saldo_inicial` decimal(15,2) NOT NULL DEFAULT 0.00,
  `saldo_atual` decimal(15,2) NOT NULL DEFAULT 0.00,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Contas bancárias e caixa';

INSERT INTO `fin_contas_bancarias` (`id`, `nome`, `banco`, `agencia`, `conta`, `saldo_inicial`, `saldo_atual`, `ativo`, `criado_em`, `atualizado_em`) VALUES
(1, 'Caixa', 'Caixa Interna', NULL, NULL, 0.00, 0.00, 1, '2026-03-05 08:07:08', '2026-03-05 08:07:08'),
(2, 'Conta Principal', 'Banco do Brasil', NULL, NULL, 0.00, 0.00, 1, '2026-03-05 08:07:08', '2026-03-05 08:07:08'),
(3, 'Nubank', 'Nubank', NULL, NULL, 0.00, 0.00, 1, '2026-03-05 08:07:08', '2026-03-05 08:07:08');

-- Tabela: `fin_fluxo_caixa`
DROP TABLE IF EXISTS `fin_fluxo_caixa`;
CREATE TABLE `fin_fluxo_caixa` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `data` date NOT NULL,
  `tipo` enum('entrada','saida') NOT NULL,
  `valor` decimal(15,2) NOT NULL,
  `descricao` varchar(300) DEFAULT NULL,
  `conta_bancaria_id` int(10) unsigned DEFAULT NULL,
  `origem` enum('receber','pagar','manual') NOT NULL DEFAULT 'manual',
  `origem_id` int(10) unsigned DEFAULT NULL COMMENT 'ID do contas_receber ou contas_pagar que gerou este lançamento',
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_data` (`data`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_origem` (`origem`,`origem_id`),
  KEY `fk_fc_banco` (`conta_bancaria_id`),
  CONSTRAINT `fk_fc_banco` FOREIGN KEY (`conta_bancaria_id`) REFERENCES `fin_contas_bancarias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Fluxo de caixa — gerado automaticamente pelas baixas';

-- (sem dados)

-- Tabela: `fin_historico`
DROP TABLE IF EXISTS `fin_historico`;
CREATE TABLE `fin_historico` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tabela` varchar(60) DEFAULT NULL,
  `registro_id` int(10) unsigned DEFAULT NULL,
  `acao` enum('criado','editado','baixado','cancelado','estornado') NOT NULL,
  `descricao` text DEFAULT NULL,
  `valor` decimal(15,2) DEFAULT 0.00,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tab` (`tabela`,`registro_id`),
  KEY `idx_criado` (`criado_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Log de operações financeiras';

-- (sem dados)

-- Tabela: `formas_pagamento`
DROP TABLE IF EXISTS `formas_pagamento`;
CREATE TABLE `formas_pagamento` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) NOT NULL,
  `tipo` enum('dinheiro','pix','cartao_credito','cartao_debito','boleto','a_prazo','transferencia','outro') NOT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `taxa` decimal(5,2) DEFAULT 0.00 COMMENT 'Taxa em % (ex: 2.50 para cartão)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Formas de pagamento';

INSERT INTO `formas_pagamento` (`id`, `nome`, `tipo`, `ativo`, `taxa`) VALUES
(1, 'Dinheiro', 'dinheiro', 1, 0.00),
(2, 'PIX', 'pix', 1, 0.00),
(3, 'Cartão de Crédito', 'cartao_credito', 1, 0.00),
(4, 'Cartão de Débito', 'cartao_debito', 1, 0.00),
(5, 'Boleto Bancário', 'boleto', 1, 0.00),
(6, 'A Prazo', 'a_prazo', 1, 0.00),
(7, 'Transferência', 'transferencia', 1, 0.00),
(8, 'ENTRADA/30', 'dinheiro', 1, 0.00);

-- Tabela: `fornecedores`
DROP TABLE IF EXISTS `fornecedores`;
CREATE TABLE `fornecedores` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tipo` enum('PF','PJ') NOT NULL,
  `nome` varchar(255) DEFAULT NULL,
  `razao_social` varchar(150) DEFAULT NULL,
  `nome_fantasia` varchar(150) DEFAULT NULL,
  `cnpj` varchar(18) DEFAULT NULL,
  `cpf` varchar(14) DEFAULT NULL,
  `ie` varchar(30) DEFAULT NULL,
  `rg` varchar(10) DEFAULT NULL,
  `contato_responsavel` varchar(120) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `site` varchar(200) DEFAULT NULL,
  `cep` varchar(9) DEFAULT NULL,
  `logradouro` varchar(200) DEFAULT NULL,
  `numero` varchar(20) DEFAULT NULL,
  `complemento` varchar(100) DEFAULT NULL,
  `bairro` varchar(100) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `estado` char(2) DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `nome_exibicao` varchar(255) GENERATED ALWAYS AS (case when `tipo` = 'PJ' then `razao_social` else `nome` end) STORED,
  `cpf_unico` varchar(14) GENERATED ALWAYS AS (case when `tipo` = 'PF' then `cpf` else NULL end) STORED,
  `cnpj_unico` varchar(18) GENERATED ALWAYS AS (case when `tipo` = 'PJ' then `cnpj` else NULL end) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cpf` (`cpf`),
  UNIQUE KEY `uniq_cnpj` (`cnpj`),
  UNIQUE KEY `uniq_cpf_pf` (`cpf_unico`),
  UNIQUE KEY `uniq_cnpj_pj` (`cnpj_unico`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Fornecedores de peças e equipamentos';

INSERT INTO `fornecedores` (`id`, `tipo`, `nome`, `razao_social`, `nome_fantasia`, `cnpj`, `cpf`, `ie`, `rg`, `contato_responsavel`, `telefone`, `celular`, `email`, `site`, `cep`, `logradouro`, `numero`, `complemento`, `bairro`, `cidade`, `estado`, `observacoes`, `ativo`, `criado_em`, `atualizado_em`, `nome_exibicao`, `cpf_unico`, `cnpj_unico`) VALUES
(1, 'PJ', '', 'PICHAU INFORMÁTICA', 'PICHAU INFORMÁTICA', 9376495000122, NULL, '', '', 'PICHAU INFORMÁTICA', '(47) 3305-5150', '', 'sac@pichau.com.br', '', 89219731, 'Avenida Santos Dumont', 7199, '', 'Zona Industrial Norte', 'Joinville', 'SC', 'Preços e condições de pagamento exclusivos para compras via internet e podem variar nas lojas físicas', 1, '2026-02-28 12:28:39', '2026-02-28 12:53:00', 'PICHAU INFORMÁTICA', NULL, 9376495000122),
(2, 'PJ', 'DONATEC INFORMATICA', 'DONATEC INFORMATICA', 'DONATEC INFORMATICA', 39824874000107, 71023453649, '', 'm5358422', '', '(62) 3602-2275', '', 'contato@donatec.com.br', 'https://www.donatec.com.br/', 74265040, 'Avenida C4', 931, 'Sala 203 B', 'Bro Jardim America', 'Goiânia', 'GO', 'DONATEC COMERCIO E CONSULTORIA EM EQUIPAMENTOS TECNOLOGICOS LTDA', 1, '2026-02-28 12:03:00', '2026-03-07 21:27:32', 'DONATEC INFORMATICA', NULL, 39824874000107),
(4, 'PJ', '', 'OFICINA DOS BITS', 'OFICINA DOS BITS', 2593449000136, NULL, '062.780.746.0090', '', '', '(31) 3282-0082', '(31) 32820-082', 'vendas@oficinadosbits.com.br', 'https://www.oficinadosbits.com.br/', 30112020, 'Av. Getulio Vargas', 446, '', 'Funcionários', 'Belo Horizonte', 'MG', '12x  sem juros ou com 10% OFF no PIX', 1, '2026-02-28 12:53:07', '2026-02-28 11:56:16', 'OFICINA DOS BITS', NULL, 2593449000136),
(5, 'PJ', '', 'KABUM', 'KABUM', 5570714000159, '', '', '', '', '', '', 'vendas@kabum.com.br', 'HTTPS://WWW.KABUM.COM.BR/', 13480010, 'Rua Carlos Gomes', 1321, '9º ANDAR', 'Centro', 'Limeira', 'SP', 'À VISTA NO PIX COM 15% DE DESCONTO, EM ATÉ 10X SEM JUROS\r\nOU 1X COM 10% DE DESCONTO  NO CARTÃO. FALE CONOSCO VIA CHAT OU PELO EMAIL', 1, '2026-03-07 21:32:31', '2026-03-07 21:32:31', 'KABUM', NULL, 5570714000159);

-- Tabela: `logs_sistema`
DROP TABLE IF EXISTS `logs_sistema`;
CREATE TABLE `logs_sistema` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `login` varchar(60) DEFAULT NULL COMMENT 'Login tentado',
  `ip` varchar(45) NOT NULL,
  `acao` varchar(60) NOT NULL COMMENT 'login_ok, login_erro, logout, senha_alterada...',
  `detalhes` text DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Log de acessos e ações de auditoria';

INSERT INTO `logs_sistema` (`id`, `usuario_id`, `login`, `ip`, `acao`, `detalhes`, `criado_em`) VALUES
(1, 1, 'admin', '::1', 'login_ok', '', '2026-02-24 18:44:20'),
(2, 1, 'admin', '::1', 'login_ok', '', '2026-02-28 09:35:14'),
(3, 1, 'admin', '::1', 'login_ok', '', '2026-02-28 12:01:03'),
(4, 1, 'admin', '::1', 'logout', 'manual', '2026-02-28 12:01:36'),
(5, 1, 'admin', '::1', 'login_ok', '', '2026-02-28 12:01:41'),
(6, 1, 'admin', '::1', 'logout', 'timeout', '2026-02-28 12:44:57'),
(7, 1, 'admin', '::1', 'login_ok', '', '2026-02-28 12:45:09'),
(8, 1, 'admin', '::1', 'logout', 'timeout', '2026-02-28 12:50:24'),
(9, 1, 'admin', '::1', 'login_ok', '', '2026-02-28 12:50:35'),
(10, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-01 11:45:39');

-- Tabela: `log_acesso`
DROP TABLE IF EXISTS `log_acesso`;
CREATE TABLE `log_acesso` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `login` varchar(60) DEFAULT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '0.0.0.0',
  `acao` varchar(60) NOT NULL,
  `detalhes` text DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=96 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

INSERT INTO `log_acesso` (`id`, `usuario_id`, `login`, `ip`, `acao`, `detalhes`, `criado_em`) VALUES
(1, 1, 'admin', '::1', 'login_ok', '', '2026-03-01 15:45:05'),
(2, 1, 'admin', '::1', 'login_ok', '', '2026-03-01 15:46:18'),
(3, 1, 'admin', '::1', 'logout', 'manual', '2026-03-01 15:54:37'),
(4, 4, 'demein', '::1', 'login_ok', '', '2026-03-01 15:58:22'),
(5, 1, 'admin@ditech.com.br', '::1', 'login_erro', 'Senha incorreta', '2026-03-02 07:32:59'),
(6, 1, 'admin', '::1', 'login_erro', 'Senha incorreta', '2026-03-02 07:33:14'),
(7, 1, 'admin', '::1', 'login_erro', 'Senha incorreta', '2026-03-02 07:33:35'),
(8, 1, 'admin', '::1', 'login_erro', 'Senha incorreta', '2026-03-02 07:33:59'),
(9, 4, 'demein', '::1', 'login_ok', '', '2026-03-02 07:34:08'),
(10, 4, 'demein', '::1', 'logout', 'timeout', '2026-03-02 08:12:33'),
(11, 4, 'demein', '::1', 'login_ok', '', '2026-03-02 08:12:43'),
(12, 1, 'admin', '::1', 'login_erro', 'Senha incorreta', '2026-03-02 11:14:01'),
(13, 1, 'admin', '::1', 'login_erro', 'Senha incorreta', '2026-03-02 11:14:05'),
(14, 1, 'admin', '::1', 'login_erro', 'Senha incorreta', '2026-03-02 11:14:47'),
(15, 1, 'admin', '::1', 'login_ok', '', '2026-03-02 11:20:53'),
(16, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-02 13:17:40'),
(17, 1, 'admin', '::1', 'login_ok', '', '2026-03-02 13:17:48'),
(18, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-02 14:19:49'),
(19, 1, 'admin', '::1', 'login_ok', '', '2026-03-02 14:19:56'),
(20, 1, 'admin', '::1', 'login_ok', '', '2026-03-02 16:51:35'),
(21, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-02 08:07:48'),
(22, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-02 08:10:51'),
(23, 1, 'admin', '::1', 'login_ok', '', '2026-03-02 19:05:28'),
(24, 1, 'admin', '::1', 'login_ok', '', '2026-03-02 19:06:10'),
(25, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-03 07:10:47'),
(26, 1, 'admin', '::1', 'login_erro', 'Senha incorreta', '2026-03-03 07:10:51'),
(27, 1, 'admin', '::1', 'login_ok', '', '2026-03-03 07:13:05'),
(28, 1, 'admin', '::1', 'login_ok', '', '2026-03-03 08:03:37'),
(29, 1, 'admin', '::1', 'login_ok', '', '2026-03-04 07:24:17'),
(30, 1, 'admin', '::1', 'login_ok', '', '2026-03-04 08:00:11'),
(31, 1, 'admin', '::1', 'login_ok', '', '2026-03-04 21:41:50'),
(32, 1, 'admin', '::1', 'login_ok', '', '2026-03-04 21:42:48'),
(33, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-05 07:18:04'),
(34, 1, 'admin', '::1', 'login_ok', '', '2026-03-05 07:18:08'),
(35, 1, 'admin', '::1', 'login_ok', '', '2026-03-05 07:18:19'),
(36, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-05 08:12:56'),
(37, 1, 'admin', '::1', 'login_ok', '', '2026-03-05 08:12:59'),
(38, 1, 'admin', '::1', 'logout', 'manual', '2026-03-05 08:13:20'),
(39, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-05 08:13:30'),
(40, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-05 08:14:34'),
(41, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-05 08:15:06'),
(42, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-05 07:22:33'),
(43, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-05 07:22:38'),
(44, 1, 'admin', '::1', 'login_ok', '', '2026-03-05 07:37:49'),
(45, 1, 'admin', '::1', 'logout', 'manual', '2026-03-05 07:37:57'),
(46, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-05 07:38:06'),
(47, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-05 07:38:39'),
(48, 4, 'DEMEIN', '::1', 'login_erro', 'Senha incorreta', '2026-03-05 07:55:40'),
(49, 4, 'DEMEIN', '::1', 'login_ok', '', '2026-03-05 07:56:00'),
(50, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-05 07:59:30'),
(51, 1, 'admin', '::1', 'login_ok', '', '2026-03-05 07:59:36'),
(52, 4, 'DEMEIN', '::1', 'login_ok', '', '2026-03-07 08:12:50'),
(53, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-07 08:13:36'),
(54, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-07 08:13:45'),
(55, 4, 'demein', '::1', 'login_erro', 'Senha incorreta', '2026-03-07 08:13:57'),
(56, 1, 'admin', '::1', 'login_ok', '', '2026-03-07 08:14:35'),
(57, 4, 'demein', '::1', 'logout', 'timeout', '2026-03-07 08:57:22'),
(58, 4, 'DEMEIN', '::1', 'login_ok', '', '2026-03-07 08:57:25'),
(59, 4, 'demein', '192.168.2.100', 'login_erro', 'Senha incorreta', '2026-03-07 21:08:27'),
(60, 1, 'admin', '192.168.2.100', 'login_ok', '', '2026-03-07 21:08:42'),
(61, 1, 'admin', '192.168.2.100', 'login_ok', '', '2026-03-07 21:10:12'),
(62, 1, 'admin', '127.0.0.1', 'login_erro', 'Senha incorreta', '2026-03-07 21:54:37'),
(63, 1, 'admin', '::1', 'login_ok', '', '2026-03-07 21:12:55'),
(64, 4, 'DEMEIN', '::1', 'login_ok', '', '2026-03-07 21:34:23'),
(65, 4, 'DEMEIN', '::1', 'login_ok', '', '2026-03-08 17:43:34'),
(66, 4, 'demein', '::1', 'logout', 'timeout', '2026-03-08 18:25:41'),
(67, 4, 'DEMEIN', '::1', 'login_ok', '', '2026-03-08 18:25:45'),
(68, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-09 07:52:34'),
(69, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 07:52:40'),
(70, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-09 08:58:44'),
(71, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 08:59:11'),
(72, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-09 09:31:36'),
(73, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 09:31:41'),
(74, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-09 10:13:39'),
(75, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 10:13:44'),
(76, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-09 11:14:06'),
(77, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 11:14:11'),
(78, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-09 13:07:29'),
(79, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 13:07:33'),
(80, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-09 13:43:01'),
(81, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 13:43:05'),
(82, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 16:31:58'),
(83, 1, 'admin', '::1', 'logout', 'manual', '2026-03-09 16:54:49'),
(84, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 16:55:11'),
(85, 1, 'admin', '::1', 'logout', 'manual', '2026-03-09 16:55:17'),
(86, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 17:00:13'),
(87, 1, 'admin', '::1', 'logout', 'manual', '2026-03-09 17:00:16'),
(88, 1, 'admin', '::1', 'login_ok', '', '2026-03-09 17:00:21'),
(89, 1, 'admin', '::1', 'logout', 'manual', '2026-03-09 17:05:00'),
(90, 5, 'ian', '::1', 'login_ok', '', '2026-03-09 17:05:12'),
(91, 1, 'admin', '::1', 'login_ok', '', '2026-03-10 07:19:20'),
(92, 1, 'admin', '::1', 'login_ok', '', '2026-03-10 10:31:56'),
(93, 1, 'admin', '::1', 'login_ok', '', '2026-03-10 16:01:24'),
(94, 1, 'admin', '::1', 'logout', 'timeout', '2026-03-10 16:33:21'),
(95, 1, 'admin', '::1', 'login_ok', '', '2026-03-10 16:33:25');

-- Tabela: `movimentacoes_estoque`
DROP TABLE IF EXISTS `movimentacoes_estoque`;
CREATE TABLE `movimentacoes_estoque` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `produto_id` int(10) unsigned NOT NULL,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `tipo` enum('entrada','saida','ajuste','devolucao') NOT NULL,
  `quantidade` decimal(10,2) NOT NULL,
  `saldo_anterior` decimal(10,2) NOT NULL,
  `saldo_posterior` decimal(10,2) NOT NULL,
  `preco_unitario` decimal(10,2) DEFAULT NULL,
  `documento` varchar(80) DEFAULT NULL COMMENT 'Nota fiscal, nº OS, nº Venda...',
  `observacao` text DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`),
  CONSTRAINT `2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Movimentações de estoque';

INSERT INTO `movimentacoes_estoque` (`id`, `produto_id`, `usuario_id`, `tipo`, `quantidade`, `saldo_anterior`, `saldo_posterior`, `preco_unitario`, `documento`, `observacao`, `criado_em`) VALUES
(1, 1, 1, 'saida', 1.00, 9.00, 8.00, NULL, 'Venda VEN20260001', 'Venda PDV VEN20260001', '2026-03-02 19:13:55'),
(2, 1, 1, 'saida', 1.00, 8.00, 7.00, NULL, 'Venda VEN202620260002', 'Venda PDV VEN202620260002', '2026-03-02 19:16:59'),
(3, 1, 1, 'saida', 1.00, 7.00, 6.00, NULL, 'Venda VEN2026202620260003', 'Venda PDV VEN2026202620260003', '2026-03-02 19:30:24');

-- Tabela: `notificacoes`
DROP TABLE IF EXISTS `notificacoes`;
CREATE TABLE `notificacoes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int(10) unsigned DEFAULT NULL COMMENT 'NULL = para todos os usuários',
  `tipo` enum('agendamento','conta_vencer','conta_vencida','estoque_baixo','backup','os_atraso','sistema','outro') NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `mensagem` text NOT NULL,
  `link` varchar(255) DEFAULT NULL COMMENT 'URL de ação rápida',
  `lida` tinyint(1) DEFAULT 0,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_usuario` (`usuario_id`,`lida`),
  CONSTRAINT `1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Notificações e alertas internos';

INSERT INTO `notificacoes` (`id`, `usuario_id`, `tipo`, `titulo`, `mensagem`, `link`, `lida`, `criado_em`) VALUES
(1, 4, 'os_atraso', '⏰ OS Atrasada — OS20260001', 'A OS #OS20260001 do cliente DEMETRIUS TOBIAS está atrasada há 2 dia(s). Previsão era 05/03/2026.', '/os/ver.php?id=1', 0, '2026-03-07 08:12:50'),
(2, 1, 'os_atraso', '⏰ OS Atrasada — OS20260001', 'A OS #OS20260001 do cliente DEMETRIUS TOBIAS está atrasada há 2 dia(s). Previsão era 05/03/2026.', '/os/ver.php?id=1', 0, '2026-03-07 08:14:37');

-- Tabela: `ordens_servico`
DROP TABLE IF EXISTS `ordens_servico`;
CREATE TABLE `ordens_servico` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) NOT NULL COMMENT 'Número legível da OS (ex: OS-2025-00001)',
  `cliente_id` int(10) unsigned NOT NULL,
  `tecnico_id` int(10) unsigned DEFAULT NULL,
  `usuario_abertura_id` int(10) unsigned NOT NULL COMMENT 'Usuário que abriu a OS',
  `usuario_fechamento_id` int(10) unsigned DEFAULT NULL,
  `equipamento_tipo` varchar(80) DEFAULT NULL COMMENT 'Notebook, Desktop, Impressora...',
  `equipamento_marca` varchar(60) DEFAULT NULL,
  `equipamento_modelo` varchar(100) DEFAULT NULL,
  `equipamento_serie` varchar(80) DEFAULT NULL,
  `equipamento_cor` text DEFAULT NULL COMMENT 'Acessórios entregues, estado geral',
  `acessorios` varchar(100) DEFAULT NULL,
  `condicao_entrada` varchar(100) DEFAULT NULL,
  `senha_equipamento` varchar(50) DEFAULT '0',
  `problema_relatado` text NOT NULL COMMENT 'Descrição do cliente sobre o problema',
  `diagnostico_tecnico` text DEFAULT NULL,
  `servicos_executados` text DEFAULT NULL,
  `observacoes_internas` text DEFAULT NULL COMMENT 'Notas internas (não aparecem no PDF do cliente)',
  `data_abertura` datetime NOT NULL DEFAULT current_timestamp(),
  `data_previsao` date DEFAULT NULL,
  `data_inicio` datetime DEFAULT NULL,
  `data_conclusao` datetime DEFAULT NULL,
  `data_entrega` datetime DEFAULT NULL COMMENT 'Data real de entrega ao cliente',
  `status` enum('aberta','em_andamento','aguardando_peca','aguardando_aprovacao','finalizada','cancelada','entregue') NOT NULL DEFAULT 'aberta',
  `prioridade` enum('baixa','normal','alta','urgente') DEFAULT 'normal',
  `valor_servicos` decimal(10,2) DEFAULT 0.00,
  `valor_produtos` decimal(20,2) DEFAULT 0.00,
  `valor_pecas` decimal(10,2) DEFAULT 0.00,
  `valor_desconto` decimal(10,2) DEFAULT 0.00,
  `valor_total` decimal(10,2) DEFAULT 0.00,
  `garantia_dias` smallint(6) DEFAULT NULL,
  `data_garantia_expira` date DEFAULT NULL,
  `cliente_assinou` tinyint(1) DEFAULT 0,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `usuario_abertura_id` (`usuario_abertura_id`),
  KEY `usuario_fechamento_id` (`usuario_fechamento_id`),
  KEY `idx_os_status` (`status`),
  KEY `idx_os_cliente` (`cliente_id`),
  KEY `idx_os_tecnico` (`tecnico_id`),
  KEY `idx_os_abertura` (`data_abertura`),
  CONSTRAINT `1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `2` FOREIGN KEY (`tecnico_id`) REFERENCES `tecnicos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `3` FOREIGN KEY (`usuario_abertura_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `4` FOREIGN KEY (`usuario_fechamento_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Ordens de Serviço';

INSERT INTO `ordens_servico` (`id`, `numero`, `cliente_id`, `tecnico_id`, `usuario_abertura_id`, `usuario_fechamento_id`, `equipamento_tipo`, `equipamento_marca`, `equipamento_modelo`, `equipamento_serie`, `equipamento_cor`, `acessorios`, `condicao_entrada`, `senha_equipamento`, `problema_relatado`, `diagnostico_tecnico`, `servicos_executados`, `observacoes_internas`, `data_abertura`, `data_previsao`, `data_inicio`, `data_conclusao`, `data_entrega`, `status`, `prioridade`, `valor_servicos`, `valor_produtos`, `valor_pecas`, `valor_desconto`, `valor_total`, `garantia_dias`, `data_garantia_expira`, `cliente_assinou`, `criado_em`, `atualizado_em`) VALUES
(1, 'OS20260001', 1, 1, 1, NULL, '', 'DELL', 'AMD RYZEN', '', 'SEM ACERRIOS', NULL, NULL, '', 'COMPUTADOR ESTÁ COM MUITO BARULHO', NULL, NULL, 'VERIFICAR OS COOLER', '2026-03-03 07:40:23', '2026-03-05', NULL, '2026-03-08 18:27:11', NULL, 'finalizada', 'baixa', 150.00, 0.00, 0.00, 0.00, 150.00, 90, NULL, 0, '2026-03-03 07:40:23', '2026-03-08 18:27:11'),
(2, 'OS202620260002', 1, 1, 1, NULL, 'NOTBOOK', 'DELL', 'AMD RYZEN', '', 'SEM ACERRIOS', NULL, NULL, '', 'EQUIPAMENTO NÃO LIGA, MESMO ESTANDO NA BATERIA', NULL, NULL, 'VERIFICAR MOTIVOS DE NÃO ESTAR LIGANDO', '2026-03-03 07:40:48', '2026-03-05', NULL, '2026-03-05 08:13:47', NULL, 'finalizada', 'normal', 0.00, 0.00, 0.00, 0.00, 0.00, 90, NULL, 0, '2026-03-03 07:40:48', '2026-03-05 08:13:47'),
(3, 'OS2026202620260003', 1, 1, 1, NULL, 'HD EXTERNO', 'DELL', '', '', 'SEM ACESSORIOS', NULL, NULL, '', 'HD NÃO FAZ LEITURA', NULL, NULL, '', '2026-03-04 21:48:45', '2026-03-10', NULL, NULL, NULL, 'aberta', 'normal', 150.00, 0.00, 0.00, 0.00, 150.00, 90, NULL, 0, '2026-03-04 21:48:45', '2026-03-05 08:16:10');

-- Tabela: `os_historico`
DROP TABLE IF EXISTS `os_historico`;
CREATE TABLE `os_historico` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `os_id` int(10) unsigned NOT NULL,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `status_anterior` varchar(30) DEFAULT NULL,
  `status_novo` varchar(30) DEFAULT NULL,
  `descricao` text NOT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `os_id` (`os_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `1` FOREIGN KEY (`os_id`) REFERENCES `ordens_servico` (`id`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Histórico de atendimentos e mudanças de status da OS';

INSERT INTO `os_historico` (`id`, `os_id`, `usuario_id`, `status_anterior`, `status_novo`, `descricao`, `criado_em`) VALUES
(1, 1, 1, NULL, 'aberta', 'OS aberta por Administrador DiTech', '2026-03-03 07:40:23'),
(2, 2, 1, NULL, 'aberta', 'OS aberta por Administrador DiTech', '2026-03-03 07:40:48'),
(3, 3, 1, NULL, 'aberta', 'OS aberta por Administrador DiTech', '2026-03-04 21:48:45'),
(4, 3, 1, 'aberta', 'aberta', 'OS editada por Administrador DiTech', '2026-03-05 08:11:15'),
(5, 2, 1, 'aberta', 'aberta', 'OS editada por Administrador DiTech', '2026-03-05 08:13:23'),
(6, 2, 1, 'aberta', 'em_andamento', 'Status alterado por Administrador DiTech', '2026-03-05 08:13:33'),
(7, 2, 1, 'em_andamento', 'finalizada', 'Status alterado por Administrador DiTech', '2026-03-05 08:13:47'),
(8, 1, 1, 'aberta', 'aberta', 'OS editada por Administrador DiTech', '2026-03-05 08:15:18'),
(9, 3, 1, 'aberta', 'aberta', 'OS editada por Administrador DiTech', '2026-03-05 08:16:10'),
(10, 1, 4, 'aberta', 'em_andamento', 'Status alterado por DEMETRIUS TOBIAS', '2026-03-08 18:27:08'),
(11, 1, 4, 'em_andamento', 'finalizada', 'Status alterado por DEMETRIUS TOBIAS', '2026-03-08 18:27:11');

-- Tabela: `os_produtos`
DROP TABLE IF EXISTS `os_produtos`;
CREATE TABLE `os_produtos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `os_id` int(10) unsigned NOT NULL,
  `produto_id` int(10) unsigned NOT NULL,
  `descricao` varchar(200) DEFAULT NULL,
  `quantidade` decimal(8,2) NOT NULL DEFAULT 1.00,
  `valor_unitario` decimal(10,2) NOT NULL,
  `desconto` decimal(10,2) DEFAULT 0.00,
  `valor_total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `os_id` (`os_id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `1` FOREIGN KEY (`os_id`) REFERENCES `ordens_servico` (`id`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Produtos/peças utilizados em uma OS';

-- (sem dados)

-- Tabela: `os_servicos`
DROP TABLE IF EXISTS `os_servicos`;
CREATE TABLE `os_servicos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `os_id` int(10) unsigned NOT NULL,
  `servico_id` int(10) unsigned NOT NULL,
  `descricao` text DEFAULT NULL COMMENT 'Descrição customizada para essa OS',
  `quantidade` decimal(8,2) DEFAULT 1.00,
  `valor_unitario` decimal(10,2) NOT NULL,
  `desconto` decimal(10,2) DEFAULT 0.00,
  `valor_total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `os_id` (`os_id`),
  KEY `servico_id` (`servico_id`),
  CONSTRAINT `1` FOREIGN KEY (`os_id`) REFERENCES `ordens_servico` (`id`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`servico_id`) REFERENCES `servicos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Serviços de uma OS';

INSERT INTO `os_servicos` (`id`, `os_id`, `servico_id`, `descricao`, `quantidade`, `valor_unitario`, `desconto`, `valor_total`) VALUES
(2, 2, 1, NULL, 1.00, 0.00, 0.00, 0.00),
(3, 1, 1, NULL, 1.00, 150.00, 0.00, 150.00),
(4, 3, 1, NULL, 1.00, 150.00, 0.00, 150.00);

-- Tabela: `pagamentos_os`
DROP TABLE IF EXISTS `pagamentos_os`;
CREATE TABLE `pagamentos_os` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `os_id` int(10) unsigned NOT NULL,
  `conta_receber_id` int(10) unsigned DEFAULT NULL,
  `forma_pagamento_id` int(10) unsigned NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `parcelas` tinyint(4) DEFAULT 1,
  `observacao` varchar(200) DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `os_id` (`os_id`),
  KEY `conta_receber_id` (`conta_receber_id`),
  KEY `forma_pagamento_id` (`forma_pagamento_id`),
  CONSTRAINT `1` FOREIGN KEY (`os_id`) REFERENCES `ordens_servico` (`id`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`conta_receber_id`) REFERENCES `contas_receber` (`id`) ON DELETE SET NULL,
  CONSTRAINT `3` FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Pagamentos vinculados a uma OS (múltiplas formas)';

-- (sem dados)

-- Tabela: `pagamentos_pagar`
DROP TABLE IF EXISTS `pagamentos_pagar`;
CREATE TABLE `pagamentos_pagar` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` int(10) unsigned NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `data_pagamento` date NOT NULL,
  `forma_pagamento_id` int(10) unsigned DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_pag_conta` (`conta_id`) USING BTREE,
  KEY `fk_pag_forma_pagar` (`forma_pagamento_id`),
  CONSTRAINT `fk_pag_conta_pagar` FOREIGN KEY (`conta_id`) REFERENCES `contas_pagar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pag_forma_pagar` FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Histórico de pagamentos das contas a pagar';

-- (sem dados)

-- Tabela: `pagamentos_receber`
DROP TABLE IF EXISTS `pagamentos_receber`;
CREATE TABLE `pagamentos_receber` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `conta_id` int(10) unsigned NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `data_pagamento` date NOT NULL,
  `forma_pagamento_id` int(10) unsigned DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `usuario_id` int(10) unsigned DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_conta` (`conta_id`),
  KEY `idx_forma_pagamento` (`forma_pagamento_id`),
  KEY `idx_usuario` (`usuario_id`),
  CONSTRAINT `fk_pag_receber_conta` FOREIGN KEY (`conta_id`) REFERENCES `contas_receber` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pag_receber_forma` FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pag_receber_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- (sem dados)

-- Tabela: `pagamentos_venda`
DROP TABLE IF EXISTS `pagamentos_venda`;
CREATE TABLE `pagamentos_venda` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `venda_id` int(10) unsigned NOT NULL,
  `conta_receber_id` int(10) unsigned DEFAULT NULL,
  `forma_pagamento_id` int(10) unsigned NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `parcelas` tinyint(4) DEFAULT 1,
  `observacao` varchar(200) DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `venda_id` (`venda_id`),
  KEY `conta_receber_id` (`conta_receber_id`),
  KEY `forma_pagamento_id` (`forma_pagamento_id`),
  CONSTRAINT `1` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`conta_receber_id`) REFERENCES `contas_receber` (`id`) ON DELETE SET NULL,
  CONSTRAINT `3` FOREIGN KEY (`forma_pagamento_id`) REFERENCES `formas_pagamento` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Pagamentos vinculados a uma venda (múltiplas formas)';

-- (sem dados)

-- Tabela: `perfis_acesso`
DROP TABLE IF EXISTS `perfis_acesso`;
CREATE TABLE `perfis_acesso` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Perfis de acesso dos usuários';

INSERT INTO `perfis_acesso` (`id`, `nome`, `descricao`, `criado_em`) VALUES
(1, 'Administrador', 'Acesso total ao sistema', '2026-02-24 18:55:14'),
(2, 'Gerente', 'Acesso a relatórios e financeiro, sem manutenção do sistema', '2026-02-24 18:55:14'),
(3, 'Técnico', 'Acesso a OS, agendamentos e clientes', '2026-02-24 18:55:14'),
(4, 'Atendente', 'Abertura de OS e cadastro de clientes', '2026-02-24 18:55:14'),
(5, 'Financeiro', 'Acesso restrito ao módulo financeiro', '2026-02-24 18:55:14');

-- Tabela: `permissoes`
DROP TABLE IF EXISTS `permissoes`;
CREATE TABLE `permissoes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `perfil_id` int(10) unsigned NOT NULL,
  `modulo` varchar(60) NOT NULL COMMENT 'Ex: clientes, os, financeiro, relatorios...',
  `visualizar` tinyint(1) DEFAULT 0,
  `criar` tinyint(1) DEFAULT 0,
  `editar` tinyint(1) DEFAULT 0,
  `excluir` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `perfil_id` (`perfil_id`),
  CONSTRAINT `1` FOREIGN KEY (`perfil_id`) REFERENCES `perfis_acesso` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Permissões por módulo e perfil';

-- (sem dados)

-- Tabela: `produtos`
DROP TABLE IF EXISTS `produtos`;
CREATE TABLE `produtos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `categoria_id` int(10) unsigned NOT NULL,
  `fornecedor_id` int(10) unsigned DEFAULT NULL,
  `unidade_medida_id` int(10) unsigned DEFAULT NULL,
  `codigo` varchar(50) NOT NULL COMMENT 'Código interno / SKU',
  `codigo_barras` varchar(50) DEFAULT NULL,
  `nome` varchar(150) NOT NULL,
  `marca` varchar(50) DEFAULT NULL,
  `modelo` varchar(100) DEFAULT NULL,
  `descricao` text DEFAULT NULL,
  `unidade` varchar(20) DEFAULT 'UN' COMMENT 'UN, CX, M, KG...',
  `preco_custo` decimal(10,2) DEFAULT 0.00,
  `preco_venda` decimal(10,2) NOT NULL DEFAULT 0.00,
  `margem_lucro` decimal(5,2) DEFAULT NULL COMMENT 'Margem em %',
  `estoque_atual` decimal(10,2) DEFAULT 0.00,
  `estoque_minimo` decimal(10,2) DEFAULT 1.00 COMMENT 'Gatilho de alerta de estoque baixo',
  `estoque_maximo` decimal(10,2) DEFAULT NULL,
  `localizacao` varchar(80) DEFAULT NULL COMMENT 'Prateleira / gaveta',
  `ativo` tinyint(1) DEFAULT 1,
  `imagem` varchar(255) DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `categoria_id` (`categoria_id`),
  KEY `fornecedor_id` (`fornecedor_id`),
  KEY `unidade_medida_id` (`unidade_medida_id`) USING BTREE,
  CONSTRAINT `1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_produto` (`id`),
  CONSTRAINT `2` FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `3` FOREIGN KEY (`unidade_medida_id`) REFERENCES `unidades_medida` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Produtos em estoque';

INSERT INTO `produtos` (`id`, `categoria_id`, `fornecedor_id`, `unidade_medida_id`, `codigo`, `codigo_barras`, `nome`, `marca`, `modelo`, `descricao`, `unidade`, `preco_custo`, `preco_venda`, `margem_lucro`, `estoque_atual`, `estoque_minimo`, `estoque_maximo`, `localizacao`, `ativo`, `imagem`, `criado_em`, `atualizado_em`) VALUES
(1, 1, 1, 1, 8921985264780, '', 'Processador AMD Ryzen 5 5600GT, 6-Core', 'AMD', 'Ryzen 5 5600GT', 'Processador AMD Ryzen 5 5600GT, 6-Core, 12-Threads, 3.6GHz (4.6GHz Turbo), Cache 19MB, AM4, 100-100001488BOX', 'UN', 600.00, 850.00, NULL, 7.00, 5.00, NULL, 'Prateleira A2', 1, NULL, '2026-02-28 12:10:43', '2026-03-07 21:48:46'),
(2, 1, 1, 1, '', '', 'MEMÓRIA RAM HUSKY IMPULSE DDR4', 'HUSKY', 'HRM001163222PT', 'MEMÓRIA RAM HUSKY IMPULSE, 16GB, 3200MHZ, DDR4, CL22, PRETO', 'UN', 600.00, 799.00, NULL, 10.00, 5.00, NULL, '', 1, NULL, '2026-03-07 21:24:11', '2026-03-07 21:24:11'),
(3, 5, 1, 7, '7ZP2B22', '', 'FONTE MAG A650BN, 650W, 80 PLUS BRONZE', 'MSI', '650W, 80 PLUS BRONZE', 'ARQUITETURA DE 650W COM PFC ATIVO PARA PERFORMANCE SUPERIOR. DESIGN DE CIRCUITO DC PARA DC QUE FUNCIONA EM TIPOS DE SISTEMAS VARIADO.', 'UN', 200.00, 350.00, NULL, 10.00, 5.00, NULL, '', 1, NULL, '2026-03-08 17:44:47', '2026-03-08 17:50:39');

-- Tabela: `servicos`
DROP TABLE IF EXISTS `servicos`;
CREATE TABLE `servicos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `categoria_id` int(10) unsigned NOT NULL,
  `nome` varchar(150) NOT NULL,
  `descricao` text DEFAULT NULL,
  `valor` decimal(10,2) NOT NULL DEFAULT 0.00,
  `duracao_estimada` smallint(6) DEFAULT NULL COMMENT 'Prazo padrão de execução em dias',
  `garantia_dias` smallint(6) DEFAULT NULL COMMENT 'Dias de garantia do serviço',
  `ativo` tinyint(1) DEFAULT 1,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`),
  CONSTRAINT `1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_servico` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Catálogo de serviços';

INSERT INTO `servicos` (`id`, `categoria_id`, `nome`, `descricao`, `valor`, `duracao_estimada`, `garantia_dias`, `ativo`, `criado_em`, `atualizado_em`) VALUES
(1, 2, 'FORMATAÇÃO E INSTALAÇÃO WINDOWS 11', 'FORMATAÇÃO, INSTALAÇÃO WINDOWS 10/11,OFFICCE, ANTIVIRUS, ETC.', 150.00, 60, 30, 1, '2026-03-03 07:15:04', '2026-03-05 08:14:59'),
(2, 3, 'GESTÃO DE REDES E SERVIDORES', 'MONITORAMENTO, CONFIGURAÇÃO DE SERVIDORES, ROTEADORES E SWITCHES PARA GARANTIR CONECTIVIDADE.', 120.00, 120, 30, 1, '2026-03-07 08:16:21', '2026-03-07 08:19:43'),
(3, 6, 'SUPORTE TÉCNICO (HELP DESK):', 'ATENDIMENTO A USUÁRIOS FINAIS PARA RESOLVER PROBLEMAS DE HARDWARE E SOFTWARE.', 100.00, 60, 0, 1, '2026-03-07 08:18:08', '2026-03-07 08:18:08'),
(4, 1, 'MANUTENÇÃO DE COMPUTADORES', 'LIMPEZA FÍSICA (SUJEIRA/POEIRA), REPAROS EM NOTEBOOKS/DESKTOPS E TROCA DE COMPONENTES.', 200.00, 240, 30, 1, '2026-03-07 08:19:18', '2026-03-07 08:19:18'),
(5, 2, 'SEGURANÇA DA INFORMAÇÃO', 'PROTEÇÃO CONTRA ATAQUES, IMPLEMENTAÇÃO DE FIREWALLS E GESTÃO DE ANTIVÍRUS', 250.00, NULL, 365, 1, '2026-03-07 08:20:31', '2026-03-07 08:20:31');

-- Tabela: `tecnicos`
DROP TABLE IF EXISTS `tecnicos`;
CREATE TABLE `tecnicos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int(10) unsigned DEFAULT NULL COMMENT 'Vínculo com usuário do sistema (opcional)',
  `nome` varchar(120) NOT NULL,
  `cpf` varchar(14) DEFAULT NULL,
  `rg` varchar(10) DEFAULT NULL,
  `data_nascimento` datetime DEFAULT NULL,
  `cep` varchar(8) DEFAULT NULL,
  `logradouro` varchar(50) DEFAULT NULL,
  `numero` varchar(5) DEFAULT NULL,
  `complemento` varchar(30) DEFAULT NULL,
  `bairro` varchar(30) DEFAULT NULL,
  `cidade` varchar(25) DEFAULT NULL,
  `estado` varchar(2) DEFAULT NULL,
  `observacoes` varchar(200) DEFAULT NULL,
  `comissao_percentual` decimal(10,6) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `especialidade` varchar(120) DEFAULT NULL COMMENT 'Ex: Redes, Hardware, Software',
  `ativo` tinyint(1) DEFAULT 1,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `cpf` (`cpf`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Técnicos da DiTech';

INSERT INTO `tecnicos` (`id`, `usuario_id`, `nome`, `cpf`, `rg`, `data_nascimento`, `cep`, `logradouro`, `numero`, `complemento`, `bairro`, `cidade`, `estado`, `observacoes`, `comissao_percentual`, `telefone`, `celular`, `email`, `especialidade`, `ativo`, `criado_em`, `atualizado_em`) VALUES
(1, NULL, 'DEMETRIUS TOBIAS', 71023453649, 'm5358422', '1970-02-05 00:00:00', 37440000, 'RUA ARARAQUARA', 93, '', 'JARDIM RECREIO', 'Caxambu', 'MG', 'Analista de sistemas', 10.000000, '(35) 9997-3384', '(35) 99973-3844', 'demein@ditech.com', '', 1, '2026-03-02 14:56:27', '2026-03-05 07:19:00'),
(2, NULL, 'JOÃO RODRIGUES', '', '', NULL, 37440000, 'RUA JARDINS', 51, '', 'CENTEO', 'Caxambu', 'MG', 'CURSO DE IMPRESSORAS', 5.000000, '', '(35) 99786-5411', 'jao@ditech.com', 'IMPRESSORAS', 1, '2026-03-05 07:18:35', '2026-03-05 07:18:35');

-- Tabela: `unidades_medida`
DROP TABLE IF EXISTS `unidades_medida`;
CREATE TABLE `unidades_medida` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(50) NOT NULL,
  `sigla` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sigla` (`sigla`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

INSERT INTO `unidades_medida` (`id`, `nome`, `sigla`) VALUES
(1, 'Unidade', 'UN'),
(2, 'Peça', 'PC'),
(3, 'Metro', 'MT'),
(4, 'Litro', 'LT'),
(5, 'Quilograma', 'KG'),
(6, 'Par', 'PR'),
(7, 'Caixa', 'CX');

-- Tabela: `usuarios`
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL,
  `login` varchar(60) NOT NULL,
  `senha` varchar(255) NOT NULL COMMENT 'Senha com password_hash() PHP',
  `perfil_id` int(10) unsigned NOT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `foto` varchar(255) DEFAULT NULL,
  `ultimo_acesso` datetime DEFAULT NULL,
  `token_reset` varchar(100) DEFAULT NULL COMMENT 'Token para redefinição de senha',
  `token_expira` datetime DEFAULT NULL,
  `criado_em` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `login` (`login`),
  KEY `perfil_id` (`perfil_id`),
  CONSTRAINT `1` FOREIGN KEY (`perfil_id`) REFERENCES `perfis_acesso` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Usuários do sistema';

INSERT INTO `usuarios` (`id`, `nome`, `email`, `login`, `senha`, `perfil_id`, `ativo`, `foto`, `ultimo_acesso`, `token_reset`, `token_expira`, `criado_em`, `atualizado_em`) VALUES
(1, 'Administrador DiTech', 'admin@ditech.com.br', 'admin', '$2y$12$n9latW3NPeVNLHGPHxaC2uret7HXi5xGTG4bTpx9q7WDct6BFB5Gi', 1, 1, NULL, '2026-03-10 16:33:25', NULL, NULL, '2026-02-24 18:55:14', '2026-03-10 16:33:25'),
(4, 'DEMETRIUS TOBIAS', 'demein@ditech.com.br', 'demein', '$2y$12$QHKjAwxb..o9cT/tS.fg2OhCxbfyTy8U1Ewz.Dj/Uf06RBsQASisK', 1, 1, NULL, '2026-03-08 18:25:45', NULL, NULL, '2026-03-01 15:54:19', '2026-03-08 18:25:45'),
(5, 'IAN', 'ian@ditech.com', 'ian', '$2y$12$Af3hlNGc3H/b2Z.5U8UbcO4.aYB2D7MKMLzwq.t2bPYmma998II.O', 3, 1, NULL, '2026-03-09 17:05:12', NULL, NULL, '2026-03-07 08:18:11', '2026-03-09 17:05:12'),
(6, 'CAMILLA', 'milla@ditech.com', 'milla', '$2y$10$0eR4aIL015.wDhbuwiSzVO0iFTCqg8JlczYd7T61aiU4fWK4p/rXu', 2, 1, NULL, NULL, NULL, NULL, '2026-03-07 08:43:18', '2026-03-07 08:43:18');

-- Tabela: `vendas`
DROP TABLE IF EXISTS `vendas`;
CREATE TABLE `vendas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) NOT NULL COMMENT 'Ex: VD-2025-00001',
  `cliente_id` int(10) unsigned DEFAULT NULL COMMENT 'Venda pode ser anônima',
  `usuario_id` int(10) unsigned NOT NULL,
  `status` enum('orcamento','confirmada','cancelada','devolvida') DEFAULT 'confirmada',
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_desconto` decimal(10,2) DEFAULT 0.00,
  `valor_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `observacoes` text DEFAULT NULL,
  `data_venda` datetime DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Vendas de produtos';

INSERT INTO `vendas` (`id`, `numero`, `cliente_id`, `usuario_id`, `status`, `subtotal`, `valor_desconto`, `valor_total`, `observacoes`, `data_venda`, `atualizado_em`) VALUES
(2, 'VEN20260001', 1, 1, 'confirmada', 850.00, 0.10, 849.90, NULL, '2026-03-02 19:13:55', '2026-03-02 19:13:55'),
(3, 'VEN202620260002', 1, 1, 'confirmada', 850.00, 0.00, 850.00, NULL, '2026-03-02 19:16:59', '2026-03-02 19:16:59'),
(4, 'VEN2026202620260003', 1, 1, 'confirmada', 850.00, 0.00, 850.00, NULL, '2026-03-02 19:30:24', '2026-03-02 19:30:24');

-- Tabela: `venda_itens`
DROP TABLE IF EXISTS `venda_itens`;
CREATE TABLE `venda_itens` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `venda_id` int(10) unsigned NOT NULL,
  `produto_id` int(10) unsigned NOT NULL,
  `quantidade` decimal(8,2) NOT NULL,
  `valor_unitario` decimal(10,2) NOT NULL,
  `desconto` decimal(10,2) DEFAULT 0.00,
  `valor_total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `venda_id` (`venda_id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `1` FOREIGN KEY (`venda_id`) REFERENCES `vendas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Itens de venda';

INSERT INTO `venda_itens` (`id`, `venda_id`, `produto_id`, `quantidade`, `valor_unitario`, `desconto`, `valor_total`) VALUES
(2, 2, 1, 1.00, 850.00, 0.00, 850.00),
(3, 3, 1, 1.00, 850.00, 0.00, 850.00),
(4, 4, 1, 1.00, 850.00, 0.00, 850.00);

-- View: `view_agendamentos_pendentes`
DROP VIEW IF EXISTS `view_agendamentos_pendentes`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_agendamentos_pendentes` AS select `a`.`id` AS `id`,`a`.`titulo` AS `titulo`,`a`.`data_inicio` AS `data_inicio`,`a`.`status` AS `status`,`a`.`tipo` AS `tipo`,coalesce(`c`.`nome`,`c`.`razao_social`) AS `cliente_nome`,`t`.`nome` AS `tecnico_nome`,case when `a`.`data_inicio` < current_timestamp() and `a`.`status` in ('agendado','confirmado') then 'atrasado' else 'pendente' end AS `situacao` from ((`agendamentos` `a` left join `clientes` `c` on(`c`.`id` = `a`.`cliente_id`)) left join `tecnicos` `t` on(`t`.`id` = `a`.`tecnico_id`)) where `a`.`status` in ('agendado','confirmado','em_andamento');

-- View: `view_estoque_critico`
DROP VIEW IF EXISTS `view_estoque_critico`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_estoque_critico` AS select `p`.`id` AS `id`,`p`.`codigo` AS `codigo`,`p`.`nome` AS `nome`,`cp`.`nome` AS `categoria`,`p`.`estoque_atual` AS `estoque_atual`,`p`.`estoque_minimo` AS `estoque_minimo`,`p`.`estoque_minimo` - `p`.`estoque_atual` AS `quantidade_faltante`,`p`.`preco_venda` AS `preco_venda`,`f`.`razao_social` AS `fornecedor` from ((`produtos` `p` left join `categorias_produto` `cp` on(`cp`.`id` = `p`.`categoria_id`)) left join `fornecedores` `f` on(`f`.`id` = `p`.`fornecedor_id`)) where `p`.`estoque_atual` <= `p`.`estoque_minimo` and `p`.`ativo` = 1;

-- View: `view_financeiro_mensal`
DROP VIEW IF EXISTS `view_financeiro_mensal`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_financeiro_mensal` AS select date_format(`contas_receber`.`data_vencimento`,'%Y-%m') AS `mes_ano`,'receber' AS `tipo`,sum(`contas_receber`.`valor`) AS `valor_previsto`,sum(`contas_receber`.`valor_pago`) AS `valor_recebido` from `contas_receber` where `contas_receber`.`status` <> 'cancelada' group by date_format(`contas_receber`.`data_vencimento`,'%Y-%m') union all select date_format(`contas_pagar`.`data_vencimento`,'%Y-%m') AS `mes_ano`,'pagar' AS `tipo`,sum(`contas_pagar`.`valor`) AS `valor_previsto`,sum(`contas_pagar`.`valor_pago`) AS `valor_pago` from `contas_pagar` where `contas_pagar`.`status` <> 'cancelada' group by date_format(`contas_pagar`.`data_vencimento`,'%Y-%m') order by `mes_ano` desc;

-- View: `view_os_completa`
DROP VIEW IF EXISTS `view_os_completa`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_os_completa` AS select `os`.`id` AS `id`,`os`.`numero` AS `numero`,`os`.`status` AS `status`,`os`.`prioridade` AS `prioridade`,`os`.`data_abertura` AS `data_abertura`,`os`.`data_previsao` AS `data_previsao`,`os`.`data_conclusao` AS `data_conclusao`,`os`.`valor_total` AS `valor_total`,coalesce(`c`.`nome`,`c`.`razao_social`) AS `cliente_nome`,`c`.`celular` AS `cliente_celular`,`t`.`nome` AS `tecnico_nome`,`u`.`nome` AS `usuario_abertura`,`os`.`problema_relatado` AS `problema_relatado`,`os`.`equipamento_tipo` AS `equipamento_tipo`,`os`.`equipamento_marca` AS `equipamento_marca`,`os`.`equipamento_modelo` AS `equipamento_modelo` from (((`ordens_servico` `os` left join `clientes` `c` on(`c`.`id` = `os`.`cliente_id`)) left join `tecnicos` `t` on(`t`.`id` = `os`.`tecnico_id`)) left join `usuarios` `u` on(`u`.`id` = `os`.`usuario_abertura_id`));

SET FOREIGN_KEY_CHECKS=1;
-- FIM DO BACKUP
