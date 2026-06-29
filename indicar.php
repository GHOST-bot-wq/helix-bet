<?php
require_once 'conexao.php';

requireLogin();

$pdo = getConnection();
$usuario = getUsuarioLogado();
if (!$usuario) {
    session_destroy();
    redirect('registro');
}

$usuarioId = (int)($usuario['id'] ?? 0);
$saldoAtual = (float)($usuario['saldo'] ?? 0);

function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function garantirCodigoIndicacao(PDO $pdo, int $usuarioId): string {
    $st = $pdo->prepare("SELECT codigo_indicacao FROM usuarios WHERE id=? LIMIT 1");
    $st->execute([$usuarioId]);
    $codigo = trim((string)($st->fetchColumn() ?: ''));
    if ($codigo !== '') return $codigo;

    do {
        $novo = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
        $ck = $pdo->prepare("SELECT id FROM usuarios WHERE codigo_indicacao=? LIMIT 1");
        $ck->execute([$novo]);
    } while ($ck->fetchColumn());

    $up = $pdo->prepare("UPDATE usuarios SET codigo_indicacao=? WHERE id=?");
    $up->execute([$novo, $usuarioId]);
    return $novo;
}

$codigoIndicacao = garantirCodigoIndicacao($pdo, $usuarioId);
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$basePath = $basePath === '' || $basePath === '.' ? '' : $basePath;
$linkIndicacao = $scheme . '://' . $host . $basePath . '/convite/' . urlencode($codigoIndicacao);

$percentualN1 = 30.0;
$percentualN2 = 10.0;
try {
    $stPct = $pdo->prepare("SELECT indicacao_n1_percent, indicacao_n2_percent FROM usuarios WHERE id=? LIMIT 1");
    $stPct->execute([$usuarioId]);
    $rowPct = $stPct->fetch(PDO::FETCH_ASSOC) ?: [];
    if (isset($rowPct['indicacao_n1_percent'])) $percentualN1 = (float)$rowPct['indicacao_n1_percent'];
    if (isset($rowPct['indicacao_n2_percent'])) $percentualN2 = (float)$rowPct['indicacao_n2_percent'];
} catch (Throwable $e) {}

$totalIndicados = 0;
$totalN1 = 0.0;
$totalN2 = 0.0;
$indicados = [];
$comissoes = [];

try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE indicado_por_id=?");
    $st->execute([$usuarioId]);
    $totalIndicados = (int)$st->fetchColumn();
} catch (Throwable $e) {}

try {
    $st = $pdo->prepare("SELECT COALESCE(SUM(valor_comissao),0) FROM indicacao_comissoes WHERE beneficiario_id=? AND nivel=1 AND status='aprovado'");
    $st->execute([$usuarioId]);
    $totalN1 = (float)$st->fetchColumn();
} catch (Throwable $e) {}

try {
    $st = $pdo->prepare("SELECT COALESCE(SUM(valor_comissao),0) FROM indicacao_comissoes WHERE beneficiario_id=? AND nivel=2 AND status='aprovado'");
    $st->execute([$usuarioId]);
    $totalN2 = (float)$st->fetchColumn();
} catch (Throwable $e) {}

try {
    $sql = "SELECT u.id, u.nome, u.telefone,
                   COALESCE(SUM(ic.valor_comissao),0) AS total_comissao,
                   COUNT(ic.id) AS total_eventos
            FROM usuarios u
            LEFT JOIN indicacao_comissoes ic
              ON ic.indicado_id = u.id
             AND ic.beneficiario_id = ?
            WHERE u.indicado_por_id = ?
            GROUP BY u.id, u.nome, u.telefone
            ORDER BY u.id DESC";
    $st = $pdo->prepare($sql);
    $st->execute([$usuarioId, $usuarioId]);
    $indicados = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}

try {
    $sql = "SELECT ic.*, u.nome AS nome_indicado
            FROM indicacao_comissoes ic
            LEFT JOIN usuarios u ON u.id = ic.indicado_id
            WHERE ic.beneficiario_id = ?
            ORDER BY ic.id DESC
            LIMIT 50";
    $st = $pdo->prepare($sql);
    $st->execute([$usuarioId]);
    $comissoes = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title>Indicar - Helix Jump</title>
  <style>
    :root{--bg:#111111;--red:#d91f26;--yellow:#f5c542;--white:#ffffff;--text:#f6f6f6;--muted:#cfcfcf;--line:rgba(255,255,255,.08);--line-2:rgba(255,255,255,.12);--menu-h:76px;--safe-bottom:env(safe-area-inset-bottom,0px);--safe-top:env(safe-area-inset-top,0px);--container-w:650px}
    *{margin:0;padding:0;box-sizing:border-box;-webkit-tap-highlight-color:transparent}
    html,body{width:100%;height:100%;overflow:hidden;background:var(--bg);font-family:Arial,Helvetica,sans-serif;touch-action:manipulation}
    body{color:var(--text);position:relative}
    body::before{content:"";position:fixed;inset:0;background:linear-gradient(rgba(35,35,35,.80),rgba(35,35,35,.80)),url("imagens/fundo.png") center center/cover no-repeat;z-index:0;pointer-events:none}
    .app{position:relative;z-index:1;width:100%;height:100dvh;overflow:hidden;display:flex;flex-direction:column;padding:calc(14px + var(--safe-top)) 14px calc(var(--menu-h) + 12px + var(--safe-bottom)) 14px}
    .conteudo{width:100%;max-width:var(--container-w);margin:0 auto;display:flex;flex-direction:column;min-height:0;flex:1}
    .topo{display:flex;align-items:center;justify-content:space-between;gap:14px;min-height:58px;flex-shrink:0}.logo{display:flex;align-items:center;min-width:0;flex:1}.logo img{display:block;width:auto;height:50px;max-width:100%;object-fit:contain}
    .saldo-area{display:flex;align-items:center;gap:8px;cursor:pointer;user-select:none;flex-shrink:0}.saldo-area img{width:28px;height:28px;object-fit:contain}.saldo-valor{font-size:21px;font-weight:300;color:var(--white);line-height:1;white-space:nowrap}
    .barra-topo{width:100%;height:6px;margin-top:10px;border-radius:999px;background:linear-gradient(90deg,var(--red) 0%,var(--yellow) 55%,rgba(255,255,255,.18) 100%);flex-shrink:0}
    .scroll{margin-top:14px;flex:1;min-height:0;overflow:auto;padding-right:2px}
    .scroll::-webkit-scrollbar{width:0;height:0}
    .box{background:rgba(255,255,255,.04);border:1px solid var(--line);border-radius:14px;padding:14px;margin-bottom:12px}
    .titulo{font-size:16px;font-weight:300;color:#fff;margin-bottom:6px}.sub{font-size:12px;font-weight:300;color:rgba(255,255,255,.68);line-height:1.45}
    .link-box{display:flex;gap:8px;margin-top:12px}.link-input{flex:1;height:44px;border:none;outline:none;border-radius:12px;padding:0 12px;font-size:13px;color:#fff;background:rgba(255,255,255,.06);border:1px solid rgba(245,197,66,.16)}
    .btn{height:44px;padding:0 16px;border:none;outline:none;border-radius:12px;background:linear-gradient(90deg,var(--red),#b8161d);color:#fff;font-size:13px;font-weight:700;cursor:pointer}
    .cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:12px}.card{background:rgba(255,255,255,.03);border:1px solid var(--line);border-radius:12px;padding:12px}.card small{display:block;font-size:11px;color:rgba(255,255,255,.62);margin-bottom:8px}.card strong{display:block;font-size:17px;font-weight:300;color:#fff}
    .lista{display:flex;flex-direction:column;gap:8px;margin-top:12px}.item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px;border-radius:12px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06)}
    .item-esq{min-width:0;flex:1}.item-nome{font-size:14px;font-weight:300;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.item-sub{margin-top:4px;font-size:12px;font-weight:300;color:rgba(255,255,255,.66);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.item-dir{text-align:right;flex-shrink:0}.item-valor{font-size:15px;font-weight:300;color:var(--yellow)}.item-tag{margin-top:4px;font-size:11px;font-weight:300;color:#62d86d}.vazio{padding:12px;border-radius:12px;background:rgba(255,255,255,.03);font-size:13px;color:rgba(255,255,255,.62);text-align:center}
    .menu-inferior{position:fixed;left:0;right:0;bottom:0;z-index:5;height:calc(var(--menu-h) + var(--safe-bottom));padding:8px 12px calc(8px + var(--safe-bottom));background:#121212;border-top:1px solid var(--line)}
    .menu-grid{height:100%;width:100%;max-width:var(--container-w);margin:0 auto;display:grid;grid-template-columns:repeat(4,1fr);gap:6px;align-items:center}.menu-item{text-decoration:none;color:var(--muted);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;min-width:0;height:100%}.menu-item svg{width:21px;height:21px;display:block}.menu-item span{font-size:11px;font-weight:600}.menu-item.ativo{color:var(--yellow)}
    .toast{position:fixed;top:calc(18px + var(--safe-top));left:50%;transform:translateX(-50%) translateY(-10px);background:rgba(15,15,15,.96);border:1px solid rgba(98,216,109,.28);color:#fff;padding:12px 14px;border-radius:12px;font-size:13px;z-index:40;opacity:0;pointer-events:none;transition:.2s}.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
    @media (max-width:700px){.cards{grid-template-columns:1fr}.link-box{flex-direction:column}.btn{width:100%}}
  </style>
</head>
<body>
  <div class="toast" id="toast">Link copiado</div>
  <div class="app">
    <div class="conteudo">
      <header class="topo">
        <div class="logo"><img src="imagens/logo.png" alt="Logo"></div>
        <div class="saldo-area" id="saldoArea"><img src="imagens/carteira.png" alt="Carteira"><div class="saldo-valor" id="saldoValor">R$ 0,00</div></div>
      </header>

      <div class="barra-topo"></div>

      <div class="scroll">
        <section class="box">
          <div class="titulo">Seu link de indicação</div>
          <div class="sub">Compartilhe seu link. O convite abre sem .php. Quando o indicado deposita e o pagamento confirma, a comissão entra no saldo automaticamente.</div>
          <div class="link-box">
            <input type="text" class="link-input" id="linkIndicacao" value="<?php echo h($linkIndicacao); ?>" readonly>
            <button type="button" class="btn" id="btnCopiar">COPIAR LINK</button>
          </div>
        </section>

        <section class="box">
          <div class="titulo">Resumo</div>
          <div class="cards">
            <div class="card"><small>Indicados diretos</small><strong><?php echo (int)$totalIndicados; ?></strong></div>
            <div class="card"><small>Comissão N1 (<?php echo number_format($percentualN1, 2, ',', '.'); ?>%)</small><strong>R$ <?php echo number_format($totalN1, 2, ',', '.'); ?></strong></div>
            <div class="card"><small>Comissão N2 (<?php echo number_format($percentualN2, 2, ',', '.'); ?>%)</small><strong>R$ <?php echo number_format($totalN2, 2, ',', '.'); ?></strong></div>
          </div>
        </section>

        <section class="box">
          <div class="titulo">Meus indicados</div>
          <div class="lista">
            <?php if (!$indicados): ?>
              <div class="vazio">Nenhum indicado ainda.</div>
            <?php else: ?>
              <?php foreach ($indicados as $ind): ?>
                <div class="item">
                  <div class="item-esq">
                    <div class="item-nome"><?php echo h($ind['nome'] ?: 'Usuário'); ?></div>
                    <div class="item-sub"><?php echo h($ind['telefone'] ?: '-'); ?></div>
                  </div>
                  <div class="item-dir">
                    <div class="item-valor">R$ <?php echo number_format((float)$ind['total_comissao'], 2, ',', '.'); ?></div>
                    <div class="item-tag"><?php echo (int)$ind['total_eventos']; ?> comissão(ões)</div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>

        <section class="box">
          <div class="titulo">Histórico de comissões</div>
          <div class="lista">
            <?php if (!$comissoes): ?>
              <div class="vazio">Nenhuma comissão recebida ainda.</div>
            <?php else: ?>
              <?php foreach ($comissoes as $row): ?>
                <?php $data = !empty($row['created_at']) ? date('d/m/Y H:i', strtotime($row['created_at'].' -3 hours')) : '-'; ?>
                <div class="item">
                  <div class="item-esq">
                    <div class="item-nome"><?php echo 'N' . (int)$row['nivel'] . ' - ' . h($row['nome_indicado'] ?: 'Usuário'); ?></div>
                    <div class="item-sub">Depósito R$ <?php echo number_format((float)$row['valor_deposito'], 2, ',', '.'); ?> • <?php echo h($data); ?></div>
                  </div>
                  <div class="item-dir">
                    <div class="item-valor">R$ <?php echo number_format((float)$row['valor_comissao'], 2, ',', '.'); ?></div>
                    <div class="item-tag"><?php echo h($row['status']); ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>
      </div>
    </div>
  </div>

  <nav class="menu-inferior">
    <div class="menu-grid">
      <a href="inicial.php" class="menu-item">
        <svg viewBox="0 0 24 24" fill="none"><path d="M4 7.5C4 6.12 5.12 5 6.5 5h11C18.88 5 20 6.12 20 7.5v9c0 1.38-1.12 2.5-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z" stroke="currentColor" stroke-width="1.8"/><path d="M15 12h3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M6.5 8.5h7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span>Início</span>
      </a>
      <a href="sacar.php" class="menu-item">
        <svg viewBox="0 0 24 24" fill="none"><path d="M4 8.5C4 7.12 5.12 6 6.5 6h11C18.88 6 20 7.12 20 8.5v7c0 1.38-1.12 2.5-2.5 2.5h-11A2.5 2.5 0 0 1 4 15.5v-7Z" stroke="currentColor" stroke-width="1.8"/><path d="M8 12h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span>Sacar</span>
      </a>
      <a href="indicar.php" class="menu-item ativo">
        <svg viewBox="0 0 24 24" fill="none"><path d="M12 4v10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m8.5 7.5 3.5-3.5 3.5 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 15.5v1A2.5 2.5 0 0 0 7.5 19h9a2.5 2.5 0 0 0 2.5-2.5v-1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span>Indicar</span>
      </a>
      <a href="perfil.php" class="menu-item">
        <svg viewBox="0 0 24 24" fill="none"><path d="M12 12a3.75 3.75 0 1 0 0-7.5A3.75 3.75 0 0 0 12 12Z" stroke="currentColor" stroke-width="1.8"/><path d="M5 19c1.35-3.1 4.02-4.5 7-4.5S17.65 15.9 19 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span>Perfil</span>
      </a>
    </div>
  </nav>

  <script>
    (function(){
      const saldoFinal = <?php echo json_encode($saldoAtual); ?>;
      const saldoArea = document.getElementById('saldoArea');
      const saldoValor = document.getElementById('saldoValor');
      const btnCopiar = document.getElementById('btnCopiar');
      const linkIndicacao = document.getElementById('linkIndicacao');
      const toast = document.getElementById('toast');
      let animandoSaldo = false;
      function formatarBRL(valor){return valor.toLocaleString('pt-BR',{style:'currency',currency:'BRL'});}      
      function animarSaldo(){if(animandoSaldo)return;animandoSaldo=true;const duracao=1200;const inicio=performance.now();saldoValor.textContent=formatarBRL(0);function frame(agora){const progresso=Math.min((agora-inicio)/duracao,1);const eased=1-Math.pow(1-progresso,3);saldoValor.textContent=formatarBRL(saldoFinal*eased);if(progresso<1){requestAnimationFrame(frame);}else{saldoValor.textContent=formatarBRL(saldoFinal);animandoSaldo=false;}}requestAnimationFrame(frame);}      
      function showToast(msg){toast.textContent=msg;toast.classList.add('show');clearTimeout(window.__t);window.__t=setTimeout(()=>toast.classList.remove('show'),2200);}      
      animarSaldo();saldoArea.addEventListener('click',animarSaldo);
      btnCopiar.addEventListener('click', async function(){try{linkIndicacao.select();linkIndicacao.setSelectionRange(0,99999);await navigator.clipboard.writeText(linkIndicacao.value);showToast('Link copiado');}catch(e){document.execCommand('copy');showToast('Link copiado');}});
    })();
  </script>
</body>
</html>
