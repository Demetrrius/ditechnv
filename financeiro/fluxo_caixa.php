<?php
require_once dirname(__DIR__) . '/middleware/session.php';
require_once __DIR__ . '/helpers.php';

$paginaAtual  = 'fluxo_caixa';
$tituloPagina = 'Fluxo de Caixa';
$db = getDB();

$filtDe    = input('de',   'GET', date('Y-m-01'));
$filtAte   = input('ate',  'GET', date('Y-m-t'));
$filtTipo  = input('tipo', 'GET', '');
$filtBanco = input('banco','GET', '');

// Lançamento manual
if ($_SERVER['REQUEST_METHOD']==='POST' && $auth->validarCSRF($_POST['csrf_token']??'')) {
    $acao = input('acao','POST','lancar');

    if ($acao === 'saldo') {
        // Atualizar saldo manual de conta bancária
        $bancoId = (int)input('conta_id','POST',0);
        $novoSaldo = parseMoeda(input('saldo','POST','0'));
        if ($bancoId) {
            $db->prepare("UPDATE fin_contas_bancarias SET saldo_atual=?,atualizado_em=NOW() WHERE id=?")->execute([$novoSaldo,$bancoId]);
            $auth->setFlash('sucesso','Saldo atualizado!');
        }
    } else {
        $db->prepare("INSERT INTO fin_fluxo_caixa (data,tipo,valor,descricao,conta_bancaria_id,origem) VALUES(?,?,?,?,?,'manual')")
           ->execute([
               input('data','POST',date('Y-m-d')),
               input('tipo','POST','entrada'),
               parseMoeda(input('valor','POST','0')),
               strtoupper(trim(input('descricao','POST',''))),
               (int)input('conta_bancaria_id','POST',0)?:null,
           ]);
        $auth->setFlash('sucesso','Lançamento registrado.');
    }
    header('Location: '.BASE_URL.'/financeiro/fluxo_caixa.php?de='.$filtDe.'&ate='.$filtAte); exit;
}

$where  = ['fc.data BETWEEN ? AND ?'];
$params = [$filtDe, $filtAte];
if ($filtTipo)  { $where[]='fc.tipo=?';              $params[]=$filtTipo; }
if ($filtBanco) { $where[]='fc.conta_bancaria_id=?'; $params[]=$filtBanco; }

$lancamentos=$db->prepare("
    SELECT fc.*, cb.nome banco_nome
    FROM fin_fluxo_caixa fc
    LEFT JOIN fin_contas_bancarias cb ON cb.id=fc.conta_bancaria_id
    WHERE ".implode(' AND ',$where)."
    ORDER BY fc.data DESC, fc.id DESC
");
$lancamentos->execute($params);
$lancamentos=$lancamentos->fetchAll();

$totEnt = array_sum(array_column(array_filter($lancamentos,fn($l)=>$l['tipo']==='entrada'),'valor'));
$totSai = array_sum(array_column(array_filter($lancamentos,fn($l)=>$l['tipo']==='saida'),  'valor'));

$saldoGeral=(float)$db->query("SELECT COALESCE(SUM(saldo_atual),0) FROM fin_contas_bancarias WHERE ativo=1")->fetchColumn();

// Resumo por dia para gráfico
$resumoDia=$db->prepare("
    SELECT data,
           SUM(CASE WHEN tipo='entrada' THEN valor ELSE 0 END) entradas,
           SUM(CASE WHEN tipo='saida'   THEN valor ELSE 0 END) saidas
    FROM fin_fluxo_caixa WHERE data BETWEEN ? AND ? GROUP BY data ORDER BY data
");
$resumoDia->execute([$filtDe,$filtAte]);
$resumoDia=$resumoDia->fetchAll();

$bancos=$db->query("SELECT id,nome,saldo_atual FROM fin_contas_bancarias WHERE ativo=1 ORDER BY nome")->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">

    <div class="page-header">
        <div>
            <div class="page-title">Fluxo de Caixa</div>
            <div class="page-subtitle">Entradas e saídas do período <?= dataBR($filtDe) ?> a <?= dataBR($filtAte) ?></div>
        </div>
    </div>
<div>
</div>
</div>
<!-- KPIs -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:14px;margin-bottom:24px">
    <?php $res=$totEnt-$totSai;
    foreach ([['Saldo Contas',$saldoGeral,'var(--primary)','fa-wallet'],['Entradas',$totEnt,'var(--success)','fa-arrow-down-to-line'],['Saídas',$totSai,'var(--danger)','fa-arrow-up-from-line'],['Resultado',$res,$res>=0?'var(--success)':'var(--danger)','fa-scale-balanced']] as [$l,$v,$c,$i]): ?>
    <div class="card" style="border-top:3px solid <?= $c ?>">
        <div class="card-body" style="padding:13px 16px;display:flex;align-items:center;gap:10px">
            <i class="fa-solid <?= $i ?>" style="color:<?= $c ?>;font-size:17px;flex-shrink:0"></i>
            <div>
                <div style="font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:var(--text-muted)"><?= $l ?></div>
                <div class="mono" style="font-size:16px;font-weight:800;color:<?= $c ?>"><?= moedaBR($v) ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:1fr 310px;gap:20px;margin-bottom:20px;align-items:start">

    <div>
        <!-- Filtros -->
        <div class="card" style="margin-bottom:16px">
            <div class="card-header"><div class="card-title"><i class="fa-solid fa-filter"></i> Filtros</div></div>
            <div class="card-body" style="padding:14px 20px">
                <form method="GET" style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:10px;align-items:end">
                    <div class="form-group" style="margin:0"><label class="form-label">De</label><input type="date" name="de" class="form-control" value="<?= h($filtDe) ?>"></div>
                    <div class="form-group" style="margin:0"><label class="form-label">Até</label><input type="date" name="ate" class="form-control" value="<?= h($filtAte) ?>"></div>
                    <div class="form-group" style="margin:0"><label class="form-label">Tipo</label>
                        <select name="tipo" class="form-control">
                            <option value="">Todos</option>
                            <option value="entrada" <?= $filtTipo==='entrada'?'selected':'' ?>>Entradas</option>
                            <option value="saida"   <?= $filtTipo==='saida'?'selected':''   ?>>Saídas</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin:0"><label class="form-label">Conta</label>
                        <select name="banco" class="form-control">
                            <option value="">Todas</option>
                            <?php foreach ($bancos as $b): ?><option value="<?= $b['id'] ?>" <?= $filtBanco==$b['id']?'selected':'' ?>><?= h($b['nome']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-search"></i></button>
                </form>
            </div>
        </div>

        <!-- Gráfico -->
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fa-solid fa-chart-bar"></i> Movimento Diário</div></div>
            <div class="card-body"><canvas id="chartDia" height="200"></canvas></div>
        </div>
    </div>

    <!-- Lateral: lançamento manual + saldos -->
    <div style="display:flex;flex-direction:column;gap:16px">

        <!-- Saldos bancários -->
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fa-solid fa-building-columns"></i> Saldos das Contas</div></div>
            <form method="POST" style="padding:0">
                <input type="hidden" name="csrf_token" value="<?= h($auth->getTokenCSRF()) ?>">
                <input type="hidden" name="acao" value="saldo">
                <?php foreach ($bancos as $b): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-bottom:1px solid var(--border);gap:8px">
                    <span style="font-size:13px;font-weight:600;flex:1"><?= h($b['nome']) ?></span>
                    <span class="mono" style="font-size:13px;font-weight:700;color:<?= $b['saldo_atual']>=0?'var(--success)':'var(--danger)' ?>"><?= moedaBR($b['saldo_atual']) ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (!$bancos): ?>
                <div style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px">Nenhuma conta cadastrada</div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Lançamento manual -->
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fa-solid fa-plus-circle" style="color:var(--success)"></i> Lançamento Manual</div></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= h($auth->getTokenCSRF()) ?>">
                    <input type="hidden" name="acao" value="lancar">
                    <div class="form-group">
                        <label class="form-label">Tipo</label>
                        <div style="display:flex;gap:8px">
                            <label style="flex:1;display:flex;align-items:center;gap:6px;padding:9px 12px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:8px;cursor:pointer;font-size:13px">
                                <input type="radio" name="tipo" value="entrada" checked style="accent-color:var(--success)"><span style="color:var(--success);font-weight:600">↓ Entrada</span>
                            </label>
                            <label style="flex:1;display:flex;align-items:center;gap:6px;padding:9px 12px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:8px;cursor:pointer;font-size:13px">
                                <input type="radio" name="tipo" value="saida" style="accent-color:var(--danger)"><span style="color:var(--danger);font-weight:600">↑ Saída</span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group"><label class="form-label">Descrição</label><input type="text" name="descricao" class="form-control" required placeholder="Ex: SALDO INICIAL"></div>
                    <div class="form-group"><label class="form-label">Valor</label>
                        <div style="position:relative">
                            <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-weight:600;font-size:13px">R$</span>
                            <input type="text" name="valor" class="money-input form-control" required style="padding-left:34px;font-family:'JetBrains Mono',monospace" placeholder="0,00">
                        </div>
                    </div>
                    <div class="form-group"><label class="form-label">Data</label><input type="date" name="data" class="form-control" value="<?= date('Y-m-d') ?>"></div>
                    <div class="form-group"><label class="form-label">Conta Bancária</label>
                        <select name="conta_bancaria_id" class="form-control">
                            <option value="">— Sem conta —</option>
                            <?php foreach ($bancos as $b): ?><option value="<?= $b['id'] ?>"><?= h($b['nome']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%"><i class="fa-solid fa-floppy-disk"></i> Lançar</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Tabela de lançamentos -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fa-solid fa-receipt"></i> Lançamentos
            <span style="background:var(--body-bg);padding:2px 10px;border-radius:20px;font-size:11px;font-weight:700;margin-left:6px"><?= count($lancamentos) ?></span>
        </div>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>Data</th><th>Tipo</th><th>Descrição</th><th>Conta</th><th>Origem</th><th style="text-align:right">Valor</th></tr></thead>
        <tbody>
        <?php foreach ($lancamentos as $l): ?>
        <tr>
            <td style="white-space:nowrap"><?= dataBR($l['data']) ?></td>
            <td>
                <?php if ($l['tipo']==='entrada'): ?>
                <span class="badge-status badge-success"><i class="fa-solid fa-arrow-down"></i> Entrada</span>
                <?php else: ?>
                <span class="badge-status badge-danger"><i class="fa-solid fa-arrow-up"></i> Saída</span>
                <?php endif; ?>
            </td>
            <td><?= h($l['descricao']??'—') ?></td>
            <td style="font-size:12px"><?= h($l['banco_nome']??'—') ?></td>
            <td>
                <?php if ($l['origem']==='receber'): ?>
                <a href="<?= BASE_URL ?>/financeiro/receber_detalhe.php?id=<?= $l['origem_id'] ?>" class="badge-status badge-success" style="text-decoration:none">Receber #<?= $l['origem_id'] ?></a>
                <?php elseif ($l['origem']==='pagar'): ?>
                <a href="<?= BASE_URL ?>/financeiro/pagar_detalhe.php?id=<?= $l['origem_id'] ?>" class="badge-status badge-danger" style="text-decoration:none">Pagar #<?= $l['origem_id'] ?></a>
                <?php else: ?>
                <span class="badge-status badge-secondary">Manual</span>
                <?php endif; ?>
            </td>
            <td class="mono" style="text-align:right;font-weight:700;color:<?= $l['tipo']==='entrada'?'var(--success)':'var(--danger)' ?>">
                <?= ($l['tipo']==='entrada'?'+':'−') . moedaBR($l['valor']) ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$lancamentos): ?>
        <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted)"><i class="fa-solid fa-inbox" style="font-size:28px;display:block;margin-bottom:8px"></i>Nenhum lançamento no período</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</div>

<?php
$dias=array_map(fn($d)=>date('d/m',strtotime($d['data'])),$resumoDia);
$ents=array_map(fn($d)=>(float)$d['entradas'],$resumoDia);
$sais=array_map(fn($d)=>(float)$d['saidas'],$resumoDia);

$scriptsExtras="
<script src='https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js'></script>
<script>
new Chart(document.getElementById('chartDia').getContext('2d'),{
    type:'bar',
    data:{labels:".json_encode($dias).",datasets:[
        {label:'Entradas',data:".json_encode($ents).",backgroundColor:'rgba(16,185,129,.75)',borderRadius:4},
        {label:'Saídas',  data:".json_encode($sais).",backgroundColor:'rgba(239,68,68,.75)', borderRadius:4}
    ]},
    options:{responsive:true,plugins:{legend:{position:'top',labels:{font:{family:'Sora',size:12}}}},scales:{y:{ticks:{callback:v=>'R\$'+v.toLocaleString('pt-BR',{minimumFractionDigits:2}),font:{family:'JetBrains Mono',size:10}}}}}
});
document.querySelectorAll('.money-input').forEach(el=>{el.addEventListener('input',function(){let v=this.value.replace(/\D/g,'');v=(parseInt(v||'0')/100).toFixed(2);this.value=v.replace('.',',').replace(/\B(?=(\d{3})+(?!\d))/g,'.');});});
</script>";

require_once dirname(__DIR__) . '/includes/footer.php';
?>
