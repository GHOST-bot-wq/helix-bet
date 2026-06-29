<?php
require_once 'conexao.php';

requireLogin();

$usuario = getUsuarioLogado();
if (!$usuario) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    redirect('index.php');
}

$multiplicadorMeta = getConfig('multiplicador_meta', '5');
$depositoValor1 = getConfig('deposito_valor_1', '10');
$depositoValor2 = getConfig('deposito_valor_2', '20');
$depositoValor3 = getConfig('deposito_valor_3', '30');
$depositoValor4 = getConfig('deposito_valor_4', '50');
$depositoMinimo = getConfig('deposito_minimo', '10.00');

$usuarioId = (int)($usuario['id'] ?? 0);
$userB = get_balance_local($usuarioId);
$saldoAtual = $userB['saldo'];
$saldoBonus = $userB['bonus'];
$nomeUsuario = (string)($usuario['nome'] ?? 'Usuário');

/* ===== DEPÓSITO / GATEWAY ===== */
$GATEWAY_BASE = 'https://ggpixapi.com';
$GATEWAY_CREATE_URL = rtrim($GATEWAY_BASE, '/') . '/api/v1/pix/in';
// Endpoint de status e GET com path-param: anexar /{transactionId} na chamada.
$GATEWAY_STATUS_URL = rtrim($GATEWAY_BASE, '/') . '/api/v1/transactions';
$DEPOSIT_PRESETS = [(float)$depositoValor1, (float)$depositoValor2, (float)$depositoValor3, (float)$depositoValor4];
$DEPOSIT_MIN = (float)$depositoMinimo;
$DEPOSIT_MAX = 50000.00;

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

function payment_debug_log(string $message): void {
    $dir = __DIR__ . '/_logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    @file_put_contents($dir . '/payment_debug_' . date('Y-m-d') . '.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
}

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
        payment_debug_log('db_fetch_one error: ' . $e->getMessage() . ' | sql=' . $sql);
    }

    return null;
}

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
        payment_debug_log('db_execute error: ' . $e->getMessage() . ' | sql=' . $sql);
    }

    return false;
}

function db_begin(): bool {
    $db = app_db();
    try {
        if ($db instanceof PDO) return $db->beginTransaction();
        if ($db instanceof mysqli) return $db->begin_transaction();
    } catch (Throwable $e) {
        payment_debug_log('db_begin error: ' . $e->getMessage());
    }
    return false;
}
function db_commit(): bool {
    $db = app_db();
    try {
        if ($db instanceof PDO) return $db->commit();
        if ($db instanceof mysqli) return $db->commit();
    } catch (Throwable $e) {
        payment_debug_log('db_commit error: ' . $e->getMessage());
    }
    return false;
}
function db_rollback(): bool {
    $db = app_db();
    try {
        if ($db instanceof PDO && $db->inTransaction()) return $db->rollBack();
        if ($db instanceof mysqli) return $db->rollback();
    } catch (Throwable $e) {
        payment_debug_log('db_rollback error: ' . $e->getMessage());
    }
    return false;
}

function load_gateway_credentials_local(): array {
    $row = db_fetch_one("SELECT client_id FROM gateway_settings ORDER BY id ASC LIMIT 1");
    return [
        'client_id' => (string)($row['client_id'] ?? ''),
    ];
}

if (!function_exists('cpfRandom')) {
    function cpfRandom(): string {
        do {
            $n = [];
            for ($i = 0; $i < 9; $i++) { $n[$i] = rand(0, 9); }
        } while (count(array_unique($n)) === 1);

        $d1 = $n[8]*2 + $n[7]*3 + $n[6]*4 + $n[5]*5 + $n[4]*6 + $n[3]*7 + $n[2]*8 + $n[1]*9 + $n[0]*10;
        $d1 = 11 - ($d1 % 11);
        if ($d1 >= 10) $d1 = 0;

        $d2 = $d1*2 + $n[8]*3 + $n[7]*4 + $n[6]*5 + $n[5]*6 + $n[4]*7 + $n[3]*8 + $n[2]*9 + $n[1]*10 + $n[0]*11;
        $d2 = 11 - ($d2 % 11);
        if ($d2 >= 10) $d2 = 0;

        return implode('', $n) . $d1 . $d2;
    }
}

function get_balance_local(int $userId): array {
    $row = db_fetch_one("SELECT saldo, saldo_bonus FROM usuarios WHERE id=? LIMIT 1", [$userId]);
    return [
        'saldo' => (float)($row['saldo'] ?? 0),
        'bonus' => (float)($row['saldo_bonus'] ?? 0)
    ];
}


function load_payment_local(int $userId, string $externalId): ?array {
    return db_fetch_one("SELECT * FROM payments WHERE user_id=? AND external_id=? LIMIT 1", [$userId, $externalId]);
}

function load_last_recoverable_payment_local(int $userId): ?array {
    return db_fetch_one("SELECT * FROM payments WHERE user_id=? AND (credited=0 OR UPPER(COALESCE(status,'')) IN ('COMPLETO','PAID','APPROVED','CONFIRMED','SUCCESS','PAGO','PENDENTE','PENDING')) ORDER BY id DESC LIMIT 1", [$userId]);
}

function credit_payment_if_needed_local(string $externalId): array {
    if (!db_begin()) {
        return [false, 0.0];
    }

    try {
        $pay = db_fetch_one("SELECT id, user_id, amount, status, credited FROM payments WHERE external_id=? LIMIT 1", [$externalId]);
        if (!$pay) {
            db_commit();
            return [false, 0.0];
        }

        $status = strtoupper((string)($pay['status'] ?? ''));
        $approved = in_array($status, ['COMPLETO','COMPLETE','PAID','APPROVED','CONFIRMED','SUCCESS','PAGO'], true);
        if (!$approved || (int)($pay['credited'] ?? 0) === 1) {
            $bal = get_balance_local((int)$pay['user_id']);
            db_commit();
            return [false, $bal];
        }

        $uid = (int)$pay['user_id'];
        $amt = (float)$pay['amount'];

        db_execute("UPDATE usuarios SET saldo = saldo + ? WHERE id=?", [$amt, $uid]);
        db_execute("UPDATE payments SET credited=1, updated_at=NOW() WHERE id=?", [(int)$pay['id']]);

        // Lógica de Bônus de Primeiro Depósito
        $countPrev = (int)db_scalar("SELECT COUNT(*) FROM payments WHERE user_id=? AND credited=1 AND id <> ?", [$uid, (int)$pay['id']], 0);
        if ($countPrev === 0) {
            $valorBonus = (float)getConfig('valor_bonus_primeiro_deposito', '0');
            if ($valorBonus > 0) {
                db_execute("UPDATE usuarios SET saldo_bonus = saldo_bonus + ? WHERE id=?", [$valorBonus, $uid]);
                db_execute("INSERT INTO transacoes (usuario_id, tipo, valor, saldo_anterior, saldo_posterior, descricao) VALUES (?, 'bonus', ?, 0, ?, 'Bonus de Primeiro Deposito')", [$uid, $valorBonus, $valorBonus]);
            }
        }

        $bal = get_balance_local($uid);

        db_commit();

        if (file_exists(__DIR__ . '/indicacao_helpers.php')) {
            require_once __DIR__ . '/indicacao_helpers.php';
            if (function_exists('processarComissoesIndicacao')) {
                processarComissoesIndicacao(app_db(), $externalId);
            }
        }

        return [true, $bal];
    } catch (Throwable $e) {
        db_rollback();
        payment_debug_log('credit_payment_if_needed_local error: ' . $e->getMessage());
        return [false, 0.0];
    }
}

function resolve_gateway_status_from_payload_local(array $payload): string {
    $candidates = [
        $payload['status'] ?? null,
        $payload['transactionState'] ?? null,
        $payload['data']['status'] ?? null,
        $payload['data']['transactionState'] ?? null,
        $payload['payment']['status'] ?? null,
        $payload['payment']['transactionState'] ?? null,
    ];
    foreach ($candidates as $value) {
        if (is_string($value) && trim($value) !== '') {
            return strtoupper(trim($value));
        }
    }
    return 'PENDENTE';
}

function refresh_payment_status_from_gateway_local(array $payment): array {
    global $GATEWAY_STATUS_URL;

    $externalId = (string)($payment['external_id'] ?? '');
    if ($externalId === '') return $payment;

    $creds = load_gateway_credentials_local();
    if ($creds['client_id'] === '') {
        return $payment;
    }

    $transactionId = (string)($payment['gateway_transaction_id'] ?? '');
    if ($transactionId === '') {
        credit_payment_if_needed_local($externalId);
        return load_payment_local((int)($payment['user_id'] ?? 0), $externalId) ?: $payment;
    }

    $url = rtrim($GATEWAY_STATUS_URL, '/') . '/' . rawurlencode($transactionId);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'X-API-Key: ' . $creds['client_id'],
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    $res = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    payment_debug_log('inicial.php check_payment http=' . $http . ' external_id=' . $externalId . ' tx=' . $transactionId . ' body=' . substr((string)$res, 0, 800) . ($err ? ' curl_error=' . $err : ''));

    $json = json_decode((string)$res, true);
    if ($http < 400 && is_array($json)) {
        $newStatus = resolve_gateway_status_from_payload_local($json);
        if ($newStatus !== '') {
            db_execute("UPDATE payments SET status=?, updated_at=NOW() WHERE external_id=? AND UPPER(COALESCE(status,'')) NOT IN ('CANCELADO','CANCELED','CANCELLED')", [$newStatus, $externalId]);
        }
    }

    credit_payment_if_needed_local($externalId);
    return load_payment_local((int)($payment['user_id'] ?? 0), $externalId) ?: $payment;
}

function create_gateway_payment_local(int $userId, string $username, string $amount, array &$errorOut): ?array {
    global $GATEWAY_CREATE_URL;

    $creds = load_gateway_credentials_local();
    if ($creds['client_id'] === '') {
        $errorOut[] = 'API Key do gateway nao configurada no banco.';
        return null;
    }

    $externalId = 'pedido_' . time() . '_' . $userId . '_' . mt_rand(100, 999);
    $description = 'Deposito do usuario ' . $username;

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $selfPath = strtok($_SERVER['REQUEST_URI'] ?? '/inicial.php', '?');
    $selfUrl = $scheme . '://' . $host . $selfPath;

    if (!db_execute("INSERT INTO payments (user_id, external_id, amount, status, description, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())", [$userId, $externalId, $amount, 'PENDENTE', $description])) {
        $errorOut[] = 'Não foi possível criar o pagamento.';
        return null;
    }

    $amountCents = (int) round(((float)$amount) * 100);

    $payload = [
        'amountCents'   => $amountCents,
        'description'   => $description,
        'payerName'     => $username !== '' ? $username : 'Cliente',
        'payerDocument' => cpfRandom(),
        'externalId'    => $externalId,
        'webhookUrl'    => $selfUrl,
    ];

    $ch = curl_init($GATEWAY_CREATE_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-API-Key: ' . $creds['client_id'],
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    $res = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    payment_debug_log('inicial.php create_payment http=' . $http . ' body=' . substr((string)$res, 0, 800) . ($err ? ' curl_error=' . $err : ''));

    $j = json_decode((string)$res, true);
    if ($http >= 400 || !is_array($j) || empty($j['id']) || empty($j['pixCopyPaste'])) {
        $errorOut[] = 'Gateway erro: ' . (is_string($res) ? $res : 'resposta inválida');
        return null;
    }

    $pixCode    = (string)$j['pixCopyPaste'];
    $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($pixCode);

    db_execute(
        "UPDATE payments SET gateway_transaction_id=?, status=?, qrcode_url=?, pix_code=?, updated_at=NOW() WHERE external_id=?",
        [
            $j['id'] ?? null,
            isset($j['status']) ? strtoupper((string)$j['status']) : 'PENDENTE',
            $qrImageUrl,
            $pixCode,
            $externalId,
        ]
    );

    return load_payment_local($userId, $externalId);
}

function cancel_payment_local(int $userId, string $externalId): bool {
    return db_execute("UPDATE payments SET status='CANCELADO', updated_at=NOW() WHERE user_id=? AND external_id=? AND COALESCE(credited,0)=0", [$userId, $externalId]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array((string)($_POST['ajax_action'] ?? ''), ['create_pix', 'check_payment', 'cancel_payment'], true)) {
    header('Content-Type: application/json; charset=utf-8');

    if ($usuarioId <= 0) {
        echo json_encode(['ok' => false, 'message' => 'Faça login para gerar PIX']);
        exit;
    }

    $action = (string)$_POST['ajax_action'];

    if ($action === 'create_pix') {
        $amountRaw = str_replace(',', '.', preg_replace('/[^0-9,\.]/', '', (string)($_POST['amount'] ?? '')));
        $amountNum = (float)$amountRaw;
        $amount = number_format($amountNum, 2, '.', '');

        if ($amountNum < $DEPOSIT_MIN || $amountNum > $DEPOSIT_MAX) {
            echo json_encode(['ok' => false, 'message' => 'Valor inválido']);
            exit;
        }

        $lastPayment = load_last_recoverable_payment_local($usuarioId);
        if ($lastPayment) {
            $lastPayment = refresh_payment_status_from_gateway_local($lastPayment);
            $lastStatus = strtoupper((string)($lastPayment['status'] ?? ''));
            if (in_array($lastStatus, ['PENDENTE', 'PENDING'], true)) {
                $lastAmount = number_format((float)($lastPayment['amount'] ?? 0), 2, '.', '');
                if ($lastAmount === $amount) {
                    echo json_encode([
                        'ok' => true,
                        'message' => 'PIX já existente',
                        'payment' => [
                            'external_id' => $lastPayment['external_id'] ?? '',
                            'status' => $lastPayment['status'] ?? 'PENDENTE',
                            'amount' => $lastPayment['amount'] ?? $amount,
                            'qrcode_url' => $lastPayment['qrcode_url'] ?? '',
                            'pix_code' => $lastPayment['pix_code'] ?? '',
                            'created_at' => $lastPayment['created_at'] ?? date('Y-m-d H:i:s'),
                        ]
                    ]);
                    exit;
                }
            }
        }


        $errs = [];
        $pay = create_gateway_payment_local($usuarioId, $nomeUsuario, $amount, $errs);
        if (!$pay) {
            echo json_encode(['ok' => false, 'message' => $errs[0] ?? 'Erro ao gerar PIX']);
            exit;
        }

        echo json_encode([
            'ok' => true,
            'message' => 'PIX gerado',
            'payment' => [
                'external_id' => $pay['external_id'] ?? '',
                'status' => $pay['status'] ?? 'PENDENTE',
                'amount' => $pay['amount'] ?? $amount,
                'qrcode_url' => $pay['qrcode_url'] ?? '',
                'pix_code' => $pay['pix_code'] ?? '',
                'created_at' => $pay['created_at'] ?? date('Y-m-d H:i:s'),
            ]
        ]);
        exit;
    }

    if ($action === 'check_payment') {
        $externalId = trim((string)($_POST['external_id'] ?? ''));
        if ($externalId === '') {
            echo json_encode(['ok' => false, 'message' => 'Pagamento inválido']);
            exit;
        }

        $pay = load_payment_local($usuarioId, $externalId);
        if (!$pay) {
            echo json_encode(['ok' => false, 'message' => 'Pagamento não encontrado']);
            exit;
        }

        $pay = refresh_payment_status_from_gateway_local($pay);
        [, $newBalance] = credit_payment_if_needed_local($externalId);

        $userB = get_balance_local($usuarioId);
        echo json_encode([
            'ok' => true,
            'status' => $pay['status'] ?? 'PENDENTE',
            'new_balance' => $userB['saldo'],
            'new_bonus' => $userB['bonus'],
            'payment' => [
                'external_id' => $pay['external_id'] ?? '',
                'status' => $pay['status'] ?? 'PENDENTE',
                'amount' => $pay['amount'] ?? '0.00',
                'qrcode_url' => $pay['qrcode_url'] ?? '',
                'pix_code' => $pay['pix_code'] ?? '',
                'created_at' => $pay['created_at'] ?? date('Y-m-d H:i:s'),
            ]
        ]);
        exit;
    }

    if ($action === 'cancel_payment') {
        $externalId = trim((string)($_POST['external_id'] ?? ''));
        if ($externalId === '') {
            echo json_encode(['ok' => false, 'message' => 'Pagamento inválido']);
            exit;
        }

        $pay = load_payment_local($usuarioId, $externalId);
        if (!$pay) {
            echo json_encode(['ok' => false, 'message' => 'Pagamento não encontrado']);
            exit;
        }

        $status = strtoupper((string)($pay['status'] ?? ''));
        if (in_array($status, ['COMPLETO','COMPLETE','PAID','APPROVED','CONFIRMED','SUCCESS','PAGO'], true)) {
            echo json_encode(['ok' => false, 'message' => 'Pagamento já aprovado']);
            exit;
        }

        if (!cancel_payment_local($usuarioId, $externalId)) {
            echo json_encode(['ok' => false, 'message' => 'Não foi possível cancelar']);
            exit;
        }

        echo json_encode(['ok' => true, 'message' => 'QR Code cancelado']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  
  <?php
  $seoTitle = getConfig('seo_title', 'Helix Jump - Gire e Ganhe');
  $seoDesc = getConfig('seo_description', 'Jogue Helix Jump e transforme suas habilidades em dinheiro real.');
  $seoKeys = getConfig('seo_keywords', 'helix jump, ganhar dinheiro, jogo, pix');
  $ogImage = getConfig('og_image', 'og_image.jpg');
  ?>

  <title><?php echo $seoTitle; ?></title>
  <meta name="description" content="<?php echo $seoDesc; ?>">
  <meta name="keywords" content="<?php echo $seoKeys; ?>">

  <?php
  $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
  ?>
  <!-- Open Graph / Social Media -->
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?php echo $seoTitle; ?>">
  <meta property="og:description" content="<?php echo $seoDesc; ?>">
  <meta property="og:image" content="<?php echo $baseUrl; ?>/imagens/<?php echo $ogImage; ?>">
  <meta property="og:url" content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>">

  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo $seoTitle; ?>">
  <meta name="twitter:description" content="<?php echo $seoDesc; ?>">
  <meta name="twitter:image" content="<?php echo $baseUrl; ?>/imagens/<?php echo $ogImage; ?>">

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
      --ticker-speed: 22s;
    }
    *{margin:0;padding:0;box-sizing:border-box;-webkit-tap-highlight-color:transparent}
    html, body{width:100%;height:100%;overflow:hidden;background:var(--bg);font-family:Arial, Helvetica, sans-serif;touch-action:manipulation}
    body{color:var(--text);position:relative}
    body::before{content:"";position:fixed;inset:0;background:linear-gradient(rgba(35,35,35,.80), rgba(35,35,35,.80)), url("imagens/fundo.png") center center / cover no-repeat;z-index:0;pointer-events:none}
    .app{position:relative;z-index:1;width:100%;height:100dvh;overflow:hidden;display:flex;flex-direction:column;padding:calc(14px + var(--safe-top)) 14px calc(var(--menu-h) + 12px + var(--safe-bottom)) 14px}
    .conteudo{width:100%;max-width:var(--container-w);margin:0 auto;display:flex;flex-direction:column;min-height:0;flex:1}
    .topo{display:flex;align-items:center;justify-content:space-between;gap:14px;min-height:58px;flex-shrink:0}
    .logo{display:flex;align-items:center;min-width:0;flex:1}
    .logo img{display:block;width:auto;height:50px;max-width:100%;object-fit:contain}
    .saldo-area{display:flex;align-items:center;gap:8px;cursor:pointer;user-select:none;flex-shrink:0}
    .saldo-area img{width:28px;height:28px;object-fit:contain;flex-shrink:0}
    .saldo-valor{font-size:21px;font-weight:300;color:var(--white);line-height:1;white-space:nowrap}
    .barra-topo{width:100%;height:6px;margin-top:10px;border-radius:999px;background:linear-gradient(90deg, var(--red) 0%, var(--yellow) 55%, rgba(255,255,255,.18) 100%);flex-shrink:0}
    .slider-wrap{margin-top:16px;width:100%;flex-shrink:0}
    .slider{width:100%;overflow:hidden;border-radius:14px;position:relative;background:transparent;touch-action:pan-x}
    .slides{display:flex;width:200%;transition:transform .45s ease;will-change:transform}
    .slide{width:50%;flex:0 0 50%;user-select:none;display:flex;align-items:center;justify-content:center}
    .slide img{display:block;width:100%;height:auto;max-height:210px;object-fit:contain;border-radius:14px;pointer-events:none;background:transparent}
    .meta-box{margin-top:14px;width:100%;min-height:44px;border-radius:12px;border:1px solid var(--line-2);background:rgba(255,255,255,.05);display:flex;align-items:center;justify-content:center;padding:0 14px;font-size:14px;font-weight:300;color:var(--white);letter-spacing:.2px;text-align:center;flex-shrink:0}
    .aposta{margin-top:12px;display:flex;flex-direction:column;gap:10px;flex-shrink:0}
    .valor-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;align-items:center}
    .valor-input{width:100%;height:46px;border:none;outline:none;border-radius:12px;padding:0 14px;font-size:15px;font-weight:400;color:var(--white);background:rgba(255,255,255,.06);border:1px solid rgba(245,197,66,.16);appearance:none;-webkit-appearance:none;-moz-appearance:textfield}
    .valor-input::placeholder{color:rgba(255,255,255,.46)}
    .valor-input::-webkit-outer-spin-button,.valor-input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
    .valores{display:flex;gap:6px;flex-wrap:nowrap}
    .valor-btn{height:38px;min-width:40px;padding:0 10px;border:none;outline:none;border-radius:10px;background:rgba(217,31,38,.95);color:#fff;font-size:12px;font-weight:700;cursor:pointer;transition:transform .15s ease, opacity .15s ease}
    .valor-btn:active{transform:scale(.97);opacity:.92}
    .btn-jogar{width:100%;height:46px;border:none;outline:none;border-radius:13px;background:linear-gradient(90deg, var(--red), #b8161d);color:var(--white);font-size:15px;font-weight:700;letter-spacing:.3px;cursor:pointer;transition:transform .15s ease, opacity .15s ease}
    .btn-jogar:active{transform:scale(.985);opacity:.94}
    .btn-jogar:disabled{opacity:0.5;cursor:not-allowed}
    .ganhadores{margin-top:14px;flex:1;min-height:0;display:flex;flex-direction:column}
    .ganhadores-titulo{display:flex;align-items:center;gap:8px;font-size:16px;font-weight:300;color:var(--white);margin-bottom:10px;letter-spacing:.2px;flex-shrink:0}
    .ganhadores-titulo img{width:18px;height:18px;object-fit:contain;flex-shrink:0}
    .ganhadores-box{position:relative;flex:1;min-height:160px;overflow:hidden;border-radius:14px;background:rgba(255,255,255,.04);border:1px solid var(--line)}
    .ticker{position:absolute;inset:0;overflow:hidden}
    .ganhadores-lista{position:absolute;left:0;right:0;top:0;display:flex;flex-direction:column;padding:8px;will-change:transform;animation:tickerMove var(--ticker-speed) linear infinite}
    .ganhador-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 8px;border-bottom:1px solid rgba(255,255,255,.06);min-height:64px;background:rgba(255,255,255,.02);border-radius:10px;margin-bottom:6px}
    .ganhador-esq{display:flex;align-items:center;gap:10px;min-width:0;flex:1}
    .ganhador-foto{width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0;border:1px solid rgba(255,255,255,.10);background:#222}
    .ganhador-info{min-width:0;display:flex;flex-direction:column;gap:3px}
    .ganhador-nome{font-size:14px;font-weight:300;color:var(--white);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .ganhador-msg{font-size:12px;font-weight:300;color:rgba(255,255,255,.70);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .ganhador-dir{display:flex;flex-direction:column;align-items:flex-end;gap:3px;flex-shrink:0;padding-left:8px}
    .ganhador-valor{font-size:15px;font-weight:300;color:var(--yellow);line-height:1;white-space:nowrap}
    .ganhador-status{font-size:12px;font-weight:300;color:#62d86d;line-height:1;white-space:nowrap}
    @keyframes tickerMove{0%{transform:translateY(0)}100%{transform:translateY(-50%)}}
    .menu-inferior{position:fixed;left:0;right:0;bottom:0;z-index:5;height:calc(var(--menu-h) + var(--safe-bottom));padding:8px 12px calc(8px + var(--safe-bottom));background:#121212;border-top:1px solid var(--line)}
    .menu-grid{height:100%;width:100%;max-width:var(--container-w);margin:0 auto;display:grid;grid-template-columns:repeat(4, 1fr);gap:6px;align-items:center}
    .menu-item{background:none;border:none;text-decoration:none;color:var(--muted);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;min-width:0;height:100%;cursor:pointer}
    .menu-item svg{width:21px;height:21px;display:block}
    .menu-item span{font-size:11px;font-weight:600}
    .menu-item.ativo{color:var(--yellow)}
    .erro-msg{background:rgba(239, 68, 68, 0.2);border:1px solid rgba(239, 68, 68, 0.3);border-radius:10px;padding:10px 14px;color:#fca5a5;font-size:13px;text-align:center;margin-bottom:10px;display:none}
    .erro-msg.show{display:block}
    .deposit-modal{position:fixed;inset:0;background:rgba(0,0,0,.72);display:none;align-items:center;justify-content:center;z-index:90;padding:18px}
    .deposit-modal.show{display:flex}
    .deposit-box{width:min(100%, 420px);max-height:min(90dvh, 760px);overflow:auto;border-radius:18px;border:1px solid rgba(255,255,255,.10);background:linear-gradient(180deg, rgba(255,255,255,.08), rgba(255,255,255,.04));backdrop-filter:blur(12px);box-shadow:0 20px 60px rgba(0,0,0,.45);padding:16px}
    .deposit-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}
    .deposit-title{font-size:18px;font-weight:700;color:#fff}
    .deposit-close{width:38px;height:38px;border:none;border-radius:12px;background:rgba(255,255,255,.08);color:#fff;font-size:20px;cursor:pointer}
    .deposit-sub{font-size:12px;color:rgba(255,255,255,.65);margin-bottom:12px}
    .deposit-quick{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:12px}
    .deposit-amount-btn{height:46px;border:none;border-radius:12px;background:rgba(217,31,38,.95);color:#fff;font-size:15px;font-weight:700;cursor:pointer}
    .deposit-amount-btn.active{outline:2px solid var(--yellow);background:linear-gradient(90deg, var(--red), #b8161d)}
    .deposit-custom-wrap{display:flex;align-items:center;gap:10px;height:48px;border-radius:12px;background:rgba(255,255,255,.06);border:1px solid rgba(245,197,66,.16);padding:0 14px;margin-bottom:12px}
    .deposit-custom-prefix{font-size:15px;font-weight:700;color:#fff}
    .deposit-custom-input{flex:1;background:transparent;border:none;outline:none;color:#fff;font-size:15px}
    .deposit-action{width:100%;height:46px;border:none;border-radius:13px;background:linear-gradient(90deg, var(--red), #b8161d);color:#fff;font-size:15px;font-weight:700;cursor:pointer}
    .deposit-action:disabled{opacity:.55;cursor:not-allowed}
    .deposit-status{display:none;margin-top:10px;padding:10px 12px;border-radius:10px;font-size:13px;text-align:center}
    .deposit-status.show{display:block}
    .deposit-status.error{background:rgba(239,68,68,.16);border:1px solid rgba(239,68,68,.30);color:#fca5a5}
    .deposit-status.success{background:rgba(34,197,94,.14);border:1px solid rgba(34,197,94,.28);color:#a7f3d0}
    .pix-panel{display:none;margin-top:12px;padding:14px;border-radius:14px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08)}
    .pix-panel.show{display:block}
    .pix-panel-title{font-size:13px;font-weight:700;color:#fff;margin-bottom:10px;text-align:center}
    .pix-amount{font-size:24px;font-weight:700;color:var(--yellow);text-align:center;margin-bottom:12px}
    .pix-qr-wrap{display:flex;justify-content:center;align-items:center;padding:10px;background:#fff;border-radius:12px;margin-bottom:12px}
    .pix-qr-wrap img{max-width:220px;width:100%;aspect-ratio:1/1;object-fit:contain}
    .pix-copy{width:100%;min-height:90px;resize:none;border:none;outline:none;border-radius:12px;padding:12px;background:rgba(255,255,255,.08);color:#fff;font-size:12px;margin-bottom:10px}
    .pix-buttons{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .pix-btn2{height:44px;border:none;border-radius:12px;font-size:14px;font-weight:700;cursor:pointer}
    .pix-copy-btn{background:#e6aa52;color:#fff}
    .pix-cancel-btn{background:#d84b4b;color:#fff}
    .pix-note{font-size:12px;color:rgba(255,255,255,.65);text-align:center;margin-top:10px}
    .approve-modal{position:fixed;inset:0;background:rgba(0,0,0,.72);display:none;align-items:center;justify-content:center;z-index:120;padding:20px}
    .approve-modal.show{display:flex}
    .approve-box{width:min(92vw,360px);background:#111;border:1px solid rgba(255,255,255,.08);border-radius:18px;padding:20px;color:#fff;text-align:center}
    .approve-check{width:52px;height:52px;border-radius:50%;background:#10a840;display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;font-weight:700;margin:0 auto 12px}
    .approve-title{font-size:18px;font-weight:700;margin-bottom:6px}
    .approve-desc{font-size:14px;color:rgba(255,255,255,.72)}
    @media (min-width: 900px){:root{--container-w:700px}.app{padding-top:18px;padding-left:18px;padding-right:18px}.topo{min-height:56px}.logo img{height:52px}.saldo-area img{width:28px;height:28px}.saldo-valor{font-size:20px}.slider-wrap{margin-top:14px}.slide img{max-height:200px}.meta-box{min-height:42px;font-size:13px}.aposta{margin-top:10px}.valor-input{height:42px;font-size:14px}.valor-btn{height:36px;min-width:64px;padding:0 10px;font-size:12px}.btn-jogar{height:44px;font-size:14px}.ganhadores-titulo{font-size:15px}.ganhadores-titulo img{width:17px;height:17px}.ganhadores-box{min-height:180px}.ganhador-foto{width:38px;height:38px}.ganhador-nome{font-size:13px}.ganhador-msg{font-size:11px}.ganhador-valor{font-size:14px}.ganhador-status{font-size:11px}.menu-item span{font-size:11px}}
  </style>
</head>
<body>
  <div class="app">
    <div class="conteudo">
      <header class="topo">
        <div class="logo"><img src="imagens/logo.png" alt="Logo"></div>
        <div class="header-right" style="display:flex; align-items:center; gap:8px;">
            <div class="bonus-area" id="bonusContainer" style="<?php echo ($userB['bonus'] > 0) ? 'display:flex;' : 'display:none;'; ?> align-items:center; gap:5px; background: rgba(139,92,246,0.15); border: 1px solid rgba(139,92,246,0.3); border-radius: 8px; padding: 4px 8px; cursor:default;">
                <img src="imagens/bonus_card.png" alt="Bonus" style="width:18px; height:18px; object-fit:contain;" onerror="this.src='https://cdn-icons-png.flaticon.com/512/6145/6145262.png'">
                <span id="bonusValorText" style="font-size: 14px; font-weight: 700; color: #a78bfa; white-space: nowrap;">R$ <?php echo number_format($userB['bonus'], 2, ',', '.'); ?></span>
            </div>
            
            <div class="saldo-area" id="saldoArea" aria-label="Saldo">
              <img src="imagens/carteira.png" alt="Carteira">
              <div class="saldo-valor" id="saldoValor">R$ <?php echo number_format($userB['saldo'], 2, ',', '.'); ?></div>
            </div>
        </div>

      </header>


      <div class="barra-topo"></div>

      <section class="slider-wrap">
        <div class="slider" id="slider">
          <div class="slides" id="slides">
            <div class="slide"><img src="imagens/banner.jpg" alt="Banner 1"></div>
            <div class="slide"><img src="imagens/banner1.jpg" alt="Banner 2"></div>
          </div>
        </div>
      </section>

      <div class="meta-box">Partida multiplicador meta <?php echo h($multiplicadorMeta); ?>x</div>

      <section class="aposta">
        <div class="erro-msg" id="erroMsg"></div>
        <div class="valor-row">
          <input type="number" min="<?php echo (float)$depositoMinimo; ?>" step="0.01" inputmode="decimal" class="valor-input" id="valor" placeholder="Digite o valor" autocomplete="off" value="">
          <div class="valores">
            <button type="button" class="valor-btn" data-valor="<?php echo h($depositoValor1); ?>">R$ <?php echo h($depositoValor1); ?></button>
            <button type="button" class="valor-btn" data-valor="<?php echo h($depositoValor2); ?>">R$ <?php echo h($depositoValor2); ?></button>
            <button type="button" class="valor-btn" data-valor="<?php echo h($depositoValor3); ?>">R$ <?php echo h($depositoValor3); ?></button>
            <button type="button" class="valor-btn" data-valor="<?php echo h($depositoValor4); ?>">R$ <?php echo h($depositoValor4); ?></button>
          </div>
        </div>
        <div style="font-size:12px; color:rgba(255,255,255,0.6); margin-top:4px; margin-left:4px;">
          Aposta mínima R$ <?php echo number_format((float)$depositoMinimo, 2, ',', '.'); ?>
        </div>
        <button type="button" class="btn-jogar" style="margin-top:10px;" id="btnJogar">INICIAR JOGO</button>
      </section>

      <section class="ganhadores">
        <div class="ganhadores-titulo"><img src="imagens/fogo.png" alt="Fogo"><span>Top ganhadores</span></div>
        <div class="ganhadores-box"><div class="ticker"><div class="ganhadores-lista" id="ganhadoresLista"></div></div></div>
      </section>
    </div>
  </div>

  <nav class="menu-inferior">
    <div class="menu-grid">
      <button type="button" class="menu-item" id="btnAbrirDeposito">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7.5C4 6.12 5.12 5 6.5 5h11C18.88 5 20 6.12 20 7.5v9c0 1.38-1.12 2.5-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z" stroke="currentColor" stroke-width="1.8"/><path d="M15 12h3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M6.5 8.5h7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span>Depositar</span>
      </button>
      <a href="sacar.php" class="menu-item"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8.5C4 7.12 5.12 6 6.5 6h11C18.88 6 20 7.12 20 8.5v7c0 1.38-1.12 2.5-2.5 2.5h-11A2.5 2.5 0 0 1 4 15.5v-7Z" stroke="currentColor" stroke-width="1.8"/><path d="M8 12h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><span>Sacar</span></a>
      <a href="indicar.php" class="menu-item"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4v10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m8.5 7.5 3.5-3.5 3.5 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 15.5v1A2.5 2.5 0 0 0 7.5 19h9a2.5 2.5 0 0 0 2.5-2.5v-1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><span>Indicar</span></a>
      <a href="perfil.php" class="menu-item"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 12a3.75 3.75 0 1 0 0-7.5A3.75 3.75 0 0 0 12 12Z" stroke="currentColor" stroke-width="1.8"/><path d="M5 19c1.35-3.1 4.02-4.5 7-4.5S17.65 15.9 19 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><span>Perfil</span></a>
    </div>
  </nav>

  <div class="deposit-modal" id="depositModal">
    <div class="deposit-box">
      <div class="deposit-head">
        <div class="deposit-title">Gerar depósito</div>
        <button type="button" class="deposit-close" id="depositClose">×</button>
      </div>
      <div class="deposit-sub">Escolha um valor ou digite manualmente.</div>

      <div class="deposit-quick" id="depositQuick">
        <?php foreach ($DEPOSIT_PRESETS as $preset): ?>
          <button type="button" class="deposit-amount-btn" data-value="<?php echo (int)$preset; ?>">R$ <?php echo (int)$preset; ?></button>
        <?php endforeach; ?>
      </div>

      <div class="deposit-custom-wrap">
        <div class="deposit-custom-prefix">R$</div>
        <input type="text" id="depositAmountInput" class="deposit-custom-input" placeholder="Digite o valor" inputmode="decimal" autocomplete="off">
      </div>

      <button type="button" class="deposit-action" id="depositActionBtn">GERAR PIX</button>
      <button type="button" class="deposit-action" id="btnPixExistente" style="display:none; background: #1a3a2f; margin-top: 10px; border: 1px solid #2d5a45;">PIX JÁ EXISTENTE</button>
      <div class="deposit-status" id="depositStatus"></div>

      <div class="pix-panel" id="pixPanel">
        <div class="pix-panel-title">Pague com PIX</div>
        <div class="pix-amount" id="pixAmountText">R$ 0,00</div>
        <div class="pix-qr-wrap"><img id="pixQrImage" src="" alt="QR Code"></div>
        <textarea id="pixCodeArea" class="pix-copy" readonly></textarea>
        <div class="pix-buttons">
          <button type="button" class="pix-btn2 pix-copy-btn" id="copyPixBtn">COPIAR</button>
          <button type="button" class="pix-btn2 pix-cancel-btn" id="cancelPixBtn">CANCELAR</button>
        </div>
        <div class="pix-note">O saldo será atualizado automaticamente quando o pagamento for aprovado.</div>
      </div>
    </div>
  </div>

  <div class="approve-modal" id="approveModal">
    <div class="approve-box">
      <div class="approve-check">✓</div>
      <div class="approve-title">Pagamento aprovado</div>
      <div class="approve-desc">Seu saldo foi atualizado com sucesso.</div>
    </div>
  </div>

  <script>
    (function () {
      let saldoFinal = <?php echo json_encode($saldoAtual); ?>;
      const saldoArea = document.getElementById('saldoArea');
      const saldoValor = document.getElementById('saldoValor');
      const valorInput = document.getElementById('valor');
      const erroMsg = document.getElementById('erroMsg');
      let animandoSaldo = false;

      function formatarBRL(valor) {
        return Number(valor || 0).toLocaleString('pt-BR', { style:'currency', currency:'BRL' });
      }
      function mostrarErro(msg) {
        erroMsg.textContent = msg;
        erroMsg.classList.add('show');
        setTimeout(() => erroMsg.classList.remove('show'), 3000);
      }
      function animarSaldo() {
        if (animandoSaldo) return;
        animandoSaldo = true;
        const duracao = 1200;
        const inicio = performance.now();
        saldoValor.textContent = formatarBRL(0);
        function frame(agora) {
          const progresso = Math.min((agora - inicio) / duracao, 1);
          const eased = 1 - Math.pow(1 - progresso, 3);
          saldoValor.textContent = formatarBRL(saldoFinal * eased);
          if (progresso < 1) requestAnimationFrame(frame);
          else { saldoValor.textContent = formatarBRL(saldoFinal); animandoSaldo = false; }
        }
        requestAnimationFrame(frame);
      }
      animarSaldo();
      saldoArea.addEventListener('click', animarSaldo);

      document.querySelectorAll('.valor-btn').forEach(function(btn){
        btn.addEventListener('click', function(){ valorInput.value = this.dataset.valor; valorInput.focus(); });
      });
      valorInput.addEventListener('input', function () {
        this.value = this.value.replace(',', '.').replace(/[^0-9.]/g, '');
        const partes = this.value.split('.');
        if (partes.length > 2) this.value = partes[0] + '.' + partes.slice(1).join('');
      });
      valorInput.addEventListener('blur', function () {
        if (this.value === '') return;
        const n = parseFloat(this.value);
        const minDep = <?php echo (float)$depositoMinimo; ?>;
        if (isNaN(n) || n < minDep) {
          this.value = minDep.toFixed(2);
          mostrarErro('O valor mínimo é R$ ' + minDep.toFixed(2).replace('.', ','));
        }
      });

      const slides = document.getElementById('slides');
      const totalSlides = 2;
      let index = 0, autoTimer = null, startX = 0, currentX = 0, isDragging = false;
      function atualizarSlider() { slides.style.transform = 'translateX(-' + (index * 50) + '%)'; }
      function proximoSlide() { index = (index + 1) % totalSlides; atualizarSlider(); }
      function iniciarAuto() { clearInterval(autoTimer); autoTimer = setInterval(proximoSlide, 3500); }
      function pararAuto() { clearInterval(autoTimer); }
      const slider = document.getElementById('slider');
      slider.addEventListener('touchstart', function(e){ if (!e.touches.length) return; isDragging = true; startX = e.touches[0].clientX; currentX = startX; pararAuto(); }, { passive:true });
      slider.addEventListener('touchmove', function(e){ if (!isDragging || !e.touches.length) return; currentX = e.touches[0].clientX; }, { passive:true });
      slider.addEventListener('touchend', function(){ if (!isDragging) return; const diff = currentX - startX; if (Math.abs(diff) > 40) index = diff < 0 ? (index + 1) % totalSlides : (index - 1 + totalSlides) % totalSlides; atualizarSlider(); isDragging = false; iniciarAuto(); });
      slider.addEventListener('mousedown', function(e){ isDragging = true; startX = e.clientX; currentX = startX; pararAuto(); });
      window.addEventListener('mousemove', function(e){ if (!isDragging) return; currentX = e.clientX; });
      window.addEventListener('mouseup', function(){ if (!isDragging) return; const diff = currentX - startX; if (Math.abs(diff) > 40) index = diff < 0 ? (index + 1) % totalSlides : (index - 1 + totalSlides) % totalSlides; atualizarSlider(); isDragging = false; iniciarAuto(); });
      atualizarSlider(); iniciarAuto();

      document.getElementById('btnJogar').addEventListener('click', function () {
        let valor = valorInput.value.trim().replace(',', '.');
        if (valor === '') { valorInput.focus(); return; }
        valor = parseFloat(valor);
        const minDep = <?php echo (float)$depositoMinimo; ?>;
        if (isNaN(valor) || valor < minDep) {
          valorInput.value = minDep.toFixed(2);
          mostrarErro('O valor mínimo para jogar é R$ ' + minDep.toFixed(2).replace('.', ','));
          valorInput.focus();
          return;
        }
        if (valor > saldoFinal) { mostrarErro('Saldo insuficiente. Deposite mais para jogar.'); return; }
        window.location.href = 'game.php?valor=' + encodeURIComponent(valor);
      });

      const fakesDoBanco = <?php
        try {
            $fakes = db_fetch_all("SELECT nome, imagem FROM ganhadores_fake");
        } catch (Exception $e) {
            $fakes = [];
        }
        $jsFakes = [];
        foreach ($fakes as $f) {
            $jsFakes[] = [
                'nome' => $f['nome'],
                'foto' => 'imagens/' . $f['imagem']
            ];
        }
        echo json_encode($jsFakes);
      ?>;
      
      console.log('Ganhadores carregados:', fakesDoBanco.length);

      function gerarGanhador() {
        if (fakesDoBanco.length === 0) return null;
        
        const item = fakesDoBanco[Math.floor(Math.random() * fakesDoBanco.length)];
        const valor = (Math.random() * 390 + 10).toFixed(2).replace('.', ',');
        return { nome: item.nome, msg:'Jogou e um valor aleatório de 10 a 400', valor, foto: item.foto };
      }
      function criarItemGanhador(g) {
        if (!g) return null;
        const div = document.createElement('div');
        div.className = 'ganhador-item';
        
        // Lógica robusta para tentar .jpg, .png e depois fallback
        const imgTag = document.createElement('img');
        imgTag.className = 'ganhador-foto';
        imgTag.src = g.foto;
        imgTag.alt = '';
        imgTag.onerror = function() {
            if (!this.src.includes('.jpg') && !this.src.includes('.png')) {
                this.src = g.foto + '.jpg';
            } else if (this.src.includes('.jpg') && !this.src.includes('.png')) {
                this.src = g.foto + '.png';
            } else {
                this.src = 'https://i.pravatar.cc/100?img=' + Math.floor(Math.random() * 70);
            }
        };

        const esq = document.createElement('div');
        esq.className = 'ganhador-esq';
        esq.appendChild(imgTag);
        
        const info = document.createElement('div');
        info.className = 'ganhador-info';
        info.innerHTML = '<div class="ganhador-nome">' + g.nome + '</div><div class="ganhador-msg">' + g.msg + '</div>';
        esq.appendChild(info);

        div.appendChild(esq);
        div.innerHTML += '<div class="ganhador-dir"><div class="ganhador-valor">R$ ' + g.valor + '</div><div class="ganhador-status">Ganhou</div></div>';
        
        return div;
      }
      (function initGanhadores() {
        const lista = document.getElementById('ganhadoresLista');
        if (fakesDoBanco.length === 0) {
            lista.parentElement.parentElement.style.display = 'none'; // Esconde a seção se não houver dados
            return;
        }
        const qtd = 12;
        for (let i = 0; i < qtd * 2; i++) {
            const item = criarItemGanhador(gerarGanhador());
            if (item) lista.appendChild(item);
        }
      })();

      const depositModal = document.getElementById('depositModal');
      const btnAbrirDeposito = document.getElementById('btnAbrirDeposito');
      const depositClose = document.getElementById('depositClose');
      const depositAmountInput = document.getElementById('depositAmountInput');
      const depositActionBtn = document.getElementById('depositActionBtn');
      const btnPixExistente = document.getElementById('btnPixExistente');
      const depositStatus = document.getElementById('depositStatus');
      const pixPanel = document.getElementById('pixPanel');
      const pixAmountText = document.getElementById('pixAmountText');
      const pixQrImage = document.getElementById('pixQrImage');
      const pixCodeArea = document.getElementById('pixCodeArea');
      const copyPixBtn = document.getElementById('copyPixBtn');
      const cancelPixBtn = document.getElementById('cancelPixBtn');
      const approveModal = document.getElementById('approveModal');
      const presetBtns = document.querySelectorAll('.deposit-amount-btn');
      let currentPayment = null;
      let checkTimer = null;

      function showDepositStatus(msg, type) {
        depositStatus.textContent = msg;
        depositStatus.className = 'deposit-status show ' + (type || 'error');
      }
      function hideDepositStatus() {
        depositStatus.className = 'deposit-status';
        depositStatus.textContent = '';
      }
      function openDeposit() { 
        hideDepositStatus();
        pixPanel.classList.remove('show'); // Esconde o painel PIX ao abrir o modal
        depositModal.classList.add('show'); 
        
        // Verifica se tem PIX salvo no momento de abrir
        const s = localStorage.getItem('helix_pending_pix');
        if (s && !pixPanel.classList.contains('show')) {
            btnPixExistente.style.display = 'block';
        } else {
            btnPixExistente.style.display = 'none';
        }
      }
      function closeDeposit() { depositModal.classList.remove('show'); }
      function normalizeAmount(v) {
        v = String(v || '').replace(',', '.').replace(/[^0-9.]/g, '');
        const p = v.split('.');
        if (p.length > 2) v = p[0] + '.' + p.slice(1).join('');
        return v;
      }
      function selectedAmount() {
        const n = parseFloat(normalizeAmount(depositAmountInput.value));
        return isNaN(n) ? 0 : n;
      }
      function setSelectedPreset(value) {
        presetBtns.forEach(btn => btn.classList.toggle('active', Number(btn.dataset.value) === Number(value)));
      }
      function resetPixPanel() {
        pixPanel.classList.remove('show');
        pixAmountText.textContent = 'R$ 0,00';
        pixQrImage.src = '';
        pixCodeArea.value = '';
        currentPayment = null;
        localStorage.removeItem('helix_pending_pix');
        clearInterval(checkTimer);
        btnPixExistente.style.display = 'none';
      }
      function startCheckLoop() {
        clearInterval(checkTimer);
        if (!currentPayment || !currentPayment.external_id) return;
        checkTimer = setInterval(checkPayment, 5000);
      }
      function renderPayment(payment) {
        currentPayment = payment;
        localStorage.setItem('helix_pending_pix', JSON.stringify(payment));
        pixAmountText.textContent = formatarBRL(payment.amount || 0);
        pixQrImage.src = payment.qrcode_url || '';
        pixCodeArea.value = payment.pix_code || '';
        pixPanel.classList.add('show');
        btnPixExistente.style.display = 'none'; // Oculta o botão se o painel já está visível
        startCheckLoop();
      }
      async function postAjax(data) {
        const fd = new FormData();
        Object.keys(data).forEach(k => fd.append(k, data[k]));
        const res = await fetch(window.location.href, { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} });
        return res.json();
      }
      async function createPix() {
        const amount = selectedAmount();
        if (amount < <?php echo json_encode($DEPOSIT_MIN); ?>) { showDepositStatus('Valor mínimo R$ <?php echo number_format($DEPOSIT_MIN, 2, ',', '.'); ?>', 'error'); return; }
        depositActionBtn.disabled = true;
        hideDepositStatus();
        try {
          const json = await postAjax({ ajax_action:'create_pix', amount:String(amount) });
          if (!json.ok) { showDepositStatus(json.message || 'Erro ao gerar PIX', 'error'); return; }
          showDepositStatus(json.message || 'PIX gerado', 'success');
          renderPayment(json.payment || {});
        } catch (e) {
          showDepositStatus('Erro ao gerar PIX', 'error');
        } finally {
          depositActionBtn.disabled = false;
        }
      }
      async function checkPayment() {
        if (!currentPayment || !currentPayment.external_id) return;
        try {
          const json = await postAjax({ ajax_action:'check_payment', external_id:currentPayment.external_id });
          if (!json.ok) return;
          currentPayment = json.payment || currentPayment;
          const st = String(json.status || '').toUpperCase();
          if (['COMPLETO','COMPLETE','PAID','APPROVED','CONFIRMED','SUCCESS','PAGO'].includes(st)) {
            clearInterval(checkTimer);
            localStorage.removeItem('helix_pending_pix');
            if (typeof json.new_balance !== 'undefined') {
              saldoFinal = parseFloat(json.new_balance) || saldoFinal;
              animarSaldo();
            }
            if (typeof json.new_bonus !== 'undefined' && parseFloat(json.new_bonus) > 0) {
              const bCont = document.getElementById('bonusContainer');
              const bText = document.getElementById('bonusValorText');
              if (bCont && bText) {
                bText.textContent = formatarBRL(parseFloat(json.new_bonus));
                bCont.style.display = 'flex';
              }
            }

            approveModal.classList.add('show');
            setTimeout(() => approveModal.classList.remove('show'), 2200);
            setTimeout(() => { closeDeposit(); resetPixPanel(); hideDepositStatus(); }, 900);
          }
        } catch (e) {}
      }
      async function cancelPix() {
        if (!currentPayment || !currentPayment.external_id) { resetPixPanel(); return; }
        try {
          const json = await postAjax({ ajax_action:'cancel_payment', external_id:currentPayment.external_id });
          if (json.ok) {
            showDepositStatus('QR Code cancelado', 'success');
            resetPixPanel();
          } else {
            showDepositStatus(json.message || 'Erro ao cancelar', 'error');
          }
        } catch (e) {
          showDepositStatus('Erro ao cancelar', 'error');
        }
      }

      btnAbrirDeposito.addEventListener('click', openDeposit);
      depositClose.addEventListener('click', closeDeposit);
      depositModal.addEventListener('click', function(e){ if (e.target === depositModal) closeDeposit(); });
      depositAmountInput.addEventListener('input', function(){ this.value = normalizeAmount(this.value); setSelectedPreset(Number(this.value)); });
      presetBtns.forEach(btn => btn.addEventListener('click', function(){ depositAmountInput.value = this.dataset.value; setSelectedPreset(this.dataset.value); }));
      depositActionBtn.addEventListener('click', createPix);
      btnPixExistente.addEventListener('click', function() {
          const saved = localStorage.getItem('helix_pending_pix');
          if (saved) {
              try {
                  const p = JSON.parse(saved);
                  if (p && p.external_id) renderPayment(p);
              } catch (e) {}
          }
      });
      copyPixBtn.addEventListener('click', async function(){ if (!pixCodeArea.value) return; try { await navigator.clipboard.writeText(pixCodeArea.value); showDepositStatus('Código PIX copiado', 'success'); } catch(e) {} });
      cancelPixBtn.addEventListener('click', cancelPix);

      const saved = localStorage.getItem('helix_pending_pix');
      if (saved) {
        try {
          const payment = JSON.parse(saved);
          if (payment && payment.external_id) {
              currentPayment = payment;
              startCheckLoop();
          }
        } catch (e) {}
      }
    })();

  </script>
</body>
</html>
