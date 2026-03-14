<?php
/**
 * ============================================================
 *  DiTech — Agendamentos: Novo / Editar
 *  Arquivo: agendamentos/novo.php
 *  (editar.php inclui este arquivo)
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';

$editando = basename($_SERVER['PHP_SELF']) === 'editar.php';
$auth->exigirPermissao('agendamentos', $editando ? 'editar' : 'criar');

$paginaAtual  = 'agendamentos';
$tituloPagina = $editando ? 'Editar Agendamento' : 'Novo Agendamento';
$db           = getDB();
$erros        = [];

// Pré-selecionar data via querystring
$dataPreSel = input('data', 'GET', '');

$ag = [
    'id'          => '',
    'cliente_id'  => (int)input('cliente_id','GET',0),
    'tecnico_id'  => '',
    'tipo'        => 'visita',
    'titulo'      => '',
    'data_inicio' => $dataPreSel ? date('d/m/Y', strtotime($dataPreSel)) : '',
    'hora_inicio' => '09:00',
    'data_fim'    => '',
    'hora_fim'    => '',
    'status'      => 'agendado',
    'os_id'       => (int)input('os_id','GET',0),
    'observacoes' => '',
];

// Carrega para edição
if ($editando) {
    $id = (int)input('id','GET',0);
    $stmt = $db->prepare("SELECT * FROM agendamentos WHERE id = ?");
    $stmt->execute([$id]);
    $dados = $stmt->fetch();
    if (!$dados) { $auth->setFlash('erro','Agendamento não encontrado.'); redirecionar('/agendamentos/index.php'); }
    $ag = array_merge($ag, [
        'id'          => $dados['id'],
        'cliente_id'  => $dados['cliente_id'],
        'tecnico_id'  => $dados['tecnico_id'],
        'tipo'        => $dados['tipo'],
        'titulo'      => $dados['titulo'],
        'data_inicio' => date('d/m/Y', strtotime($dados['data_inicio'])),
        'hora_inicio' => date('H:i', strtotime($dados['data_inicio'])),
        'data_fim'    => $dados['data_fim'] ? date('d/m/Y', strtotime($dados['data_fim'])) : '',
        'hora_fim'    => $dados['data_fim'] ? date('H:i', strtotime($dados['data_fim'])) : '',
        'status'      => $dados['status'],
        'os_id'       => $dados['os_id'],
        'observacoes' => $dados['observacoes'],
    ]);
}

// Listas
$clientes = $db->query("SELECT id, tipo, COALESCE(nome,razao_social) AS nome FROM clientes WHERE ativo=1 ORDER BY nome")->fetchAll();
$tecnicos = $db->query("SELECT id, nome FROM tecnicos WHERE ativo=1 ORDER BY nome")->fetchAll();

// OS abertas do cliente selecionado (para vincular)
$osCliente = [];
if ($ag['cliente_id']) {
    $osCliente = $db->prepare("SELECT id, numero, problema_relatado FROM ordens_servico WHERE cliente_id=? AND status IN ('aberta','em_andamento','aguardando_peca') ORDER BY data_abertura DESC")->execute([$ag['cliente_id']]) ?
        $db->query("SELECT id, numero, problema_relatado FROM ordens_servico WHERE cliente_id={$ag['cliente_id']} AND status IN ('aberta','em_andamento','aguardando_peca') ORDER BY data_abertura DESC LIMIT 20")->fetchAll() : [];
}

// ── Processa POST ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $erros[] = 'Token de segurança inválido.';
    } else {
        $dataIni  = dataParaBanco(input('data_inicio')) . ' ' . (input('hora_inicio') ?: '00:00') . ':00';
        $dataFim  = input('data_fim') ? dataParaBanco(input('data_fim')) . ' ' . (input('hora_fim') ?: '00:00') . ':00' : null;

        $ag = array_merge($ag, [
            'cliente_id'  => (int)input('cliente_id') ?: null,
            'tecnico_id'  => (int)input('tecnico_id') ?: null,
            'tipo'        => input('tipo'),
            'titulo'      => input('titulo'),
            'data_inicio' => input('data_inicio'),
            'hora_inicio' => input('hora_inicio'),
            'data_fim'    => input('data_fim'),
            'hora_fim'    => input('hora_fim'),
            'status'      => input('status'),
            'os_id'       => (int)input('os_id') ?: null,
            'observacoes' => input('observacoes'),
        ]);

       // Validações
        if (empty(trim(input('titulo'))))  $erros[] = 'O título é obrigatório.';
        if (empty(input('data_inicio')))   $erros[] = 'A data de início é obrigatória.';
        if (empty(input('hora_inicio')))   $erros[] = 'A hora de início é obrigatória.';

        if (empty($erros)) {
            // Mapeamento para garantir que o valor enviado seja aceito pelo ENUM do banco
            $tipo_form = input('tipo') ?? $ag['tipo'] ?? 'outros';
            $tipos_permitidos = ['visita_tecnica', 'suporte_remoto', 'entrega', 'outros'];
            
            // Se o que veio do form não estiver na lista, define como 'outros'
            $tipo_final = in_array($tipo_form, $tipos_permitidos) ? $tipo_form : 'outros';

            if ($editando) {
                $db->prepare("
                    UPDATE agendamentos SET
                        cliente_id=:cid, tecnico_id=:tid, tipo=:tipo, titulo=:titulo,
                        data_inicio=:di, data_fim=:df, status=:status,
                        os_id=:osid, observacoes=:obs
                    WHERE id=:id
                ")->execute([
                    ':cid'    => $ag['cliente_id'],
                    ':tid'    => $ag['tecnico_id'],
                    ':tipo'   => $tipo_final,
                    ':titulo' => trim(input('titulo')),
                    ':di'     => $dataIni,
                    ':df'     => $dataFim,
                    ':status' => $ag['status'],
                    ':osid'   => $ag['os_id'],
                    ':obs'    => $ag['observacoes'],
                    ':id'     => $ag['id'],
                ]);
                $auth->setFlash('sucesso','Agendamento atualizado!');
            } else {
                $db->prepare("
                    INSERT INTO agendamentos
                        (cliente_id, tecnico_id, usuario_id, tipo, titulo, data_inicio, data_fim, status, os_id, observacoes)
                    VALUES
                        (:cid, :tid, :uid, :tipo, :titulo, :di, :df, :status, :osid, :obs)
                ")->execute([
                    ':cid'    => $ag['cliente_id'],
                    ':tid'    => $ag['tecnico_id'],
                    ':uid'    => $auth->getId(),
                    ':tipo'   => $tipo_final,
                    ':titulo' => trim(input('titulo')),
                    ':di'     => $dataIni,
                    ':df'     => $dataFim,
                    ':status' => $ag['status'],
                    ':osid'   => $ag['os_id'],
                    ':obs'    => $ag['observacoes'],
                ]);
                $auth->setFlash('sucesso','Agendamento criado com sucesso!');
            }
            redirecionar('/agendamentos/index.php');
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>


    
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">  <div class="page-header">
        <div>
            <div class="page-title">
                <i class="fa-solid <?= $editando?'fa-pen':'fa-calendar-plus' ?>" style="color:var(--primary);font-size:18px"></i>
                <?= $editando ? 'Editar Agendamento' : 'Novo Agendamento' ?>
            </div>
            <div class="page-subtitle"><?= $editando?'Atualize os dados do agendamento':'Preencha os dados do novo agendamento' ?></div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/agendamentos/index.php" class="btn btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</div>

<!-- ERROS -->
<?php if ($erros): ?>
<div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px">
    <?php foreach ($erros as $e): ?>
    <div style="color:#DC2626;font-size:13px;font-weight:500;display:flex;align-items:center;gap:8px;margin-bottom:4px">
        <i class="fa-solid fa-circle-xmark"></i> <?= h($e) ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" id="formAgendamento">
<?= csrfField() ?>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px">

    <!-- Coluna principal -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <!-- Título e tipo -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-calendar-plus" style="color:var(--primary)"></i> Informações do Agendamento
            </div>
            <div style="padding:22px;display:flex;flex-direction:column;gap:16px">

                <div class="form-group" style="margin:0">
                    <label class="form-label">Título / Assunto *</label>
                    <input type="text" name="titulo" class="form-control" value="<?= h($ag['titulo']) ?>"
                           placeholder="Ex: Manutenção notebook, Suporte rede, Entrega OS-2025-00012..." autofocus required>
                </div>

                <!-- Tipo de agendamento (botões visuais) -->
                <div>
                    <label class="form-label">Tipo</label>
                    <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:8px">
                        <?php foreach ([
                            'visita'         => ['fa-car',       'Visita'],
                            'suporte_remoto' => ['fa-desktop',   'Remoto'],
                            'entrega'        => ['fa-box',       'Entrega'],
                            'coleta'         => ['fa-truck',     'Coleta'],
                            'reuniao'        => ['fa-handshake', 'Reunião'],
                            'outro'          => ['fa-calendar',  'Outro'],
                        ] as $val => [$ico,$lbl]): ?>
                        <label style="display:flex;flex-direction:column;align-items:center;gap:6px;padding:12px 8px;border:2px solid <?= $ag['tipo']===$val?'var(--primary)':'var(--border)' ?>;border-radius:12px;cursor:pointer;transition:all .2s;text-align:center" class="tipo-btn" id="lblTipo_<?= $val ?>">
                            <input type="radio" name="tipo" value="<?= $val ?>" <?= $ag['tipo']===$val?'checked':'' ?> style="display:none" onchange="trocarTipo('<?= $val ?>')">
                            <i class="fa-solid <?= $ico ?>" style="font-size:18px;color:<?= $ag['tipo']===$val?'var(--primary)':'var(--text-muted)' ?>"></i>
                            <span style="font-size:11px;font-weight:600;color:<?= $ag['tipo']===$val?'var(--primary)':'var(--text-muted)' ?>"><?= $lbl ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>

        <!-- Data e hora -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-clock" style="color:var(--primary)"></i> Data e Horário
            </div>
            <div style="padding:22px;display:grid;grid-template-columns:160px 120px 30px 160px 120px;gap:12px;align-items:end">
                <div class="form-group" style="margin:0">
                    <label class="form-label">Data Início *</label>
                    <input type="text" name="data_inicio" id="dataInicio" class="form-control"
                           value="<?= h($ag['data_inicio']) ?>" placeholder="dd/mm/aaaa" maxlength="10" required>
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">Hora Início *</label>
                    <input type="time" name="hora_inicio" class="form-control" value="<?= h($ag['hora_inicio']) ?>" required>
                </div>
                <div style="text-align:center;color:var(--text-muted);padding-bottom:10px;font-size:18px">→</div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">Data Fim</label>
                    <input type="text" name="data_fim" id="dataFim" class="form-control"
                           value="<?= h($ag['data_fim']) ?>" placeholder="dd/mm/aaaa" maxlength="10">
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">Hora Fim</label>
                    <input type="time" name="hora_fim" class="form-control" value="<?= h($ag['hora_fim']) ?>">
                </div>
            </div>
        </div>

        <!-- Observações -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-note-sticky" style="color:var(--primary)"></i> Observações / Detalhes
            </div>
            <div style="padding:22px">
                <textarea name="observacoes" class="form-control" rows="4"
                          placeholder="Descreva detalhes do agendamento, endereço, instruções especiais..."><?= h($ag['observacoes']) ?></textarea>
            </div>
        </div>

    </div>

    <!-- Coluna lateral -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <!-- Cliente e Técnico -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-users" style="color:var(--primary)"></i> Pessoas
            </div>
            <div style="padding:18px 20px;display:flex;flex-direction:column;gap:14px">
                <div class="form-group" style="margin:0">
                    <label class="form-label">Cliente</label>
                    <select name="cliente_id" id="selectCliente" class="form-control" onchange="carregarOS(this.value)">
                        <option value="">— Sem cliente —</option>
                        <?php foreach ($clientes as $cl): ?>
                        <option value="<?= $cl['id'] ?>" <?= $ag['cliente_id']==$cl['id']?'selected':''?>><?= h($cl['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">Técnico Responsável</label>
                    <select name="tecnico_id" class="form-control">
                        <option value="">— Sem técnico —</option>
                        <?php foreach ($tecnicos as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $ag['tecnico_id']==$t['id']?'selected':''?>><?= h($t['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Vincular OS -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-link" style="color:var(--primary)"></i> Vincular OS
            </div>
            <div style="padding:18px 20px">
                <select name="os_id" id="selectOS" class="form-control">
                    <option value="">— Sem OS vinculada —</option>
                    <?php foreach ($osCliente as $os): ?>
                    <option value="<?= $os['id'] ?>" <?= $ag['os_id']==$os['id']?'selected':''?>>
                        <?= h($os['numero']) ?> — <?= h(truncar($os['problema_relatado'],30)) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div style="font-size:11px;color:var(--text-muted);margin-top:6px">
                    Selecione um cliente primeiro para ver as OS ativas.
                </div>
            </div>
        </div>

        <!-- Status -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-circle-half-stroke" style="color:var(--primary)"></i> Status
            </div>
            <div style="padding:18px 20px">
                <select name="status" class="form-control">
                    <option value="agendado"    <?= $ag['status']==='agendado'   ?'selected':''?>>📅 Agendado</option>
                    <option value="confirmado"  <?= $ag['status']==='confirmado' ?'selected':''?>>✅ Confirmado</option>
                    <option value="em_andamento"<?= $ag['status']==='em_andamento'?'selected':''?>>⚙️ Em andamento</option>
                    <option value="realizado"   <?= $ag['status']==='realizado'  ?'selected':''?>>🏁 Realizado</option>
                    <option value="cancelado"   <?= $ag['status']==='cancelado'  ?'selected':''?>>❌ Cancelado</option>
                </select>
            </div>
        </div>

        <!-- Botões -->
        <div style="display:flex;flex-direction:column;gap:10px">
            <button type="submit" class="btn btn-primary" style="justify-content:center">
                <i class="fa-solid fa-floppy-disk"></i>
                <?= $editando?'Salvar Alterações':'Criar Agendamento' ?>
            </button>
            <a href="<?= BASE_URL ?>/agendamentos/index.php" class="btn btn-outline" style="justify-content:center">
                <i class="fa-solid fa-xmark"></i> Cancelar
            </a>
        </div>

    </div>
</div>

</form>

<?php
$osClienteJS = json_encode($osCliente);
$scriptsExtras = <<<JS
<script>
// Tipo de agendamento
function trocarTipo(val) {
    document.querySelectorAll('.tipo-btn').forEach(lb => {
        const input = lb.querySelector('input');
        const ativo = input.value === val;
        lb.style.borderColor = ativo ? 'var(--primary)' : 'var(--border)';
        lb.querySelector('i').style.color = ativo ? 'var(--primary)' : 'var(--text-muted)';
        lb.querySelector('span').style.color = ativo ? 'var(--primary)' : 'var(--text-muted)';
    });
}

// Máscara de data
function mascaraData(el) {
    el.addEventListener('input', function(){
        let v = this.value.replace(/\D/g,'').slice(0,8);
        if(v.length>4) v=v.replace(/(\d{2})(\d{2})(\d{0,4})/,'\$1/\$2/\$3');
        else if(v.length>2) v=v.replace(/(\d{2})(\d{0,2})/,'\$1/\$2');
        this.value = v;
    });
}
mascaraData(document.getElementById('dataInicio'));
mascaraData(document.getElementById('dataFim'));

// Carregar OS do cliente via AJAX
function carregarOS(clienteId) {
    const sel = document.getElementById('selectOS');
    sel.innerHTML = '<option value="">— Carregando... —</option>';
    if (!clienteId) {
        sel.innerHTML = '<option value="">— Sem OS vinculada —</option>';
        return;
    }
    fetch(BASE_URL + '/ajax/os_cliente.php?cliente_id=' + clienteId)
    .then(r => r.json())
    .then(data => {
        sel.innerHTML = '<option value="">— Sem OS vinculada —</option>';
        data.forEach(os => {
            const opt = document.createElement('option');
            opt.value = os.id;
            opt.textContent = os.numero + ' — ' + os.problema_relatado.substring(0,40);
            sel.appendChild(opt);
        });
    })
    .catch(() => {
        sel.innerHTML = '<option value="">— Sem OS vinculada —</option>';
    });
}
</script>
JS;
require_once dirname(__DIR__) . '/includes/footer.php';
?>
