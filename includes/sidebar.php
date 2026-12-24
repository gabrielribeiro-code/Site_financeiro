<?php
// nome do item => arquivo (null = página que ainda vamos criar)
$itensMenu = [ // nome => [arquivo, ícone]
    'Dashboard'     => ['dashboard.php', 'grid-1x2-fill'],
    'Movimentações' => ['movimentacoes.php', 'arrow-left-right'],
    'Contas'        => ['contas.php', 'bank'],
    'Cartões'       => ['cartoes.php', 'credit-card-fill'],
    'Categorias'    => ['categorias.php', 'tags-fill'],
];
$paginaAtual = basename($_SERVER['PHP_SELF']);
?>
<nav class="menu" aria-label="Menu principal">
    <div class="marca"><i class="bi bi-wallet2"></i>FINCONTROL</div>
    <?php foreach ($itensMenu as $nome => [$arquivo, $icone]): ?>
        <a href="<?= $arquivo ?>" class="<?= $arquivo === $paginaAtual ? 'ativo' : '' ?>"><i class="bi bi-<?= $icone ?>"></i><?= $nome ?></a>
    <?php endforeach; ?>
</nav>
<main class="conteudo">
