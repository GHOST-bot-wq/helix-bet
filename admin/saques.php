<?php
require_once __DIR__ . '/auth.php';
$pageTitle = 'Saques';
$currentPage = 'saques';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saque_id'], $_POST['novo_status']) && admin_table_exists('saques')) {
    $id = (int)$_POST['saque_id'];
    $status = trim((string)$_POST['novo_status']);
    admin_pdo()->prepare("UPDATE saques SET status=?, updated_at=NOW() WHERE id=?")->execute([$status, $id]);
    admin_flash_set('ok', 'Status do saque atualizado.');
    header('Location: saques.php');
    exit;
}

$rows = admin_table_exists('saques') ? admin_fetch_all("SELECT * FROM saques ORDER BY id DESC LIMIT 150") : [];
include __DIR__ . '/partials/header.php'; ?>
<div class="card">
  <h3 class="section-title">Histórico de saques</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Usuário</th><th>Valor</th><th>Tipo</th><th>Chave</th><th>Status</th><th>Quando</th><th>Ação</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo admin_h($r['nome_usuario']); ?></td>
          <td><?php echo admin_money($r['valor']); ?></td>
          <td><?php echo admin_h($r['tipo_chave']); ?></td>
          <td><?php echo admin_h($r['chave_pix']); ?></td>
          <td><span class="badge <?php echo admin_status_badge((string)$r['status']); ?>"><?php echo admin_h($r['status']); ?></span></td>
          <td><?php echo admin_h(admin_datetime_local($r['created_at'])); ?></td>
          <td>
            <form method="post" style="display:flex;gap:8px">
              <input type="hidden" name="saque_id" value="<?php echo (int)$r['id']; ?>">
              <select name="novo_status" style="height:36px;border-radius:10px;background:transparent;color:inherit;border:1px solid var(--line);padding:0 8px">
                <?php foreach (['pendente','aprovado','pago','cancelado'] as $opt): ?>
                <option value="<?php echo $opt; ?>" <?php echo strtolower((string)$r['status'])===$opt?'selected':''; ?>><?php echo $opt; ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn alt" style="height:36px" type="submit">Salvar</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7">Sem saques</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
