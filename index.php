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

// Processar POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['adicionar'])) {
        $nome  = trim($_POST['nome'] ?? '');
        $valor = floatval(str_replace(',', '.', $_POST['valor'] ?? 0));
        $tipo  = $_POST['tipo'] ?? '';

        if ($nome && $valor > 0 && in_array($tipo, ['receita','despesa'])) {
            $_SESSION[$key][] = [
                'id'    => uniqid(),
                'nome'  => $nome,
                'valor' => $valor,
                'tipo'  => $tipo,
                'data'  => date('d/m/Y H:i')
            ];
        }
    } elseif (isset($_POST['limpar'])) {
        $_SESSION[$key] = [];
    } elseif (isset($_POST['deletar_id'])) {
        $did = $_POST['deletar_id'];
        $_SESSION[$key] = array_values(array_filter($_SESSION[$key], fn($t) => $t['id'] !== $did));
    }
}

$transacoes   = $_SESSION[$key];
$saldo        = calcularSaldo($transacoes);
$totalRec     = calcularTotalReceitas($transacoes);
$totalDesp    = calcularTotalDespesas($transacoes);
$ultimas      = array_slice(array_reverse($transacoes), 0, 5);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Gestor Financeiro</title>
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
            --warn:     #ffb347;
        }

        body {
            font-family: 'Sora', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        body::before {
            content:'';
            position:fixed; inset:0;
            background:
                radial-gradient(ellipse 50% 40% at 10% 10%, rgba(0,229,160,.06) 0%, transparent 70%),
                radial-gradient(ellipse 40% 30% at 90% 90%, rgba(0,184,122,.04) 0%, transparent 70%);
            pointer-events:none; z-index:0;
        }

        /* TOPBAR */
        .topbar {
            position: sticky; top:0; z-index:100;
            background: rgba(13,15,20,.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 32px;
            height: 60px;
        }

        .topbar-brand {
            display: flex; align-items: center; gap: 10px;
            font-size: 15px; font-weight: 600; color: var(--text);
            text-decoration: none;
        }

        .topbar-brand .dot {
            width:8px; height:8px; border-radius:50%;
            background: var(--accent);
            box-shadow: 0 0 8px var(--accent);
        }

        .topbar-nav { display:flex; gap:4px; }

        .topbar-nav a {
            padding: 7px 16px;
            border-radius: 8px;
            font-size: 13px; font-weight: 500;
            color: var(--muted);
            text-decoration: none;
            transition: all .2s;
        }

        .topbar-nav a:hover, .topbar-nav a.active {
            background: var(--surface2);
            color: var(--text);
        }

        .topbar-right { display:flex; align-items:center; gap:12px; }

        .user-chip {
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 6px 14px;
            font-size: 13px; color: var(--muted);
        }

        .user-chip span { color: var(--accent); font-weight:500; }

        .btn-logout {
            background: rgba(255,92,92,.1);
            border: 1px solid rgba(255,92,92,.25);
            color: var(--danger);
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px; font-weight:500;
            text-decoration: none;
            transition: all .2s;
            font-family: 'Sora',sans-serif;
            cursor:pointer;
        }
        .btn-logout:hover { background: rgba(255,92,92,.2); }

        /* MAIN */
        .main { max-width: 1000px; margin:0 auto; padding: 32px 24px; position:relative; z-index:1; }

        /* CARDS SUMÁRIO */
        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
            margin-bottom: 28px;
        }

        .sum-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px 24px;
            position: relative;
            overflow: hidden;
            transition: transform .2s;
        }

        .sum-card:hover { transform: translateY(-2px); }

        .sum-card::before {
            content:'';
            position:absolute; top:0; left:0; right:0;
            height:3px;
        }

        .sum-card.receitas::before { background: linear-gradient(90deg, #00e5a0, #00b87a); }
        .sum-card.despesas::before { background: linear-gradient(90deg, #ff5c5c, #c0392b); }
        .sum-card.saldo::before    { background: linear-gradient(90deg, #667eea, #764ba2); }

        .sum-label {
            font-size: 12px;
            font-weight:500;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .6px;
            margin-bottom: 10px;
        }

        .sum-value {
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -.5px;
        }

        .sum-card.receitas .sum-value { color: var(--accent); }
        .sum-card.despesas .sum-value { color: var(--danger); }
        .sum-card.saldo    .sum-value { color: var(--text); }
        .sum-card.saldo.negativo .sum-value { color: var(--danger); }

        .sum-icon {
            position:absolute; right:20px; top:50%;
            transform:translateY(-50%);
            font-size:32px; opacity:.2;
        }

        /* FORM */
        .section {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 20px;
        }

        .section-title {
            font-size:15px; font-weight:600;
            margin-bottom:20px;
            display:flex; align-items:center; gap:8px;
        }

        .section-title .pill {
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius:20px;
            padding:2px 10px;
            font-size:11px; color:var(--muted);
        }

        .form-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap:12px; align-items:end;
        }

        .fg label {
            display:block;
            font-size:11px; font-weight:500;
            color:var(--muted);
            text-transform:uppercase; letter-spacing:.5px;
            margin-bottom:6px;
        }

        .fg input, .fg select {
            width:100%;
            padding:11px 14px;
            background:var(--surface2);
            border:1px solid var(--border);
            border-radius:10px;
            color:var(--text);
            font-family:'Sora',sans-serif;
            font-size:14px;
            outline:none;
            transition:border-color .2s, box-shadow .2s;
        }

        .fg input:focus, .fg select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(0,229,160,.1);
        }

        .fg input::placeholder { color:var(--muted); }

        .fg select option { background: var(--surface2); }

        .btn-add {
            padding:11px 22px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            color:#0d0f14;
            border:none; border-radius:10px;
            font-family:'Sora',sans-serif;
            font-size:14px; font-weight:600;
            cursor:pointer;
            white-space:nowrap;
            transition:opacity .2s, transform .1s;
        }
        .btn-add:hover { opacity:.9; }
        .btn-add:active { transform:scale(.97); }

        /* LISTA */
        .list-header {
            display:flex; align-items:center; justify-content:space-between;
            margin-bottom:16px;
        }

        .btn-clear {
            background:rgba(255,92,92,.1);
            border:1px solid rgba(255,92,92,.25);
            color:var(--danger);
            padding:7px 14px;
            border-radius:8px;
            font-family:'Sora',sans-serif;
            font-size:12px; font-weight:500;
            cursor:pointer;
            transition:all .2s;
        }
        .btn-clear:hover { background:rgba(255,92,92,.2); }

        .empty {
            text-align:center;
            color:var(--muted);
            padding:40px 0;
            font-size:14px;
        }

        .tx-list { display:flex; flex-direction:column; gap:8px; }

        .tx-item {
            display:flex; align-items:center; gap:14px;
            background:var(--surface2);
            border:1px solid var(--border);
            border-radius:12px;
            padding:14px 16px;
            transition:all .2s;
            animation:fadeIn .3s ease;
        }

        @keyframes fadeIn {
            from{opacity:0;transform:translateY(8px);}
            to{opacity:1;transform:translateY(0);}
        }

        .tx-item:hover { border-color: rgba(0,229,160,.2); }

        .tx-icon {
            width:38px; height:38px; border-radius:10px;
            display:flex; align-items:center; justify-content:center;
            font-size:18px; flex-shrink:0;
        }
        .tx-icon.rec { background:rgba(0,229,160,.12); }
        .tx-icon.des { background:rgba(255,92,92,.12); }

        .tx-info { flex:1; min-width:0; }
        .tx-name { font-size:14px; font-weight:500; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .tx-date { font-size:11px; color:var(--muted); margin-top:2px; }

        .tx-badge {
            padding:3px 10px; border-radius:20px;
            font-size:11px; font-weight:500;
            white-space:nowrap;
        }
        .tx-badge.rec { background:rgba(0,229,160,.12); color:var(--accent); }
        .tx-badge.des { background:rgba(255,92,92,.12);  color:var(--danger); }

        .tx-valor {
            font-size:15px; font-weight:600;
            min-width:110px; text-align:right;
        }
        .tx-valor.rec { color:var(--accent); }
        .tx-valor.des { color:var(--danger); }

        .btn-del {
            background:none; border:none;
            color:var(--muted); cursor:pointer;
            padding:4px; border-radius:6px;
            font-size:14px;
            transition:all .2s;
        }
        .btn-del:hover { color:var(--danger); background:rgba(255,92,92,.1); }

        .view-all {
            display:block; text-align:center;
            margin-top:14px;
            color:var(--accent);
            font-size:13px; font-weight:500;
            text-decoration:none;
            transition:opacity .2s;
        }
        .view-all:hover { opacity:.7; }

        @media(max-width:700px){
            .summary-grid{grid-template-columns:1fr;}
            .form-row{grid-template-columns:1fr 1fr;}
            .topbar-nav{display:none;}
        }
    </style>
</head>
<body>

<nav class="topbar">
    <a href="index.php" class="topbar-brand">
        <div class="dot"></div>
        Gestor Financeiro
    </a>
    <div class="topbar-nav">
        <a href="index.php" class="active">Dashboard</a>
        <a href="historico.php">Histórico</a>
    </div>
    <div class="topbar-right">
        <div class="user-chip">Olá, <span><?= htmlspecialchars($user) ?></span></div>
        <a href="logout.php" class="btn-logout">Sair</a>
    </div>
</nav>

<main class="main">

    <!-- Summary -->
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
            <div class="sum-label">Saldo Disponível</div>
            <div class="sum-value"><?= formatarMoeda($saldo) ?></div>
            <div class="sum-icon">📊</div>
        </div>
    </div>

    <!-- Nova Transação -->
    <div class="section">
        <div class="section-title">➕ Nova Transação</div>
        <form method="POST">
            <div class="form-row">
                <div class="fg">
                    <label>Descrição</label>
                    <input type="text" name="nome" placeholder="Ex: Salário, Aluguel..." required>
                </div>
                <div class="fg">
                    <label>Valor (R$)</label>
                    <input type="number" step="0.01" min="0.01" name="valor" placeholder="0,00" required>
                </div>
                <div class="fg">
                    <label>Tipo</label>
                    <select name="tipo">
                        <option value="receita">💰 Receita</option>
                        <option value="despesa">💸 Despesa</option>
                    </select>
                </div>
                <div class="fg">
                    <label>&nbsp;</label>
                    <button type="submit" name="adicionar" class="btn-add">Adicionar</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Lista -->
    <div class="section">
        <div class="list-header">
            <div class="section-title" style="margin:0">
                📋 Últimas Transações
                <span class="pill"><?= count($transacoes) ?> total</span>
            </div>
            <?php if (!empty($transacoes)): ?>
            <form method="POST" onsubmit="return confirm('Zerar todas as transações?')">
                <button type="submit" name="limpar" class="btn-clear">🗑️ Zerar tudo</button>
            </form>
            <?php endif; ?>
        </div>

        <?php if (empty($transacoes)): ?>
            <div class="empty">Nenhuma transação ainda.<br>Adicione sua primeira receita ou despesa acima.</div>
        <?php else: ?>
            <div class="tx-list">
                <?php foreach($ultimas as $t):
                    $r = $t['tipo'] == 'receita';
                ?>
                <div class="tx-item">
                    <div class="tx-icon <?= $r?'rec':'des' ?>"><?= $r?'💰':'💸' ?></div>
                    <div class="tx-info">
                        <div class="tx-name"><?= htmlspecialchars($t['nome']) ?></div>
                        <div class="tx-date"><?= $t['data'] ?></div>
                    </div>
                    <span class="tx-badge <?= $r?'rec':'des' ?>"><?= $r?'Receita':'Despesa' ?></span>
                    <div class="tx-valor <?= $r?'rec':'des' ?>">
                        <?= $r?'+':'-' ?> <?= formatarMoeda($t['valor']) ?>
                    </div>
                    <form method="POST" style="margin:0">
                        <input type="hidden" name="deletar_id" value="<?= $t['id'] ?>">
                        <button type="submit" class="btn-del" title="Remover">✕</button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($transacoes) > 5): ?>
                <a href="historico.php" class="view-all">Ver todas as <?= count($transacoes) ?> transações →</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

</main>
</body>
</html>