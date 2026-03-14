<?php
require_once dirname(__DIR__) . '/middleware/session.php';
require_once __DIR__ . '/helpers.php';

$paginaAtual  = 'historico_fin';
$tituloPagina = 'Histórico Financeiro';
$db = getDB();

$filtTabela = input('tabela','GET','');
$filtAcao   = input('acao',  'GET','');
$filtDe     = input('de',    'GET','');
$filtAte    = input('ate',   'GET','');

$where=['1=1']; $params=[];
if ($filtTabela){ $where[]='tabela=?';            $params[]=$filtTabela; }
if ($filtAcao)  { $where[]='acao=?';              $params[]=$filtAcao; }
if ($filtDe)    { $where[]='DATE(criado_em)>=?';  $params[]=$filtDe; }
if ($filtAte)   { $where[]='DATE(criado_em)<=?';  $params[]=$filtAte; }

$stmt=$db->prepare("SELECT * FROM fin_historico WHERE ".implode(' AND ',$where)." ORDER BY criado_em DESC LIMIT 500");
$stmt->execute($params);
$historico=$stmt->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title">Histórico Financeiro</div>
            <div class="page-subtitle">Log completo de todas as operações — últimos 500 registros</div>
        </div>
    </div>
<div>
</div>
</div>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <div class="card-title"><i class="fa-solid fa-filter"></i> Filtros</div>
        <?php if ($filtTabela||$filtAcao||$filtDe||$filtAte): ?>
        <a href="<?= BASE_URL ?>/financeiro/historico.php" class="card-action" style="color:var(--danger)"><i class="fa-solid fa-xmark"></i> Limpar</a>
        <?php endif; ?>
    </div>
    <div class="card-body" style="padding:14px 20px">
        <form method="GET" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:10px;align-items:end">
            <div class="form-group" style="margin:0"><label class="form-label">Tabela</label>
                <select name="tabela" class="form-control">
                    <option value="">Todas</option>
                    <?php foreach (['contas_receber','contas_pagar','fin_fluxo_caixa'] as $t): ?>
                    <option value="<?= $t ?>" <?= $filtTabela===$t?'selected':'' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0"><label class="form-label">Ação</label>
                <select name="acao" class="form-control">
                    <option value="">Todas</option>
                    <?php foreach (['criado','editado','baixado','cancelado','estornado'] as $a): ?>
                    <option value="<?= $a ?>" <?= $filtAcao==$a?'selected':'' ?>><?= ucfirst($a) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0"><label class="form-label">De</label><input type="date" name="de" class="form-control" value="<?= h($filtDe) ?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Até</label><input type="date" name="ate" class="form-control" value="<?= h($filtAte) ?>"></div>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-search"></i></button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fa-solid fa-clock-rotate-left"></i> Registros
            <span style="background:var(--body-bg);padding:2px 10px;border-radius:20px;font-size:11px;font-weight:700;margin-left:6px"><?= count($historico) ?></span>
        </div>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>Data/Hora</th><th>Tabela</th><th>ID</th><th>Ação</th><th>Descrição</th><th>Valor</th></tr></thead>
        <tbody>
        <?php
        $corAcao=['criado'=>'primary','editado'=>'warning','baixado'=>'success','cancelado'=>'danger','estornado'=>'secondary'];
        foreach ($historico as $h):
            $cor=$corAcao[$h['acao']]??'secondary';
            $link = match($h['tabela']) {
                'contas_receber' => BASE_URL.'/financeiro/receber_detalhe.php?id='.$h['registro_id'],
                'contas_pagar'   => BASE_URL.'/financeiro/pagar_detalhe.php?id='.$h['registro_id'],
                default          => null
            };
        ?>
        <tr>
            <td style="font-size:12px;white-space:nowrap"><?= date('d/m/Y H:i:s',strtotime($h['criado_em'])) ?></td>
            <td><code style="font-size:11px;background:var(--body-bg);padding:2px 6px;border-radius:4px"><?= h($h['tabela']??'') ?></code></td>
            <td><?php if ($link): ?><a href="<?= $link ?>" class="link-numero">#<?= $h['registro_id'] ?></a><?php else: ?><span class="link-numero">#<?= $h['registro_id'] ?></span><?php endif; ?></td>
            <td><span class="badge-status badge-<?= $cor ?>"><?= ucfirst($h['acao']) ?></span></td>
            <td style="font-size:13px"><?= h($h['descricao']??'') ?></td>
            <td class="mono" style="color:<?= $h['valor']>0?'var(--success)':'var(--text-muted)' ?>;font-weight:<?= $h['valor']>0?'700':'400' ?>">
                <?= $h['valor'] ? moedaBR($h['valor']) : '—' ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$historico): ?>
        <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted)"><i class="fa-solid fa-inbox" style="font-size:28px;display:block;margin-bottom:8px"></i>Nenhum registro encontrado</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
