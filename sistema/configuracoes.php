<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('configuracoes','visualizar');
$paginaAtual  = 'configuracoes';
$tituloPagina = 'Configurações';
$db = getDB();
$erros = []; $sucesso = '';

// Carrega todas as configurações
$rows = $db->query("SELECT chave, valor FROM configuracoes_sistema")->fetchAll();
$cfg  = [];
foreach ($rows as $r) $cfg[$r['chave']] = $r['valor'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $acao = input('acao', 'POST', 'salvar');

        if ($acao === 'salvar') {
            $campos = [
                // Empresa
                'empresa_nome','empresa_cnpj','empresa_ie','empresa_im',
                'empresa_telefone','empresa_celular','empresa_whatsapp',
                'empresa_email','empresa_site',
                'empresa_cep','empresa_logradouro','empresa_numero',
                'empresa_complemento','empresa_bairro','empresa_cidade','empresa_estado',
                // Numeração
                'os_prefixo','os_proximo_numero',
                'venda_prefixo','venda_proximo_numero',
                'contrato_prefixo','contrato_proximo_numero',
                // SMTP
                'smtp_host','smtp_porta','smtp_usuario','smtp_de_nome','smtp_criptografia',
                // Preferências
                'moeda_simbolo','moeda_decimais','timezone','itens_por_pagina',
                'os_prazo_padrao_dias','garantia_padrao_dias',
                // Mensagens padrão
                'os_texto_cabecalho','os_texto_rodape','recibo_texto_rodape',
            ];

            $db->beginTransaction();
            try {
                foreach ($campos as $chave) {
                    $val = input($chave, 'POST', '');
                    $db->prepare("INSERT INTO configuracoes_sistema (chave,valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)")
                       ->execute([$chave, $val]);
                }
                // Senha SMTP: só atualiza se fornecida
                $smtpSenha = input('smtp_senha', 'POST', '');
                if ($smtpSenha !== '') {
                    $db->prepare("INSERT INTO configuracoes_sistema (chave,valor) VALUES ('smtp_senha',?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)")
                       ->execute([$smtpSenha]);
                }
                $db->commit();
                // Recarrega após salvar
                $rows = $db->query("SELECT chave, valor FROM configuracoes_sistema")->fetchAll();
                $cfg  = [];
                foreach ($rows as $r) $cfg[$r['chave']] = $r['valor'];
                $sucesso = 'Configurações salvas com sucesso!';
            } catch (Exception $e) {
                $db->rollBack();
                $erros[] = 'Erro ao salvar: ' . $e->getMessage();
            }
        }

        // Teste de SMTP
        if ($acao === 'testar_smtp') {
            $sucesso = 'Função de teste de SMTP disponível em ambiente com PHP mail configurado.';
        }
    }
}

$aba = input('aba', 'GET', 'empresa');
$ufs = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];

require_once dirname(__DIR__) . '/includes/header.php';

// Helper inline para campo de config
function cfgVal(array $cfg, string $chave, string $default = ''): string {
    return htmlspecialchars($cfg[$chave] ?? $default, ENT_QUOTES, 'UTF-8');
}
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">


    <div class="page-header">
        <div>
            <div class="page-title"><i class="fa-solid fa-gear" style="color:var(--primary);font-size:20px"></i> Configurações do Sistema</div>
            <div class="page-subtitle">Empresa, numerações, e-mail e preferências gerais</div>
        </div>
    </div>
</div>

<?php if ($erros): ?>
<div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px">
    <?php foreach ($erros as $e): ?>
    <div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?= h($e) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($sucesso): ?>
<div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);border-radius:12px;padding:14px 18px;margin-bottom:20px;color:var(--success);font-size:13px;font-weight:600">
    <i class="fa-solid fa-circle-check"></i> <?= h($sucesso) ?>
</div>
<?php endif; ?>

<!-- Navegação por abas -->
<div style="display:flex;gap:4px;margin-bottom:22px;background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:6px;width:fit-content;flex-wrap:wrap">
    <?php foreach ([
        'empresa'      => ['fa-building',       'Empresa'],
        'numeracao'    => ['fa-hashtag',         'Numeração'],
        'email'        => ['fa-envelope',        'E-mail / SMTP'],
        'preferencias' => ['fa-sliders',         'Preferências'],
        'mensagens'    => ['fa-comment-dots',    'Mensagens Padrão'],
        'formas_pag'   => ['fa-credit-card',     'Formas de Pagamento'],
    ] as $id => [$ico, $lbl]): ?>
    <a href="?aba=<?= $id ?>" style="display:flex;align-items:center;gap:7px;padding:8px 16px;border-radius:10px;font-size:12px;font-weight:700;text-decoration:none;background:<?= $aba === $id ? 'var(--primary)' : 'transparent' ?>;color:<?= $aba === $id ? 'white' : 'var(--text-muted)' ?>;transition:all .2s;white-space:nowrap">
        <i class="fa-solid <?= $ico ?>"></i> <?= $lbl ?>
    </a>
    <?php endforeach; ?>
</div>

<form method="POST" id="formConfig">
<?= csrfField() ?>
<input type="hidden" name="acao" value="salvar">
<input type="hidden" name="aba_atual" value="<?= h($aba) ?>">

<!-- ═══════════════ ABA EMPRESA ═══════════════ -->
<?php if ($aba === 'empresa'): ?>
<div style="display:flex;flex-direction:column;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-building" style="color:var(--primary)"></i> Identificação da Empresa
    </div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Razão Social / Nome da Empresa</label>
                <input type="text" name="empresa_nome" class="form-control" value="<?= cfgVal($cfg,'empresa_nome') ?>" placeholder="DiTech Serviços de Informática">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">CNPJ</label>
                <input type="text" name="empresa_cnpj" id="cfgCNPJ" class="form-control" value="<?= cfgVal($cfg,'empresa_cnpj') ?>" placeholder="00.000.000/0000-00" maxlength="18">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Inscrição Estadual</label>
                <input type="text" name="empresa_ie" class="form-control" value="<?= cfgVal($cfg,'empresa_ie') ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Inscrição Municipal</label>
                <input type="text" name="empresa_im" class="form-control" value="<?= cfgVal($cfg,'empresa_im') ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Site</label>
                <input type="text" name="empresa_site" class="form-control" value="<?= cfgVal($cfg,'empresa_site') ?>" placeholder="www.ditech.com.br">
            </div>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-phone" style="color:var(--primary)"></i> Contato
    </div>
    <div style="padding:22px;display:grid;grid-template-columns:repeat(3,1fr);gap:16px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Telefone Fixo</label>
            <input type="text" name="empresa_telefone" id="cfgTel" class="form-control" value="<?= cfgVal($cfg,'empresa_telefone') ?>" placeholder="(00) 0000-0000" maxlength="15">
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Celular</label>
            <input type="text" name="empresa_celular" id="cfgCel" class="form-control" value="<?= cfgVal($cfg,'empresa_celular') ?>" placeholder="(00) 00000-0000" maxlength="15">
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">WhatsApp</label>
            <input type="text" name="empresa_whatsapp" id="cfgWpp" class="form-control" value="<?= cfgVal($cfg,'empresa_whatsapp') ?>" placeholder="(00) 00000-0000" maxlength="15">
        </div>
        <div class="form-group" style="margin:0; grid-column:1/-1">
            <label class="form-label">E-mail da Empresa</label>
            <input type="email" name="empresa_email" class="form-control" value="<?= cfgVal($cfg,'empresa_email') ?>" placeholder="contato@empresa.com.br">
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-location-dot" style="color:var(--primary)"></i> Endereço
    </div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:grid;grid-template-columns:150px 1fr 90px 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">CEP</label>
                <input type="text" name="empresa_cep" id="cfgCEP" class="form-control" value="<?= cfgVal($cfg,'empresa_cep') ?>" placeholder="00000-000" maxlength="9" onblur="buscarCEP(this.value,'cfg')">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Logradouro</label>
                <input type="text" name="empresa_logradouro" id="cfgLog" class="form-control" value="<?= cfgVal($cfg,'empresa_logradouro') ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Número</label>
                <input type="text" name="empresa_numero" class="form-control" value="<?= cfgVal($cfg,'empresa_numero') ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Complemento</label>
                <input type="text" name="empresa_complemento" class="form-control" value="<?= cfgVal($cfg,'empresa_complemento') ?>">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 80px;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Bairro</label>
                <input type="text" name="empresa_bairro" id="cfgBairro" class="form-control" value="<?= cfgVal($cfg,'empresa_bairro') ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Cidade</label>
                <input type="text" name="empresa_cidade" id="cfgCidade" class="form-control" value="<?= cfgVal($cfg,'empresa_cidade') ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">UF</label>
                <select name="empresa_estado" id="cfgUF" class="form-control">
                    <option value="">UF</option>
                    <?php foreach ($ufs as $uf): ?>
                    <option value="<?= $uf ?>" <?= ($cfg['empresa_estado'] ?? '') === $uf ? 'selected' : '' ?>><?= $uf ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

</div>

<!-- ═══════════════ ABA NUMERAÇÃO ═══════════════ -->
<?php elseif ($aba === 'numeracao'): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-hashtag" style="color:var(--primary)"></i> Sequências de Numeração
    </div>
    <div style="padding:22px">
        <div style="padding:12px 16px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.3);border-radius:10px;margin-bottom:20px;font-size:12px;color:var(--warning);font-weight:600">
            <i class="fa-solid fa-triangle-exclamation"></i>&nbsp; Atenção: alterar o próximo número pode causar duplicidade. Faça isso somente se necessário.
        </div>
        <table style="width:100%;border-collapse:collapse">
            <thead>
                <tr>
                    <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);border-bottom:2px solid var(--border)">Documento</th>
                    <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);border-bottom:2px solid var(--border)">Prefixo</th>
                    <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);border-bottom:2px solid var(--border)">Próximo Nº</th>
                    <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);border-bottom:2px solid var(--border)">Preview</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ([
                ['Ordem de Serviço', 'os_prefixo',         'os_proximo_numero',        'OS-'],
                ['Venda / PDV',      'venda_prefixo',      'venda_proximo_numero',      'VDA-'],
                ['Contrato',         'contrato_prefixo',   'contrato_proximo_numero',   'CTR-'],
            ] as [$doc, $chPref, $chNum, $defPref]): 
                $pref = $cfg[$chPref] ?? $defPref;
                $num  = $cfg[$chNum]  ?? '1';
            ?>
            <tr>
                <td style="padding:14px 16px;border-bottom:1px solid var(--border);font-weight:600"><?= $doc ?></td>
                <td style="padding:14px 16px;border-bottom:1px solid var(--border)">
                    <input type="text" name="<?= $chPref ?>" class="form-control" value="<?= h($pref) ?>" style="max-width:130px" oninput="atualizarPreview('<?= $chPref ?>','<?= $chNum ?>')">
                </td>
                <td style="padding:14px 16px;border-bottom:1px solid var(--border)">
                    <input type="number" name="<?= $chNum ?>" class="form-control" value="<?= h($num) ?>" min="1" style="max-width:110px" oninput="atualizarPreview('<?= $chPref ?>','<?= $chNum ?>')">
                </td>
                <td style="padding:14px 16px;border-bottom:1px solid var(--border)">
                    <code id="prev_<?= $chPref ?>" style="background:rgba(0,102,255,.08);color:var(--primary);padding:4px 10px;border-radius:6px;font-size:13px;font-weight:700">
                        <?= h($pref) ?><?= str_pad($num, 6, '0', STR_PAD_LEFT) ?>
                    </code>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ═══════════════ ABA E-MAIL ═══════════════ -->
<?php elseif ($aba === 'email'): ?>
<div style="display:flex;flex-direction:column;gap:20px">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-server" style="color:var(--primary)"></i> Servidor SMTP
    </div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:grid;grid-template-columns:1fr 150px 160px;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Servidor SMTP (Host)</label>
                <input type="text" name="smtp_host" class="form-control" value="<?= cfgVal($cfg,'smtp_host') ?>" placeholder="smtp.gmail.com">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Porta</label>
                <input type="number" name="smtp_porta" class="form-control" value="<?= cfgVal($cfg,'smtp_porta','587') ?>" placeholder="587">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Criptografia</label>
                <select name="smtp_criptografia" class="form-control">
                    <?php foreach (['tls'=>'TLS (porta 587)','ssl'=>'SSL (porta 465)','none'=>'Nenhuma'] as $v=>$l): ?>
                    <option value="<?= $v ?>" <?= ($cfg['smtp_criptografia']??'tls')===$v?'selected':'' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Usuário / E-mail de envio</label>
                <input type="text" name="smtp_usuario" class="form-control" value="<?= cfgVal($cfg,'smtp_usuario') ?>" placeholder="seu@email.com">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Senha <span style="color:var(--text-muted);font-size:11px">(deixe em branco para manter)</span></label>
                <div style="position:relative">
                    <input type="password" name="smtp_senha" id="smtpSenha" class="form-control" style="padding-right:44px" autocomplete="new-password">
                    <button type="button" onclick="toggleVer('smtpSenha',this)" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:13px"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Nome do Remetente</label>
            <input type="text" name="smtp_de_nome" class="form-control" value="<?= cfgVal($cfg,'smtp_de_nome') ?>" placeholder="DiTech Suporte">
        </div>
    </div>
</div>
<div style="background:rgba(6,182,212,.06);border:1px solid rgba(6,182,212,.2);border-radius:14px;padding:16px 20px;display:flex;align-items:center;justify-content:space-between">
    <div>
        <div style="font-size:13px;font-weight:700;color:var(--text-main)">Testar conexão SMTP</div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:2px">Salve as configurações antes de testar</div>
    </div>
    <button type="button" onclick="testarSMTP()" class="btn btn-outline" style="border-color:var(--info);color:var(--info)"><i class="fa-solid fa-paper-plane"></i> Enviar e-mail de teste</button>
</div>
</div>

<!-- ═══════════════ ABA PREFERÊNCIAS ═══════════════ -->
<?php elseif ($aba === 'preferencias'): ?>
<div style="display:flex;flex-direction:column;gap:20px">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-sliders" style="color:var(--primary)"></i> Preferências Gerais
    </div>
    <div style="padding:22px;display:grid;grid-template-columns:repeat(2,1fr);gap:20px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Fuso Horário</label>
            <select name="timezone" class="form-control">
                <?php foreach ([
                    'America/Sao_Paulo'  => 'Brasília / São Paulo (UTC-3)',
                    'America/Manaus'     => 'Manaus (UTC-4)',
                    'America/Belem'      => 'Belém / Fortaleza (UTC-3)',
                    'America/Cuiaba'     => 'Cuiabá (UTC-4)',
                    'America/Rio_Branco' => 'Rio Branco / Acre (UTC-5)',
                    'America/Noronha'    => 'Fernando de Noronha (UTC-2)',
                ] as $tz => $tzLabel): ?>
                <option value="<?= $tz ?>" <?= ($cfg['timezone']??'America/Sao_Paulo')===$tz?'selected':'' ?>><?= $tzLabel ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Itens por página (tabelas)</label>
            <select name="itens_por_pagina" class="form-control">
                <?php foreach ([10,15,20,25,50] as $v): ?>
                <option value="<?= $v ?>" <?= ($cfg['itens_por_pagina']??'15')==(string)$v?'selected':'' ?>><?= $v ?> itens</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Símbolo da Moeda</label>
            <input type="text" name="moeda_simbolo" class="form-control" value="<?= cfgVal($cfg,'moeda_simbolo','R$') ?>" maxlength="5" placeholder="R$">
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Casas Decimais</label>
            <select name="moeda_decimais" class="form-control">
                <option value="2" <?= ($cfg['moeda_decimais']??'2')==='2'?'selected':'' ?>>2 casas (R$ 10,00)</option>
                <option value="0" <?= ($cfg['moeda_decimais']??'2')==='0'?'selected':'' ?>>Sem decimais (R$ 10)</option>
            </select>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-clipboard-list" style="color:var(--primary)"></i> Padrões de OS
    </div>
    <div style="padding:22px;display:grid;grid-template-columns:1fr 1fr;gap:20px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Prazo padrão de entrega (dias)</label>
            <input type="number" name="os_prazo_padrao_dias" class="form-control" value="<?= cfgVal($cfg,'os_prazo_padrao_dias','3') ?>" min="1" placeholder="3">
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px">Pré-preenche o campo de prazo na criação de OS</div>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Garantia padrão de serviço (dias)</label>
            <input type="number" name="garantia_padrao_dias" class="form-control" value="<?= cfgVal($cfg,'garantia_padrao_dias','90') ?>" min="0" placeholder="90">
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px">Pré-preenche o campo de garantia na OS</div>
        </div>
    </div>
</div>
</div>

<!-- ═══════════════ ABA MENSAGENS ═══════════════ -->
<?php elseif ($aba === 'mensagens'): ?>
<div style="display:flex;flex-direction:column;gap:20px">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-file-lines" style="color:var(--primary)"></i> Textos para Impressão de OS
    </div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Cabeçalho da OS <span style="color:var(--text-muted);font-size:11px">(aparece no topo do documento impresso)</span></label>
            <textarea name="os_texto_cabecalho" class="form-control" rows="3" placeholder="Ex: Documento de Ordem de Serviço. Este equipamento foi recebido para manutenção..."><?= cfgVal($cfg,'os_texto_cabecalho') ?></textarea>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Rodapé da OS <span style="color:var(--text-muted);font-size:11px">(aparece no final do documento)</span></label>
            <textarea name="os_texto_rodape" class="form-control" rows="3" placeholder="Ex: Garantia de 90 dias para serviços realizados. Após o prazo de 30 dias, peças não retiradas serão descartadas..."><?= cfgVal($cfg,'os_texto_rodape') ?></textarea>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-receipt" style="color:var(--primary)"></i> Texto de Recibo / Cupom
    </div>
    <div style="padding:22px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Rodapé do Recibo</label>
            <textarea name="recibo_texto_rodape" class="form-control" rows="3" placeholder="Ex: Obrigado pela preferência! Volte sempre."><?= cfgVal($cfg,'recibo_texto_rodape') ?></textarea>
        </div>
    </div>
</div>
</div>

<!-- ═══════════════ ABA FORMAS DE PAGAMENTO ═══════════════ -->
<?php elseif ($aba === 'formas_pag'): ?>
<?php
// Formas de pagamento CRUD inline (sem POST reload, gerenciado via AJAX simples)
$formas = $db->query("SELECT id, nome, ativo FROM formas_pagamento ORDER BY nome")->fetchAll();
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;justify-content:space-between">
        <span><i class="fa-solid fa-credit-card" style="color:var(--primary)"></i> Formas de Pagamento</span>
        <button type="button" onclick="novaForma()" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus"></i> Adicionar</button>
    </div>
    <div id="listaFormas">
    <?php foreach ($formas as $fp): ?>
    <div id="fp_<?= $fp['id'] ?>" style="display:flex;align-items:center;gap:12px;padding:12px 22px;border-bottom:1px solid var(--border)">
        <div style="width:34px;height:34px;border-radius:9px;background:<?= $fp['ativo']?'rgba(0,102,255,.1)':'var(--body-bg)' ?>;display:flex;align-items:center;justify-content:center">
            <i class="fa-solid fa-credit-card" style="color:<?= $fp['ativo']?'var(--primary)':'var(--text-muted)' ?>;font-size:14px"></i>
        </div>
        <span id="fpNome_<?= $fp['id'] ?>" style="flex:1;font-size:13px;font-weight:600;color:<?= $fp['ativo']?'var(--text-main)':'var(--text-muted)' ?>"><?= h($fp['nome']) ?></span>
        <span style="font-size:11px;font-weight:600;padding:2px 10px;border-radius:20px;background:<?= $fp['ativo']?'rgba(16,185,129,.12)':'rgba(107,114,153,.1)' ?>;color:<?= $fp['ativo']?'var(--success)':'var(--text-muted)' ?>"><?= $fp['ativo']?'Ativo':'Inativo' ?></span>
        <button type="button" onclick="editarForma(<?= $fp['id'] ?>,'<?= addslashes(h($fp['nome'])) ?>',<?= (int)$fp['ativo'] ?>)" style="padding:5px 10px;border:1px solid var(--border);border-radius:7px;background:var(--body-bg);color:var(--text-muted);cursor:pointer;font-size:11px" onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"><i class="fa-solid fa-pen"></i></button>
    </div>
    <?php endforeach; ?>
    </div>
</div>

<!-- Modal inline formas de pagamento -->
<div id="modalForma" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center">
    <div style="background:var(--card-bg);border-radius:20px;width:400px;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.3)">
        <div style="padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
            <span id="modalFormaTitulo" style="font-size:14px;font-weight:700">Nova Forma de Pagamento</span>
            <button type="button" onclick="fecharModal()" style="background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:18px">&times;</button>
        </div>
        <div style="padding:22px;display:flex;flex-direction:column;gap:14px">
            <input type="hidden" id="fpId" value="0">
            <div class="form-group" style="margin:0">
                <label class="form-label">Nome da Forma de Pagamento</label>
                <input type="text" id="fpNomeInput" class="form-control" placeholder="Ex: PIX, Cartão Crédito...">
            </div>
            <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                <input type="checkbox" id="fpAtivo" checked style="accent-color:var(--primary);width:16px;height:16px">
                <span style="font-size:13px;font-weight:600">Ativo</span>
            </label>
        </div>
        <div style="padding:16px 22px;border-top:1px solid var(--border);display:flex;gap:10px;justify-content:flex-end">
            <button type="button" onclick="fecharModal()" class="btn btn-outline">Cancelar</button>
            <button type="button" onclick="salvarForma()" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Salvar</button>
        </div>
    </div>
</div>

<?php endif; ?>

<!-- Botão salvar (não aparece na aba formas_pag) -->
<?php if ($aba !== 'formas_pag'): ?>
<div style="margin-top:24px;display:flex;gap:12px;justify-content:flex-end">
    <button type="submit" class="btn btn-primary" style="padding:12px 28px">
        <i class="fa-solid fa-floppy-disk"></i> Salvar Configurações
    </button>
</div>
<?php endif; ?>
</form>

<?php
$scriptsExtras = '<script>
// Busca CEP
async function buscarCEP(cep,pref){
    cep=cep.replace(/\D/g,"");if(cep.length!==8)return;
    const r=await fetch(BASE_URL+"/ajax/busca_cep.php?cep="+cep);const d=await r.json();if(d.erro)return;
    document.getElementById(pref+"Log").value=d.logradouro||"";
    document.getElementById(pref+"Bairro").value=d.bairro||"";
    document.getElementById(pref+"Cidade").value=d.cidade||"";
    document.getElementById(pref+"UF").value=d.estado||"";
}

// Máscaras
function mask(el,p){if(!el)return;el.addEventListener("input",function(){let v=this.value.replace(/\D/g,""),r="",i=0;for(let c of p){if(i>=v.length)break;r+=(/\d/.test(c)?v[i++]:c);}this.value=r;});}
mask(document.getElementById("cfgCNPJ"),"00.000.000/0000-00");
mask(document.getElementById("cfgTel"),"(00) 0000-0000");
mask(document.getElementById("cfgCel"),"(00) 00000-0000");
mask(document.getElementById("cfgWpp"),"(00) 00000-0000");
mask(document.getElementById("cfgCEP"),"00000-000");

// Numeração preview
function atualizarPreview(chPref,chNum){
    const pref=document.querySelector("[name=\'"+chPref+"\']")?.value||"";
    const num=parseInt(document.querySelector("[name=\'"+chNum+"\']")?.value||1);
    const el=document.getElementById("prev_"+chPref);
    if(el)el.textContent=pref+String(num).padStart(6,"0");
}

// Toggle senha
function toggleVer(id,btn){const el=document.getElementById(id);el.type=el.type==="password"?"text":"password";btn.querySelector("i").className="fa-solid fa-eye"+(el.type==="text"?"-slash":"");}

// Teste SMTP
function testarSMTP(){alert("Configure o servidor SMTP e salve antes de testar.");}

// Formas de pagamento
function novaForma(){document.getElementById("fpId").value=0;document.getElementById("fpNomeInput").value="";document.getElementById("fpAtivo").checked=true;document.getElementById("modalFormaTitulo").textContent="Nova Forma de Pagamento";document.getElementById("modalForma").style.display="flex";}
function editarForma(id,nome,ativo){document.getElementById("fpId").value=id;document.getElementById("fpNomeInput").value=nome;document.getElementById("fpAtivo").checked=!!ativo;document.getElementById("modalFormaTitulo").textContent="Editar Forma de Pagamento";document.getElementById("modalForma").style.display="flex";}
function fecharModal(){document.getElementById("modalForma").style.display="none";}

async function salvarForma(){
    const id=parseInt(document.getElementById("fpId").value);
    const nome=document.getElementById("fpNomeInput").value.trim();
    const ativo=document.getElementById("fpAtivo").checked?1:0;
    if(!nome){alert("Informe o nome.");return;}
    const fd=new FormData();fd.append("nome",nome);fd.append("ativo",ativo);if(id)fd.append("id",id);
    const r=await fetch(BASE_URL+"/ajax/forma_pagamento.php",{method:"POST",body:fd});
    const d=await r.json();
    if(d.sucesso){fecharModal();location.reload();}else{alert(d.erro||"Erro ao salvar.");}
}

document.getElementById("modalForma")?.addEventListener("click",function(e){if(e.target===this)fecharModal();});
</script>';

require_once dirname(__DIR__) . '/includes/footer.php';
?>
