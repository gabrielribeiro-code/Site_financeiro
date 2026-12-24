<?php
require __DIR__ . '/../config/conexao.php';
require __DIR__ . '/../includes/funcoes.php';

$formas = ['pix' => 'Pix', 'credito' => 'Crédito', 'debito' => 'Débito', 'dinheiro' => 'Dinheiro', 'boleto' => 'Boleto', 'transferencia' => 'Transferência'];
$tipos  = ['despesa' => 'Despesa', 'receita' => 'Receita', 'transferencia' => 'Transferência entre contas'];
$contas     = $conexao->query('SELECT id, nome FROM contas ORDER BY nome')->fetchAll();
$categorias = $conexao->query('SELECT id, nome, tipo FROM categorias ORDER BY tipo, nome')->fetchAll();
$cartoes = $conexao->query('SELECT id, nome FROM cartoes ORDER BY nome')->fetchAll();
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    if (isset($_POST['excluir'])) {
        $conexao->prepare('DELETE FROM movimentacoes WHERE id = ?')->execute([(int) $_POST['excluir']]);
        header('Location: movimentacoes.php');
        exit;
    }
    $id        = (int) ($_POST['id'] ?? 0);
    $tipo      = $_POST['tipo'] ?? '';
    $data      = $_POST['data_movimentacao'] ?? '';
    $descricao = trim($_POST['descricao'] ?? '');
    $valor     = lerValor($_POST['valor'] ?? '');
    $forma     = $_POST['forma_pagamento'] ?? '';
    $status    = ($_POST['status'] ?? '') === 'pendente' ? 'pendente' : 'efetivada';
    $conta     = (int) ($_POST['conta_id'] ?? 0) ?: null;
    $destino   = null;
    $cartao    = (int) ($_POST['cartao_id'] ?? 0) ?: null;
    $categoria = (int) ($_POST['categoria_id'] ?? 0) ?: null;

    if ($tipo === 'transferencia') {
        $destino = (int) ($_POST['conta_destino_id'] ?? 0) ?: null;
        $categoria = null;
        $forma = 'transferencia';
    } elseif ($tipo === 'receita' || !in_array($forma, ['credito', 'debito'])) {
        $cartao = null;
    }
    $noCredito = $tipo === 'despesa' && $forma === 'credito';
    if ($noCredito) $conta = null;
    $dataOk = DateTime::createFromFormat('Y-m-d', $data);
    $categoriaOk = $tipo === 'transferencia';
    foreach ($categorias as $c) {
        if ($c['id'] == $categoria && $c['tipo'] === $tipo) $categoriaOk = true;
    }

    if (!isset($tipos[$tipo], $formas[$forma]) || !$dataOk || $descricao === '' || !$valor || $valor <= 0 || (!$noCredito && !$conta)) {
        $erro = 'Preencha data, descrição, conta (dispensada no crédito) e um valor maior que zero.';
    } elseif (!$categoriaOk) {
        $erro = 'Escolha uma categoria do mesmo tipo (despesa ou receita).';
    } elseif ($noCredito && !$cartao) {
        $erro = 'Escolha o cartão da compra no crédito.';
    } elseif ($tipo === 'receita' && $forma === 'credito') {
        $erro = 'Receita não pode ser no crédito.';
    } elseif ($tipo === 'transferencia' && ((!$destino && !$cartao) || ($destino && $cartao) || $destino === $conta)) {
        $erro = 'Escolha um destino: outra conta OU um cartão (pagamento de fatura).';
    } else {
        $dados = [$data, $descricao, $categoria, $tipo, $forma, $valor, $status, $conta, $destino, $cartao];
        if ($id) {
            $sql = 'UPDATE movimentacoes SET data_movimentacao=?, descricao=?, categoria_id=?, tipo=?, forma_pagamento=?,
                    valor=?, status=?, conta_id=?, conta_destino_id=?, cartao_id=? WHERE id=?';
            $dados[] = $id;
        } else {
            $sql = 'INSERT INTO movimentacoes (data_movimentacao, descricao, categoria_id, tipo, forma_pagamento,
                    valor, status, conta_id, conta_destino_id, cartao_id) VALUES (?,?,?,?,?,?,?,?,?,?)';
        }
        $conexao->prepare($sql)->execute($dados);
        header('Location: movimentacoes.php');
        exit;
    }
}

// Valores do formulário: o que foi digitado (se deu erro) ou o registro em edição
$f = $_POST;
if (!$f && isset($_GET['editar'])) {
    $busca = $conexao->prepare('SELECT * FROM movimentacoes WHERE id = ?');
    $busca->execute([(int) $_GET['editar']]);
    $f = $busca->fetch() ?: [];
    if ($f) $f['valor'] = number_format((float) $f['valor'], 2, ',', '');
}
function marcar($atual, $valor) { return (string) $atual === (string) $valor ? 'selected' : ''; }

$lista = $conexao->query('SELECT m.*, c.nome AS categoria, COALESCE(ct.nome, ca.nome) AS conta
    FROM movimentacoes m
    LEFT JOIN categorias c ON c.id = m.categoria_id
    LEFT JOIN contas ct ON ct.id = m.conta_id
    LEFT JOIN cartoes ca ON ca.id = m.cartao_id
    ORDER BY m.data_movimentacao DESC, m.id DESC LIMIT 100')->fetchAll();

$tituloPagina = 'Movimentações';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
?>
<h1>Movimentações</h1>
<?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<?php if (!$contas): ?><div class="alert alert-warning">Cadastre primeiro uma <a href="contas.php">conta</a>.</div><?php endif; ?>

<form method="post" action="movimentacoes.php" class="cartao-info row g-2 mx-0 mb-3">
    <?= campoCsrf() ?>
    <input type="hidden" name="id" value="<?= e($f['id'] ?? '') ?>">
    <label class="col-md-3">Tipo<select name="tipo" class="form-select">
        <?php foreach ($tipos as $v => $n): ?><option value="<?= $v ?>" <?= marcar($f['tipo'] ?? '', $v) ?>><?= $n ?></option><?php endforeach; ?>
    </select></label>
    <label class="col-md-3">Data<input type="date" name="data_movimentacao" class="form-control" value="<?= e($f['data_movimentacao'] ?? date('Y-m-d')) ?>" required></label>
    <label class="col-md-4">Descrição<input name="descricao" class="form-control" maxlength="200" value="<?= e($f['descricao'] ?? '') ?>" required></label>
    <label class="col-md-2">Valor<input name="valor" class="form-control" inputmode="decimal" value="<?= e($f['valor'] ?? '') ?>" required></label>
    <label class="col-md-3">Categoria<select name="categoria_id" class="form-select">
        <option value="">Nenhuma (transferência)</option>
        <?php foreach ($categorias as $c): ?><option value="<?= $c['id'] ?>" <?= marcar($f['categoria_id'] ?? '', $c['id']) ?>><?= e($c['nome']) ?> (<?= $c['tipo'] ?>)</option><?php endforeach; ?>
    </select></label>
    <?php foreach (['conta_id' => 'Conta', 'conta_destino_id' => 'Destino (só transferência)'] as $campo => $rotulo): ?>
    <label class="col-md-3"><?= $rotulo ?><select name="<?= $campo ?>" class="form-select">
        <option value="">Selecione</option>
        <?php foreach ($contas as $c): ?><option value="<?= $c['id'] ?>" <?= marcar($f[$campo] ?? '', $c['id']) ?>><?= e($c['nome']) ?></option><?php endforeach; ?>
    </select></label>
    <?php endforeach; ?>
    <label class="col-md-3">Cartão (crédito, débito ou fatura)<select name="cartao_id" class="form-select">
        <option value="">Nenhum</option>
        <?php foreach ($cartoes as $c): ?><option value="<?= $c['id'] ?>" <?= marcar($f['cartao_id'] ?? '', $c['id']) ?>><?= e($c['nome']) ?></option><?php endforeach; ?>
    </select></label>
    <label class="col-md-3">Forma<select name="forma_pagamento" class="form-select">
        <?php foreach ($formas as $v => $n): ?><option value="<?= $v ?>" <?= marcar($f['forma_pagamento'] ?? '', $v) ?>><?= $n ?></option><?php endforeach; ?>
    </select></label>
    <label class="col-md-3">Situação<select name="status" class="form-select">
        <option value="efetivada">Paga / recebida</option>
        <option value="pendente" <?= marcar($f['status'] ?? '', 'pendente') ?>>Pendente</option>
    </select></label>
    <div class="col-md-3 align-self-end"><button class="btn btn-primary w-100"><?= empty($f['id']) ? 'Adicionar' : 'Salvar alterações' ?></button></div>
</form>

<input type="search" class="form-control mb-2" data-busca placeholder="Buscar por descrição, categoria ou conta" aria-label="Buscar">
<div class="cartao-info table-responsive"><table class="table align-middle mb-0">
    <tr><th>Data</th><th>Descrição</th><th>Categoria</th><th>Conta</th><th class="text-end">Valor</th><th></th></tr>
    <?php foreach ($lista as $m): ?>
    <tr>
        <td><?= date('d/m/Y', strtotime($m['data_movimentacao'])) ?></td>
        <td><?= e($m['descricao']) ?><?= $m['status'] === 'pendente' ? ' <span class="badge text-bg-warning">Pendente</span>' : '' ?></td>
        <td><?= e($m['categoria'] ?? 'Transferência') ?></td>
        <td><?= e($m['conta']) ?></td>
        <td class="text-end <?= $m['tipo'] === 'receita' ? 'valor-receita' : ($m['tipo'] === 'despesa' ? 'valor-despesa' : '') ?>"><?= moeda($m['valor']) ?></td>
        <td class="text-end text-nowrap">
            <a href="?editar=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary">Editar</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Excluir este lançamento?')">
                <?= campoCsrf() ?><button name="excluir" value="<?= $m['id'] ?>" class="btn btn-sm btn-outline-danger">Excluir</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
