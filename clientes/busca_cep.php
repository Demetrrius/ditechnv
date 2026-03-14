<?php
/**
 * ============================================================
 *  DiTech — AJAX: Busca CEP (proxy ViaCEP)
 *  Arquivo: ajax/busca_cep.php
 *  Uso: GET /ajax/busca_cep.php?cep=01310100
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';

header('Content-Type: application/json; charset=utf-8');

if (!$auth->estaLogado()) { echo json_encode(['erro' => 'Não autorizado']); exit; }

$cep = preg_replace('/\D/', '', $_GET['cep'] ?? '');

if (strlen($cep) !== 8) {
    echo json_encode(['erro' => 'CEP inválido']); exit;
}

$url      = "https://viacep.com.br/ws/{$cep}/json/";
$contexto = stream_context_create(['http' => ['timeout' => 5]]);
$resposta = @file_get_contents($url, false, $contexto);

if (!$resposta) {
    echo json_encode(['erro' => 'Serviço de CEP indisponível']); exit;
}

$dados = json_decode($resposta, true);

if (!empty($dados['erro'])) {
    echo json_encode(['erro' => 'CEP não encontrado']); exit;
}

echo json_encode([
    'logradouro'  => $dados['logradouro']  ?? '',
    'bairro'      => $dados['bairro']      ?? '',
    'cidade'      => $dados['localidade']  ?? '',
    'estado'      => $dados['uf']          ?? '',
    'complemento' => $dados['complemento'] ?? '',
]);
