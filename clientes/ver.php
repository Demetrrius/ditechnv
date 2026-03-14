<?php
/**
 * ============================================================
 *  DiTech — Clientes: Perfil / Visualização
 *  Arquivo: clientes/ver.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('clientes', 'visualizar');

$paginaAtual  = 'clientes';
$tituloPagina = 'Perfil do Cliente';
$db           = getDB();

$id = (int)input('id','GET',0);
$stmt = $db->prepare("SELECT * FROM clientes WHERE id = ?");
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) { $auth->setFlash('erro','Cliente não encontrado.'); redirecionar('/clientes/index.php'); }
$tituloPagina = 'Cliente — ' . ($c['tipo']==='PF' ? $c['nome'] : $c['razao_social']);

// OS do cliente
$osCliente = $db->prepare("
    SELECT os.id, os.numero, os.status, os.data_abertura, os.valor_total,
           os.problema_relatado, t.nome AS tecnico
    FROM   ordens_servico os
    LEFT JOIN tecnicos t ON t.id = os.tecnico_id
    WHERE  os.cliente_id = ?
    ORDER  BY os.data_abertura DESC LIMIT 10
");
$osCliente->execute([$id]);
$ordens = $osCliente->fetchAll();

// Financeiro do cliente
$financeiro = $db->query("
    SELECT COALESCE(SUM(CASE WHEN status='paga' THEN valor_pago ELSE 0 END),0) AS total_pago,
           COALESCE(SUM(CASE WHEN status IN ('aberta','parcial') THEN (valor - valor_pago - desconto) ELSE 0 END),0) AS em_aberto
    FROM   contas_receber WHERE cliente_id = {$id}
")->fetch();

function formatarDoc(?string $v, string $tipo): string {
    $v = preg_replace('/\D/','',$v??'');
    if ($tipo==='PF' && strlen($v)===11) return substr($v,0,3).'.'.substr($v,3,3).'.'.substr($v,6,3).'-'.substr($v,9,2);
    if ($tipo==='PJ' && strlen($v)===14) return substr($v,0,2).'.'.substr($v,2,3).'.'.substr($v,5,3).'/'.substr($v,8,4).'-'.substr($v,12,2);
    return $v ?: '—';
}
function tel(?string $v): string {
    $v = preg_replace('/\D/','',$v??'');
    if (strlen($v)===11) return '('.substr($v,0,2).') '.substr($v,2,5).'-'.substr($v,7,4);
    if (strlen($v)===10) return '('.substr($v,0,2).') '.substr($v,2,4).'-'.substr($v,6,4);
    return $v ?: '—';
}

require_once dirname(__DIR__) . '/includes/header.php';
?>


    

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div style="display:flex;align-items:center;gap:16px">
            <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;color:white;font-size:18px;font-weight:800">
                <?= strtoupper(substr($c['tipo']==='PF'?$c['nome']:$c['razao_social'],0,1)) ?>
            </div>
            <div>
                <div class="page-title"><?= h($c['tipo']==='PF' ? $c['nome'] : $c['razao_social']) ?></div>
                <div class="page-subtitle">
                    <?= $c['tipo']==='PF' ? 'Pessoa Física' : 'Pessoa Jurídica' ?>
                    &nbsp;·&nbsp; Cadastrado em <?= dataFormatada($c['criado_em']) ?>
                    &nbsp;·&nbsp;
                    <span style="color:<?= $c['ativo']?'var(--success)':'var(--danger)' ?>;font-weight:600">
                        <?= $c['ativo'] ? '● Ativo' : '● Inativo' ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="page-actions">
            <?php if (pode('clientes','editar')): ?>
            <a href="<?= BASE_URL ?>/clientes/editar.php?id=<?= $id ?>" class="btn btn-outline">
                <i class="fa-solid fa-pen"></i> Editar
            </a>
            <?php endif; ?>
            <?php if (pode('os','criar')): ?>
            <a href="<?= BASE_URL ?>/os/nova.php?cliente_id=<?= $id ?>" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Nova OS
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/clientes/index.php" class="btn btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</div>

<!-- Resumo financeiro rápido -->
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px">
    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:18px 20px">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px">Total de OS</div>
        <div style="font-size:28px;font-weight:800;color:var(--primary)"><?= count($ordens) ?></div>
    </div>
    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:18px 20px">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px">Total Pago</div>
        <div style="font-size:22px;font-weight:800;color:var(--success)"><?= moeda($financeiro['total_pago']) ?></div>
    </div>
    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:18px 20px">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px">Em Aberto</div>
        <div style="font-size:22px;font-weight:800;color:<?= $financeiro['em_aberto']>0?'var(--danger)':'var(--text-main)' ?>"><?= moeda($financeiro['em_aberto']) ?></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:340px 1fr;gap:20px">

    <!-- Dados cadastrais -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-id-card" style="color:var(--primary)"></i> Dados Cadastrais
            </div>
            <div style="padding:18px 20px">
                <?php
                $infos = $c['tipo']==='PF'
                    ? [['CPF', formatarDoc($c['cpf'],'PF')], ['RG',$c['rg']??'—'], ['Nascimento', dataFormatada($c['data_nascimento'])]]
                    : [['CNPJ', formatarDoc($c['cnpj'],'PJ')], ['IE',$c['inscricao_estadual']??'—'], ['Nome Fantasia',$c['nome_fantasia']??'—'], ['Responsável',$c['contato_responsavel']??'—']];
                foreach ($infos as [$k,$v]):
                ?>
                <div style="display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border);font-size:13px">
                    <span style="color:var(--text-muted);font-weight:500"><?= $k ?></span>
                    <span style="color:var(--text-main);font-weight:600;font-family:'JetBrains Mono',monospace;font-size:12px"><?= h($v) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-phone" style="color:var(--primary)"></i> Contato
            </div>
            <div style="padding:18px 20px">
                <?php foreach ([['Telefone',tel($c['telefone'])],['Celular',tel($c['celular'])],['E-mail',$c['email']??'—']] as [$k,$v]): ?>
                <div style="display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border);font-size:13px">
                    <span style="color:var(--text-muted);font-weight:500"><?= $k ?></span>
                    <span style="color:var(--text-main);font-weight:600"><?= h($v) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($c['logradouro']): ?>
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-location-dot" style="color:var(--primary)"></i> Endereço
            </div>
            <div style="padding:18px 20px;font-size:13px;color:var(--text-main);line-height:1.7">
                <?= h($c['logradouro']) ?>, <?= h($c['numero']) ?>
                <?php if ($c['complemento']): ?> — <?= h($c['complemento']) ?><?php endif; ?><br>
                <?= h($c['bairro']) ?><br>
                <?= h($c['cidade']) ?>/<?= h($c['estado']) ?> — CEP <?= h($c['cep']) ?>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- OS do cliente -->
    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
        <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:space-between">
            <div style="font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-clock-rotate-left" style="color:var(--primary)"></i> Histórico de OS
            </div>
            <?php if (pode('os','criar')): ?>
            <a href="<?= BASE_URL ?>/os/nova.php?cliente_id=<?= $id ?>" class="btn btn-sm btn-primary">
                <i class="fa-solid fa-plus"></i> Nova OS
            </a>
            <?php endif; ?>
        </div>

        <?php if (empty($ordens)): ?>
        <div style="padding:50px 20px;text-align:center;color:var(--text-muted)">
            <i class="fa-solid fa-screwdriver-wrench" style="font-size:32px;display:block;margin-bottom:10px;opacity:.3"></i>
            Nenhuma OS para este cliente.
        </div>
        <?php else: ?>
        <div style="overflow-x:auto">
            <table style="width:100%;border-collapse:collapse;font-size:13px">
                <thead>
                    <tr>
                        <?php foreach(['Número','Data','Equipamento/Problema','Técnico','Valor','Status',''] as $th): ?>
                        <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?= $th ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($ordens as $os): ?>
                <tr style="transition:background .15s;cursor:pointer"
                    onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''"
                    onclick="window.location='<?= BASE_URL ?>/os/ver.php?id=<?= $os['id'] ?>'">
                    <td style="padding:12px 16px;border-bottom:1px solid var(--border)">
                        <span style="font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;color:var(--primary)"><?= h($os['numero']) ?></span>
                    </td>
                    <td style="padding:12px 16px;border-bottom:1px solid var(--border);color:var(--text-muted);font-size:12px"><?= dataFormatada($os['data_abertura']) ?></td>
                    <td style="padding:12px 16px;border-bottom:1px solid var(--border);max-width:200px">
                        <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--text-main)"><?= h(truncar($os['problema_relatado'],50)) ?></div>
                    </td>
                    <td style="padding:12px 16px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?= h($os['tecnico']??'—') ?></td>
                    <td style="padding:12px 16px;border-bottom:1px solid var(--border);font-weight:700;font-size:13px"><?= moeda($os['valor_total']) ?></td>
                    <td style="padding:12px 16px;border-bottom:1px solid var(--border)"><?= badgeOS($os['status']) ?></td>
                    <td style="padding:12px 16px;border-bottom:1px solid var(--border)">
                        <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $os['id'] ?>" style="color:var(--primary);font-size:12px;font-weight:600">Ver →</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
