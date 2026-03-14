# Módulo Financeiro DiTech — v2 (Schema Real)

## ✅ Baseado no banco real (backup 06/03/2026)

Esta versão foi reescrita do zero para usar **exatamente** o schema
existente no banco `ditech`, sem criar tabelas conflitantes.

---

## O que já existia (NÃO é tocado)

| Tabela             | Usado por                        |
|--------------------|----------------------------------|
| `contas_receber`   | Listagem, baixa, estorno         |
| `contas_pagar`     | Listagem, baixa, estorno         |
| `clientes`         | Busca por `COALESCE(nome, razao_social)` |
| `fornecedores`     | Usa coluna gerada `nome_exibicao` |
| `formas_pagamento` | Dropdown em todos os formulários |

## O que o SQL instala (só o que falta)

| Operação           | Tabela/Coluna                              |
|--------------------|--------------------------------------------|
| `ALTER TABLE`      | `contas_receber.grupo_id` (nullable INT)   |
| `ALTER TABLE`      | `contas_pagar.grupo_id`   (nullable INT)   |
| `CREATE TABLE IF`  | `fin_contas_bancarias`                     |
| `CREATE TABLE IF`  | `fin_fluxo_caixa`                          |
| `CREATE TABLE IF`  | `fin_historico`                            |

**Dados existentes não são afetados.** O `grupo_id=NULL` é 100% compatível
com os 5 registros que já existem em `contas_receber`.

---

## Instalação

### 1. SQL (apenas uma vez)
```bash
mysql -u root -p123456 -P3308 ditech < banco_financeiro_ditech_v2.sql
```

### 2. Arquivos PHP
```bash
# Pasta nova do módulo:
cp -r financeiro/  /seu/projeto/ditechnv/financeiro/

# Sidebar com novos itens:
cp includes/sidebar.php  /seu/projeto/ditechnv/includes/sidebar.php
```

### 3. header.php — adicionar breadcrumbs

Localize o array `$breadcrumbs` em `includes/header.php` e adicione:

```php
// Após 'contratos' => [...]:
'fin_dashboard' => ['Dashboard Financeiro', 'Financeiro'],  // NOVO
'fluxo_caixa'   => ['Fluxo de Caixa',        'Financeiro'],  // NOVO
'historico_fin' => ['Histórico Financeiro',  'Financeiro'],  // NOVO
```

---

## Arquivos do módulo

```
financeiro/
├── helpers.php           ← Funções auxiliares (moedaBR, dataBR, etc.)
├── dashboard.php         ← Dashboard com gráficos (usa view_financeiro_mensal)
├── receber.php           ← Listagem de contas a receber
├── receber_form.php      ← Cadastro (cria N linhas com grupo_id)
├── receber_detalhe.php   ← Detalhe + baixa + estorno + histórico
├── pagar.php             ← Listagem de contas a pagar
├── pagar_form.php        ← Cadastro com categoria varchar + nota_fiscal
├── pagar_detalhe.php     ← Detalhe + baixa + estorno + histórico
├── fluxo_caixa.php       ← Fluxo + lançamento manual + saldos
└── historico.php         ← Auditoria de todas as operações
```

---

## Schema real das tabelas existentes

### `contas_receber`
- `id`, **`grupo_id`** (NOVO — liga parcelas), `descricao`
- `origem` ENUM(os/venda/contrato/outro), `origem_id`
- `cliente_id` → `clientes.id`
- `forma_pagamento_id` → `formas_pagamento.id` (não texto!)
- `valor`, `valor_pago`, `desconto`, `juros`
- `data_emissao`, `data_vencimento`, `data_pagamento`
- `parcela_numero` TINYINT, `parcela_total` TINYINT
- `status` ENUM: **aberta / parcial / paga / cancelada / vencida**
- `comprovante`, `observacoes`, `usuario_id`, `criado_em`, `atualizado_em`

### `contas_pagar`
- Mesmo modelo + `categoria` VARCHAR (não FK!) + `nota_fiscal`
- `fornecedor_id` → `fornecedores.id`

### `formas_pagamento` (tabela existente)
```
id | nome              | tipo
 1 | Dinheiro          | dinheiro
 2 | PIX               | pix
 3 | Cartão de Crédito | cartao_credito
 4 | Cartão de Débito  | cartao_debito
 5 | Boleto Bancário   | boleto
 6 | A Prazo           | a_prazo
 7 | Transferência     | transferencia
```

---

## Como funciona o parcelamento

Ao criar uma conta com N parcelas, o sistema insere **N linhas** em
`contas_receber` (ou `contas_pagar`), todas com o mesmo `grupo_id`.

Cada linha representa uma parcela independente com:
- `parcela_numero = 1..N`
- `parcela_total = N`
- Vencimento incremental (mês a mês)
- Valor distribuído igualmente (centavos na última)

O `grupo_id` permite navegar entre as parcelas na tela de detalhe.

---

## Fluxo de uma baixa

1. Usuário informa valor, data e conta bancária
2. `valor_pago += valorBaixa`
3. `status` recalculado automaticamente:
   - 0% pago + não vencido → `aberta`
   - 0% pago + vencido → `vencida`
   - 1–99% → `parcial`
   - 100% → `paga`
4. `saldo_atual` da conta bancária é atualizado
5. Registro inserido em `fin_fluxo_caixa`
6. Registro inserido em `fin_historico`

O **estorno** reverte todos os passos acima.

---

## Novos itens na sidebar

```
Financeiro
├── 📊 Dashboard Financeiro   ← NOVO
├── ↓  Contas a Receber       (badge: vencidas)
├── ↑  Contas a Pagar
├── ⇄  Fluxo de Caixa         ← NOVO
├── 🕐 Histórico Financeiro   ← NOVO
└── 📄 Contratos
```
