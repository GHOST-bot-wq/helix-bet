<?php
require_once __DIR__ . '/../auth.php';
admin_require_login();
$adminUser = admin_current_user();
$pageTitle = $pageTitle ?? 'Painel';
$currentPage = $currentPage ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo admin_h($pageTitle); ?> - Admin</title>
  <link rel="stylesheet" href="assets/admin.css">
  <script src="assets/theme.js"></script>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand">
      <div>
        <h1>Admin</h1>
        <small>Painel administrativo</small>
      </div>
      <button class="theme-btn" onclick="toggleCodtecTheme()">Tema</button>
    </div>
    <nav class="nav">
      <a href="index.php" class="<?php echo $currentPage==='dashboard'?'active':''; ?>">Dashboard</a>
      <a href="depositos.php" class="<?php echo $currentPage==='depositos'?'active':''; ?>">Depósitos</a>
      <a href="saques.php" class="<?php echo $currentPage==='saques'?'active':''; ?>">Saques</a>
      <a href="usuarios.php" class="<?php echo $currentPage==='usuarios'?'active':''; ?>">Usuários</a>
      <a href="gateway.php" class="<?php echo $currentPage==='gateway'?'active':''; ?>">Gateway</a>
      <a href="bonus.php" class="<?php echo $currentPage==='bonus'?'active':''; ?>">Bônus</a>
      <a href="musica.php" class="<?php echo $currentPage==='musica'?'active':''; ?>">Música/SEO</a>
      <a href="configuracoes.php" class="<?php echo $currentPage==='configuracoes'?'active':''; ?>">Editar site</a>
      <a href="ganhadores_fake.php" class="<?php echo $currentPage==='ganhadores_fake'?'active':''; ?>">Ganhadores Fake</a>
      <a href="logout.php">Sair</a>
    </nav>
  </aside>
  <main class="main">
    <div class="topbar">
      <div>
        <h2><?php echo admin_h($pageTitle); ?></h2>
        <p>Controle administrativo do seu site</p>
      </div>
      <div class="userbox">
        <button class="theme-btn" onclick="toggleCodtecTheme()">Preto / Branco</button>
        <div class="userpill"><?php echo admin_h($adminUser['nome'] ?? $adminUser['usuario'] ?? 'Admin'); ?></div>
      </div>
    </div>
    <?php if ($msg = admin_flash_get('ok')): ?><div class="notice ok"><?php echo admin_h($msg); ?></div><?php endif; ?>
    <?php if ($msg = admin_flash_get('erro')): ?><div class="notice bad"><?php echo admin_h($msg); ?></div><?php endif; ?>
