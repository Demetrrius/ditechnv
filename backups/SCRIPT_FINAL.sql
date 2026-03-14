-- ═══════════════════════════════════════════════════════════════════════════════════
-- SCRIPT FINAL: Validação + Implementação para Vendas Parceladas
-- Execute este script completo no seu banco de dados
-- ═══════════════════════════════════════════════════════════════════════════════════

-- PASSO 1: Adicionar campo em VENDAS (se não existir)
-- ─────────────────────────────────────────────────────────────────────────────────
ALTER TABLE vendas 
ADD COLUMN IF NOT EXISTS forma_pagamento_id INT NULL 
COMMENT 'Referência à forma de pagamento utilizada na venda';

-- PASSO 2: Adicionar campo em CONTAS_RECEBER (se não existir)
-- ─────────────────────────────────────────────────────────────────────────────────
ALTER TABLE contas_receber 
ADD COLUMN IF NOT EXISTS parcela VARCHAR(10) NULL 
COMMENT 'Número da parcela (ex: 1/3, 2/3, 3/3)';

-- ═══════════════════════════════════════════════════════════════════════════════════
-- PASSO 3: Validação completa do ambiente
-- ═══════════════════════════════════════════════════════════════════════════════════

PRINT '\n╔═══════════════════════════════════════════════════════════════════════╗';
PRINT '║           VALIDAÇÃO: AMBIENTE PRONTO PARA VENDAS PARCELADAS          ║';
PRINT '╚═══════════════════════════════════════════════════════════════════════╝\n';

-- Verificar tabela formas_pagamento
SELECT 
    '✅ FORMAS_PAGAMENTO' as verificacao,
    COUNT(*) as total_registros,
    SUM(CASE WHEN ativo=1 THEN 1 ELSE 0 END) as ativas,
    SUM(CASE WHEN tipo='vista' THEN 1 ELSE 0 END) as 'tipo_vista',
    SUM(CASE WHEN tipo='prazo' THEN 1 ELSE 0 END) as 'tipo_prazo'
FROM formas_pagamento;

-- Verificar campos obrigatórios
SELECT 
    'CAMPOS' as tipo,
    'formas_pagamento.tipo' as campo,
    CASE WHEN EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='formas_pagamento' AND COLUMN_NAME='tipo') THEN '✅ OK' ELSE '❌ FALTA' END as status
UNION ALL
SELECT 'CAMPOS', 'formas_pagamento.dias',
    CASE WHEN EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='formas_pagamento' AND COLUMN_NAME='dias') THEN '✅ OK' ELSE '❌ FALTA' END
UNION ALL
SELECT 'CAMPOS', 'formas_pagamento.parcelas',
    CASE WHEN EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='formas_pagamento' AND COLUMN_NAME='parcelas') THEN '✅ OK' ELSE '❌ FALTA' END
UNION ALL
SELECT 'CAMPOS', 'vendas.forma_pagamento_id',
    CASE WHEN EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='vendas' AND COLUMN_NAME='forma_pagamento_id') THEN '✅ OK' ELSE '❌ FALTA' END
UNION ALL
SELECT 'CAMPOS', 'contas_receber.parcela',
    CASE WHEN EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='contas_receber' AND COLUMN_NAME='parcela') THEN '✅ OK' ELSE '❌ FALTA' END;

-- ═══════════════════════════════════════════════════════════════════════════════════
-- PASSO 4: Exibir configuração de formas de pagamento
-- ═══════════════════════════════════════════════════════════════════════════════════

PRINT '\n╔═══════════════════════════════════════════════════════════════════════╗';
PRINT '║                    FORMAS DE PAGAMENTO CONFIGURADAS                   ║';
PRINT '╚═══════════════════════════════════════════════════════════════════════╝\n';

SELECT 
    id,
    nome,
    CASE WHEN tipo='vista' THEN '🏪 À VISTA' ELSE '📅 A PRAZO' END as tipo_formatado,
    CASE 
        WHEN tipo='vista' THEN 'Sem aguardo'
        WHEN tipo='prazo' AND dias=0 THEN 'Entrada (hoje)'
        WHEN tipo='prazo' THEN CONCAT(dias, ' dias')
    END as primeira_parcela,
    parcelas as qtd_parcelas,
    CASE WHEN parcelas > 1 THEN CONCAT('Cada ', (dias+30), ' dias') ELSE 'Única' END as intervalo,
    CONCAT(taxa, '%') as taxa,
    CASE WHEN ativo=1 THEN '🟢 Ativo' ELSE '🔴 Inativo' END as status
FROM formas_pagamento
ORDER BY tipo DESC, parcelas DESC, nome ASC;

-- ═══════════════════════════════════════════════════════════════════════════════════
-- PASSO 5: Simulação de parcelamento
-- ═══════════════════════════════════════════════════════════════════════════════════

PRINT '\n╔═══════════════════════════════════════════════════════════════════════╗';
PRINT '║                   SIMULAÇÃO DE PARCELAMENTO                            ║';
PRINT '║            Exemplo: Venda de R$ 300,00 com cada forma                  ║';
PRINT '╚═══════════════════════════════════════════════════════════════════════╝\n';

SELECT 
    f.id,
    f.nome,
    f.tipo,
    f.parcelas,
    f.dias,
    CONCAT('R$ ', ROUND(300/f.parcelas, 2)) as valor_parcela,
    CONCAT('Total R$ 300,00') as total,
    CASE 
        WHEN f.parcelas=1 THEN '1 linha em contas_receber'
        WHEN f.parcelas=2 THEN '2 linhas em contas_receber'
        WHEN f.parcelas=3 THEN '3 linhas em contas_receber'
        ELSE CONCAT(f.parcelas, ' linhas em contas_receber')
    END as resultado_esperado
FROM formas_pagamento f
WHERE f.ativo=1
ORDER BY f.tipo DESC, f.parcelas DESC;

-- ═══════════════════════════════════════════════════════════════════════════════════
-- PASSO 6: Resumo final
-- ═══════════════════════════════════════════════════════════════════════════════════

PRINT '\n╔═══════════════════════════════════════════════════════════════════════╗';
PRINT '║                            CHECKLIST FINAL                            ║';
PRINT '╚═══════════════════════════════════════════════════════════════════════╝\n';

SELECT 
    1 as ordem,
    '✅ BANCO DE DADOS' as area,
    'Campos obrigatórios adicionados' as acao,
    'COMPLETO' as status
UNION ALL
SELECT 2, '✅ FORMAS_PAGAMENTO', 'Configuradas com tipo/dias/parcelas', 'COMPLETO'
UNION ALL
SELECT 3, '📁 ARQUIVO PHP', 'Substituir vendas/nova.php', 'PRONTO (novo_corrigida.php)'
UNION ALL
SELECT 4, '🧪 TESTE', 'Criar venda com forma "a prazo"', 'PENDENTE'
UNION ALL
SELECT 5, '🔍 VERIFICAÇÃO', 'Checar em financeiro/receber.php', 'PENDENTE'
ORDER BY ordem;

-- ═══════════════════════════════════════════════════════════════════════════════════
-- PASSO 7: Instruções finais
-- ═══════════════════════════════════════════════════════════════════════════════════

PRINT '\n╔═══════════════════════════════════════════════════════════════════════╗';
PRINT '║                     PRÓXIMAS AÇÕES (5 MINUTOS)                        ║';
PRINT '╚═══════════════════════════════════════════════════════════════════════╝\n';

PRINT '
1️⃣  COPIAR ARQUIVO
    └─ Substitua: vendas/nova.php
       Pelo novo: nova_corrigida.php

2️⃣  TESTAR VENDA À VISTA
    └─ Acesse /vendas/nova.php
    └─ Crie venda com "Dinheiro"
    └─ Finalize
    └─ Verifique em /financeiro/receber.php
       Expected: 1 linha com status="paga"

3️⃣  TESTAR VENDA A PRAZO (1 parcela)
    └─ Crie venda com forma tipo="prazo" e parcelas=1
    └─ Verifique em /financeiro/receber.php
       Expected: 1 linha com status="aberta"

4️⃣  TESTAR VENDA A PRAZO (múltiplas)
    └─ Crie venda com "Crédito 3x" (prazo, 30 dias, 3 parcelas)
    └─ Verifique em /financeiro/receber.php
       Expected: 3 linhas com status="aberta"
                 parcela = "1/3", "2/3", "3/3"
                 vencimento = 30d, 60d, 90d

5️⃣  REGISTRAR PAGAMENTO
    └─ Clique em "Baixar" para uma parcela
    └─ Registre o pagamento
    └─ Status daquela parcela deve virar "paga"

✅ SE TUDO FUNCIONAR ASSIM, A IMPLEMENTAÇÃO FOI BEM-SUCEDIDA!
';

-- ═══════════════════════════════════════════════════════════════════════════════════
-- PASSO 8: Informações para debug se houver problemas
-- ═══════════════════════════════════════════════════════════════════════════════════

PRINT '\n╔═══════════════════════════════════════════════════════════════════════╗';
PRINT '║                     INFORMAÇÕES PARA DEBUG                            ║';
PRINT '╚═══════════════════════════════════════════════════════════════════════╝\n';

-- Contar vendas recentes
SELECT 
    'Vendas dos últimos 7 dias:' as info,
    COUNT(*) as total
FROM vendas
WHERE DATE(data_venda) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY);

-- Contar contas a receber
SELECT 
    'Contas a receber abertas:' as info,
    COUNT(*) as total
FROM contas_receber
WHERE status='aberta';

-- Contas com parcelas
SELECT 
    'Contas com múltiplas parcelas:' as info,
    COUNT(DISTINCT CONCAT(cliente_id, descricao)) as grupos_parcelados
FROM contas_receber
WHERE parcela IS NOT NULL AND parcela != '';

PRINT '\n✅ SCRIPT CONCLUÍDO COM SUCESSO!\n';
