<?php
require_once __DIR__ . '/auth.php';
$pageTitle = 'Usuários';
$currentPage = 'usuarios';

// Processar Ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($action === 'set_balance' && $userId > 0) {
        $amount = (float)str_replace(',', '.', $_POST['amount'] ?? 0);
        $st = admin_pdo()->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
        if ($st->execute([$amount, $userId])) {
            admin_flash_set('ok', 'Saldo atualizado!');
        }
    }

    if ($action === 'delete_user' && $userId > 0) {
        $st = admin_pdo()->prepare("DELETE FROM usuarios WHERE id = ?");
        if ($st->execute([$userId])) {
            admin_flash_set('ok', 'Usuário excluído com sucesso!');
        } else {
            admin_flash_set('erro', 'Erro ao excluir usuário.');
        }
    }

    if ($action === 'update_level' && $userId > 0) {
        $level = $_POST['level'] ?? 'medio';
        $st = admin_pdo()->prepare("UPDATE usuarios SET nivel_jogo = ? WHERE id = ?");
        if ($st->execute([$level, $userId])) {
            admin_flash_set('ok', 'Nível do jogo atualizado!');
        }
    }
    
    header("Location: usuarios.php");
    exit;
}

// Buscar usuários (Removido 'email' que não existe no BD, adicionado 'nivel_jogo')
$rows = admin_fetch_all("SELECT id, nome, telefone, saldo, nivel_jogo, status, codigo_indicacao, indicado_por_id, created_at FROM usuarios ORDER BY id DESC LIMIT 150");

include __DIR__ . '/partials/header.php'; ?>

<style>
.input-inline { display: flex; gap: 5px; align-items: center; }
.input-inline input, .input-inline select { width: 80px !important; height: 32px !important; font-size: 12px !important; padding: 0 5px !important; }
.btn-small { padding: 4px 8px !important; font-size: 11px !important; height: 32px !important; }
.btn-ok { background: var(--ok) !important; color: #fff !important; }
.btn-danger { background: var(--bad) !important; color: #fff !important; }
</style>

<div class="card">
  <h3 class="section-title">Usuários cadastrados</h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Nome</th>
          <th>Telefone</th>
          <th>Saldo (Editar)</th>
          <th>Nível</th>
          <th>Status</th>
          <th>Cadastro</th>
          <th style="text-align:right">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $u): ?>
        <tr>
          <td><?php echo (int)$u['id']; ?></td>
          <td><?php echo admin_h($u['nome']); ?></td>
          <td><?php echo admin_h($u['telefone']); ?></td>
          <td>
            <form method="POST" class="input-inline">
                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                <input type="hidden" name="action" value="set_balance">
                <input type="text" name="amount" value="<?php echo number_format($u['saldo'], 2, ',', ''); ?>" required>
                <button type="submit" class="btn btn-small btn-ok" title="Salvar Saldo">ok</button>
            </form>
          </td>
          <td>
            <form method="POST" class="input-inline">
              <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
              <input type="hidden" name="action" value="update_level">
              <select name="level" onchange="this.form.submit()">
                <option value="facil" <?php echo $u['nivel_jogo']==='facil'?'selected':''; ?>>Fácil</option>
                <option value="medio" <?php echo $u['nivel_jogo']==='medio'?'selected':''; ?>>Médio</option>
                <option value="dificil" <?php echo $u['nivel_jogo']==='dificil'?'selected':''; ?>>Difícil</option>
              </select>
            </form>
          </td>
          <td><span class="badge <?php echo $u['status']==='ativo'?'ok':'bad'; ?>"><?php echo admin_h($u['status']); ?></span></td>
          <td><?php echo admin_h(admin_datetime_local($u['created_at'])); ?></td>
          <td style="text-align:right">
            <div style="display:flex; justify-content:flex-end; gap:10px; align-items:center">
              <!-- Excluir -->
              <form method="POST" onsubmit="return confirm('Tem certeza que deseja excluir este usuário?')">
                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                <input type="hidden" name="action" value="delete_user">
                <button type="submit" class="btn btn-small btn-danger">Excluir</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="8">Sem usuários</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
