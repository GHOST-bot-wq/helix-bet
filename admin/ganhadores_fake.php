<?php
require_once __DIR__ . '/auth.php';
$pageTitle = 'Ganhadores Fake';
$currentPage = 'ganhadores_fake';

// Processar Ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_winner') {
        $nome = trim((string)($_POST['nome'] ?? ''));
        $imagemNome = trim((string)($_POST['imagem_nome'] ?? ''));
        
        if ($nome !== '' && $imagemNome !== '') {
            // Upload da imagem
            if (!empty($_FILES['upload_imagem']['tmp_name'])) {
                admin_handle_upload('upload_imagem', $imagemNome);
            }

            $st = admin_pdo()->prepare("INSERT INTO ganhadores_fake (nome, imagem) VALUES (?, ?)");
            if ($st->execute([$nome, $imagemNome])) {
                admin_flash_set('ok', 'Ganhador adicionado com sucesso!');
            } else {
                admin_flash_set('erro', 'Erro ao adicionar ganhador no banco.');
            }
        } else {
            admin_flash_set('erro', 'Preencha o nome e o nome da imagem.');
        }
    }

    if ($action === 'delete_winner') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $st = admin_pdo()->prepare("DELETE FROM ganhadores_fake WHERE id = ?");
            if ($st->execute([$id])) {
                admin_flash_set('ok', 'Ganhador excluído!');
            } else {
                admin_flash_set('erro', 'Erro ao excluir ganhador.');
            }
        }
    }

    header("Location: ganhadores_fake.php");
    exit;
}

$rows = admin_fetch_all("SELECT * FROM ganhadores_fake ORDER BY id DESC");

include __DIR__ . '/partials/header.php'; ?>

<div class="row">
  <div class="card">
    <h3 class="section-title">Adicionar Ganhador Fake</h3>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add_winner">
      <div class="form-grid">
        <div class="field">
          <label>Nome do Ganhador</label>
          <input type="text" name="nome" placeholder="Ex: Camila" required>
        </div>
        <div class="field">
          <label>Nome do Arquivo (Ex: foto1.jpg)</label>
          <input type="text" name="imagem_nome" placeholder="Ex: perfil_fake.jpg" required>
        </div>
        <div class="field">
          <label>Upload da Foto</label>
          <input type="file" name="upload_imagem" required>
        </div>
      </div>
      <div class="actions">
        <button class="btn" type="submit">Adicionar Ganhador</button>
      </div>
    </form>
    <div class="footer-note">As imagens serão salvas na pasta <strong>/imagens</strong>.</div>
  </div>

  <div class="card">
    <h3 class="section-title">Lista de Ganhadores Fake</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Foto</th>
            <th>Nome</th>
            <th>Arquivo</th>
            <th style="text-align:right">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td><?php echo (int)$r['id']; ?></td>
            <td><img src="../imagens/<?php echo admin_h($r['imagem']); ?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover"></td>
            <td><?php echo admin_h($r['nome']); ?></td>
            <td><?php echo admin_h($r['imagem']); ?></td>
            <td style="text-align:right">
              <form method="POST" onsubmit="return confirm('Excluir este ganhador?')">
                <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                <input type="hidden" name="action" value="delete_winner">
                <button type="submit" class="btn btn-small btn-danger" style="background:var(--bad);color:#fff;padding:4px 8px;border-radius:4px;border:none;cursor:pointer">Excluir</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?><tr><td colspan="5">Nenhum ganhador fake cadastrado.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
