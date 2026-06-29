<?php
require_once 'conexao.php';


requireLogin();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function get_balance_local(int $userId): array {
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT saldo, saldo_bonus FROM usuarios WHERE id=? LIMIT 1");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $row = null;
    }
    return [
        'saldo' => (float)($row['saldo'] ?? 0),
        'bonus' => (float)($row['saldo_bonus'] ?? 0)
    ];
}



$usuario = getUsuarioLogado();
if (!$usuario) {
    session_destroy();
    redirect('index.php');
}

$pdo = getConnection();
$mensagemErro = '';
$mensagemSucesso = '';
$showSuccessPopup = false;
$showPasswordPopup = false;

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'] ?? '/', $params['domain'] ?? '', $params['secure'] ?? false, $params['httponly'] ?? true);
    }
    session_destroy();
    header('Location: /index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'trocar_senha') {
    // ... (mesma lógica de senha)
    $showPasswordPopup = true;
    $senhaAtual = (string)($_POST['senha_atual'] ?? '');
    $novaSenha = (string)($_POST['nova_senha'] ?? '');
    $confirmarSenha = (string)($_POST['confirmar_nova_senha'] ?? '');

    if ($senhaAtual === '' || $novaSenha === '' || $confirmarSenha === '') {
        $mensagemErro = 'Preencha todos os campos';
    } elseif (strlen($novaSenha) < 6) {
        $mensagemErro = 'A nova senha deve ter pelo menos 6 caracteres';
    } elseif ($novaSenha !== $confirmarSenha) {
        $mensagemErro = 'A confirmação da nova senha está diferente';
    } elseif (!password_verify($senhaAtual, (string)$usuario['senha'])) {
        $mensagemErro = 'Senha atual incorreta';
    } else {
        try {
            $novaHash = password_hash($novaSenha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET senha = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$novaHash, (int)$usuario['id']]);

            $stmtUser = $pdo->prepare("SELECT * FROM usuarios WHERE id = ? LIMIT 1");
            $stmtUser->execute([(int)$usuario['id']]);
            $usuario = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: $usuario;

            $mensagemSucesso = 'Senha alterada com sucesso';
            $showSuccessPopup = true;
            $showPasswordPopup = false;
        } catch (Throwable $e) { $mensagemErro = 'Erro ao alterar a senha'; }
    }
}

// LOGICA DE ALTERAR FOTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'alterar_foto' && isset($_FILES['nova_foto'])) {
    $file = $_FILES['nova_foto'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $mensagemErro = 'Erro no upload';
    } elseif (!in_array($ext, $allowed)) {
        $mensagemErro = 'Formato inválido (Use JPG, PNG ou WEBP)';
    } elseif ($file['size'] > 5 * 1024 * 1024) {
        $mensagemErro = 'Arquivo muito grande (Máx 5MB)';
    } else {
        $novoNome = 'u' . $usuarioId . '_' . time() . '.' . $ext;
        $destino = 'imagens/' . $novoNome;
        
        if (move_uploaded_file($file['tmp_name'], $destino)) {
            try {
                $stmt = $pdo->prepare("UPDATE usuarios SET foto = ? WHERE id = ?");
                $stmt->execute([$destino, (int)$usuarioId]);
                
                // Atualiza dados na sessão/variável
                $usuario['foto'] = $destino;
                $mensagemSucesso = 'Foto de perfil atualizada!';
                $showSuccessPopup = true;
            } catch(Exception $e) { $mensagemErro = 'Erro ao salvar no banco'; }
        } else {
            $mensagemErro = 'Erro ao mover arquivo';
        }
    }
}

$usuarioId = (int)($usuario['id'] ?? 0);
$userB = get_balance_local($usuarioId);
$saldoAtual = $userB['saldo'];
$saldoBonus = $userB['bonus'];
$nomeUsuario = (string)($usuario['nome'] ?? 'Usuário');
$telefoneUsuario = trim((string)($usuario['telefone'] ?? ''));
$emailUsuario = trim((string)($usuario['email'] ?? ''));

if (!empty($usuario['foto']) && file_exists($usuario['foto'])) {
    $fotoPerfil = $usuario['foto'];
} else {
    $fotoIndex = ($usuarioId % 6);
    if ($fotoIndex === 0) {
        $fotoIndex = 6;
    }
    $fotoPerfil = 'imagens/perfil' . $fotoIndex . '.jpg';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title>Perfil - Helix Jump</title>
  <style>
    :root{
      --bg:#111111;
      --red:#d91f26;
      --yellow:#f5c542;
      --white:#ffffff;
      --text:#f6f6f6;
      --muted:#cfcfcf;
      --line:rgba(255,255,255,.08);
      --line-2:rgba(255,255,255,.12);
      --menu-h:76px;
      --safe-bottom: env(safe-area-inset-bottom, 0px);
      --safe-top: env(safe-area-inset-top, 0px);
      --container-w: 650px;
    }

    *{
      margin:0;
      padding:0;
      box-sizing:border-box;
      -webkit-tap-highlight-color: transparent;
    }

    html, body{
      width:100%;
      min-height:100%;
      overflow-x:hidden;
      background:var(--bg);
      font-family: Arial, Helvetica, sans-serif;
      touch-action: manipulation;
    }

    body{
      color:var(--text);
      position:relative;
    }

    body::before{
      content:"";
      position:fixed;
      inset:0;
      background:
        linear-gradient(rgba(35,35,35,.80), rgba(35,35,35,.80)),
        url("imagens/fundo.png") center center / cover no-repeat;
      z-index:0;
      pointer-events:none;
    }

    .app{
      position:relative;
      z-index:1;
      width:100%;
      min-height:100dvh;
      padding:
        calc(14px + var(--safe-top))
        14px
        calc(var(--menu-h) + 16px + var(--safe-bottom))
        14px;
    }

    .conteudo{
      width:100%;
      max-width:var(--container-w);
      margin:0 auto;
      display:flex;
      flex-direction:column;
      gap:14px;
    }

    .topo{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:14px;
      min-height:58px;
    }

    .logo{
      display:flex;
      align-items:center;
      min-width:0;
      flex:1;
    }

    .logo img{
      display:block;
      width:auto;
      height:50px;
      max-width:100%;
      object-fit:contain;
    }

    .saldo-area{
      display:flex;
      align-items:center;
      gap:8px;
      user-select:none;
      flex-shrink:0;
    }

    .saldo-area img{
      width:28px;
      height:28px;
      object-fit:contain;
      flex-shrink:0;
    }

    .saldo-valor{
      font-size:21px;
      font-weight:300;
      color:var(--white);
      line-height:1;
      white-space:nowrap;
    }

    .barra-topo{
      width:100%;
      height:6px;
      border-radius:999px;
      background:linear-gradient(90deg, var(--red) 0%, var(--yellow) 55%, rgba(255,255,255,.18) 100%);
    }

    .card{
      background:rgba(255,255,255,.04);
      border:1px solid var(--line);
      border-radius:16px;
      overflow:hidden;
    }

    .perfil-box{
      padding:18px 16px;
      display:flex;
      flex-direction:column;
      align-items:center;
      text-align:center;
      gap:10px;
    }

    .avatar-container{
      position:relative;
      width:92px;
      height:92px;
      margin-bottom:8px;
    }

    .avatar{
      width:100%;
      height:100%;
      border-radius:50%;
      object-fit:cover;
      border:2px solid rgba(255,255,255,.12);
      background:#222;
      box-shadow:0 10px 30px rgba(0,0,0,.24);
      cursor:pointer;
    }

    .btn-upload-foto{
      position:absolute;
      bottom:0;
      right:0;
      width:30px;
      height:30px;
      background:var(--yellow);
      border-radius:50%;
      display:flex;
      align-items:center;
      justify-content:center;
      border:2px solid var(--bg);
      color:#111;
      cursor:pointer;
      box-shadow:0 2px 8px rgba(0,0,0,.3);
    }

    .nome{
      font-size:22px;
      font-weight:300;
      color:var(--white);
      line-height:1.1;
    }

    .conta-id{
      font-size:13px;
      font-weight:300;
      color:rgba(255,255,255,.65);
    }

    .acao-grid{
      display:grid;
      grid-template-columns:repeat(2, minmax(0,1fr));
      gap:10px;
      padding:0 16px 16px;
    }

    .acao-btn{
      display:flex;
      align-items:center;
      justify-content:center;
      gap:8px;
      text-decoration:none;
      height:44px;
      border-radius:12px;
      border:1px solid rgba(245,197,66,.16);
      background:rgba(255,255,255,.06);
      color:var(--white);
      font-size:14px;
      font-weight:700;
    }

    .acao-btn.destaque{
      background:linear-gradient(90deg, var(--red), #b8161d);
      border:none;
    }

    .section-title{
      padding:16px 16px 0;
      font-size:15px;
      font-weight:300;
      color:var(--white);
      letter-spacing:.2px;
    }

    .info-list{
      display:flex;
      flex-direction:column;
      padding:10px 16px 16px;
      gap:10px;
    }

    .info-item{
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap:14px;
      padding:12px 13px;
      border-radius:12px;
      background:rgba(255,255,255,.03);
      border:1px solid rgba(255,255,255,.06);
    }

    .info-label{
      font-size:13px;
      font-weight:300;
      color:rgba(255,255,255,.62);
      min-width:88px;
    }

    .info-value{
      font-size:14px;
      font-weight:300;
      color:var(--white);
      text-align:right;
      word-break:break-word;
      flex:1;
    }

    .senha-area{
      padding:0 16px 16px;
    }

    .senha-btn{
      width:100%;
      height:44px;
      border:none;
      outline:none;
      border-radius:12px;
      background:rgba(255,255,255,.07);
      color:var(--white);
      font-size:14px;
      font-weight:700;
      cursor:pointer;
      border:1px solid rgba(255,255,255,.08);
    }

    .sair-link{
      display:block;
      text-align:center;
      text-decoration:none;
      font-size:13px;
      font-weight:300;
      color:rgba(255,255,255,.68);
      margin-top:2px;
      padding:10px 0 2px;
    }

    .menu-inferior{
      position:fixed;
      left:0;
      right:0;
      bottom:0;
      z-index:5;
      height:calc(var(--menu-h) + var(--safe-bottom));
      padding:8px 12px calc(8px + var(--safe-bottom));
      background:#121212;
      border-top:1px solid var(--line);
    }

    .menu-grid{
      height:100%;
      width:100%;
      max-width:var(--container-w);
      margin:0 auto;
      display:grid;
      grid-template-columns:repeat(4, 1fr);
      gap:6px;
      align-items:center;
    }

    .menu-item{
      text-decoration:none;
      color:var(--muted);
      display:flex;
      flex-direction:column;
      align-items:center;
      justify-content:center;
      gap:5px;
      min-width:0;
      height:100%;
    }

    .menu-item svg{
      width:21px;
      height:21px;
      display:block;
    }

    .menu-item span{
      font-size:11px;
      font-weight:600;
    }

    .menu-item.ativo{
      color:var(--yellow);
    }

    .popup-overlay{
      position:fixed;
      inset:0;
      background:rgba(0,0,0,.74);
      display:none;
      align-items:center;
      justify-content:center;
      padding:16px;
      z-index:20;
    }

    .popup-overlay.show{
      display:flex;
    }

    .popup{
      width:100%;
      max-width:390px;
      background:rgba(20,20,20,.98);
      border:1px solid var(--line-2);
      border-radius:18px;
      overflow:hidden;
      box-shadow:0 20px 50px rgba(0,0,0,.38);
    }

    .popup-top{
      padding:16px;
      border-bottom:1px solid var(--line);
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:10px;
    }

    .popup-title{
      font-size:18px;
      font-weight:300;
      color:#fff;
    }

    .popup-close{
      width:34px;
      height:34px;
      border:none;
      border-radius:50%;
      background:rgba(255,255,255,.07);
      color:#fff;
      font-size:18px;
      cursor:pointer;
    }

    .popup-body{
      padding:16px;
    }

    .popup-text{
      font-size:13px;
      font-weight:300;
      color:rgba(255,255,255,.72);
      line-height:1.45;
      margin-bottom:12px;
      text-align:center;
    }

    .form-group{
      margin-bottom:11px;
    }

    .form-label{
      display:block;
      margin-bottom:6px;
      font-size:13px;
      font-weight:300;
      color:rgba(255,255,255,.72);
    }

    .form-input{
      width:100%;
      height:44px;
      border:none;
      outline:none;
      border-radius:12px;
      padding:0 14px;
      font-size:14px;
      font-weight:400;
      color:var(--white);
      background:rgba(255,255,255,.06);
      border:1px solid rgba(255,255,255,.08);
    }

    .form-input::placeholder{
      color:rgba(255,255,255,.42);
    }

    .erro-msg{
      background:rgba(239,68,68,.18);
      border:1px solid rgba(239,68,68,.28);
      border-radius:10px;
      padding:10px 12px;
      color:#fca5a5;
      font-size:13px;
      text-align:center;
      margin-bottom:12px;
    }

    .success-icon{
      width:72px;
      height:72px;
      margin:0 auto 14px;
      border-radius:50%;
      display:flex;
      align-items:center;
      justify-content:center;
      background:rgba(245,197,66,.12);
      border:1px solid rgba(245,197,66,.25);
      font-size:32px;
      color:var(--yellow);
    }

    .popup-actions{
      display:flex;
      gap:10px;
      margin-top:12px;
    }

    .btn{
      flex:1;
      height:44px;
      border:none;
      border-radius:12px;
      cursor:pointer;
      font-size:14px;
      font-weight:700;
      color:#fff;
      background:rgba(255,255,255,.08);
    }

    .btn.primary{
      background:linear-gradient(90deg, var(--red), #b8161d);
    }

    @media (min-width: 900px){
      :root{ --container-w:700px; }
      .app{
        padding-top:18px;
        padding-left:18px;
        padding-right:18px;
      }
      .logo img{ height:52px; }
      .saldo-valor{ font-size:20px; }
    }
  </style>
</head>
<body>
  <div class="app">
    <div class="conteudo">
      <header class="topo">
        <div class="logo">
          <img src="imagens/logo.png" alt="Logo">
        </div>

        <div class="saldo-area" aria-label="Saldo">
          <img src="imagens/carteira.png" alt="Carteira">
          <div class="saldo-valor">R$ <?php echo number_format($saldoAtual, 2, ',', '.'); ?></div>
        </div>
      </header>

      <div class="barra-topo"></div>

      <section class="card">
        <div class="perfil-box">
          <form id="formFoto" method="post" enctype="multipart/form-data" style="display:none;">
            <input type="hidden" name="acao" value="alterar_foto">
            <input type="file" name="nova_foto" id="inputFoto" accept="image/*">
          </form>

          <div class="avatar-container" id="triggerFoto">
            <img class="avatar" src="<?php echo h($fotoPerfil); ?>" alt="Perfil">
            <div class="btn-upload-foto">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
              </svg>
            </div>
          </div>
          
          <div class="nome"><?php echo h($nomeUsuario); ?></div>
          <div class="conta-id">Conta #<?php echo (int)$usuarioId; ?></div>
        </div>

        <div class="acao-grid">
          <a href="inicial.php" class="acao-btn destaque">Depositar</a>
          <a href="sacar.php" class="acao-btn">Sacar</a>
        </div>
      </section>

      <section class="card">
        <div class="section-title">Informações da conta</div>
        <div class="info-list">
          <div class="info-item">
            <div class="info-label">Saldo Real</div>
            <div class="info-value">R$ <?php echo number_format($saldoAtual, 2, ',', '.'); ?></div>
          </div>
          <?php if ($saldoBonus > 0): ?>
          <div class="info-item" style="border-color: rgba(139,92,246,0.3); background: rgba(139,92,246,0.05);">
            <div class="info-label" style="color: #a78bfa;">Saldo Bônus</div>
            <div class="info-value" style="color: #a78bfa; font-weight: 700;">R$ <?php echo number_format($saldoBonus, 2, ',', '.'); ?></div>
          </div>
          <?php endif; ?>
          <div class="info-item">
            <div class="info-label">Número</div>
            <div class="info-value"><?php echo h($telefoneUsuario); ?></div>
          </div>
          <div class="info-item">
            <div class="info-label">E-mail</div>
            <div class="info-value"><?php echo h($emailUsuario); ?></div>
          </div>
        </div>

        <div class="senha-area">
          <button type="button" class="senha-btn" id="abrirTrocaSenha">Trocar senha</button>
        </div>
      </section>

      <a class="sair-link" href="?logout=1">Sair da conta</a>
    </div>
  </div>

  <nav class="menu-inferior">
    <div class="menu-grid">
      <a href="inicial.php" class="menu-item">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M4 7.5C4 6.12 5.12 5 6.5 5h11C18.88 5 20 6.12 20 7.5v9c0 1.38-1.12 2.5-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z" stroke="currentColor" stroke-width="1.8"/>
          <path d="M15 12h3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
          <path d="M6.5 8.5h7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        <span>Depositar</span>
      </a>

      <a href="sacar.php" class="menu-item">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M4 8.5C4 7.12 5.12 6 6.5 6h11C18.88 6 20 7.12 20 8.5v7c0 1.38-1.12 2.5-2.5 2.5h-11A2.5 2.5 0 0 1 4 15.5v-7Z" stroke="currentColor" stroke-width="1.8"/>
          <path d="M8 12h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        <span>Sacar</span>
      </a>

      <a href="indicar.php" class="menu-item">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M12 4v10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
          <path d="m8.5 7.5 3.5-3.5 3.5 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M5 15.5v1A2.5 2.5 0 0 0 7.5 19h9a2.5 2.5 0 0 0 2.5-2.5v-1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        <span>Indicar</span>
      </a>

      <a href="perfil.php" class="menu-item ativo">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M12 12a3.75 3.75 0 1 0 0-7.5A3.75 3.75 0 0 0 12 12Z" stroke="currentColor" stroke-width="1.8"/>
          <path d="M5 19c1.35-3.1 4.02-4.5 7-4.5S17.65 15.9 19 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        <span>Perfil</span>
      </a>
    </div>
  </nav>

  <div class="popup-overlay <?php echo $showPasswordPopup ? 'show' : ''; ?>" id="passwordPopup">
    <div class="popup">
      <div class="popup-top">
        <div class="popup-title">Trocar senha</div>
        <button type="button" class="popup-close" data-close="#passwordPopup">&times;</button>
      </div>
      <div class="popup-body">
        <div class="popup-text">Digite sua senha atual e a nova senha para atualizar sua conta.</div>

        <?php if ($mensagemErro !== ''): ?>
          <div class="erro-msg"><?php echo h($mensagemErro); ?></div>
        <?php endif; ?>

        <form method="post" action="">
          <input type="hidden" name="acao" value="trocar_senha">

          <div class="form-group">
            <label class="form-label">Senha atual</label>
            <input type="password" name="senha_atual" class="form-input" placeholder="Digite sua senha atual" required>
          </div>

          <div class="form-group">
            <label class="form-label">Nova senha</label>
            <input type="password" name="nova_senha" class="form-input" placeholder="Digite a nova senha" required>
          </div>

          <div class="form-group">
            <label class="form-label">Confirmar nova senha</label>
            <input type="password" name="confirmar_nova_senha" class="form-input" placeholder="Repita a nova senha" required>
          </div>

          <div class="popup-actions">
            <button type="button" class="btn" data-close="#passwordPopup">Cancelar</button>
            <button type="submit" class="btn primary">Confirmar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="popup-overlay <?php echo $showSuccessPopup ? 'show' : ''; ?>" id="successPopup">
    <div class="popup">
      <div class="popup-top">
        <div class="popup-title">Alteração concluída</div>
        <button type="button" class="popup-close" data-close="#successPopup">&times;</button>
      </div>
      <div class="popup-body">
        <div class="success-icon">✓</div>
        <div class="popup-text"><?php echo h($mensagemSucesso !== '' ? $mensagemSucesso : 'Operação concluída com sucesso'); ?></div>
        <div class="popup-actions">
          <button type="button" class="btn primary" data-close="#successPopup">Fechar</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function(){
      const passwordPopup = document.getElementById('passwordPopup');
      const openBtn = document.getElementById('abrirTrocaSenha');

      if (openBtn) {
        openBtn.addEventListener('click', function(){
          passwordPopup.classList.add('show');
        });
      }

      document.querySelectorAll('[data-close]').forEach(function(btn){
        btn.addEventListener('click', function(){
          const selector = this.getAttribute('data-close');
          const target = document.querySelector(selector);
          if (target) {
            target.classList.remove('show');
          }
        });
      });

      document.querySelectorAll('.popup-overlay').forEach(function(overlay){
        overlay.addEventListener('click', function(e){
          if (e.target === overlay) {
            overlay.classList.remove('show');
          }
        });
      });
      // Lógica de Foto
      const triggerFoto = document.getElementById('triggerFoto');
      const inputFoto = document.getElementById('inputFoto');
      const formFoto = document.getElementById('formFoto');

      if (triggerFoto && inputFoto) {
        triggerFoto.addEventListener('click', () => inputFoto.click());
        inputFoto.addEventListener('change', () => {
          if (inputFoto.files.length > 0) {
            formFoto.submit();
          }
        });
      }
    })();
  </script>
</body>
</html>
