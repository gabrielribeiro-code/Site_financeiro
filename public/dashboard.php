<?php
require __DIR__ . '/../config/conexao.php';
require __DIR__ . '/../includes/funcoes.php';

$mes = min(12, max(1, (int) ($_GET['mes'] ?? date('n'))));
$ano = min(2100, max(2000, (int) ($_GET['ano'] ?? date('Y'))));
$inicio = sprintf('%04d-%02d-01', $ano, $mes);
$fim    = date('Y-m-t', strtotime($inicio));

// Saldo atual: saldo inicial + receitas - saídas. Transferência entre contas não muda o total.
$saldo = $conexao->query("SELECT
    (SELECT COALESCE(SUM(saldo_inicial), 0) FROM contas) +
    COALESCE(SUM(CASE
        WHEN tipo = 'receita' THEN valor
        WHEN tipo = 'despesa' AND forma_pagamento <> 'credito' THEN -valor
        WHEN tipo = 'transferencia' AND cartao_id IS NOT NULL THEN -valor
        ELSE 0 END), 0)
    FROM movimentacoes WHERE status = 'efetivada'")->fetchColumn();

$busca = $conexao->prepare("SELECT
    COALESCE(SUM(IF(tipo='receita' AND status='efetivada', valor, 0)), 0) AS receitas,
    COALESCE(SUM(IF(tipo='despesa' AND status='efetivada', valor, 0)), 0) AS despesas,
    COALESCE(SUM(IF(tipo='despesa' AND status='pendente', valor, 0)), 0) AS pendentes,
    COUNT(*) AS quantidade
    FROM movimentacoes WHERE data_movimentacao BETWEEN ? AND ?");
$busca->execute([$inicio, $fim]);
$r = $busca->fetch();

$ultimas = $conexao->prepare('SELECT data_movimentacao, descricao, tipo, valor FROM movimentacoes
    WHERE data_movimentacao BETWEEN ? AND ? ORDER BY data_movimentacao DESC, id DESC LIMIT 5');
$ultimas->execute([$inicio, $fim]);

$tituloPagina = 'Dashboard';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
?>
<h1>Dashboard</h1>
<form class="d-flex gap-2 mb-3">
    <select name="mes" class="form-select w-auto" aria-label="Mês">
        <?php foreach (['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'] as $i => $nome): ?>
        <option value="<?= $i + 1 ?>" <?= $mes === $i + 1 ? 'selected' : '' ?>><?= $nome ?></option>
        <?php endforeach; ?>
    </select>
    <input type="number" name="ano" class="form-control w-auto" value="<?= $ano ?>" min="2000" max="2100" aria-label="Ano">
    <button class="btn btn-primary">Filtrar</button>
</form>

<div class="indicadores">
    <?php foreach ([['Saldo atual', moeda($saldo), ''], ['Receitas do mês', moeda($r['receitas']), 'valor-receita'],
        ['Despesas do mês', moeda($r['despesas']), 'valor-despesa'], ['Despesas pendentes', moeda($r['pendentes']), ''],
        ['Movimentações', $r['quantidade'], '']] as [$titulo, $valor, $classe]): ?>
        <section class="cartao-info"><h2><?= $titulo ?></h2><p class="<?= $classe ?>"><?= $valor ?></p></section>
    <?php endforeach; ?>
</div>

<section class="cartao-info mt-3 table-responsive">
    <h2>Últimas movimentações do mês</h2>
    <table class="table mb-0">
    <?php foreach ($ultimas as $m): ?>
        <tr><td><?= date('d/m', strtotime($m['data_movimentacao'])) ?></td><td><?= e($m['descricao']) ?></td>
        <td class="text-end <?= $m['tipo'] === 'receita' ? 'valor-receita' : ($m['tipo'] === 'despesa' ? 'valor-despesa' : '') ?>"><?= moeda($m['valor']) ?></td></tr>
    <?php endforeach; ?>
    </table>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
