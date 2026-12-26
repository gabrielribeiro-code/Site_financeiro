<?php
require_once __DIR__ . '/SmsParser.php';
require_once __DIR__ . '/Classificador.php';

// Usado pela API e pelo teste na tela. Retorna: descartada, repetida, revisao ou processada.
function receberMensagem(PDO $conexao, array $disp, $remetente, $texto, $quando) {
    if (SmsParser::deveDescartar($texto)) return 'descartada';
    $hash = hash('sha256', "$remetente|$texto|$quando");
    $q = $conexao->prepare('SELECT COUNT(*) FROM mensagens_sms WHERE dispositivo_id = ? AND hash_mensagem = ?');
    $q->execute([$disp['id'], $hash]);
    if ($q->fetchColumn()) return 'repetida';

    $d = SmsParser::interpretar($texto);
    $categoria = Classificador::categoria($conexao, $d['estabelecimento']);
    $recebida = date('Y-m-d H:i:s', strtotime($quando));
    $data = substr($recebida, 0, 10);

    $q = $conexao->prepare('SELECT COUNT(*) FROM movimentacoes WHERE valor = ? AND data_movimentacao = ?');
    $q->execute([$d['valor'] ?? 0, $data]);
    $duplicada = $q->fetchColumn() > 0;

    $cartao = null;
    if ($d['digitos']) {
        $q = $conexao->prepare('SELECT id FROM cartoes WHERE ultimos_digitos = ?');
        $q->execute([$d['digitos']]);
        $achados = $q->fetchAll();
        if (count($achados) === 1) $cartao = $achados[0]['id'];
    }

    $conexao->beginTransaction();
    $conexao->prepare('INSERT INTO mensagens_sms (dispositivo_id, hash_mensagem, remetente, texto, recebida_em, valor_detectado,
        estabelecimento_detectado, data_detectada, tipo_detectado, digitos_detectados, categoria_sugerida_id, possivel_duplicidade)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$disp['id'], $hash, $remetente, $texto, $recebida, $d['valor'], $d['estabelecimento'], $data,
                   $d['tipo'], $d['digitos'], $categoria, (int) $duplicada]);
    $id = $conexao->lastInsertId();
    $status = 'revisao';

    // Automático só quando não há dúvida: compra no crédito com tudo identificado
    if ($disp['registro_automatico'] && !$duplicada && !$d['debito'] && $d['tipo'] === 'despesa'
        && $d['valor'] && $d['estabelecimento'] && $categoria && $cartao) {
        $conexao->prepare("INSERT INTO movimentacoes (data_movimentacao, descricao, estabelecimento, categoria_id, tipo,
            forma_pagamento, valor, origem, cartao_id, mensagem_sms_id) VALUES (?,?,?,?,'despesa','credito',?,'sms',?,?)")
            ->execute([$data, $d['estabelecimento'], $d['estabelecimento'], $categoria, $d['valor'], $cartao, $id]);
        $conexao->prepare("UPDATE mensagens_sms SET status = 'processada', texto = NULL WHERE id = ?")->execute([$id]);
        $status = 'processada';
    }
    $conexao->commit();
    return $status;
}
