# 📋 DiTech — Resumo Técnico de Sessão
**Data:** Fevereiro/2026 | **Versão:** 1.0 | **Status:** Em desenvolvimento ativo

---

## 🏢 Sobre o Projeto

Sistema web completo de gestão de prestação de serviços de informática para a empresa **DiTech**, especializada em manutenção de computadores/notebooks, redes, softwares e venda de peças/equipamentos.

---

## 🛠️ Stack Tecnológica

| Camada | Tecnologia |
|---|---|
| **Frontend** | HTML5, CSS3, JavaScript puro, Bootstrap (referência), Font Awesome 6.5, Google Fonts (Sora + JetBrains Mono) |
| **Backend** | PHP 8.x com PDO |
| **Banco de Dados** | MariaDB |
| **Gráficos** | Chart.js 4.4.1 (via CDN Cloudflare) |
| **PDF** | DomPDF (a implementar) |
| **Ambiente** | XAMPP / Laragon |
| **Porta HTTP** | 8080 |
| **Porta MariaDB** | 3308 |
| **URL base** | `http://localhost:8080/ditechnv` |
| **Banco** | `ditech` (MariaDB, charset utf8mb4) |

---

## 📁 Estrutura de Arquivos Atual

```
ditechnv/
│
├── config/
│   └── database.php              ✅ PRONTO
│       └── Conexão PDO singleton, constantes do sistema,
│           controle de ambiente (dev/prod), porta 3308
│
├── src/
│   └── Auth.php                  ✅ PRONTO
│       └── Login (e-mail ou login), logout, sessão com timeout,
│           anti brute-force (5 tentativas / 15min bloqueio),
│           permissões por módulo, CSRF, auditoria completa
│
├── middleware/
│   └── session.php               ✅ PRONTO
│       └── Helpers globais: h(), moeda(), dataFormatada(),
│           badgeOS(), badgeFinanceiro(), csrfField(), input(),
│           redirecionar(), exibirFlash(), pode(), gerarNumero(),
│           getNotificacoes(), contarNotificacoes(), saudacao(),
│           truncar(), dataParaBanco(), valorParaFloat()
│
├── includes/
│   ├── header.php                ✅ PRONTO
│   │   └── DOCTYPE, CSS global completo com todas as variáveis
│   │       de tema (5 cores + modo escuro), sidebar, topbar,
│   │       painel de notificações, painel de troca de tema
│   │
│   ├── sidebar.php               ✅ PRONTO
│   │   └── Menu lateral retrátil com seta ‹, badges reais do banco,
│   │       todos os módulos linkados, card do usuário logado,
│   │       tooltip ao colapsar, indicador de página ativa
│   │
│   └── footer.php                ✅ PRONTO
│       └── Fechamento HTML, JS global: toggleSidebar(), painéis,
│           carregarNotificacoes() via AJAX, setTheme(), setMode(),
│           confirmarLogout(), busca global, restauração de preferências
│
├── login.php                     ✅ PRONTO
│   └── Visual: fundo degradê roxo/azul, card com header colorido,
│       campos e-mail/senha com ícones, mostrar/ocultar senha,
│       detector Caps Lock, spinner, CSRF, "Lembrar-me",
│       "Esqueceu a senha?", © ano dinâmico
│
├── logout.php                    ✅ PRONTO
│   └── Valida CSRF, registra auditoria, destrói sessão
│
├── index.php                     ✅ PRONTO
│   └── Redireciona para dashboard (logado) ou login
│
├── dashboard.php                 ✅ PRONTO
│   └── KPIs reais do banco (OS abertas, receita mês, agendamentos,
│       contas vencidas), gráfico Chart.js receitas vs despesas
│       12 meses, agenda do dia, OS recentes, estoque crítico
│       com barra de progresso, técnicos com OS ativas,
│       ações rápidas com controle de permissão
│
└── ditech.sql                    ✅ PRONTO
    └── Banco completo: 26 tabelas, 4 views, 3 stored procedures
```

---

## 🗄️ Banco de Dados — Tabelas Implementadas

### Sistema / Segurança
| Tabela | Descrição |
|---|---|
| `perfis` | Níveis de acesso (Admin, Gerente, Técnico, Atendente, Financeiro) |
| `permissoes` | Permissões por módulo e perfil (visualizar/criar/editar/excluir) |
| `usuarios` | Usuários com hash bcrypt, perfil, foto, token reset |
| `log_acesso` | Auditoria de login, logout, erros |
| `configuracoes_sistema` | Parâmetros globais, tema, logo |
| `notificacoes` | Alertas internos do sistema |
| `backups_registro` | Histórico de backups |

### Cadastros
| Tabela | Descrição |
|---|---|
| `clientes` | PF e PJ com endereço completo |
| `tecnicos` | Vinculável a usuário do sistema |
| `fornecedores` | PF e PJ |

### Produtos / Estoque
| Tabela | Descrição |
|---|---|
| `categorias_produto` | 13 categorias pré-cadastradas |
| `produtos` | Código, preço custo/venda, estoque, localização |
| `movimentacoes_estoque` | Histórico entrada/saída/ajuste/devolução |

### Serviços
| Tabela | Descrição |
|---|---|
| `categorias_servico` | 7 categorias pré-cadastradas |
| `servicos` | Catálogo com valor, prazo e garantia |

### Ordens de Serviço
| Tabela | Descrição |
|---|---|
| `ordens_servico` | OS completa com diagnóstico, status, valores, garantia |
| `os_servicos` | Serviços vinculados a uma OS |
| `os_produtos` | Peças/produtos usados em uma OS |
| `os_historico` | Histórico de alterações e anotações |

### Comercial / Financeiro
| Tabela | Descrição |
|---|---|
| `agendamentos` | Visitas, suporte remoto, entregas |
| `vendas` | Venda balcão/loja |
| `venda_itens` | Itens de cada venda |
| `formas_pagamento` | Dinheiro, PIX, cartão, boleto, a prazo |
| `contas_receber` | Com parcelamento, origem, status |
| `contas_pagar` | Com parcelamento, fornecedor, NF |
| `pagamentos_os` | Pagamento misto em OS |
| `pagamentos_venda` | Pagamento misto em vendas |

### Contratos
| Tabela | Descrição |
|---|---|
| `contratos` | Contrato vinculável a OS/cliente/técnico |
| `clausulas_padrao` | 6 cláusulas pré-cadastradas e editáveis |

### Views
| View | Descrição |
|---|---|
| `view_os_completa` | OS com cliente, técnico e usuário |
| `view_financeiro_mensal` | Receitas e despesas por mês |
| `view_estoque_critico` | Produtos abaixo do mínimo |
| `view_agendamentos_pendentes` | Agenda futura e atrasados |

### Stored Procedures
| Procedure | Descrição |
|---|---|
| `sp_proximo_numero_os` | Gera OS-2025-00001 |
| `sp_proximo_numero_venda` | Gera VD-2025-00001 |
| `sp_proximo_numero_contrato` | Gera CT-2025-00001 |
| `sp_baixar_estoque` | Baixa estoque com histórico |

---

## 🎨 Sistema de Temas Implementado

- **5 temas de cor:** Azul DiTech (padrão), Esmeralda, Violeta, Rubi, Âmbar
- **Modo escuro** completo
- **Persistência** via `localStorage` do navegador
- **CSS Variables** para troca dinâmica sem reload
- **Classes:** `theme-emerald`, `theme-violet`, `theme-ruby`, `theme-amber`

---

## 🔐 Segurança Implementada

- Senhas com `password_hash()` bcrypt custo 12
- Proteção CSRF em todos os formulários
- Anti brute-force: bloqueio após 5 tentativas por 15 min
- Session fixation prevention (`session_regenerate_id`)
- Timeout de inatividade: 30 minutos
- Cookie HTTPOnly + SameSite=Strict
- PDO com prepared statements em todas as queries
- `htmlspecialchars()` via helper `h()` em toda saída
- Log de auditoria completo

---

## 🖼️ Decisões de Design Confirmadas

1. **Fonte:** Sora (UI) + JetBrains Mono (números/códigos)
2. **Cor padrão:** Azul `#0066FF` com acento `#00D4FF`
3. **Sidebar:** Fundo escuro `#0A0F1E`, retrátil com seta ‹ no topo esquerdo
4. **Login:** Fundo degradê roxo/azul, card centralizado com header colorido
5. **Bordas arredondadas:** `border-radius: 20px` nos cards/containers centrais das páginas internas — **DECISÃO CONFIRMADA, ainda não aplicada**
6. **Menu superior e lateral fixos** (position: fixed)
7. **Topbar direita:** paleta de cores 🎨, sino 🔔, trocar usuário, sair, avatar

---

## ❌ O QUE FALTA IMPLEMENTAR

### 🔴 Alta Prioridade

#### Módulo de Clientes (`/clientes/`)
- [ ] `index.php` — listagem com busca, filtro PF/PJ, paginação
- [ ] `novo.php` — cadastro com busca de CEP automática (ViaCEP API)
- [ ] `editar.php` — edição de dados
- [ ] `ver.php` — perfil do cliente com histórico de OS e financeiro
- [ ] `excluir.php` — exclusão lógica (ativo = 0)

#### Módulo de OS (`/os/`)
- [ ] `index.php` — listagem com filtros (status, técnico, data, cliente)
- [ ] `nova.php` — abertura de OS com seleção de cliente, técnico, serviços e produtos
- [ ] `ver.php` — visualização completa com histórico
- [ ] `editar.php` — edição e mudança de status
- [ ] `imprimir.php` — geração de PDF com logotipo DiTech (DomPDF)
- [ ] `cancelar.php` — cancelamento com motivo

#### Módulo de Agendamentos (`/agendamentos/`)
- [ ] `index.php` — listagem e calendário
- [ ] `novo.php` — novo agendamento (campos: cliente, título, data, hora, status, observações)
- [ ] `editar.php` — edição
- [ ] `ver.php` — detalhes

#### Arquivo AJAX (`/ajax/`)
- [ ] `notificacoes.php` — retorna JSON de notificações não lidas
- [ ] `marcar_notif.php` — marca notificação como lida
- [ ] `busca_cep.php` — proxy para API ViaCEP

### 🟡 Média Prioridade

#### Módulo Financeiro (`/financeiro/`)
- [ ] `receber.php` — listagem contas a receber com filtros
- [ ] `pagar.php` — listagem contas a pagar
- [ ] `nova_receita.php` — lançar receita manual
- [ ] `nova_despesa.php` — lançar despesa
- [ ] `baixar.php` — registrar pagamento (com múltiplas formas)

#### Módulo de Vendas (`/vendas/`)
- [ ] `index.php` — listagem de vendas
- [ ] `nova.php` — PDV com seleção de produtos, baixa automática de estoque
- [ ] `ver.php` — detalhes da venda com impressão

#### Módulo de Produtos/Estoque (`/produtos/`)
- [ ] `index.php` — listagem com alerta de estoque crítico
- [ ] `novo.php` — cadastro de produto
- [ ] `editar.php` — edição
- [ ] `entrada.php` — entrada de estoque (nota fiscal)
- [ ] `movimentacoes.php` — histórico de movimentações

### 🟢 Prioridade Normal

#### Módulo de Contratos (`/contratos/`)
- [ ] `index.php` — listagem
- [ ] `novo.php` — geração com cláusulas editáveis e campos dinâmicos
- [ ] `pdf.php` — download em PDF para assinatura (DomPDF)

#### Módulo de Técnicos (`/tecnicos/`)
- [ ] `index.php` — listagem
- [ ] `novo.php` / `editar.php` — cadastro

#### Módulo de Fornecedores (`/fornecedores/`)
- [ ] `index.php`, `novo.php`, `editar.php`

#### Módulo de Serviços (`/servicos/`)
- [ ] `index.php`, `novo.php`, `editar.php` — catálogo de serviços

#### Relatórios (`/relatorios/`)
- [ ] `index.php` — hub de relatórios
- [ ] `os.php` — OS por período, técnico, status
- [ ] `financeiro.php` — entradas e saídas com gráficos
- [ ] `vendas.php` — vendas por período
- [ ] `clientes.php` — ranking de clientes
- [ ] `tecnicos.php` — produtividade por técnico

#### Sistema (`/sistema/`)
- [ ] `manutencao.php` — backup, restauração, otimização do banco
- [ ] `configuracoes.php` — dados da empresa, logo, cores padrão

#### Usuários (`/usuarios/`)
- [ ] `index.php` — listagem
- [ ] `novo.php` / `editar.php` — cadastro com definição de perfil
- [ ] `perfil.php` — perfil do usuário logado
- [ ] `permissoes.php` — gestão de permissões por perfil

#### Recuperação de Senha
- [ ] `recuperar_senha.php` — formulário de solicitação
- [ ] `resetar_senha.php` — página com token para nova senha

---

## 🔧 Ajuste Pendente a Aplicar Imediatamente

> **Bordas arredondadas nos containers centrais**
> Aplicar `border-radius: 20px` + `box-shadow` nos cards de conteúdo
> de todas as páginas internas, conforme decisão confirmada pelo usuário.
> Deve ser implementado no `header.php` (classe `.page-card`) e aplicado
> a partir do primeiro módulo novo que for gerado.

---

## 📌 Instruções para Continuar na Nova Sessão

Cole este resumo no início da conversa e diga:

> *"Continuar o desenvolvimento do sistema DiTech. Temos o banco de dados,
> autenticação, dashboard e includes prontos. Aplicar bordas arredondadas
> nos containers e implementar o próximo módulo."*

**Ordem sugerida para continuar:**
1. Aplicar bordas arredondadas (ajuste rápido no `header.php`)
2. AJAX: `notificacoes.php` + `marcar_notif.php` + `busca_cep.php`
3. Módulo de Clientes completo
4. Módulo de OS completo + impressão PDF
5. Módulo de Agendamentos
6. Financeiro (receber + pagar)
7. Vendas + Estoque
8. Contratos + PDF
9. Relatórios
10. Sistema (backup + configurações)
11. Usuários + permissões
12. Recuperação de senha

---

*Resumo gerado automaticamente — DiTech v1.0 — Fevereiro/2026*
