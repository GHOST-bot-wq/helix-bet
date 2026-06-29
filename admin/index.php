<?php
require_once __DIR__ . '/auth.php';
$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

$depositosTotal = admin_scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE UPPER(COALESCE(status,'')) IN ('COMPLETO','PAID','APPROVED','CONFIRMED','SUCCESS','PAGO')", [], 0);
$depositosHoje = admin_scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE UPPER(COALESCE(status,'')) IN ('COMPLETO','PAID','APPROVED','CONFIRMED','SUCCESS','PAGO') AND DATE(created_at)=CURDATE()", [], 0);
$depositosSemana = admin_scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE UPPER(COALESCE(status,'')) IN ('COMPLETO','PAID','APPROVED','CONFIRMED','SUCCESS','PAGO') AND YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)", [], 0);
$usuariosTotal = admin_scalar("SELECT COUNT(*) FROM usuarios", [], 0);
$usuariosHoje = admin_scalar("SELECT COUNT(*) FROM usuarios WHERE DATE(created_at)=CURDATE()", [], 0);
$saquesTotal = admin_table_exists('saques') ? admin_scalar("SELECT COALESCE(SUM(valor),0) FROM saques", [], 0) : 0;
$saquesPendentes = admin_table_exists('saques') ? admin_scalar("SELECT COUNT(*) FROM saques WHERE LOWER(COALESCE(status,'')) IN ('pendente','pending')", [], 0) : 0;
$rodadasTotal = admin_table_exists('partidas') ? admin_scalar("SELECT COUNT(*) FROM partidas", [], 0) : 0;
$rodadasHoje = admin_table_exists('partidas') ? admin_scalar("SELECT COUNT(*) FROM partidas WHERE DATE(created_at)=CURDATE()", [], 0) : 0;

$ultDepositos = admin_fetch_all("SELECT p.external_id, p.amount, p.status, p.created_at, u.nome FROM payments p LEFT JOIN usuarios u ON u.id = p.user_id ORDER BY p.id DESC LIMIT 8");
$ultSaques = admin_table_exists('saques') ? admin_fetch_all("SELECT nome_usuario, valor, status, tipo_chave, created_at FROM saques ORDER BY id DESC LIMIT 8") : [];
$topUsers = admin_fetch_all("SELECT nome, saldo, created_at FROM usuarios ORDER BY saldo DESC, id DESC LIMIT 8");

include __DIR__ . '/partials/header.php'; ?>
<div class="grid">
  <div class="card kpi"><div class="label">Depósitos geral</div><div class="value"><?php echo admin_money($depositosTotal); ?></div><div class="sub">Pagamentos aprovados</div></div>
  <div class="card kpi"><div class="label">Depósitos hoje</div><div class="value"><?php echo admin_money($depositosHoje); ?></div><div class="sub">Somente hoje</div></div>
  <div class="card kpi"><div class="label">Depósitos semana</div><div class="value"><?php echo admin_money($depositosSemana); ?></div><div class="sub">Semana atual</div></div>
  <div class="card kpi"><div class="label">Usuários geral</div><div class="value"><?php echo (int)$usuariosTotal; ?></div><div class="sub"><?php echo (int)$usuariosHoje; ?> novos hoje</div></div>
  <div class="card kpi"><div class="label">Saques geral</div><div class="value"><?php echo admin_money($saquesTotal); ?></div><div class="sub"><?php echo (int)$saquesPendentes; ?> pendentes</div></div>
  <div class="card kpi"><div class="label">Rodadas</div><div class="value"><?php echo (int)$rodadasTotal; ?></div><div class="sub"><?php echo (int)$rodadasHoje; ?> hoje</div></div>
</div>

<div class="row">
  <div class="card">
    <h3 class="section-title">Últimos depósitos</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Usuário</th><th>Valor</th><th>Status</th><th>Quando</th></tr></thead>
        <tbody>
          <?php foreach ($ultDepositos as $r): ?>
          <tr>
            <td><?php echo admin_h($r['nome'] ?: 'Sem nome'); ?></td>
            <td><?php echo admin_money($r['amount']); ?></td>
            <td><span class="badge <?php echo admin_status_badge((string)$r['status']); ?>"><?php echo admin_h($r['status']); ?></span></td>
            <td><?php echo admin_h(admin_datetime_local($r['created_at'])); ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$ultDepositos): ?><tr><td colspan="4">Sem registros</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">Top saldos</h3>
    <div class="list">
      <?php foreach ($topUsers as $u): ?>
      <div class="item"><span><?php echo admin_h($u['nome']); ?></span><strong><?php echo admin_money($u['saldo']); ?></strong></div>
      <?php endforeach; ?>
      <?php if (!$topUsers): ?><div class="item"><span>Sem usuários</span><span>-</span></div><?php endif; ?>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px">
  <h3 class="section-title">Últimos saques</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Usuário</th><th>Valor</th><th>Chave</th><th>Status</th><th>Quando</th></tr></thead>
      <tbody>
        <?php foreach ($ultSaques as $s): ?>
        <tr>
          <td><?php echo admin_h($s['nome_usuario']); ?></td>
          <td><?php echo admin_money($s['valor']); ?></td>
          <td><?php echo admin_h($s['tipo_chave']); ?></td>
          <td><span class="badge <?php echo admin_status_badge((string)$s['status']); ?>"><?php echo admin_h($s['status']); ?></span></td>
          <td><?php echo admin_h(admin_datetime_local($s['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$ultSaques): ?><tr><td colspan="5">Sem registros</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
