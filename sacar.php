<?php
require_once 'conexao.php';

date_default_timezone_set('America/Sao_Paulo');

requireLogin();

$usuario = getUsuarioLogado();
if (!$usuario) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    redirect('index.php');
}

$saldoAtual = (float)($usuario['saldo'] ?? 0);
$nomeUsuario = (string)($usuario['nome'] ?? 'Usuário');
$usuarioId = (int)($usuario['id'] ?? 0);
$valorMinimoSaque = 20.00;

function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function app_db() {
    foreach (['pdo', 'conn', 'db', 'mysqli'] as $key) {
        if (isset($GLOBALS[$key])) {
            return $GLOBALS[$key];
        }
    }
    if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER') && defined('DB_PASS')) {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
            return $pdo;
        } catch (Throwable $e) {
            return null;
        }
    }
    return null;
}

function saque_debug_log(string $message): void {
    $dir = __DIR__ . '/_logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    @file_put_contents($dir . '/withdraw_debug_' . date('Y-m-d') . '.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
}

if (!function_exists('db_fetch_one')) {
function db_fetch_one(string $sql, array $params = []): ?array {
    $db = app_db();
    if (!$db) return null;

    try {
        if ($db instanceof PDO) {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        }

        if ($db instanceof mysqli) {
            $stmt = $db->prepare($sql);
            if (!$stmt) return null;
            if ($params) {
                $types = '';
                $bind = [];
                foreach ($params as $p) {
                    if (is_int($p)) $types .= 'i';
                    elseif (is_float($p)) $types .= 'd';
                    else $types .= 's';
                    $bind[] = $p;
                }
                $stmt->bind_param($types, ...$bind);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            $stmt->close();
            return $row ?: null;
        }
    } catch (Throwable $e) {
        saque_debug_log('db_fetch_one error: ' . $e->getMessage() . ' | sql=' . $sql);
    }

    return null;
}
}

if (!function_exists('db_fetch_all')) {
function db_fetch_all(string $sql, array $params = []): array {
    $db = app_db();
    if (!$db) return [];

    try {
        if ($db instanceof PDO) {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        if ($db instanceof mysqli) {
            $stmt = $db->prepare($sql);
            if (!$stmt) return [];
            if ($params) {
                $types = '';
                $bind = [];
                foreach ($params as $p) {
                    if (is_int($p)) $types .= 'i';
                    elseif (is_float($p)) $types .= 'd';
                    else $types .= 's';
                    $bind[] = $p;
                }
                $stmt->bind_param($types, ...$bind);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
            return $rows ?: [];
        }
    } catch (Throwable $e) {
        saque_debug_log('db_fetch_all error: ' . $e->getMessage() . ' | sql=' . $sql);
    }

    return [];
}
}

if (!function_exists('db_execute')) {
function db_execute(string $sql, array $params = []): bool {
    $db = app_db();
    if (!$db) return false;

    try {
        if ($db instanceof PDO) {
            $stmt = $db->prepare($sql);
            return $stmt->execute($params);
        }

        if ($db instanceof mysqli) {
            $stmt = $db->prepare($sql);
            if (!$stmt) return false;
            if ($params) {
                $types = '';
                $bind = [];
                foreach ($params as $p) {
                    if (is_int($p)) $types .= 'i';
                    elseif (is_float($p)) $types .= 'd';
                    else $types .= 's';
                    $bind[] = $p;
                }
                $stmt->bind_param($types, ...$bind);
            }
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        }
    } catch (Throwable $e) {
        saque_debug_log('db_execute error: ' . $e->getMessage() . ' | sql=' . $sql);
    }

    return false;
}
}

if (!function_exists('db_begin')) {
function db_begin(): bool {
    $db = app_db();
    try {
        if ($db instanceof PDO) return $db->beginTransaction();
        if ($db instanceof mysqli) return $db->begin_transaction();
    } catch (Throwable $e) {
        saque_debug_log('db_begin error: ' . $e->getMessage());
    }
    return false;
}
}

if (!function_exists('db_commit')) {
function db_commit(): bool {
    $db = app_db();
    try {
        if ($db instanceof PDO) return $db->commit();
        if ($db instanceof mysqli) return $db->commit();
    } catch (Throwable $e) {
        saque_debug_log('db_commit error: ' . $e->getMessage());
    }
    return false;
}
}

if (!function_exists('db_rollback')) {
function db_rollback(): bool {
    $db = app_db();
    try {
        if ($db instanceof PDO && $db->inTransaction()) return $db->rollBack();
        if ($db instanceof mysqli) return $db->rollback();
    } catch (Throwable $e) {
        saque_debug_log('db_rollback error: ' . $e->getMessage());
    }
    return false;
}
}

function get_balance_local(int $userId): float {
    $row = db_fetch_one('SELECT saldo FROM usuarios WHERE id=? LIMIT 1', [$userId]);
    return (float)($row['saldo'] ?? 0);
}

function normalize_money($value): float {
    $value = str_replace(['R$', ' '], '', (string)$value);
    $value = str_replace('.', '', $value);
    $value = str_replace(',', '.', $value);
    return (float)$value;
}

function sanitize_pix_key(string $type, string $key): string {
    $key = trim($key);
    if ($type === 'cpf' || $type === 'telefone') {
        return preg_replace('/\D+/', '', $key);
    }
    return $key;
}

function validate_pix_key(string $type, string $key): ?string {
    $key = trim($key);
    if ($key === '') {
        return 'Informe a chave PIX.';
    }

    if ($type === 'cpf') {
        $digits = preg_replace('/\D+/', '', $key);
        if (strlen($digits) !== 11) {
            return 'CPF inválido. Digite os 11 números.';
        }
        return null;
    }

    if ($type === 'telefone') {
        $digits = preg_replace('/\D+/', '', $key);
        if (strlen($digits) < 10 || strlen($digits) > 13) {
            return 'Telefone inválido. Use DDD + número.';
        }
        return null;
    }

    if ($type === 'email') {
        if (!filter_var($key, FILTER_VALIDATE_EMAIL)) {
            return 'E-mail inválido.';
        }
        return null;
    }

    return 'Tipo de chave inválido.';
}

$mensagem = '';
$mensagemTipo = '';
$mostrarPopupSaque = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valor = normalize_money($_POST['valor'] ?? '0');
    $tipoChave = strtolower(trim((string)($_POST['tipo_chave'] ?? 'cpf')));
    $chavePix = sanitize_pix_key($tipoChave, (string)($_POST['chave_pix'] ?? ''));

    $tiposPermitidos = ['cpf', 'email', 'telefone'];
    if (!in_array($tipoChave, $tiposPermitidos, true)) {
        $mensagem = 'Tipo de chave inválido.';
        $mensagemTipo = 'erro';
    } else {
        $erroChave = validate_pix_key($tipoChave, $chavePix);
        if ($erroChave !== null) {
            $mensagem = $erroChave;
            $mensagemTipo = 'erro';
        } elseif ($valor < $valorMinimoSaque) {
            $mensagem = 'O valor mínimo para saque é R$ ' . number_format($valorMinimoSaque, 2, ',', '.') . '.';
            $mensagemTipo = 'erro';
        } else {
            $saldoBanco = get_balance_local($usuarioId);
            if ($valor > $saldoBanco) {
                $mensagem = 'Saldo insuficiente para realizar o saque.';
                $mensagemTipo = 'erro';
            } else {
                if (!db_begin()) {
                    $mensagem = 'Não foi possível iniciar o saque agora.';
                    $mensagemTipo = 'erro';
                } else {
                    try {
                        $usuarioAtual = db_fetch_one('SELECT id, nome, telefone, saldo FROM usuarios WHERE id=? LIMIT 1', [$usuarioId]);
                        if (!$usuarioAtual) {
                            throw new RuntimeException('Usuário não encontrado.');
                        }

                        $saldoAtualBanco = (float)($usuarioAtual['saldo'] ?? 0);
                        if ($valor > $saldoAtualBanco) {
                            throw new RuntimeException('Saldo insuficiente para realizar o saque.');
                        }

                        $novoSaldo = $saldoAtualBanco - $valor;
                        if ($novoSaldo < 0) {
                            throw new RuntimeException('Saldo insuficiente para realizar o saque.');
                        }

                        $referencia = 'SAQ-' . date('YmdHis') . '-' . $usuarioId . '-' . random_int(1000, 9999);

                        $okSaldo = db_execute('UPDATE usuarios SET saldo = saldo - ? WHERE id=? AND saldo >= ?', [$valor, $usuarioId, $valor]);
                        if (!$okSaldo) {
                            throw new RuntimeException('Falha ao debitar o saldo.');
                        }

                        $saldoValidacao = get_balance_local($usuarioId);
                        if ($saldoValidacao < 0) {
                            throw new RuntimeException('Saldo ficou inválido após o saque.');
                        }

                        $telefoneUsuario = (string)($usuarioAtual['telefone'] ?? '');
                        $nomeUsuarioAtual = (string)($usuarioAtual['nome'] ?? '');

                        $okInsert = db_execute(
                            'INSERT INTO saques (usuario_id, nome_usuario, telefone_usuario, valor, tipo_chave, chave_pix, status, referencia, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
                            [$usuarioId, $nomeUsuarioAtual, $telefoneUsuario, $valor, $tipoChave, $chavePix, 'pendente', $referencia]
                        );

                        if (!$okInsert) {
                            throw new RuntimeException('Falha ao registrar o saque no banco de dados.');
                        }

                        db_commit();
                        $saldoAtual = get_balance_local($usuarioId);
                        $mensagem = 'Saque solicitado com sucesso. Seu saldo já foi descontado e o pedido ficou como pendente.';
                        $mensagemTipo = 'sucesso';
                        $mostrarPopupSaque = true;
                        $_POST = [];
                    } catch (Throwable $e) {
                        db_rollback();
                        saque_debug_log('Erro ao sacar: ' . $e->getMessage());
                        $mensagem = $e->getMessage();
                        $mensagemTipo = 'erro';
                    }
                }
            }
        }
    }
}

$saldoAtual = get_balance_local($usuarioId);
$ultimosSaques = db_fetch_all('SELECT valor, tipo_chave, chave_pix, status, created_at FROM saques WHERE usuario_id=? ORDER BY id DESC LIMIT 8', [$usuarioId]);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title>Sacar - Helix Jump</title>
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

    *{margin:0;padding:0;box-sizing:border-box;-webkit-tap-highlight-color:transparent}
    html,body{width:100%;height:100%;overflow:hidden;background:var(--bg);font-family:Arial,Helvetica,sans-serif;touch-action:manipulation}
    body{color:var(--text);position:relative}
    body::before{content:"";position:fixed;inset:0;background:linear-gradient(rgba(35,35,35,.80), rgba(35,35,35,.80)),url("imagens/fundo.png") center center / cover no-repeat;z-index:0;pointer-events:none}
    .app{position:relative;z-index:1;width:100%;height:100dvh;overflow:auto;display:flex;flex-direction:column;padding:calc(14px + var(--safe-top)) 14px calc(var(--menu-h) + 18px + var(--safe-bottom)) 14px}
    .conteudo{width:100%;max-width:var(--container-w);margin:0 auto;display:flex;flex-direction:column;gap:14px}
    .topo{display:flex;align-items:center;justify-content:space-between;gap:14px;min-height:58px}
    .logo img{display:block;width:auto;height:50px;max-width:100%;object-fit:contain}
    .saldo-area{display:flex;align-items:center;gap:8px;user-select:none}
    .saldo-area img{width:28px;height:28px;object-fit:contain}
    .saldo-valor{font-size:21px;font-weight:300;color:var(--white);line-height:1;white-space:nowrap}
    .barra-topo{width:100%;height:6px;border-radius:999px;background:linear-gradient(90deg, var(--red) 0%, var(--yellow) 55%, rgba(255,255,255,.18) 100%)}
    .card{background:rgba(255,255,255,.05);border:1px solid var(--line);border-radius:16px;padding:16px}
    .titulo{font-size:22px;font-weight:700;color:var(--white);margin-bottom:6px}
    .subtitulo{font-size:13px;color:rgba(255,255,255,.72);line-height:1.5}
    .info-saldo{display:flex;align-items:center;justify-content:space-between;gap:12px;background:rgba(255,255,255,.04);border:1px solid var(--line-2);border-radius:14px;padding:14px;margin-top:14px}
    .info-saldo small{display:block;color:rgba(255,255,255,.65);font-size:12px;margin-bottom:4px}
    .info-saldo strong{font-size:24px;font-weight:700;color:var(--yellow)}
    .badge{display:inline-flex;align-items:center;justify-content:center;height:34px;padding:0 12px;border-radius:999px;background:rgba(217,31,38,.18);color:#ffd2d4;font-size:12px;font-weight:700;border:1px solid rgba(217,31,38,.32)}
    .mensagem{padding:12px 14px;border-radius:12px;font-size:13px;line-height:1.5;margin-bottom:12px}
    .mensagem.erro{background:rgba(239,68,68,.18);border:1px solid rgba(239,68,68,.34);color:#fecaca}
    .mensagem.sucesso{background:rgba(34,197,94,.16);border:1px solid rgba(34,197,94,.34);color:#bbf7d0}
    .form-grid{display:flex;flex-direction:column;gap:12px;margin-top:14px}
    .campo label{display:block;font-size:13px;font-weight:700;color:#fff;margin-bottom:8px}
    .input,.select{width:100%;height:48px;border:none;outline:none;border-radius:12px;padding:0 14px;font-size:15px;color:#fff;background:rgba(255,255,255,.06);border:1px solid rgba(245,197,66,.16);appearance:none}
    .input::placeholder{color:rgba(255,255,255,.46)}
    .valor-area{display:flex;flex-direction:column;gap:12px}
    .valor-rapido{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:2px}
    .valor-btn{height:40px;border:none;outline:none;border-radius:10px;background:rgba(217,31,38,.95);color:#fff;font-size:13px;font-weight:700;cursor:pointer;transition:transform .15s ease,opacity .15s ease}
    .valor-btn:active{transform:scale(.97);opacity:.92}
    .btn-sacar{width:100%;height:48px;border:none;outline:none;border-radius:13px;background:linear-gradient(90deg,var(--red),#b8161d);color:#fff;font-size:15px;font-weight:700;letter-spacing:.3px;cursor:pointer;transition:transform .15s ease,opacity .15s ease}
    .btn-sacar:active{transform:scale(.985);opacity:.94}
    .dica{font-size:12px;color:rgba(255,255,255,.62);line-height:1.45}
    .historico-titulo{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px}
    .historico-titulo span{font-size:16px;font-weight:700}
    .lista{display:flex;flex-direction:column;gap:8px}
    .item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px;border-radius:12px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06)}
    .item-esq{min-width:0;display:flex;flex-direction:column;gap:4px}
    .item-topo{font-size:14px;font-weight:700;color:#fff}
    .item-sub{font-size:12px;color:rgba(255,255,255,.68);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:190px}
    .item-dir{text-align:right;flex-shrink:0}
    .item-valor{font-size:15px;font-weight:700;color:var(--yellow)}
    .status{display:inline-block;margin-top:4px;padding:4px 8px;border-radius:999px;font-size:11px;font-weight:700;text-transform:uppercase}
    .status.pendente{background:rgba(245,197,66,.16);color:#ffe7a2}
    .status.pago,.status.aprovado,.status.concluido{background:rgba(34,197,94,.16);color:#bbf7d0}
    .status.cancelado,.status.recusado{background:rgba(239,68,68,.18);color:#fecaca}
    .vazio{font-size:13px;color:rgba(255,255,255,.65);padding:10px 0;text-align:center}
    .menu-inferior{position:fixed;left:0;right:0;bottom:0;z-index:5;height:calc(var(--menu-h) + var(--safe-bottom));padding:8px 12px calc(8px + var(--safe-bottom));background:#121212;border-top:1px solid var(--line)}
    .menu-grid{height:100%;width:100%;max-width:var(--container-w);margin:0 auto;display:grid;grid-template-columns:repeat(4,1fr);gap:6px;align-items:center}
    .menu-item{text-decoration:none;color:var(--muted);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;min-width:0;height:100%}
    .menu-item svg{width:21px;height:21px;display:block}
    .menu-item span{font-size:11px;font-weight:600}
    .menu-item.ativo{color:var(--yellow)}
    .popup-overlay{position:fixed;inset:0;background:rgba(0,0,0,.72);display:none;align-items:center;justify-content:center;padding:18px;z-index:40}
    .popup-overlay.show{display:flex}
    .popup-box{width:100%;max-width:360px;background:#181818;border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:22px 18px;text-align:center;box-shadow:0 22px 70px rgba(0,0,0,.45)}
    .popup-icon{width:68px;height:68px;margin:0 auto 14px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(34,197,94,.16);border:1px solid rgba(34,197,94,.32);color:#7ef0a2;font-size:32px;font-weight:700}
    .popup-title{font-size:22px;font-weight:700;color:#fff;margin-bottom:8px}
    .popup-text{font-size:14px;line-height:1.6;color:rgba(255,255,255,.76);margin-bottom:16px}
    .popup-btn{width:100%;height:46px;border:none;border-radius:13px;background:linear-gradient(90deg,var(--red),#b8161d);color:#fff;font-size:15px;font-weight:700;cursor:pointer}
    @media (max-width:480px){.valor-rapido{grid-template-columns:repeat(2,1fr)} .item-sub{max-width:140px} .titulo{font-size:20px}}
  </style>
</head>
<body>
  <div class="app">
    <div class="conteudo">
      <header class="topo">
        <div class="logo"><img src="imagens/logo.png" alt="Logo"></div>
        <div class="saldo-area" aria-label="Saldo atual">
          <img src="imagens/carteira.png" alt="Carteira">
          <div class="saldo-valor" id="saldoValor">R$ 0,00</div>
        </div>
      </header>

      <div class="barra-topo"></div>

      <section class="card">
        <div class="titulo">Solicitar saque</div>
        <div class="subtitulo">Mesmo visual da sua inicial, com desconto automático do saldo e registro do saque no banco.</div>

        <div class="info-saldo">
          <div>
            <small>Saldo disponível para saque</small>
            <strong id="saldoDisponivel">R$ <?php echo number_format($saldoAtual, 2, ',', '.'); ?></strong>
            <?php 
            // Buscar bônus apenas para exibição de aviso
            $userB = db_fetch_one("SELECT saldo_bonus FROM usuarios WHERE id=? LIMIT 1", [$usuarioId]);
            $saldoBonus = (float)($userB['saldo_bonus'] ?? 0);
            if ($saldoBonus > 0): 
            ?>
            <div style="font-size: 11px; color: #a78bfa; margin-top: 5px;">
                + R$ <?php echo number_format($saldoBonus, 2, ',', '.'); ?> em bônus (não sacável)
            </div>
            <?php endif; ?>
          </div>
          <div class="badge"><?php echo h($nomeUsuario); ?></div>
        </div>

        <div class="form-grid">
          <?php if ($mensagem !== '' && $mensagemTipo !== 'sucesso'): ?>
            <div class="mensagem erro"><?php echo h($mensagem); ?></div>
          <?php endif; ?>

          <form method="post" autocomplete="off">
            <div class="valor-area">
              <div class="campo">
                <label for="valor">Valor do saque</label>
                <input class="input" type="text" name="valor" id="valor" placeholder="Ex: 50,00" inputmode="decimal" value="<?php echo h($_POST['valor'] ?? ''); ?>">
              </div>

              <div class="valor-rapido">
                <button type="button" class="valor-btn" data-valor="20">R$ 20</button>
                <button type="button" class="valor-btn" data-valor="50">R$ 50</button>
                <button type="button" class="valor-btn" data-valor="100">R$ 100</button>
                <button type="button" class="valor-btn" data-valor="200">R$ 200</button>
              </div>
            </div>

            <div class="campo" style="margin-top:12px;">
              <label for="tipo_chave">Tipo de chave PIX</label>
              <select class="select" name="tipo_chave" id="tipo_chave">
                <?php $tipoAtual = strtolower((string)($_POST['tipo_chave'] ?? 'cpf')); ?>
                <option value="cpf" <?php echo $tipoAtual === 'cpf' ? 'selected' : ''; ?>>CPF</option>
                <option value="email" <?php echo $tipoAtual === 'email' ? 'selected' : ''; ?>>E-mail</option>
                <option value="telefone" <?php echo $tipoAtual === 'telefone' ? 'selected' : ''; ?>>Telefone</option>
              </select>
            </div>

            <div class="campo" style="margin-top:12px;">
              <label for="chave_pix">Chave PIX</label>
              <input class="input" type="text" name="chave_pix" id="chave_pix" placeholder="Digite sua chave" value="<?php echo h($_POST['chave_pix'] ?? ''); ?>">
            </div>

            <div class="dica" style="margin-top:10px; margin-bottom:14px;">
              Valor mínimo de saque: <strong>R$ <?php echo number_format($valorMinimoSaque, 2, ',', '.'); ?></strong>.<br>
              Ao solicitar, o valor sai do seu saldo na hora e o pedido fica com status <strong>pendente</strong>.
            </div>

            <button class="btn-sacar" type="submit">SOLICITAR SAQUE</button>
          </form>
        </div>
      </section>

      <section class="card">
        <div class="historico-titulo">
          <span>Últimos saques</span>
          <span class="badge">Histórico</span>
        </div>

        <div class="lista">
          <?php if (!$ultimosSaques): ?>
            <div class="vazio">Nenhum saque encontrado até agora.</div>
          <?php else: ?>
            <?php foreach ($ultimosSaques as $saque): ?>
              <?php
                $status = strtolower((string)($saque['status'] ?? 'pendente'));
                $timestamp = strtotime((string)($saque['created_at'] ?? 'now'));
                $timestampAjustado = $timestamp !== false ? ($timestamp - 3 * 3600) : time();
              ?>
              <div class="item">
                <div class="item-esq">
                  <div class="item-topo"><?php echo strtoupper(h($saque['tipo_chave'] ?? '')); ?></div>
                  <div class="item-sub"><?php echo h($saque['chave_pix'] ?? ''); ?></div>
                  <div class="item-sub"><?php echo h(date('d/m/Y H:i', $timestampAjustado)); ?></div>
                </div>
                <div class="item-dir">
                  <div class="item-valor">R$ <?php echo number_format((float)($saque['valor'] ?? 0), 2, ',', '.'); ?></div>
                  <span class="status <?php echo h($status); ?>"><?php echo h($status); ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </section>
    </div>
  </div>

  <nav class="menu-inferior">
    <div class="menu-grid">
      <a href="inicial.php" class="menu-item">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 10.5 12 4l9 6.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 9.5V19h12V9.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>Início</span>
      </a>

      <a href="depositar.php" class="menu-item">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7.5C4 6.12 5.12 5 6.5 5h11C18.88 5 20 6.12 20 7.5v9c0 1.38-1.12 2.5-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z" stroke="currentColor" stroke-width="1.8"/><path d="M15 12h3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M6.5 8.5h7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span>Depositar</span>
      </a>

      <a href="sacar.php" class="menu-item ativo">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8.5C4 7.12 5.12 6 6.5 6h11C18.88 6 20 7.12 20 8.5v7c0 1.38-1.12 2.5-2.5 2.5h-11A2.5 2.5 0 0 1 4 15.5v-7Z" stroke="currentColor" stroke-width="1.8"/><path d="M8 12h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span>Sacar</span>
      </a>

      <a href="perfil.php" class="menu-item">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 12a3.75 3.75 0 1 0 0-7.5A3.75 3.75 0 0 0 12 12Z" stroke="currentColor" stroke-width="1.8"/><path d="M5 19c1.35-3.1 4.02-4.5 7-4.5S17.65 15.9 19 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span>Perfil</span>
      </a>
    </div>
  </nav>

  <div class="popup-overlay<?php echo $mostrarPopupSaque ? ' show' : ''; ?>" id="popupSaque">
    <div class="popup-box">
      <div class="popup-icon">✓</div>
      <div class="popup-title">Saque solicitado</div>
      <div class="popup-text"><?php echo h($mensagem !== '' ? $mensagem : 'Seu saque foi enviado com sucesso.'); ?></div>
      <button type="button" class="popup-btn" id="fecharPopupSaque">OK, ENTENDI</button>
    </div>
  </div>

  <script>
    (function(){
      const saldoFinal = <?php echo json_encode((float)$saldoAtual); ?>;
      const saldoValor = document.getElementById('saldoValor');
      const saldoDisponivel = document.getElementById('saldoDisponivel');
      const valorInput = document.getElementById('valor');
      const tipoChave = document.getElementById('tipo_chave');
      const chavePix = document.getElementById('chave_pix');
      const popupSaque = document.getElementById('popupSaque');
      const fecharPopupSaque = document.getElementById('fecharPopupSaque');

      function formatarBRL(valor) {
        return valor.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
      }

      function atualizarSaldos() {
        saldoValor.textContent = formatarBRL(saldoFinal);
        saldoDisponivel.textContent = formatarBRL(saldoFinal);
      }

      function setPlaceholder() {
        const tipo = tipoChave.value;
        if (tipo === 'cpf') chavePix.placeholder = 'Digite o CPF';
        else if (tipo === 'email') chavePix.placeholder = 'Digite o e-mail';
        else chavePix.placeholder = 'Digite o telefone com DDD';
      }

      document.querySelectorAll('.valor-btn').forEach(function(btn){
        btn.addEventListener('click', function(){
          const valor = Number(this.dataset.valor || 0);
          valorInput.value = valor.toFixed(2).replace('.', ',');
          valorInput.focus();
        });
      });

      valorInput.addEventListener('input', function(){
        let v = this.value.replace(/[^^\d,]/g, '');
        v = v.replace(/[^\d,]/g, '');
        const parts = v.split(',');
        if (parts.length > 2) v = parts[0] + ',' + parts.slice(1).join('');
        const partes = v.split(',');
        if (partes[1]) v = partes[0] + ',' + partes[1].slice(0, 2);
        this.value = v;
      });

      tipoChave.addEventListener('change', setPlaceholder);
      atualizarSaldos();
      setPlaceholder();

      if (fecharPopupSaque) {
        fecharPopupSaque.addEventListener('click', function(){
          popupSaque.classList.remove('show');
        });
      }

      if (popupSaque) {
        popupSaque.addEventListener('click', function(e){
          if (e.target === popupSaque) popupSaque.classList.remove('show');
        });
      }
    })();
  </script>
</body>
</html>
