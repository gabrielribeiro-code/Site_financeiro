<?php
require __DIR__ . '/../config/conexao.php';
require __DIR__ . '/../includes/funcoes.php';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    $nome = trim($_POST['nome'] ?? '');
    try {
        if (isset($_POST['excluir'])) {
            $conexao->prepare('DELETE FROM categorias WHERE id = ?')->execute([(int) $_POST['excluir']]);
        } elseif ($nome !== '' && isset($_POST['id'])) {
            $conexao->prepare('UPDATE categorias SET nome = ? WHERE id = ?')->execute([$nome, (int) $_POST['id']]);
        } elseif ($nome !== '') {
            $tipo = ($_POST['tipo'] ?? '') === 'receita' ? 'receita' : 'despesa';
            $conexao->prepare('INSERT INTO categorias (nome, tipo) VALUES (?, ?)')->execute([$nome, $tipo]);
        }
        header('Location: categorias.php');
        exit;
    } catch (PDOException $ex) {
        $erro = isset($_POST['excluir']) ? 'Categoria em uso: não pode ser excluída.' : 'Já existe uma categoria com esse nome.';
    }
}
$categorias = $conexao->query('SELECT * FROM categorias ORDER BY tipo, nome')->fetchAll();
$tituloPagina = 'Categorias';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
?>
<h1>Categorias</h1>
<?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<form method="post" class="cartao-info d-flex flex-wrap gap-2 mb-3">
    <?= campoCsrf() ?>
    <input name="nome" class="form-control w-auto" placeholder="Nova categoria" aria-label="Nome" maxlength="60" required>
    <select name="tipo" class="form-select w-auto" aria-label="Tipo"><option value="despesa">Despesa</option><option value="receita">Receita</option></select>
    <button class="btn btn-primary">Adicionar</button>
</form>
<div class="row g-2">
<?php foreach ($categorias as $c): ?>
    <div class="col-md-6"><form method="post" class="cartao-info p-2 d-flex gap-2 align-items-center">
        <?= campoCsrf() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
        <input name="nome" class="form-control" value="<?= e($c['nome']) ?>" aria-label="Nome da categoria" maxlength="60">
        <span class="badge <?= $c['tipo'] === 'receita' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $c['tipo'] ?></span>
        <button class="btn btn-sm btn-outline-primary">Salvar</button>
        <button name="excluir" value="<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger" formnovalidate onclick="return confirm('Excluir esta categoria?')">Excluir</button>
    </form></div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
