<?php
require __DIR__ . '/../config/conexao.php';
require __DIR__ . '/../includes/funcoes.php';

$tipos = ['corrente' => 'Conta corrente', 'poupanca' => 'Poupança', 'carteira' => 'Carteira (dinheiro)', 'investimento' => 'Investimento'];
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    try {
        if (isset($_POST['excluir'])) {
            $conexao->prepare('DELETE FROM contas WHERE id = ?')->execute([(int) $_POST['excluir']]);
        } else {
            $nome  = trim($_POST['nome'] ?? '');
            $tipo  = $_POST['tipo'] ?? '';
            $saldo = lerValor($_POST['saldo_inicial'] ?? '0');
            if ($nome === '' || !isset($tipos[$tipo]) || $saldo === null) {
                throw new InvalidArgumentException('Confira o nome, o tipo e o saldo.');
            }
            $conexao->prepare('INSERT INTO contas (nome, tipo, saldo_inicial) VALUES (?, ?, ?)')
                    ->execute([$nome, $tipo, $saldo]);
        }
        header('Location: contas.php');
        exit;
    } catch (InvalidArgumentException $ex) {
        $erro = $ex->getMessage();
    } catch (PDOException $ex) {
        $erro = isset($_POST['excluir'])
            ? 'Essa conta tem movimentações e não pode ser excluída.'
            : 'Não foi possível salvar. Já existe uma conta com esse nome?';
    }
}

$contas = $conexao->query('SELECT * FROM contas ORDER BY nome')->fetchAll();
$tituloPagina = 'Contas';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
?>
<h1>Contas</h1>
<?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>

<form method="post" class="cartao-info row g-2 mx-0 mb-3">
    <?= campoCsrf() ?>
    <div class="col-md-4"><input name="nome" class="form-control" placeholder="Nome da conta" aria-label="Nome" maxlength="80" required></div>
    <div class="col-md-3"><select name="tipo" class="form-select" aria-label="Tipo">
        <?php foreach ($tipos as $v => $n): ?><option value="<?= $v ?>"><?= $n ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-3"><input name="saldo_inicial" class="form-control" placeholder="Saldo inicial (0,00)" aria-label="Saldo inicial" required></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Adicionar</button></div>
</form>

<div class="cartao-info table-responsive"><table class="table align-middle mb-0">
    <tr><th>Nome</th><th>Tipo</th><th>Saldo inicial</th><th></th></tr>
    <?php foreach ($contas as $c): ?>
    <tr>
        <td><?= e($c['nome']) ?></td><td><?= e($tipos[$c['tipo']]) ?></td><td><?= moeda($c['saldo_inicial']) ?></td>
        <td class="text-end"><form method="post" onsubmit="return confirm('Excluir esta conta?')">
            <?= campoCsrf() ?><button name="excluir" value="<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger">Excluir</button>
        </form></td>
    </tr>
    <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
