<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

require_once 'functions.php';

$user = $_SESSION['usuario'];
$key  = 'transacoes_' . $user;
if (!isset($_SESSION[$key])) $_SESSION[$key] = [];

// Deletar individual
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['deletar_id'])) {
        $did = $_POST['deletar_id'];
        $_SESSION[$key] = array_values(array_filter($_SESSION[$key], fn($t) => $t['id'] !== $did));
    } elseif (isset($_POST['zerar'])) {
        $_SESSION[$key] = [];
    }
    header('Location: historico.php');
    exit();
}

$transacoes  = $_SESSION[$key];
$totalRec    = calcularTotalReceitas($transacoes);
$totalDesp   = calcularTotalDespesas($transacoes);
$saldo       = calcularSaldo($transacoes);
$percentuais = calcularPercentualDespesas($transacoes);
$lista       = array_reverse($transacoes, true);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico — Gestor Financeiro</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        :root {
            --bg:       #0d0f14;
            --surface:  #151820;
            --surface2: #1c2030;
            --border:   #252a3a;
            --accent:   #00e5a0;
            --accent2:  #00b87a;
            --text:     #e8ecf4;
            --muted:    #6b7491;
            --danger:   #ff5c5c;
        }

        body { font-family:'Sora',sans-serif; background:var(--bg); color:var(--text); min-height:100vh; }

        body::before {
            content:''; position:fixed; inset:0;
            background: radial-gradient(ellipse 50% 40% at 10% 10%, rgba(0,229,160,.06) 0%, transparent 70%);
            pointer-events:none; z-index:0;
        }

        .topbar {
            position:sticky; top:0; z-index:100;
            background:rgba(13,15,20,.85); backdrop-filter:blur(12px);
            border-bottom:1px solid var(--border);
            display:flex; align-items:center; justify-content:space-between;
            padding:0 32px; height:60px;
        }

        .topbar-brand {
            display:flex; align-items:center; gap:10px;
            font-size:15px; font-weight:600; color:var(--text); text-decoration:none;
        }

        .topbar-brand .dot {
            width:8px; height:8px; border-radius:50%;
            background:var(--accent); box-shadow:0 0 8px var(--accent);
        }

        .topbar-nav { display:flex; gap:4px; }

        .topbar-nav a {
            padding:7px 16px; border-radius:8px;
            font-size:13px; font-weight:500;
            color:var(--muted); text-decoration:none; transition:all .2s;
        }
        .topbar-nav a:hover, .topbar-nav a.active { background:var(--surface2); color:var(--text); }

        .topbar-right { display:flex; align-items:center; gap:12px; }

        .user-chip { background:var(--surface2); border:1px solid var(--border); border-radius:20px; padding:6px 14px; font-size:13px; color:var(--muted); }
        .user-chip span { color:var(--accent); font-weight:500; }

        .btn-logout {
            background:rgba(255,92,92,.1); border:1px solid rgba(255,92,92,.25);
            color:var(--danger); padding:7px 14px; border-radius:8px;
            font-size:13px; font-weight:500; text-decoration:none; transition:all .2s;
        }
        .btn-logout:hover { background:rgba(255,92,92,.2); }

        .main { max-width:1000px; margin:0 auto; padding:32px 24px; position:relative; z-index:1; }

        /* RESUMO */
        .summary-grid {
            display:grid; grid-template-columns:1fr 1fr 1fr;
            gap:16px; margin-bottom:28px;
        }

        .sum-card {
            background:var(--surface); border:1px solid var(--border);
            border-radius:16px; padding:22px 24px;
            position:relative; overflow:hidden; transition:transform .2s;
        }
        .sum-card:hover { transform:translateY(-2px); }
        .sum-card::before { content:''; position:absolute; top:0; left:0; right:0; height:3px; }
        .sum-card.receitas::before { background:linear-gradient(90deg,#00e5a0,#00b87a); }
        .sum-card.despesas::before { background:linear-gradient(90deg,#ff5c5c,#c0392b); }
        .sum-card.saldo::before    { background:linear-gradient(90deg,#667eea,#764ba2); }
        .sum-label { font-size:12px; font-weight:500; color:var(--muted); text-transform:uppercase; letter-spacing:.6px; margin-bottom:10px; }
        .sum-value { font-size:26px; font-weight:700; letter-spacing:-.5px; }
        .sum-card.receitas .sum-value { color:var(--accent); }
        .sum-card.despesas .sum-value { color:var(--danger); }
        .sum-card.saldo    .sum-value { color:var(--text); }
        .sum-card.saldo.negativo .sum-value { color:var(--danger); }
        .sum-icon { position:absolute; right:20px; top:50%; transform:translateY(-50%); font-size:32px; opacity:.2; }

        /* TABELA CARD */
        .section {
            background:var(--surface); border:1px solid var(--border);
            border-radius:16px; padding:24px; margin-bottom:20px;
        }

        .section-header {
            display:flex; align-items:center; justify-content:space-between;
            margin-bottom:20px;
        }

        .section-title { font-size:15px; font-weight:600; display:flex; align-items:center; gap:8px; }

        .pill {
            background:var(--surface2); border:1px solid var(--border);
            border-radius:20px; padding:2px 10px; font-size:11px; color:var(--muted);
        }

        .btn-voltar {
            padding:7px 14px; border-radius:8px;
            background:var(--surface2); border:1px solid var(--border);
            color:var(--muted); font-family:'Sora',sans-serif;
            font-size:13px; font-weight:500; text-decoration:none;
            transition:all .2s; cursor:pointer;
        }
        .btn-voltar:hover { color:var(--text); border-color:var(--muted); }

        .btn-zerar {
            padding:7px 14px; border-radius:8px;
            background:rgba(255,92,92,.1); border:1px solid rgba(255,92,92,.25);
            color:var(--danger); font-family:'Sora',sans-serif;
            font-size:13px; font-weight:500; cursor:pointer;
            transition:all .2s;
        }
        .btn-zerar:hover { background:rgba(255,92,92,.2); }

        /* Tabela */
        .table-wrap { overflow-x:auto; }

        table { width:100%; border-collapse:collapse; }

        thead tr { border-bottom:1px solid var(--border); }

        th {
            padding:10px 14px;
            font-size:11px; font-weight:500;
            color:var(--muted); text-transform:uppercase; letter-spacing:.6px;
            text-align:left; white-space:nowrap;
        }

        tbody tr {
            border-bottom:1px solid rgba(37,42,58,.6);
            transition:background .15s;
        }
        tbody tr:hover { background:var(--surface2); }
        tbody tr:last-child { border-bottom:none; }

        td { padding:14px 14px; font-size:14px; vertical-align:middle; }

        .badge {
            display:inline-block; padding:3px 10px; border-radius:20px;
            font-size:11px; font-weight:500; white-space:nowrap;
        }
        .badge.rec { background:rgba(0,229,160,.12); color:var(--accent); }
        .badge.des { background:rgba(255,92,92,.12);  color:var(--danger); }

        .valor-rec { color:var(--accent); font-weight:600; }
        .valor-des { color:var(--danger); font-weight:600; }

        .perc-bar {
            display:flex; align-items:center; gap:8px; min-width:100px;
        }
        .bar-bg {
            flex:1; height:4px; background:rgba(255,92,92,.15);
            border-radius:4px; overflow:hidden;
        }
        .bar-fill { height:100%; background:var(--danger); border-radius:4px; }
        .perc-txt { font-size:11px; color:var(--muted); white-space:nowrap; }

        .btn-del {
            background:none; border:none; color:var(--muted);
            cursor:pointer; padding:5px; border-radius:6px; font-size:14px;
            transition:all .2s;
        }
        .btn-del:hover { color:var(--danger); background:rgba(255,92,92,.1); }

        .td-date { color:var(--muted); font-size:12px; }

        .empty { text-align:center; color:var(--muted); padding:48px 0; font-size:14px; }

        @media(max-width:700px){
            .summary-grid{grid-template-columns:1fr;}
            .topbar-nav{display:none;}
        }
    </style>
</head>
<body>

<nav class="topbar">
    <a href="index.php" class="topbar-brand"><div class="dot"></div>Gestor Financeiro</a>
    <div class="topbar-nav">
        <a href="index.php">Dashboard</a>
        <a href="historico.php" class="active">Histórico</a>
    </div>
    <div class="topbar-right">
        <div class="user-chip">Olá, <span><?= htmlspecialchars($user) ?></span></div>
        <a href="logout.php" class="btn-logout">Sair</a>
    </div>
</nav>

<main class="main">

    <div class="summary-grid">
        <div class="sum-card receitas">
            <div class="sum-label">Total Receitas</div>
            <div class="sum-value"><?= formatarMoeda($totalRec) ?></div>
            <div class="sum-icon">💰</div>
        </div>
        <div class="sum-card despesas">
            <div class="sum-label">Total Despesas</div>
            <div class="sum-value"><?= formatarMoeda($totalDesp) ?></div>
            <div class="sum-icon">💸</div>
        </div>
        <div class="sum-card saldo <?= $saldo < 0 ? 'negativo' : '' ?>">
            <div class="sum-label">Saldo Final</div>
            <div class="sum-value"><?= formatarMoeda($saldo) ?></div>
            <div class="sum-icon">📊</div>
        </div>
    </div>

    <div class="section">
        <div class="section-header">
            <div class="section-title">
                📜 Histórico de Movimentações
                <span class="pill"><?= count($transacoes) ?> registros</span>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <a href="index.php" class="btn-voltar">← Voltar</a>
                <?php if (!empty($transacoes)): ?>
                <form method="POST" onsubmit="return confirm('Zerar todo o histórico?')" style="margin:0">
                    <button type="submit" name="zerar" class="btn-zerar">🗑️ Zerar</button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($transacoes)): ?>
            <div class="empty">Nenhuma transação registrada ainda.</div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Data</th>
                        <th>Descrição</th>
                        <th>Categoria</th>
                        <th>Valor</th>
                        <th>% da Receita</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i = count($lista); foreach ($lista as $origKey => $t):
                    $r = $t['tipo'] == 'receita';
                ?>
                <tr>
                    <td style="color:var(--muted);font-size:12px;"><?= $i-- ?></td>
                    <td class="td-date"><?= $t['data'] ?></td>
                    <td style="font-weight:500;"><?= htmlspecialchars($t['nome']) ?></td>
                    <td><span class="badge <?= $r?'rec':'des' ?>"><?= $r?'Receita':'Despesa' ?></span></td>
                    <td class="<?= $r?'valor-rec':'valor-des' ?>">
                        <?= $r?'+':'-' ?> <?= formatarMoeda($t['valor']) ?>
                    </td>
                    <td>
                        <?php if (!$r && isset($percentuais[$origKey])): ?>
                            <div class="perc-bar">
                                <div class="bar-bg">
                                    <div class="bar-fill" style="width:<?= min($percentuais[$origKey],100) ?>%"></div>
                                </div>
                                <span class="perc-txt"><?= $percentuais[$origKey] ?>%</span>
                            </div>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:12px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" style="margin:0">
                            <input type="hidden" name="deletar_id" value="<?= $t['id'] ?>">
                            <button type="submit" class="btn-del" title="Remover">✕</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</main>
</body>
</html>