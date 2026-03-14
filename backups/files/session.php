<?php
/**
 * ============================================================
 *  DiTech — Middleware de Sessão
 *  Arquivo: middleware/session.php
 *  Descrição: Deve ser incluído no TOPO de toda página
 *             protegida do sistema. Garante que apenas
 *             usuários autenticados acessem o conteúdo,
 *             fornece helpers globais e carrega os dados
 *             do usuário logado na variável $auth.
 *
 *  Uso em qualquer página protegida:
 *      require_once __DIR__ . '/../middleware/session.php';
 *      $auth->exigirLogin();
 * ============================================================
 */

// ── Carrega configurações e classe Auth ───────────────────────
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/src/Auth.php';

// ── Instância global de autenticação ─────────────────────────
$auth = new Auth();

// ══════════════════════════════════════════════════════════════
//  HELPERS GLOBAIS
//  Funções utilitárias disponíveis em todas as páginas
// ══════════════════════════════════════════════════════════════

/**
 * Escapa string para exibição segura em HTML.
 * Sempre use ao exibir dados vindos do banco ou do usuário.
 *
 * Exemplo: echo h($cliente['nome']);
 */
function h(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Formata valor monetário no padrão brasileiro.
 *
 * Exemplo: echo moeda(1500.50) → "R$ 1.500,50"
 */
function moeda(float $valor, bool $simbolo = true): string
{
    $fmt = number_format(abs($valor), 2, ',', '.');
    $neg = $valor < 0 ? '-' : '';
    return $neg . ($simbolo ? 'R$ ' : '') . $fmt;
}

/**
 * Formata data do banco (Y-m-d) para exibição (d/m/Y).
 *
 * Exemplo: echo dataFormatada('2025-02-27') → "27/02/2025"
 */
function dataFormatada(?string $data, bool $comHora = false): string
{
    if (empty($data)) return '—';
    $formato = $comHora ? 'd/m/Y H:i' : 'd/m/Y';
    return date($formato, strtotime($data));
}

/**
 * Retorna badge HTML colorido conforme o status da OS.
 */
function badgeOS(string $status): string
{
    $map = [
        'aberta'              => ['Aberta',             'info'],
        'em_andamento'        => ['Em andamento',        'warning'],
        'aguardando_peca'     => ['Ag. peça',            'secondary'],
        'aguardando_aprovacao'=> ['Ag. aprovação',       'secondary'],
        'finalizada'          => ['Finalizada',          'success'],
        'cancelada'           => ['Cancelada',           'danger'],
        'entregue'            => ['Entregue',            'primary'],
    ];
    [$label, $cor] = $map[$status] ?? [$status, 'secondary'];
    return "<span class=\"badge-status badge-{$cor}\">{$label}</span>";
}

/**
 * Retorna badge HTML colorido conforme status financeiro.
 */
function badgeFinanceiro(string $status): string
{
    $map = [
        'aberta'   => ['Em aberto',  'info'],
        'parcial'  => ['Parcial',    'warning'],
        'paga'     => ['Paga',       'success'],
        'vencida'  => ['Vencida',    'danger'],
        'cancelada'=> ['Cancelada',  'secondary'],
    ];
    [$label, $cor] = $map[$status] ?? [$status, 'secondary'];
    return "<span class=\"badge-status badge-{$cor}\">{$label}</span>";
}

/**
 * Gera campo oculto com token CSRF para formulários.
 * Sempre inclua em todo <form> do sistema.
 *
 * Exemplo: <?= csrfField() ?>
 */
function csrfField(): string
{
    global $auth;
    $token = h($auth->getTokenCSRF());
    return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$token}\">";
}

/**
 * Valida e retorna string de POST/GET com fallback.
 *
 * Exemplo: $nome = input('nome', 'POST', '');
 */
function input(string $campo, string $metodo = 'POST', mixed $padrao = ''): mixed
{
    $fonte = strtoupper($metodo) === 'GET' ? $_GET : $_POST;
    return isset($fonte[$campo]) ? trim($fonte[$campo]) : $padrao;
}

/**
 * Redireciona para uma URL e encerra o script.
 *
 * Exemplo: redirecionar('/ditechnv/clientes.php');
 */
function redirecionar(string $url): never
{
    // URL relativa → absoluta
    if (!str_starts_with($url, 'http')) {
        $url = BASE_URL . '/' . ltrim($url, '/');
    }
    header('Location: ' . $url);
    exit;
}

/**
 * Exibe alertas flash (sucesso, erro, aviso) e limpa da sessão.
 * Chame logo após o <body> em todas as páginas protegidas.
 */
function exibirFlash(): string
{
    global $auth;
    $tipos = [
        'sucesso' => ['success', 'fa-circle-check'],
        'erro'    => ['danger',  'fa-circle-xmark'],
        'aviso'   => ['warning', 'fa-triangle-exclamation'],
        'info'    => ['info',    'fa-circle-info'],
    ];

    $html = '';
    foreach ($tipos as $tipo => [$cor, $icone]) {
        $msg = $auth->getFlash($tipo);
        if ($msg) {
            $html .= "
            <div class=\"alert alert-{$cor}\" role=\"alert\">
                <i class=\"fa-solid {$icone}\"></i>
                " . h($msg) . "
                <button class=\"alert-close\" onclick=\"this.parentElement.remove()\">&times;</button>
            </div>";
        }
    }
    return $html;
}

/**
 * Verifica se o usuário atual tem permissão — helper curto.
 *
 * Exemplo: if (pode('os', 'editar')) { ... }
 */
function pode(string $modulo, string $acao = 'visualizar'): bool
{
    global $auth;
    return $auth->temPermissao($modulo, $acao);
}

/**
 * Formata número de OS/Venda/Contrato como link clicável.
 */
function linkOS(string $numero, int $id): string
{
    return "<a href=\"" . BASE_URL . "/os/ver.php?id={$id}\" class=\"link-numero\">{$numero}</a>";
}

/**
 * Trunca texto longo com reticências.
 *
 * Exemplo: echo truncar($descricao, 80)
 */
function truncar(string $texto, int $limite = 100): string
{
    $texto = strip_tags($texto);
    if (mb_strlen($texto) <= $limite) return $texto;
    return mb_substr($texto, 0, $limite) . '…';
}

/**
 * Converte data do formulário (d/m/Y) para formato do banco (Y-m-d).
 */
function dataParaBanco(?string $data): ?string
{
    if (empty($data)) return null;
    $d = DateTime::createFromFormat('d/m/Y', trim($data));
    return $d ? $d->format('Y-m-d') : null;
}

/**
 * Converte valor monetário do formulário "1.500,50" para float 1500.50.
 */
function valorParaFloat(string $valor): float
{
    $valor = str_replace(['R$', ' ', '.'], '', $valor);
    $valor = str_replace(',', '.', $valor);
    return (float) $valor;
}

/**
 * Retorna saudação conforme horário do dia.
 */
function saudacao(): string
{
    $h = (int) date('H');
    if ($h < 12) return 'Bom dia';
    if ($h < 18) return 'Boa tarde';
    return 'Boa noite';
}

/**
 * Gera número único para OS/Venda/Contrato via procedure do banco.
 *
 * @param string $tipo 'os' | 'venda' | 'contrato'
 */
function gerarNumero(string $tipo): string
{
    $db   = getDB();
    $proc = match($tipo) {
        'os'       => 'sp_proximo_numero_os',
        'venda'    => 'sp_proximo_numero_venda',
        'contrato' => 'sp_proximo_numero_contrato',
        default    => throw new InvalidArgumentException("Tipo inválido: {$tipo}"),
    };

    $stmt = $db->query("CALL {$proc}(@numero)");
    $stmt->closeCursor();
    return $db->query("SELECT @numero")->fetchColumn();
}

/**
 * Retorna as notificações não lidas para o usuário logado.
 * Usado no sino de notificações da topbar.
 */
function getNotificacoes(int $limite = 10): array
{
    global $auth;
    if (!$auth->estaLogado()) return [];

    $db   = getDB();
    $uid  = $auth->getId();

    $stmt = $db->prepare("
        SELECT id, tipo, titulo, mensagem, link, lida, criado_em
        FROM   notificacoes
        WHERE  (usuario_id = :uid OR usuario_id IS NULL)
          AND  lida = 0
        ORDER BY criado_em DESC
        LIMIT  :lim
    ");
    $stmt->bindValue(':uid', $uid, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limite, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Conta notificações não lidas (para o badge do sino).
 */
function contarNotificacoes(): int
{
    global $auth;
    if (!$auth->estaLogado()) return 0;

    $db  = getDB();
    $uid = $auth->getId();

    $stmt = $db->prepare("
        SELECT COUNT(*) FROM notificacoes
        WHERE  (usuario_id = :uid OR usuario_id IS NULL)
          AND  lida = 0
    ");
    $stmt->execute([':uid' => $uid]);
    return (int) $stmt->fetchColumn();
}
