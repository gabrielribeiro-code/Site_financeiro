<?php
require __DIR__ . '/../config/conexao.php';
require __DIR__ . '/../includes/funcoes.php';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    try {
        if (isset($_POST['excluir'])) {
            $conexao->prepare('DELETE FROM cartoes WHERE id = ?')->execute([(int) $_POST['excluir']]);
        } else {
            $limite = lerValor($_POST['limite'] ?? '');
            $conexao->prepare('INSERT INTO cartoes (nome, instituicao, bandeira, ultimos_digitos, limite, dia_fechamento, dia_vencimento) VALUES (?,?,?,?,?,?,?)')
                ->execute([trim($_POST['nome']), trim($_POST['instituicao']), trim($_POST['bandeira']), $_POST['digitos'], $limite, (int) $_POST['fechamento'], (int) $_POST['vencimento']]);
        }
        header('Location: cartoes.php');
        exit;
    } catch (PDOException $ex) {
        $erro = isset($_POST['excluir']) ? 'Esse cartão tem lançamentos e não pode ser excluído.' : 'Confira os dados. Esse cartão já existe?';
    }
}
$cartoes = $conexao->query("SELECT c.*, COALESCE(SUM(CASE
        WHEN m.tipo = 'despesa' AND m.forma_pagamento = 'credito' THEN m.valor
        WHEN m.tipo = 'transferencia' THEN -m.valor ELSE 0 END), 0) AS usado
    FROM cartoes c LEFT JOIN movimentacoes m ON m.cartao_id = c.id GROUP BY c.id ORDER BY c.nome")->fetchAll();
$tituloPagina = 'Cartões';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
?>
<h1>Cartões</h1>
<?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<form method="post" class="cartao-info row g-2 mx-0 mb-3">
    <?= campoCsrf() ?>
    <?php foreach (['nome' => 'Nome do cartão', 'instituicao' => 'Instituição', 'bandeira' => 'Bandeira', 'digitos' => '4 últimos dígitos', 'limite' => 'Limite', 'fechamento' => 'Dia de fechamento', 'vencimento' => 'Dia de vencimento'] as $campo => $rotulo): ?>
    <label class="col-md-3"><?= $rotulo ?><input name="<?= $campo ?>" class="form-control" required
        <?= $campo === 'digitos' ? 'pattern="[0-9]{4}" maxlength="4"' : '' ?> <?= in_array($campo, ['fechamento', 'vencimento']) ? 'type="number" min="1" max="31"' : '' ?>></label>
    <?php endforeach; ?>
    <div class="col-md-3 align-self-end"><button class="btn btn-primary w-100">Adicionar cartão</button></div>
</form>
<div class="row g-3">
<?php foreach ($cartoes as $c): $uso = $c['limite'] > 0 ? max(0, min(100, $c['usado'] / $c['limite'] * 100)) : 0; ?>
    <div class="col-md-6 col-xl-4"><div class="plastico">
        <strong><?= e($c['nome']) ?></strong><div><?= e($c['instituicao']) ?>, <?= e($c['bandeira']) ?></div>
        <div class="fs-4 my-3">•••• <?= e($c['ultimos_digitos']) ?></div>
        <div class="progress mb-2" style="height:8px"><div class="progress-bar bg-info" style="width:<?= $uso ?>%"></div></div>
        <small>Em aberto <?= moeda($c['usado']) ?> de <?= moeda($c['limite']) ?>. Fecha dia <?= (int) $c['dia_fechamento'] ?>, vence dia <?= (int) $c['dia_vencimento'] ?>.</small>
        <form method="post" class="mt-2" onsubmit="return confirm('Excluir este cartão?')"><?= campoCsrf() ?><button name="excluir" value="<?= $c['id'] ?>" class="btn btn-sm btn-outline-light">Excluir</button></form>
    </div></div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
