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

$inicio6 = date('Y-m-01', strtotime("$inicio -5 months"));
$q = $conexao->prepare("SELECT DATE_FORMAT(data_movimentacao, '%Y-%m') AS m,
    SUM(IF(tipo='receita', valor, 0)) AS r, SUM(IF(tipo='despesa', valor, 0)) AS d
    FROM movimentacoes WHERE status='efetivada' AND data_movimentacao BETWEEN ? AND ? GROUP BY m");
$q->execute([$inicio6, $fim]);
$porMes = array_column($q->fetchAll(), null, 'm');
$meses = $rec = $desp = [];
for ($i = 0; $i < 6; $i++) {
    $chave = date('Y-m', strtotime("$inicio6 +$i months"));
    $meses[] = substr($chave, 5) . '/' . substr($chave, 2, 2);
    $rec[]  = (float) ($porMes[$chave]['r'] ?? 0);
    $desp[] = (float) ($porMes[$chave]['d'] ?? 0);
}
$anterior = $desp[4];
$comparacao = $anterior > 0 ? ($desp[5] - $anterior) / $anterior * 100 : null;

$q = $conexao->prepare("SELECT c.nome, SUM(m.valor) AS total FROM movimentacoes m JOIN categorias c ON c.id = m.categoria_id
    WHERE m.tipo='despesa' AND m.status='efetivada' AND m.data_movimentacao BETWEEN ? AND ? GROUP BY c.id, c.nome ORDER BY total DESC");
$q->execute([$inicio, $fim]);
$categorias = $q->fetchAll();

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
    <?php foreach ([['Saldo atual', $saldo, 'wallet2', 'destaque'], ['Receitas do mês', $r['receitas'], 'arrow-up-circle', 'verde'],
        ['Despesas do mês', $r['despesas'], 'arrow-down-circle', 'vermelho'], ['Despesas pendentes', $r['pendentes'], 'clock-history', 'ambar']] as [$titulo, $valor, $icone, $cor]): ?>
        <section class="cartao-info kpi <?= $cor ?>"><i class="bi bi-<?= $icone ?>"></i><h2><?= $titulo ?></h2><p data-valor="<?= (float) $valor ?>"><?= moeda($valor) ?></p></section>
    <?php endforeach; ?>
</div>
<p class="texto-suave mt-2"><?= (int) $r['quantidade'] ?> movimentações no mês.
<?= $comparacao === null ? 'Sem despesas no mês anterior para comparar.' : 'Despesas ' . number_format(abs($comparacao), 1, ',', '.') . '% ' . ($comparacao > 0 ? 'acima' : 'abaixo') . ' do mês anterior.' ?></p>
<div class="row g-3">
    <div class="col-lg-7"><section class="cartao-info h-100"><h2>Evolução em 6 meses</h2><div class="grafico"><canvas id="evolucao"></canvas></div></section></div>
    <div class="col-lg-5"><section class="cartao-info h-100"><h2>Despesas por categoria</h2>
        <?php if ($categorias): ?><div class="grafico"><canvas id="porCategoria"></canvas></div>
        <?php else: ?><p class="texto-suave fs-6 fw-normal">Nenhuma despesa neste mês.</p><?php endif; ?>
    </section></div>
</div>
<script>
const opcoes = { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } };
new Chart(document.getElementById('evolucao'), { type: 'bar', options: opcoes, data: {
    labels: <?= json_encode($meses) ?>,
    datasets: [
        { label: 'Receitas', data: <?= json_encode($rec) ?>, backgroundColor: '#1a9e63', borderRadius: 6 },
        { label: 'Despesas', data: <?= json_encode($desp) ?>, backgroundColor: '#e0605a', borderRadius: 6 }
    ] } });
const pizza = document.getElementById('porCategoria');
if (pizza) new Chart(pizza, { type: 'doughnut', options: { ...opcoes, cutout: '68%' }, data: {
    labels: <?= json_encode(array_column($categorias, 'nome'), JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    datasets: [{ data: <?= json_encode(array_map('floatval', array_column($categorias, 'total'))) ?>,
        backgroundColor: ['#2f5bd3','#1a9e63','#f0a020','#e0605a','#8b5cf6','#0ea5b7','#ec6ead','#64748b'] }] } });
</script>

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
