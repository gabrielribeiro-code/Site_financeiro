<?php
require __DIR__ . '/../config/conexao.php';
require __DIR__ . '/../includes/funcoes.php';
require __DIR__ . '/../classes/receber.php';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    if (isset($_POST['teste'])) {
        $conexao->prepare("INSERT IGNORE INTO dispositivos (nome, token_hash, ativo) VALUES ('Teste no site', ?, 0)")
                ->execute([hash('sha256', 'teste-no-site')]);
        $q = $conexao->prepare('SELECT * FROM dispositivos WHERE token_hash = ?');
        $q->execute([hash('sha256', 'teste-no-site')]);
        receberMensagem($conexao, $q->fetch(), 'teste', trim($_POST['teste']), date('Y-m-d H:i:s'));
    } else {
        $id = (int) $_POST['id'];
        $q = $conexao->prepare("SELECT id FROM mensagens_sms WHERE id = ? AND status = 'revisao'");
        $q->execute([$id]);
        if ($q->fetch()) {
            if ($_POST['acao'] === 'ignorar') {
                $conexao->prepare("UPDATE mensagens_sms SET status='ignorada', texto=NULL WHERE id=?")->execute([$id]);
            } else {
                $valor = lerValor($_POST['valor']);
                $tipo = $_POST['tipo'] === 'receita' ? 'receita' : 'despesa';
                [$onde, $ondeId] = array_pad(explode(':', $_POST['onde']), 2, 0);
                $cartao = $onde === 'k' ? (int) $ondeId : null;
                $conta = $onde === 'c' ? (int) $ondeId : null;
                $q = $conexao->prepare('SELECT COUNT(*) FROM categorias WHERE id = ? AND tipo = ?');
                $q->execute([(int) $_POST['categoria'], $tipo]);
                if (!$valor || $valor <= 0 || !$q->fetchColumn() || (!$conta && !$cartao) || ($tipo === 'receita' && !$conta)
                    || trim($_POST['nome']) === '' || !$_POST['data']) {
                    $erro = 'Confira nome, valor, data, categoria do mesmo tipo e conta ou cartão (receita exige conta).';
                } else {
                    $forma = $cartao ? 'credito' : ($tipo === 'receita' ? 'pix' : 'debito');
                    $conexao->beginTransaction();
                    $conexao->prepare("INSERT INTO movimentacoes (data_movimentacao, descricao, estabelecimento, categoria_id, tipo,
                        forma_pagamento, valor, origem, conta_id, cartao_id, mensagem_sms_id) VALUES (?,?,?,?,?,?,?,'sms',?,?,?)")
                        ->execute([$_POST['data'], trim($_POST['nome']), trim($_POST['nome']), (int) $_POST['categoria'], $tipo, $forma, $valor, $conta, $cartao, $id]);
                    $conexao->prepare("UPDATE mensagens_sms SET status='processada', texto=NULL WHERE id=?")->execute([$id]);
                    $conexao->commit();
                }
            }
        }
    }
    if (!$erro) { header('Location: revisar.php'); exit; }
}

$pendentes = $conexao->query("SELECT * FROM mensagens_sms WHERE status='revisao' ORDER BY recebida_em DESC")->fetchAll();
$categorias = $conexao->query('SELECT * FROM categorias ORDER BY tipo, nome')->fetchAll();
$destinos = [];
foreach ($conexao->query('SELECT id, nome FROM contas ORDER BY nome') as $c) $destinos['c:' . $c['id']] = 'Conta: ' . $c['nome'];
foreach ($conexao->query('SELECT id, nome, ultimos_digitos FROM cartoes ORDER BY nome') as $c) $destinos['k:' . $c['id']] = 'Crédito: ' . $c['nome'] . ' ' . $c['ultimos_digitos'];

$tituloPagina = 'Revisar movimentações';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
?>
<h1>Revisar movimentações</h1>
<?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<form method="post" class="cartao-info d-flex gap-2 mb-3">
    <?= campoCsrf() ?>
    <input name="teste" class="form-control" maxlength="1000" required aria-label="Mensagem de teste" placeholder="Testar: cole aqui o texto de um aviso do banco">
    <button class="btn btn-primary">Testar</button>
</form>
<?php if (!$pendentes): ?><p class="texto-suave">Nada para revisar.</p><?php endif; ?>
<?php foreach ($pendentes as $m): ?>
<form method="post" class="cartao-info mb-3">
    <?= campoCsrf() ?><input type="hidden" name="id" value="<?= $m['id'] ?>">
    <p class="texto-suave fw-normal fs-6"><?= e($m['texto']) ?>
        <?php if ($m['possivel_duplicidade']): ?><span class="badge text-bg-warning">Possível duplicidade</span><?php endif; ?></p>
    <div class="d-flex flex-wrap gap-2">
        <input name="nome" class="form-control w-auto" value="<?= e($m['estabelecimento_detectado']) ?>" placeholder="Estabelecimento" aria-label="Estabelecimento">
        <input name="valor" class="form-control w-auto" value="<?= $m['valor_detectado'] ? number_format((float) $m['valor_detectado'], 2, ',', '') : '' ?>" placeholder="Valor" aria-label="Valor">
        <input type="date" name="data" class="form-control w-auto" value="<?= e($m['data_detectada']) ?>" aria-label="Data">
        <select name="tipo" class="form-select w-auto" aria-label="Tipo"><option value="despesa">Despesa</option><option value="receita" <?= $m['tipo_detectado'] === 'receita' ? 'selected' : '' ?>>Receita</option></select>
        <select name="categoria" class="form-select w-auto" aria-label="Categoria"><option value="">Categoria</option>
            <?php foreach ($categorias as $c): ?><option value="<?= $c['id'] ?>" <?= $c['id'] == $m['categoria_sugerida_id'] ? 'selected' : '' ?>><?= e($c['nome']) ?> (<?= $c['tipo'] ?>)</option><?php endforeach; ?>
        </select>
        <select name="onde" class="form-select w-auto" aria-label="Conta ou cartão"><option value="">Conta ou cartão</option>
            <?php foreach ($destinos as $v => $n): ?><option value="<?= $v ?>"><?= e($n) ?></option><?php endforeach; ?>
        </select>
        <button name="acao" value="confirmar" class="btn btn-primary">Confirmar</button>
        <button name="acao" value="ignorar" class="btn btn-outline-danger">Ignorar</button>
    </div>
</form>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
