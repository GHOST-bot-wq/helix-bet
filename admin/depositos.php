<?php
require_once __DIR__ . '/auth.php';
$pageTitle = 'Depósitos';
$currentPage = 'depositos';
$rows = admin_fetch_all("SELECT p.*, u.nome FROM payments p LEFT JOIN usuarios u ON u.id = p.user_id ORDER BY p.id DESC LIMIT 150");
include __DIR__ . '/partials/header.php'; ?>
<div class="card">
  <h3 class="section-title">Histórico de depósitos</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>ID externo</th><th>Usuário</th><th>Valor</th><th>Status</th><th>Creditado</th><th>Quando</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo admin_h($r['external_id']); ?></td>
          <td><?php echo admin_h($r['nome'] ?: 'Sem nome'); ?></td>
          <td><?php echo admin_money($r['amount']); ?></td>
          <td><span class="badge <?php echo admin_status_badge((string)$r['status']); ?>"><?php echo admin_h($r['status']); ?></span></td>
          <td><?php echo !empty($r['credited']) ? 'Sim' : 'Não'; ?></td>
          <td><?php echo admin_h(admin_datetime_local($r['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6">Sem depósitos</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
