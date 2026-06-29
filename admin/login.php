<?php
require_once __DIR__ . '/auth.php';
if (admin_is_logged()) {
    header('Location: index.php');
    exit;
}
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $senha = (string)($_POST['senha'] ?? '');
    $st = admin_pdo()->prepare("SELECT * FROM codtec_admin_users WHERE usuario=? AND status='ativo' LIMIT 1");
    $st->execute([$usuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row && password_verify($senha, (string)$row['senha'])) {
        $_SESSION['codtec_admin_id'] = (int)$row['id'];
        header('Location: index.php');
        exit;
    }
    $erro = 'Usuário ou senha inválidos';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Login - Admin</title>
  <link rel="stylesheet" href="assets/admin.css">
  <script src="assets/theme.js"></script>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <button class="theme-btn" onclick="toggleCodtecTheme()" style="float:right">Tema</button>
    <h1>Admin</h1>
    <p>Entre com o login administrativo do painel.</p>
    <?php if ($erro): ?><div class="notice bad"><?php echo admin_h($erro); ?></div><?php endif; ?>
    <form method="post">
      <div class="field">
        <label>Usuário</label>
        <input type="text" name="usuario" required>
      </div>
      <div class="field">
        <label>Senha</label>
        <input type="password" name="senha" required>
      </div>
      <div class="actions">
        <button class="btn" type="submit">Entrar</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
