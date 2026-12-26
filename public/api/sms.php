<?php
require __DIR__ . '/../../config/conexao.php';
require __DIR__ . '/../../classes/receber.php';
header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $dados) { http_response_code($codigo); echo json_encode($dados); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(405, ['erro' => 'Use POST']);

$cabecalho = $_SERVER['HTTP_AUTHORIZATION'] ?? (getallheaders()['Authorization'] ?? '');
if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/', $cabecalho, $m)) responder(401, ['erro' => 'Token ausente']);
$q = $conexao->prepare('SELECT * FROM dispositivos WHERE token_hash = ? AND ativo = 1');
$q->execute([hash('sha256', $m[1])]);
$disp = $q->fetch();
if (!$disp) responder(401, ['erro' => 'Token inválido']);

$j = json_decode(file_get_contents('php://input'), true);
$remetente = $j['remetente'] ?? null;
$texto = $j['texto'] ?? null;
$quando = $j['recebida_em'] ?? null; // formato: 2026-12-26 14:30:00
if (!is_string($remetente) || !is_string($texto) || !is_string($quando) || $texto === ''
    || mb_strlen($remetente) > 100 || mb_strlen($texto) > 1000 || !strtotime($quando)) {
    responder(422, ['erro' => 'Dados inválidos']);
}
$conexao->prepare('UPDATE dispositivos SET ultimo_uso = NOW() WHERE id = ?')->execute([$disp['id']]);
try {
    $status = receberMensagem($conexao, $disp, $remetente, $texto, $quando);
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    responder(500, ['erro' => 'Falha ao salvar']);
}
responder(in_array($status, ['revisao', 'processada']) ? 201 : 200, ['status' => $status]);
