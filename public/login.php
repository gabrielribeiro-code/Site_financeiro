<?php
require __DIR__ . '/../config/conexao.php';
require __DIR__ . '/../includes/funcoes.php';

// Cria a tabela se ainda não existir, para não precisar reimportar o banco
$conexao->exec('CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE, senha_hash VARCHAR(255) NOT NULL) ENGINE=InnoDB');

if (isset($_POST['sair'])) {
    conferirCsrf();
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$primeiro = !$conexao->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
$noComputador = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']);
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    conferirCsrf();
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    if ($primeiro) {
        // O primeiro acesso só pode ser criado no próprio computador
        $nome = trim($_POST['nome'] ?? '');
        if (!$noComputador) {
            $erro = 'Crie o primeiro acesso no computador onde o site está instalado.';
        } elseif ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 8) {
            $erro = 'Informe nome, e-mail válido e senha com pelo menos 8 caracteres.';
        } else {
            $conexao->prepare('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?, ?, ?)')
                    ->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
            $primeiro = false;
        }
    }
    if (!$erro) {
        $q = $conexao->prepare('SELECT id, senha_hash FROM usuarios WHERE email = ?');
        $q->execute([$email]);
        $u = $q->fetch();
        if ($u && password_verify($senha, $u['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = $u['id'];
            header('Location: dashboard.php');
            exit;
        }
        sleep(1); // dificulta tentativas em sequência
        $erro = 'E-mail ou senha incorretos.';
    }
}
$tituloPagina = $primeiro ? 'Criar acesso' : 'Entrar';
require __DIR__ . '/../includes/header.php';
?>
<main class="tela-login">
    <form method="post" class="cartao-info">
        <?= campoCsrf() ?>
        <div class="logo"><i class="bi bi-wallet2"></i></div>
        <h1>FINCONTROL</h1>
        <p class="texto-suave"><?= $primeiro ? 'Primeiro acesso: crie o usuário' : 'Entre para ver suas finanças' ?></p>
        <?php if ($erro): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
        <?php if ($primeiro): ?><label class="w-100 mb-2">Nome<input name="nome" class="form-control" required></label><?php endif; ?>
        <label class="w-100 mb-2">E-mail<input type="email" name="email" class="form-control" autocomplete="username" required></label>
        <label class="w-100 mb-3">Senha<input type="password" name="senha" class="form-control" autocomplete="<?= $primeiro ? 'new-password' : 'current-password' ?>" required></label>
        <button class="btn btn-primary w-100"><?= $primeiro ? 'Criar e entrar' : 'Entrar' ?></button>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
