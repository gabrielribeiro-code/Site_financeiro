<?php
class Classificador {
    private static function normalizar($t) {
        return strtr(mb_strtoupper($t, 'UTF-8'), ['Á'=>'A','À'=>'A','Â'=>'A','Ã'=>'A','É'=>'E','Ê'=>'E','Í'=>'I','Ó'=>'O','Ô'=>'O','Õ'=>'O','Ú'=>'U','Ç'=>'C']);
    }
    // A palavra-chave mais longa vence
    public static function categoria(PDO $conexao, $estabelecimento) {
        if (!$estabelecimento) return null;
        $nome = self::normalizar($estabelecimento);
        foreach ($conexao->query('SELECT palavra_chave, categoria_id FROM regras_classificacao ORDER BY CHAR_LENGTH(palavra_chave) DESC') as $r) {
            if (str_contains($nome, self::normalizar($r['palavra_chave']))) return (int) $r['categoria_id'];
        }
        return null;
    }
}
