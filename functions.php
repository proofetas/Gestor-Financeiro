<?php
function calcularSaldo($transacoes) {
    if (empty($transacoes)) return 0;
    $saldo = 0;
    foreach ($transacoes as $t) {
        $saldo += $t['tipo'] == 'receita' ? $t['valor'] : -$t['valor'];
    }
    return $saldo;
}

function calcularTotalReceitas($transacoes) {
    $total = 0;
    foreach ($transacoes as $t) {
        if ($t['tipo'] == 'receita') $total += $t['valor'];
    }
    return $total;
}

function calcularTotalDespesas($transacoes) {
    $total = 0;
    foreach ($transacoes as $t) {
        if ($t['tipo'] == 'despesa') $total += $t['valor'];
    }
    return $total;
}

function calcularPercentualDespesas($transacoes) {
    $totalReceitas = calcularTotalReceitas($transacoes);
    $percentuais = [];
    if ($totalReceitas > 0) {
        foreach ($transacoes as $key => $t) {
            if ($t['tipo'] == 'despesa') {
                $percentuais[$key] = round(($t['valor'] / $totalReceitas) * 100, 1);
            }
        }
    }
    return $percentuais;
}

function formatarMoeda($valor) {
    return 'R$ ' . number_format($valor, 2, ',', '.');
}
?>
