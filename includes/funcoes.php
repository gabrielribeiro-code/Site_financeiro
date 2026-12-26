<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Toda página que inclui este arquivo exige login (menos a própria tela de login)
if (basename($_SERVER['PHP_SELF']) !== 'login.php' && empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

// Escapa texto antes de mostrar na tela (evita XSS)
function e($texto) { return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8'); }

function moeda($valor) { return 'R$ ' . number_format((float) $valor, 2, ',', '.'); }

// Aceita "1.234,56", "1234,56", "1.500" e "85.90". Retorna null se for inválido.
function lerValor($texto) {
    $texto = trim((string) $texto);
    if (str_contains($texto, ',')) {
        $texto = str_replace(['.', ','], ['', '.'], $texto);
    } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $texto)) {
        $texto = str_replace('.', '', $texto);
    }
    return preg_match('/^-?\d{1,9}(\.\d{1,2})?$/', $texto) ? (float) $texto : null;
}

// Proteção CSRF: só aceita formulários enviados pelo próprio site
function campoCsrf() {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function conferirCsrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Formulário expirado. Volte e atualize a página.');
    }
}
