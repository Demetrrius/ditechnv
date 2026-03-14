-- ============================================================
--  DiTech — Patch de Correção do Banco de Dados
--  Execute este arquivo no phpMyAdmin ou via terminal:
--  mysql -u root -p ditech < ditech_patch.sql
-- ============================================================

-- ── 1. Corrige a senha do admin (hash era placeholder inválido)
--       Senha nova: ditech@2025
UPDATE `usuarios`
SET `senha_hash` = '$2y$12$pPPK.HtzR8jY1Sx8HsyIZe.7QhgxYoUGLrvs3KPtQkOQe8TPRm77m'
WHERE `login` = 'admin';

-- ── 2. Garante que o perfil Administrador existe com id=1
INSERT IGNORE INTO `perfis` (`id`, `nome`, `descricao`)
VALUES (1, 'Administrador', 'Acesso total ao sistema');

-- ── 3. Garante que o usuário admin existe e está ativo
INSERT INTO `usuarios` (`nome`, `email`, `login`, `senha_hash`, `perfil_id`, `ativo`)
VALUES (
    'Administrador DiTech',
    'admin@ditech.com.br',
    'admin',
    '$2y$12$pPPK.HtzR8jY1Sx8HsyIZe.7QhgxYoUGLrvs3KPtQkOQe8TPRm77m',
    1,
    1
)
ON DUPLICATE KEY UPDATE
    `senha_hash` = '$2y$12$pPPK.HtzR8jY1Sx8HsyIZe.7QhgxYoUGLrvs3KPtQkOQe8TPRm77m',
    `ativo`      = 1,
    `perfil_id`  = 1;

-- ── 4. Garante que a tabela log_acesso existe (usada pelo Auth.php)
CREATE TABLE IF NOT EXISTS `log_acesso` (
    `id`          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `usuario_id`  INT UNSIGNED  DEFAULT NULL,
    `login`       VARCHAR(60)   DEFAULT NULL,
    `ip`          VARCHAR(45)   NOT NULL DEFAULT '0.0.0.0',
    `acao`        VARCHAR(60)   NOT NULL,
    `detalhes`    TEXT          DEFAULT NULL,
    `criado_em`   DATETIME      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 5. Garante que a tabela configuracoes_sistema existe
CREATE TABLE IF NOT EXISTS `configuracoes_sistema` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `chave`      VARCHAR(100) NOT NULL UNIQUE,
    `valor`      TEXT         DEFAULT NULL,
    `atualizado_em` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 6. Garante que a tabela notificacoes existe (usada na manutenção)
CREATE TABLE IF NOT EXISTS `notificacoes` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT UNSIGNED DEFAULT NULL,
    `titulo`     VARCHAR(120) NOT NULL,
    `mensagem`   TEXT         DEFAULT NULL,
    `lida`       TINYINT(1)   DEFAULT 0,
    `criado_em`  DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Verificação ─────────────────────────────────────────────
SELECT
    u.id,
    u.nome,
    u.login,
    u.email,
    u.ativo,
    p.nome AS perfil,
    CASE WHEN u.senha_hash LIKE '$2%' THEN 'Hash válido' ELSE 'HASH INVÁLIDO' END AS status_senha
FROM usuarios u
JOIN perfis p ON p.id = u.perfil_id
WHERE u.login = 'admin';

-- ============================================================
--  CREDENCIAIS APÓS O PATCH:
--  Login: admin
--  Senha: ditech@2025
-- ============================================================
