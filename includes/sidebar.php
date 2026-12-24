<?php
// nome do item => arquivo (null = página que ainda vamos criar)
$itensMenu = [
    'Dashboard'              => 'dashboard.php',
    'Movimentações'          => 'movimentacoes.php',
    'Contas'                 => 'contas.php',
    'Revisar movimentações'  => null,
    'Receitas'               => null,
    'Cartões'                => null,
    'Categorias'             => null,
    'Relatórios'             => null,
    'Configurações'          => null,
];
$paginaAtual = basename($_SERVER['PHP_SELF']);
?>
<nav class="menu" aria-label="Menu principal">
    <div class="marca">FINCONTROL</div>
    <?php foreach ($itensMenu as $nome => $arquivo): ?>
        <?php if ($arquivo): ?>
            <a href="<?= $arquivo ?>" class="<?= $arquivo === $paginaAtual ? 'ativo' : '' ?>"><?= $nome ?></a>
        <?php else: ?>
            <span title="Em breve"><?= $nome ?></span>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
<main class="conteudo">
