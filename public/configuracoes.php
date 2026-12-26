<?php
require __DIR__ . '/../config/conexao.php';
require __DIR__ . '/../includes/funcoes.php';
$erro = ''; $novoToken = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    try {
        if (!empty($_POST['celular'])) {
            $novoToken = bin2hex(random_bytes(32));
            $conexao->prepare('INSERT INTO dispositivos (nome, token_hash) VALUES (?, ?)')->execute([trim($_POST['celular']), hash('sha256', $novoToken)]);
        } elseif (isset($_POST['automatico'])) {
            $conexao->prepare('UPDATE dispositivos SET registro_automatico = NOT registro_automatico WHERE id = ?')->execute([(int) $_POST['automatico']]);
        } elseif (isset($_POST['bloquear'])) {
            $conexao->prepare('UPDATE dispositivos SET ativo = 0 WHERE id = ?')->execute([(int) $_POST['bloquear']]);
        } elseif (!empty($_POST['palavra'])) {
            $conexao->prepare('INSERT INTO regras_classificacao (palavra_chave, categoria_id) VALUES (?, ?)')->execute([trim($_POST['palavra']), (int) $_POST['categoria']]);
        } elseif (isset($_POST['apagar'])) {
            $conexao->prepare('DELETE FROM regras_classificacao WHERE id = ?')->execute([(int) $_POST['apagar']]);
        }
    } catch (PDOException $ex) {
        $erro = 'Não foi possível salvar. Essa regra já existe?';
    }
}
$aparelhos = $conexao->query('SELECT * FROM dispositivos WHERE ativo = 1')->fetchAll();
$regras = $conexao->query('SELECT r.id, r.palavra_chave, c.nome FROM regras_classificacao r JOIN categorias c ON c.id = r.categoria_id ORDER BY r.palavra_chave')->fetchAll();
$categorias = $conexao->query("SELECT * FROM categorias WHERE tipo='despesa' ORDER BY nome")->fetchAll();
$tituloPagina = 'Configurações';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
?>
<h1>Configurações</h1>
<?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<?php if ($novoToken): ?><div class="alert alert-warning">Token do celular (aparece só agora):<br><code class="user-select-all text-break"><?= $novoToken ?></code></div><?php endif; ?>

<section class="cartao-info mb-3"><h2>Celulares autorizados</h2>
    <form method="post" class="d-flex gap-2 mb-2"><?= campoCsrf() ?><input name="celular" class="form-control" maxlength="80" placeholder="Nome do celular" aria-label="Nome do celular" required><button class="btn btn-primary text-nowrap">Gerar token</button></form>
    <?php foreach ($aparelhos as $a): ?>
    <form method="post" class="d-flex flex-wrap gap-2 align-items-center mb-2"><?= campoCsrf() ?><span class="me-auto"><?= e($a['nome']) ?></span>
        <button name="automatico" value="<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">Registro automático: <?= $a['registro_automatico'] ? 'ligado' : 'desligado' ?></button>
        <button name="bloquear" value="<?= $a['id'] ?>" class="btn btn-sm btn-outline-danger">Bloquear</button></form>
    <?php endforeach; ?>
</section>

<section class="cartao-info"><h2>Regras de classificação</h2>
    <form method="post" class="d-flex flex-wrap gap-2 mb-2"><?= campoCsrf() ?>
        <input name="palavra" class="form-control w-auto" maxlength="80" placeholder="Palavra (ex.: PADARIA)" aria-label="Palavra" required>
        <select name="categoria" class="form-select w-auto" aria-label="Categoria"><?php foreach ($categorias as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nome']) ?></option><?php endforeach; ?></select>
        <button class="btn btn-primary">Adicionar regra</button></form>
    <?php foreach ($regras as $r): ?>
    <form method="post" class="d-flex gap-2 align-items-center mb-1"><?= campoCsrf() ?><span class="me-auto"><?= e($r['palavra_chave']) ?> → <?= e($r['nome']) ?></span><button name="apagar" value="<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger">Excluir</button></form>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
