<?php
require_once 'conexao.php';

// Se já está logado, redireciona para inicial
if (isLoggedIn()) {
    header('Location: /inicial.php');
    exit;
}

function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function obterCodigoConviteDaUrl(): string {
    $codigo = trim((string)($_GET['convite'] ?? ''));
    if ($codigo !== '') {
        return preg_replace('/[^A-Za-z0-9_-]/', '', $codigo);
    }

    $uri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $path = trim($uri, '/');

    if (preg_match('#^convite/([A-Za-z0-9_-]+)$#i', $path, $m)) {
        return $m[1];
    }

    return '';
}

$erro = '';
$codigoConvite = obterCodigoConviteDaUrl();

if ($codigoConvite !== '') {
    $_SESSION['codigo_convite'] = $codigoConvite;
} elseif (!empty($_SESSION['codigo_convite'])) {
    $codigoConvite = (string)$_SESSION['codigo_convite'];
}

$nomeIndicador = '';
$indicadorId = null;

try {
    if ($codigoConvite !== '') {
        $pdoConvite = getConnection();
        $stConv = $pdoConvite->prepare("SELECT id, nome FROM usuarios WHERE codigo_indicacao = ? LIMIT 1");
        $stConv->execute([$codigoConvite]);
        $rowConv = $stConv->fetch(PDO::FETCH_ASSOC);

        if ($rowConv) {
            $indicadorId = (int)$rowConv['id'];
            $nomeIndicador = (string)$rowConv['nome'];
        } else {
            unset($_SESSION['codigo_convite']);
            $codigoConvite = '';
        }
    }
} catch (Throwable $e) {
    $codigoConvite = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $senha = (string)($_POST['senha'] ?? '');
    $confirmar_senha = (string)($_POST['confirmar_senha'] ?? '');
    $codigoPost = trim((string)($_POST['codigo_convite'] ?? ''));

    if ($codigoPost !== '') {
        $codigoConvite = preg_replace('/[^A-Za-z0-9_-]/', '', $codigoPost);
        $_SESSION['codigo_convite'] = $codigoConvite;
    }

    if ($nome === '' || $telefone === '' || $senha === '' || $confirmar_senha === '') {
        $erro = 'Preencha todos os campos';
    } elseif (mb_strlen($nome) < 3) {
        $erro = 'Nome deve ter pelo menos 3 caracteres';
    } elseif (strlen($senha) < 6) {
        $erro = 'Senha deve ter pelo menos 6 caracteres';
    } elseif ($senha !== $confirmar_senha) {
        $erro = 'As senhas nao coincidem';
    } else {
        try {
            $pdo = getConnection();

            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE telefone = ? LIMIT 1");
            $stmt->execute([$telefone]);

            if ($stmt->fetch()) {
                $erro = 'Este telefone ja esta cadastrado';
            } else {
                $indicadorId = null;
                $nomeIndicador = '';

                if ($codigoConvite !== '') {
                    $stIndicador = $pdo->prepare("SELECT id, nome FROM usuarios WHERE codigo_indicacao = ? LIMIT 1");
                    $stIndicador->execute([$codigoConvite]);
                    $indicador = $stIndicador->fetch(PDO::FETCH_ASSOC);

                    if ($indicador) {
                        $indicadorId = (int)$indicador['id'];
                        $nomeIndicador = (string)$indicador['nome'];
                    }
                }

                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

                if ($indicadorId) {
                    $stmt = $pdo->prepare("INSERT INTO usuarios (nome, telefone, senha, nivel_jogo, indicado_por_id) VALUES (?, ?, ?, 'medio', ?)");
                    $stmt->execute([$nome, $telefone, $senhaHash, $indicadorId]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO usuarios (nome, telefone, senha, nivel_jogo) VALUES (?, ?, ?, 'medio')");
                    $stmt->execute([$nome, $telefone, $senhaHash]);
                }

                $usuario_id = (int)$pdo->lastInsertId();

                try {
                    do {
                        $codigoProprio = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
                        $ck = $pdo->prepare("SELECT id FROM usuarios WHERE codigo_indicacao = ? LIMIT 1");
                        $ck->execute([$codigoProprio]);
                        $existe = $ck->fetchColumn();
                    } while ($existe);

                    $pdo->prepare("UPDATE usuarios SET codigo_indicacao = ? WHERE id = ?")->execute([$codigoProprio, $usuario_id]);
                } catch (Throwable $e) {
                }

                unset($_SESSION['codigo_convite']);

                $_SESSION['usuario_id'] = $usuario_id;
                $_SESSION['usuario_nome'] = $nome;

                header('Location: /inicial.php');
                exit;
            }
        } catch (Throwable $e) {
            $erro = 'Erro ao criar conta. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    
    <?php
    $seoTitle = getConfig('seo_title', 'Helix Jump - Gire e Ganhe');
    $seoDesc = getConfig('seo_description', 'Jogue Helix Jump e transforme suas habilidades em dinheiro real.');
    $seoKeys = getConfig('seo_keywords', 'helix jump, ganhar dinheiro, jogo, pix');
    $ogImage = getConfig('og_image', 'og_image.jpg');
    ?>

    <title><?php echo $seoTitle; ?> - Cadastrar</title>
    <meta name="description" content="<?php echo $seoDesc; ?>">
    <meta name="keywords" content="<?php echo $seoKeys; ?>">

    <?php
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    ?>
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo $seoTitle; ?> - Cadastrar">
    <meta property="og:description" content="<?php echo $seoDesc; ?>">
    <meta property="og:image" content="<?php echo $baseUrl; ?>/imagens/<?php echo $ogImage; ?>">
    <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo $seoTitle; ?> - Cadastrar">
    <meta name="twitter:description" content="<?php echo $seoDesc; ?>">
    <meta name="twitter:image" content="<?php echo $baseUrl; ?>/imagens/<?php echo $ogImage; ?>">

    <style>
        :root {
            --bg: #111111;
            --red: #d91f26;
            --yellow: #f5c542;
            --white: #ffffff;
            --text: #f6f6f6;
            --muted: #cfcfcf;
            --line: rgba(255,255,255,.08);
            --line-2: rgba(255,255,255,.12);
            --safe-bottom: env(safe-area-inset-bottom, 0px);
            --safe-top: env(safe-area-inset-top, 0px);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        html, body {
            width: 100%;
            min-height: 100vh;
            overflow-x: hidden;
            background: var(--bg);
            font-family: Arial, Helvetica, sans-serif;
            touch-action: manipulation;
        }

        body {
            color: var(--text);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background:
                linear-gradient(rgba(35,35,35,.80), rgba(35,35,35,.80)),
                url("imagens/fundo.png") center center / cover no-repeat;
            z-index: 0;
            pointer-events: none;
        }

        .modal {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 380px;
            background: rgba(20, 20, 20, 0.95);
            border-radius: 16px;
            border: 1px solid var(--line-2);
            padding: 24px;
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--line);
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo img {
            height: 32px;
            width: auto;
        }

        .btn-close {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.08);
            border: none;
            border-radius: 50%;
            color: rgba(255,255,255,0.6);
            font-size: 18px;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-close:hover {
            background: rgba(255,255,255,0.12);
        }

        .modal-title {
            text-align: center;
            margin-bottom: 6px;
        }

        .modal-title h1 {
            font-size: 20px;
            font-weight: 600;
            color: var(--white);
        }

        .modal-subtitle {
            text-align: center;
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 20px;
        }

        .convite-box {
            background: rgba(245, 197, 66, 0.08);
            border: 1px solid rgba(245, 197, 66, 0.22);
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 14px;
            text-align: center;
            font-size: 13px;
            color: #fff;
        }

        .convite-box span {
            color: var(--yellow);
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: rgba(255,255,255,0.7);
            margin-bottom: 6px;
        }

        .form-input {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            background: rgba(255,255,255,0.06);
            border: 1px solid var(--line-2);
            border-radius: 10px;
            font-size: 15px;
            color: var(--white);
            outline: none;
            transition: border-color 0.2s;
        }

        .form-input::placeholder {
            color: rgba(255,255,255,0.4);
        }

        .form-input:focus {
            border-color: var(--yellow);
        }

        .error-message {
            background: rgba(217, 31, 38, 0.15);
            border: 1px solid rgba(217, 31, 38, 0.3);
            border-radius: 8px;
            padding: 10px 12px;
            color: #fca5a5;
            font-size: 13px;
            margin-bottom: 14px;
            text-align: center;
        }

        .btn-primary {
            width: 100%;
            height: 44px;
            background: linear-gradient(90deg, var(--red), #b8161d);
            border: none;
            border-radius: 10px;
            color: var(--white);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.15s, opacity 0.15s;
            margin-top: 6px;
        }

        .btn-primary:active {
            transform: scale(0.98);
            opacity: 0.9;
        }

        .modal-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid var(--line);
        }

        .link {
            font-size: 13px;
            color: var(--muted);
            text-decoration: none;
            transition: color 0.2s;
        }

        .link:hover {
            color: var(--white);
        }

        .link-yellow {
            color: var(--yellow);
        }

        @media (max-width: 400px) {
            .modal {
                padding: 20px;
            }

            .modal-title h1 {
                font-size: 18px;
            }

            .form-input {
                height: 42px;
                font-size: 14px;
            }

            .btn-primary {
                height: 42px;
                font-size: 13px;
            }

            .form-group {
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="modal">
        <div class="modal-header">
            <div class="logo">
                <img src="imagens/logo.png" alt="Helix Jump" onerror="this.style.display='none'">
            </div>
            <a href="/" class="btn-close">&times;</a>
        </div>

        <div class="modal-title">
            <h1>Criar conta</h1>
        </div>
        <p class="modal-subtitle">Cadastre-se para jogar e ganhar dinheiro real!</p>

        <?php if ($codigoConvite !== '' && $nomeIndicador !== ''): ?>
            <div class="convite-box">Você entrou por convite de <span><?php echo h($nomeIndicador); ?></span></div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="error-message"><?php echo h($erro); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="codigo_convite" value="<?php echo h($codigoConvite); ?>">

            <div class="form-group">
                <label class="form-label">Nome de usuario</label>
                <input 
                    type="text" 
                    name="nome" 
                    class="form-input" 
                    placeholder="Seu nome"
                    value="<?php echo h($_POST['nome'] ?? ''); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label">Telefone (WhatsApp)</label>
                <input 
                    type="tel" 
                    name="telefone" 
                    class="form-input" 
                    placeholder="(11) 99999-9999"
                    value="<?php echo h($_POST['telefone'] ?? ''); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label">Senha</label>
                <input 
                    type="password" 
                    name="senha" 
                    class="form-input" 
                    placeholder="Minimo 6 caracteres"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label">Confirmar senha</label>
                <input 
                    type="password" 
                    name="confirmar_senha" 
                    class="form-input" 
                    placeholder="Repita a senha"
                    required
                >
            </div>

            <button type="submit" class="btn-primary">Criar minha conta</button>
        </form>

        <div class="modal-footer">
            <a href="/" class="link">Voltar para a <span class="link-yellow">landing</span></a>
            <a href="login.php" class="link">Ja tenho conta</a>
        </div>
    </div>
</body>
</html>
