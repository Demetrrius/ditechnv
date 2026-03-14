<?php
/**
 * ============================================================
 * DiTech — Middleware de Sessão
 * Arquivo: middleware/session.php
 * Compatível com PHP 7.4+
 * ============================================================
 */

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/src/Auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';


$auth = new Auth();

// ══════════════════════════════════════════════════════════════
//  HELPERS GLOBAIS
// ══════════════════════════════════════════════════════════════

/**
 * Escapa string para exibição segura em HTML.
 */
function h($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Formata valor monetário no padrão brasileiro.
 */
function moeda(float $valor, bool $simbolo = true): string
{
    $fmt = number_format(abs($valor), 2, ',', '.');
    $neg = $valor < 0 ? '-' : '';
    return $neg . ($simbolo ? 'R$ ' : '') . $fmt;
}

/**
 * Formata data do banco (Y-m-d) para exibição (d/m/Y).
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
        'aberta'               => ['Aberta',          'info'],
        'em_andamento'         => ['Em andamento',     'warning'],
        'aguardando_peca'      => ['Ag. peça',         'secondary'],
        'aguardando_aprovacao' => ['Ag. aprovação',    'secondary'],
        'finalizada'           => ['Finalizada',       'success'],
        'cancelada'            => ['Cancelada',        'danger'],
        'entregue'             => ['Entregue',         'primary'],
    ];
    $item  = isset($map[$status]) ? $map[$status] : [$status, 'secondary'];
    $label = $item[0];
    $cor   = $item[1];
    return "<span class=\"badge-status badge-{$cor}\">{$label}</span>";
}

/**
 * Retorna badge HTML colorido conforme status financeiro.
 */
function badgeFinanceiro(string $status): string
{
    $map = [
        'aberta'    => ['Em aberto',  'info'],
        'parcial'   => ['Parcial',    'warning'],
        'paga'      => ['Paga',       'success'],
        'vencida'   => ['Vencida',    'danger'],
        'cancelada' => ['Cancelada',  'secondary'],
    ];
    $item  = isset($map[$status]) ? $map[$status] : [$status, 'secondary'];
    $label = $item[0];
    $cor   = $item[1];
    return "<span class=\"badge-status badge-{$cor}\">{$label}</span>";
}

/**
 * Gera campo oculto com token CSRF para formulários.
 */
function csrfField(): string
{
    global $auth;
    $token = h($auth->getTokenCSRF());
    return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$token}\">";
}

/**
 * Valida e retorna string de POST/GET com fallback.
 */
function input(string $campo, string $metodo = 'POST', $padrao = '')
{
    $fonte = strtoupper($metodo) === 'GET' ? $_GET : $_POST;
    return isset($fonte[$campo]) ? trim($fonte[$campo]) : $padrao;
}

/**
 * Redireciona para uma URL e encerra o script.
 */
function redirecionar(string $url): void
{
    if (strpos($url, 'http') !== 0) {
        $url = BASE_URL . '/' . ltrim($url, '/');
    }
    header('Location: ' . $url);
    exit;
}

/**
 * Exibe alertas flash e limpa da sessão.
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
    foreach ($tipos as $tipo => $item) {
        $cor    = $item[0];
        $icone  = $item[1];
        $msg    = $auth->getFlash($tipo);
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
 * Verifica se o usuário atual tem permissão.
 */
function pode(string $modulo, string $acao = 'visualizar'): bool
{
    global $auth;
    return $auth->temPermissao($modulo, $acao);
}

/**
 * Formata número de OS como link clicável.
 */
function linkOS(string $numero, int $id): string
{
    return "<a href=\"" . BASE_URL . "/os/ver.php?id={$id}\" class=\"link-numero\">{$numero}</a>";
}

/**
 * Trunca texto longo com reticências.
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
 * Converte valor monetário "1.500,50" para float 1500.50.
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
 * Gera número único para OS/Venda/Contrato.
 */
function gerarNumero(string $tipo): string
{
    $db   = getDB();
    $proc = null;
    $tabela = null;

    if ($tipo === 'os') { 
        $proc = 'sp_proximo_numero_os'; 
        $tabela = 'ordens_servico';
    }
    if ($tipo === 'venda') { 
        $proc = 'sp_proximo_numero_venda'; 
        $tabela = 'vendas';
    }
    if ($tipo === 'contrato') { 
        $proc = 'sp_proximo_numero_contrato'; 
        $tabela = 'contratos';
    }

    if (!$proc) return '';

    try {
        // Tenta executar a procedure
        $stmt = $db->query("CALL {$proc}(@numero)");
        $stmt->closeCursor();
        return (string) $db->query("SELECT @numero")->fetchColumn();
    } catch (PDOException $e) {
        // Fallback: Se a procedure não existe (Erro 1305), calcula manualmente
        if ($e->getCode() == '42000' || strpos($e->getMessage(), '1305') !== false) {
            $prefixo = strtoupper(substr($tipo, 0, 3));
            $ano = date('Y');
            $ultimo = $db->query("SELECT numero FROM {$tabela} ORDER BY id DESC LIMIT 1")->fetchColumn();
            
            if (!$ultimo) return $prefixo . $ano . "0001";
            
            $sequencial = (int) preg_replace('/[^0-9]/', '', $ultimo);
            return $prefixo . $ano . str_pad($sequencial + 1, 4, '0', STR_PAD_LEFT);
        }
        throw $e;
    }
}

/**
 * Retorna notificações não lidas do usuário logado.
 */
function getNotificacoes(int $limite = 10): array
{
    global $auth;
    if (!$auth->estaLogado()) return [];

    $db  = getDB();
    $uid = $auth->getId();

    try {
        $stmt = $db->prepare(
            "SELECT id, titulo, mensagem, lida, criado_em
             FROM   notificacoes
             WHERE  (usuario_id = ? OR usuario_id IS NULL)
               AND  lida = 0
             ORDER BY criado_em DESC
             LIMIT  ?"
        );
        $stmt->bindValue(1, $uid, PDO::PARAM_INT);
        $stmt->bindValue(2, $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Conta notificações não lidas.
 */
function contarNotificacoes(): int
{
    global $auth;
    if (!$auth->estaLogado()) return 0;

    $db  = getDB();
    $uid = $auth->getId();

    try {
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM notificacoes
             WHERE  (usuario_id = ? OR usuario_id IS NULL)
               AND  lida = 0"
        );
        $stmt->execute([$uid]);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}