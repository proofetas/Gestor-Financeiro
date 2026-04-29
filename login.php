<?php
session_start();
 
// Usuário fixo padrão (sempre disponível)
$usuarios_fixos = [
    'admin' => password_hash('123456', PASSWORD_DEFAULT)
];
 
$erro = "";
$sucesso = "";
$modo = $_GET['modo'] ?? 'login'; // 'login' ou 'cadastro'
 
// Inicializa array de usuários cadastrados na sessão global
if (!isset($_SESSION['usuarios_cadastrados'])) {
    $_SESSION['usuarios_cadastrados'] = [];
}
 
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
 
    if (isset($_POST['action']) && $_POST['action'] == 'cadastro') {
        // CADASTRO
        $novo_usuario = trim($_POST['novo_usuario'] ?? '');
        $nova_senha   = $_POST['nova_senha'] ?? '';
        $conf_senha   = $_POST['conf_senha'] ?? '';
 
        if (empty($novo_usuario) || empty($nova_senha)) {
            $erro = "Preencha todos os campos.";
        } elseif (strlen($nova_senha) < 4) {
            $erro = "A senha deve ter pelo menos 4 caracteres.";
        } elseif ($nova_senha !== $conf_senha) {
            $erro = "As senhas não coincidem.";
        } elseif (isset($usuarios_fixos[$novo_usuario]) || isset($_SESSION['usuarios_cadastrados'][$novo_usuario])) {
            $erro = "Esse usuário já existe.";
        } else {
            $_SESSION['usuarios_cadastrados'][$novo_usuario] = password_hash($nova_senha, PASSWORD_DEFAULT);
            $sucesso = "Conta criada! Faça login.";
            $modo = 'login';
        }
 
    } else {
        // LOGIN
        $usuario = trim($_POST['usuario'] ?? '');
        $senha   = $_POST['senha'] ?? '';
 
        $hash = $usuarios_fixos[$usuario]
              ?? $_SESSION['usuarios_cadastrados'][$usuario]
              ?? null;
 
        if ($hash && password_verify($senha, $hash)) {
            $_SESSION['logged_in'] = true;
            $_SESSION['usuario']   = $usuario;
            if (!isset($_SESSION['transacoes_' . $usuario])) {
                $_SESSION['transacoes_' . $usuario] = [];
            }
            header('Location: index.php');
            exit();
        } else {
            $erro = "Usuário ou senha inválidos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestor Financeiro</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
 
        :root {
            --bg:        #0d0f14;
            --surface:   #151820;
            --surface2:  #1c2030;
            --border:    #252a3a;
            --accent:    #00e5a0;
            --accent2:   #00b87a;
            --text:      #e8ecf4;
            --muted:     #6b7491;
            --danger:    #ff5c5c;
        }
 
        body {
            font-family: 'Sora', sans-serif;
            background: var(--bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
 
        /* Fundo animado */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 60% 50% at 20% 20%, rgba(0,229,160,.07) 0%, transparent 70%),
                radial-gradient(ellipse 50% 40% at 80% 80%, rgba(0,184,122,.05) 0%, transparent 70%);
            pointer-events: none;
        }
 
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            width: 380px;
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(0,0,0,.6);
            animation: slideUp .5s cubic-bezier(.16,1,.3,1) both;
        }
 
        @keyframes slideUp {
            from { opacity:0; transform:translateY(30px); }
            to   { opacity:1; transform:translateY(0); }
        }
 
        .card-header {
            background: linear-gradient(135deg, #0d1f1a 0%, #0d1a2e 100%);
            padding: 36px 32px 28px;
            text-align: center;
            border-bottom: 1px solid var(--border);
        }
 
        .logo {
            width: 52px; height: 52px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px;
            margin: 0 auto 16px;
            box-shadow: 0 0 30px rgba(0,229,160,.3);
        }
 
        .card-header h1 {
            font-size: 20px;
            font-weight: 600;
            color: var(--text);
            letter-spacing: -.3px;
        }
 
        .card-header p {
            font-size: 13px;
            color: var(--muted);
            margin-top: 4px;
        }
 
        /* Tabs */
        .tabs {
            display: flex;
            border-bottom: 1px solid var(--border);
        }
 
        .tab {
            flex: 1;
            padding: 14px;
            text-align: center;
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
            text-decoration: none;
            cursor: pointer;
            transition: all .2s;
            border-bottom: 2px solid transparent;
            background: none;
            border-top: none;
            border-left: none;
            border-right: none;
            font-family: 'Sora', sans-serif;
        }
 
        .tab.active {
            color: var(--accent);
            border-bottom-color: var(--accent);
            background: rgba(0,229,160,.04);
        }
 
        .tab:hover:not(.active) { color: var(--text); background: var(--surface2); }
 
        /* Form */
        .form-body { padding: 28px 32px 32px; }
 
        .form-group { margin-bottom: 16px; }
 
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-bottom: 6px;
        }
 
        .input-wrap {
            position: relative;
        }
 
        .input-wrap span {
            position: absolute;
            left: 12px; top: 50%;
            transform: translateY(-50%);
            font-size: 16px;
            pointer-events: none;
        }
 
        .input-wrap input {
            width: 100%;
            padding: 11px 12px 11px 38px;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: 'Sora', sans-serif;
            font-size: 14px;
            transition: border-color .2s, box-shadow .2s;
            outline: none;
        }
 
        .input-wrap input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(0,229,160,.1);
        }
 
        .input-wrap input::placeholder { color: var(--muted); }
 
        .btn-primary {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            color: #0d0f14;
            border: none;
            border-radius: 10px;
            font-family: 'Sora', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: opacity .2s, transform .1s;
            letter-spacing: .3px;
        }
 
        .btn-primary:hover { opacity: .9; }
        .btn-primary:active { transform: scale(.98); }
 
        .alert {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .alert-erro    { background: rgba(255,92,92,.12); border: 1px solid rgba(255,92,92,.3); color: #ff8080; }
        .alert-sucesso { background: rgba(0,229,160,.12); border: 1px solid rgba(0,229,160,.3); color: var(--accent); }
 
        .hint {
            text-align: center;
            font-size: 12px;
            color: var(--muted);
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
        }
 
        .hint code {
            background: var(--surface2);
            padding: 2px 6px;
            border-radius: 4px;
            color: var(--accent);
            font-size: 11px;
        }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <div class="logo">💰</div>
        <h1>Gestor Financeiro</h1>
        <p>Controle financeiro pessoal</p>
    </div>
 
    <div class="tabs">
        <a href="?modo=login"    class="tab <?= $modo=='login'    ? 'active':'' ?>">Entrar</a>
        <a href="?modo=cadastro" class="tab <?= $modo=='cadastro' ? 'active':'' ?>">Criar conta</a>
    </div>
 
    <div class="form-body">
 
        <?php if ($erro): ?>
            <div class="alert alert-erro">⚠️ <?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>
        <?php if ($sucesso): ?>
            <div class="alert alert-sucesso">✅ <?= htmlspecialchars($sucesso) ?></div>
        <?php endif; ?>
 
        <?php if ($modo == 'login'): ?>
        <form method="POST">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label>Usuário</label>
                <div class="input-wrap">
                    <span>👤</span>
                    <input type="text" name="usuario" placeholder="seu usuário" required autocomplete="username">
                </div>
            </div>
            <div class="form-group">
                <label>Senha</label>
                <div class="input-wrap">
                    <span>🔒</span>
                    <input type="password" name="senha" placeholder="sua senha" required autocomplete="current-password">
                </div>
            </div>
            <button type="submit" class="btn-primary">Entrar no sistema</button>
        </form>
        <div class="hint">Conta padrão: <code>admin</code> / <code>123456</code></div>
 
        <?php else: ?>
        <form method="POST">
            <input type="hidden" name="action" value="cadastro">
            <div class="form-group">
                <label>Usuário</label>
                <div class="input-wrap">
                    <span>👤</span>
                    <input type="text" name="novo_usuario" placeholder="escolha um usuário" required>
                </div>
            </div>
            <div class="form-group">
                <label>Senha</label>
                <div class="input-wrap">
                    <span>🔒</span>
                    <input type="password" name="nova_senha" placeholder="mínimo 4 caracteres" required>
                </div>
            </div>
            <div class="form-group">
                <label>Confirmar Senha</label>
                <div class="input-wrap">
                    <span>🔑</span>
                    <input type="password" name="conf_senha" placeholder="repita a senha" required>
                </div>
            </div>
            <button type="submit" class="btn-primary">Criar conta</button>
        </form>
        <?php endif; ?>
 
    </div>
</div>
</body>
</html>