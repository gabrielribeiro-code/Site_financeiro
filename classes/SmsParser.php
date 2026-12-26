<?php
// Lê o texto do aviso. O que não for identificado fica null: nada é inventado.
class SmsParser {
    // Códigos de segurança e compras negadas nunca são guardados
    public static function deveDescartar($texto) {
        return (bool) preg_match('/c[óo]digo|senha|token|negad[ao]|recusad[ao]|n[ãa]o (foi )?aprovad[ao]/iu', $texto);
    }

    public static function interpretar($texto) {
        $d = ['valor' => null, 'estabelecimento' => null, 'tipo' => null, 'digitos' => null, 'debito' => false];
        // só aceita o valor se houver exatamente um R$ (avisos com "limite disponível" vão para revisão)
        if (preg_match_all('/R\$\s*(\d{1,3}(?:\.\d{3})*,\d{2}|\d+,\d{2})/u', $texto, $m) === 1) {
            $d['valor'] = (float) str_replace(['.', ','], ['', '.'], $m[1][0]);
        }
        if (preg_match('/final\s*(\d{4})/iu', $texto, $m)) $d['digitos'] = $m[1];
        if (preg_match('/(?:Estabelecimento:|\bem\s+(?=[A-Z0-9]{2}))\s*([^.,\n]{2,80})/u', $texto, $m)) {
            $d['estabelecimento'] = trim($m[1]);
        }
        if (!preg_match('/estorn/iu', $texto)) {
            if (preg_match('/recebid[ao]|recebeu|dep[óo]sito/iu', $texto)) $d['tipo'] = 'receita';
            elseif (preg_match('/compra|pagamento|pix enviado|enviou|d[ée]bito/iu', $texto)) $d['tipo'] = 'despesa';
        }
        $d['debito'] = (bool) preg_match('/d[ée]bito/iu', $texto);
        return $d;
    }
}
