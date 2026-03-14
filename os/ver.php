<?php
/**
 * ============================================================
 *  DiTech — Ordens de Serviço: Visualização
 *  Arquivo: os/ver.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os', 'visualizar');

$paginaAtual  = 'os';
$db           = getDB();

$id = (int)input('id','GET',0);
$stmt = $db->prepare("
    SELECT os.*,
           COALESCE(c.nome, c.razao_social) AS cliente_nome,
           c.celular AS cliente_celular, c.email AS cliente_email,
           c.tipo AS cliente_tipo,
           t.nome AS tecnico_nome, t.especialidade AS tecnico_espec,
           u.nome AS usuario_nome
    FROM   ordens_servico os
    JOIN   clientes c  ON c.id  = os.cliente_id
    LEFT JOIN tecnicos t  ON t.id  = os.tecnico_id
    LEFT JOIN usuarios u  ON u.id  = os.usuario_abertura_id
    WHERE  os.id = ?
");
$stmt->execute([$id]);
$os = $stmt->fetch();
if (!$os) { $auth->setFlash('erro','OS não encontrada.'); redirecionar('/os/index.php'); }
$tituloPagina = 'OS ' . $os['numero'];

// Serviços da OS
$osServicos = $db->prepare("
    SELECT oss.*, s.nome AS servico_nome, s.descricao
    FROM   os_servicos oss JOIN servicos s ON s.id = oss.servico_id
    WHERE  oss.os_id = ?
")->execute([$id]) ? $db->query("SELECT oss.*, s.nome AS servico_nome FROM os_servicos oss JOIN servicos s ON s.id=oss.servico_id WHERE oss.os_id={$id}")->fetchAll() : [];

// Produtos/peças da OS
$osProdutos = $db->query("SELECT osp.*, p.nome AS produto_nome, p.unidade FROM os_produtos osp JOIN produtos p ON p.id=osp.produto_id WHERE osp.os_id={$id}")->fetchAll();

// Histórico
$historico = $db->query("
    SELECT h.*, u.nome AS usuario_nome
    FROM   os_historico h
    LEFT JOIN usuarios u ON u.id = h.usuario_id
    WHERE  h.os_id = {$id}
    ORDER  BY h.criado_em ASC
")->fetchAll();

// Pagamentos
$pagamentos = $db->query("
    SELECT po.*, fp.nome AS forma_nome
    FROM   pagamentos_os po JOIN formas_pagamento fp ON fp.id = po.forma_pagamento_id
    WHERE  po.os_id = {$id}
")->fetchAll();
$totalPago = array_sum(array_column($pagamentos, 'valor'));
$saldo     = $os['valor_total'] - $totalPago;

// Muda status via GET (ação rápida)
if (isset($_GET['acao']) && pode('os','editar')) {
    $token = $_GET['token'] ?? '';
    if ($auth->validarCSRF($token)) {
        $novoStatus = match($_GET['acao']) {
            'iniciar'   => 'em_andamento',
            'finalizar' => 'finalizada',
            'entregar'  => 'entregue',
            default     => null,
        };
        if ($novoStatus) {
            $campo = $novoStatus === 'finalizada' ? ', data_conclusao = NOW()' : ($novoStatus === 'entregue' ? ', data_entrega = NOW()' : '');
            $db->prepare("UPDATE ordens_servico SET status=? {$campo} WHERE id=?")->execute([$novoStatus, $id]);
            $db->prepare("INSERT INTO os_historico (os_id, usuario_id, status_anterior, status_novo, descricao) VALUES (?,?,?,?,?)")
               ->execute([$id, $auth->getId(), $os['status'], $novoStatus, 'Status alterado por ' . $auth->getNome()]);
            $auth->setFlash('sucesso', 'Status atualizado!');
            redirecionar('/os/ver.php?id='.$id);
        }
    }
}

$token = h($auth->getTokenCSRF());

$corPrioridade = match($os['prioridade']) {
    'urgente' => ['#EF4444','rgba(239,68,68,.1)'],
    'alta'    => ['#F59E0B','rgba(245,158,11,.1)'],
    'normal'  => ['#6B7A99','rgba(107,114,153,.1)'],
    'baixa'   => ['#10B981','rgba(16,185,129,.1)'],
    default   => ['#6B7A99','rgba(107,114,153,.1)'],
};

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- PAGE HEADER -->
<div class="page-header">
    <div style="display:flex;align-items:center;gap:14px">
        <div>
            <div style="display:flex;align-items:center;gap:12px">
                <div class="page-title"><?= h($os['numero']) ?></div>
                <?= badgeOS($os['status']) ?>
                <span style="font-size:11px;font-weight:600;color:<?= $corPrioridade[0] ?>;background:<?= $corPrioridade[1] ?>;padding:3px 10px;border-radius:20px">
                    ● <?= ucfirst($os['prioridade']) ?>
                </span>
            </div>
            <div class="page-subtitle">
                Aberta em <?= dataFormatada($os['data_abertura'], true) ?>
                por <?= h($os['usuario_nome'] ?? '—') ?>
                <?php if ($os['data_previsao']): ?>
                · Previsão: <strong><?= dataFormatada($os['data_previsao']) ?></strong>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="page-actions" style="flex-wrap:wrap">
        <!-- Ações rápidas de status -->
        <?php if ($os['status']==='aberta' && pode('os','editar')): ?>
        <a href="?id=<?= $id ?>&acao=iniciar&token=<?= $token ?>" class="btn btn-outline" style="border-color:var(--warning);color:var(--warning)">
            <i class="fa-solid fa-play"></i> Iniciar
        </a>
        <?php endif; ?>
        <?php if ($os['status']==='em_andamento' && pode('os','editar')): ?>
        <a href="?id=<?= $id ?>&acao=finalizar&token=<?= $token ?>" class="btn btn-outline" style="border-color:var(--success);color:var(--success)">
            <i class="fa-solid fa-check"></i> Finalizar
        </a>
        <?php endif; ?>
        <?php if ($os['status']==='finalizada' && pode('os','editar')): ?>
        <a href="?id=<?= $id ?>&acao=entregar&token=<?= $token ?>" class="btn btn-outline" style="border-color:var(--primary);color:var(--primary)">
            <i class="fa-solid fa-box-open"></i> Registrar Entrega
        </a>
        <?php endif; ?>

        <?php if (pode('os','editar') && !in_array($os['status'],['cancelada','entregue'])): ?>
        <a href="<?= BASE_URL ?>/os/editar.php?id=<?= $id ?>" class="btn btn-outline">
            <i class="fa-solid fa-pen"></i> Editar
        </a>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/os/imprimir.php?id=<?= $id ?>" class="btn btn-outline" target="_blank">
            <i class="fa-solid fa-print"></i> Imprimir OS
        </a>
        <a href="<?= BASE_URL ?>/os/termo.php?id=<?= $id ?>" class="btn btn-outline" target="_blank">
            <i class="fa-solid fa-file-contract"></i> Termo PDF
        </a>

        <?php if (!in_array($os['status'],['cancelada','entregue','finalizada']) && pode('os','editar')): ?>
        <a href="<?= BASE_URL ?>/os/cancelar.php?id=<?= $id ?>" class="btn btn-outline" style="border-color:var(--danger);color:var(--danger)">
            <i class="fa-solid fa-ban"></i> Cancelar
        </a>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/os/index.php" class="btn btn-outline">
            <i class="fa-solid fa-arrow-left"></i> Voltar
        </a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px">

    <!-- COLUNA PRINCIPAL -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <!-- Equipamento -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-laptop" style="color:var(--primary)"></i> Equipamento
            </div>
            <div style="padding:20px 22px;display:grid;grid-template-columns:repeat(4,1fr);gap:14px">
                <?php
                $itensEq = [
                    'Tipo'     => $os['equipamento_tipo'],
                    'Marca'    => $os['equipamento_marca'],
                    'Modelo'   => $os['equipamento_modelo'],
                    'Série'    => $os['equipamento_serie'],
                    'Cor'      => $os['equipamento_cor'],
                    'Acessórios'=> $os['acessorios'],
                    'Condição' => $os['condicao_entrada'],
                    'Senha'    => $os['senha_equipamento'],
                ];
                foreach ($itensEq as $k => $v): if (!$v) continue; ?>
                <div style="background:var(--body-bg);border-radius:10px;padding:12px">
                    <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:4px"><?= $k ?></div>
                    <div style="font-size:13px;font-weight:600;color:var(--text-main)"><?= h($v) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Problema e diagnóstico -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-bug" style="color:var(--primary)"></i> Problema e Diagnóstico
            </div>
            <div style="padding:20px 22px;display:grid;grid-template-columns:1fr 1fr;gap:20px">
                <div>
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px">Problema Relatado</div>
                    <div style="font-size:13px;color:var(--text-main);line-height:1.6;background:var(--body-bg);padding:12px;border-radius:10px"><?= nl2br(h($os['problema_relatado'])) ?></div>
                </div>
                <?php if ($os['observacoes_internas'] && pode('os','editar')): ?>
                <div>
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px">Observações Internas <span style="color:var(--warning)">(Técnicos)</span></div>
                    <div style="font-size:13px;color:var(--text-main);line-height:1.6;background:rgba(245,158,11,.06);padding:12px;border-radius:10px;border:1px solid rgba(245,158,11,.2)"><?= nl2br(h($os['observacoes_internas'])) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Serviços -->
        <?php if (!empty($osServicos)): ?>
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-list-check" style="color:var(--primary)"></i> Serviços
            </div>
            <table style="width:100%;border-collapse:collapse;font-size:13px">
                <thead><tr>
                    <?php foreach(['Serviço','Qtd','Valor Unit.','Total'] as $th): ?>
                    <th style="padding:10px 18px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)"><?= $th ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                <?php foreach ($osServicos as $s): ?>
                <tr>
                    <td style="padding:12px 18px;border-bottom:1px solid var(--border);font-weight:600"><?= h($s['servico_nome']) ?></td>
                    <td style="padding:12px 18px;border-bottom:1px solid var(--border);text-align:center"><?= $s['quantidade'] ?></td>
                    <td style="padding:12px 18px;border-bottom:1px solid var(--border)"><?= moeda($s['valor_unitario']) ?></td>
                    <td style="padding:12px 18px;border-bottom:1px solid var(--border);font-weight:700"><?= moeda($s['valor_total']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Peças/Produtos -->
        <?php if (!empty($osProdutos)): ?>
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-boxes-stacked" style="color:var(--primary)"></i> Peças Utilizadas
            </div>
            <table style="width:100%;border-collapse:collapse;font-size:13px">
                <thead><tr>
                    <?php foreach(['Produto','Qtd','Valor Unit.','Total'] as $th): ?>
                    <th style="padding:10px 18px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)"><?= $th ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                <?php foreach ($osProdutos as $p): ?>
                <tr>
                    <td style="padding:12px 18px;border-bottom:1px solid var(--border);font-weight:600"><?= h($p['produto_nome']) ?></td>
                    <td style="padding:12px 18px;border-bottom:1px solid var(--border);text-align:center"><?= $p['quantidade'] ?> <?= h($p['unidade']??'') ?></td>
                    <td style="padding:12px 18px;border-bottom:1px solid var(--border)"><?= moeda($p['valor_unitario']) ?></td>
                    <td style="padding:12px 18px;border-bottom:1px solid var(--border);font-weight:700"><?= moeda($p['valor_total']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Histórico -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:space-between">
                <div style="font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                    <i class="fa-solid fa-timeline" style="color:var(--primary)"></i> Histórico / Anotações
                </div>
                <?php if (pode('os','editar')): ?>
                <button onclick="document.getElementById('formAnotacao').style.display=document.getElementById('formAnotacao').style.display==='none'?'block':'none'"
                        class="btn btn-sm btn-outline">
                    <i class="fa-solid fa-plus"></i> Adicionar Anotação
                </button>
                <?php endif; ?>
            </div>

            <!-- Form anotação -->
            <?php if (pode('os','editar')): ?>
            <form method="POST" action="<?= BASE_URL ?>/os/anotar.php" id="formAnotacao" style="display:none;padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg)">
                <input type="hidden" name="os_id" value="<?= $id ?>">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <textarea name="descricao" class="form-control" rows="3" placeholder="Descreva o andamento, observação ou diagnóstico..." required></textarea>
                <div style="display:flex;gap:8px;margin-top:10px;justify-content:flex-end">
                    <button type="button" onclick="this.closest('form').style.display='none'" class="btn btn-sm btn-outline">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fa-solid fa-floppy-disk"></i> Salvar</button>
                </div>
            </form>
            <?php endif; ?>

            <div style="padding:8px 22px">
            <?php foreach (array_reverse($historico) as $h): ?>
            <div style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid var(--border)">
                <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;color:white;font-size:12px;font-weight:700;flex-shrink:0">
                    <?= strtoupper(substr($h['usuario_nome']??'S',0,1)) ?>
                </div>
                <div style="flex:1">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px">
                        <span style="font-size:13px;font-weight:600;color:var(--text-main)"><?= h($h['usuario_nome']??'Sistema') ?></span>
                        <?php if ($h['status_anterior'] && $h['status_novo']): ?>
                        <span style="font-size:11px;color:var(--text-muted)">
                            <?= badgeOS($h['status_anterior']) ?> → <?= badgeOS($h['status_novo']) ?>
                        </span>
                        <?php endif; ?>
                        <span style="font-size:11px;color:var(--text-muted);margin-left:auto;font-family:'JetBrains Mono',monospace"><?= dataFormatada($h['criado_em'], true) ?></span>
                    </div>
                    <?php if ($h['descricao']): ?>
                    <div style="font-size:13px;color:var(--text-muted);line-height:1.5"><?= nl2br(h($h['descricao'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
        </div>

    </div><!-- /coluna principal -->

    <!-- COLUNA LATERAL -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <!-- Cliente -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-user" style="color:var(--primary)"></i> Cliente
            </div>
            <div style="padding:18px 20px">
                <div style="font-size:14px;font-weight:700;color:var(--text-main);margin-bottom:10px">
                    <a href="<?= BASE_URL ?>/clientes/ver.php?id=<?= $os['cliente_id'] ?>" style="color:var(--primary)"><?= h($os['cliente_nome']) ?></a>
                </div>
                <?php if ($os['cliente_celular']): ?>
                <div style="font-size:13px;color:var(--text-muted);margin-bottom:6px"><i class="fa-solid fa-phone" style="width:16px"></i> <?= h($os['cliente_celular']) ?></div>
                <?php endif; ?>
                <?php if ($os['cliente_email']): ?>
                <div style="font-size:13px;color:var(--text-muted)"><i class="fa-solid fa-envelope" style="width:16px"></i> <?= h($os['cliente_email']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Técnico -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-user-gear" style="color:var(--primary)"></i> Técnico
            </div>
            <div style="padding:18px 20px">
                <?php if ($os['tecnico_nome']): ?>
                <div style="font-size:14px;font-weight:700;color:var(--text-main)"><?= h($os['tecnico_nome']) ?></div>
                <?php if ($os['tecnico_espec']): ?>
                <div style="font-size:12px;color:var(--text-muted);margin-top:4px"><?= h($os['tecnico_espec']) ?></div>
                <?php endif; ?>
                <?php else: ?>
                <div style="font-size:13px;color:var(--text-muted);font-style:italic">Sem técnico atribuído</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Financeiro -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-calculator" style="color:var(--primary)"></i> Financeiro
            </div>
            <div style="padding:18px 20px">
                <?php foreach ([
                    ['Serviços',  $os['valor_servicos'],  'var(--text-main)'],
                    ['Peças',     $os['valor_produtos'],  'var(--text-main)'],
                    //['Outros',    $os['valor_outros'],    'var(--text-main)'],
                    ['Desconto',  -$os['valor_desconto'], 'var(--danger)'],
                ] as [$k, $v, $cor]): if (abs($v) < 0.01) continue; ?>
                <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px">
                    <span style="color:var(--text-muted)"><?= $k ?></span>
                    <span style="color:<?= $cor ?>;font-weight:600"><?= moeda($v) ?></span>
                </div>
                <?php endforeach; ?>
                <div style="display:flex;justify-content:space-between;padding:12px 0 0;font-size:15px">
                    <span style="font-weight:700;color:var(--text-main)">Total</span>
                    <span style="font-weight:800;color:var(--primary)"><?= moeda($os['valor_total']) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px">
                    <span style="color:var(--text-muted)">Pago</span>
                    <span style="color:var(--success);font-weight:600"><?= moeda($totalPago) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px">
                    <span style="color:var(--text-muted)">Saldo</span>
                    <span style="color:<?= $saldo>0?'var(--danger)':'var(--success)' ?>;font-weight:700"><?= moeda($saldo) ?></span>
                </div>
                <?php if ($saldo > 0 && pode('os','editar')): ?>
                <div style="margin-top:12px">
                    <a href="<?= BASE_URL ?>/financeiro/registrar_pagamento.php?os_id=<?= $id ?>" class="btn btn-success" style="width:100%;justify-content:center">
                        <i class="fa-solid fa-circle-dollar-to-slot"></i> Registrar Pagamento
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <!-- Pagamentos registrados -->
            <?php if (!empty($pagamentos)): ?>
            <div style="padding:0 20px 16px">
                <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px">Pagamentos</div>
                <?php foreach ($pagamentos as $pg): ?>
                <div style="display:flex;justify-content:space-between;font-size:12px;padding:5px 0;border-bottom:1px solid var(--border)">
                    <span style="color:var(--text-muted)"><?= h($pg['forma_nome']) ?> · <?= dataFormatada($pg['criado_em']) ?> <?= $pg['parcelas'] > 1 ? '· '.$pg['parcelas'].'x' : '' ?></span>
                    <span style="font-weight:600;color:var(--success)"><?= moeda($pg['valor']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Garantia -->
        <?php if ($os['garantia_dias'] > 0): ?>
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:18px 20px">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:6px">
                <i class="fa-solid fa-shield-check" style="color:var(--success)"></i> Garantia
            </div>
            <div style="font-size:20px;font-weight:800;color:var(--success)"><?= $os['garantia_dias'] ?> dias</div>
            <?php if ($os['data_conclusao']): ?>
            <div style="font-size:12px;color:var(--text-muted);margin-top:4px">
                Até: <?= date('d/m/Y', strtotime($os['data_conclusao'].' +'.$os['garantia_dias'].' days')) ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div><!-- /coluna lateral -->

</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
