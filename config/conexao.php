<?php
// Dados padrão do XAMPP: usuário root e senha vazia.
$servidor = '127.0.0.1;port=3308'; // porta do MySQL no seu XAMPP
$banco    = 'fincontrol';
$usuario  = 'root';
$senha    = '';

try {
    $conexao = new PDO(
        "mysql:host=$servidor;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erros viram exceções
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // linhas como array nomeado
            PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statements reais
        ]
    );
} catch (PDOException $erro) {
    error_log($erro->getMessage()); // o detalhe fica só no log
    http_response_code(500);
    exit('Não foi possível conectar ao banco. Confira se o MySQL está ligado no XAMPP.');
}
