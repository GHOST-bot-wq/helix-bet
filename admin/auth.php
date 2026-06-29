<?php
require_once dirname(__DIR__) . '/conexao.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function admin_pdo(): PDO {
    return getConnection();
}

function admin_h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function admin_is_logged(): bool {
    return !empty($_SESSION['codtec_admin_id']);
}

function admin_require_login(): void {
    if (!admin_is_logged()) {
        header('Location: login.php');
        exit;
    }
}

function admin_current_user(): ?array {
    if (!admin_is_logged()) {
        return null;
    }
    static $user = null;
    if ($user !== null) {
        return $user;
    }
    $st = admin_pdo()->prepare("SELECT * FROM codtec_admin_users WHERE id=? AND status='ativo' LIMIT 1");
    $st->execute([(int)$_SESSION['codtec_admin_id']]);
    $user = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    return $user;
}

function admin_flash_set(string $key, string $value): void {
    $_SESSION['codtec_flash'][$key] = $value;
}

function admin_flash_get(string $key): string {
    if (!isset($_SESSION['codtec_flash'][$key])) {
        return '';
    }
    $v = (string)$_SESSION['codtec_flash'][$key];
    unset($_SESSION['codtec_flash'][$key]);
    return $v;
}

function admin_fetch_one(string $sql, array $params = []): ?array {
    $st = admin_pdo()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function admin_fetch_all(string $sql, array $params = []): array {
    $st = admin_pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function admin_scalar(string $sql, array $params = [], $default = 0) {
    $st = admin_pdo()->prepare($sql);
    $st->execute($params);
    $value = $st->fetchColumn();
    return $value === false || $value === null ? $default : $value;
}

function admin_money($value): string {
    return 'R$ ' . number_format((float)$value, 2, ',', '.');
}

function admin_status_badge(string $status): string {
    $s = strtolower(trim($status));
    if (in_array($s, ['aprovado','approved','paid','pago','completo','success','confirmado'])) return 'ok';
    if (in_array($s, ['pendente','pending','processing','novo'])) return 'wait';
    return 'bad';
}

function admin_table_exists(string $table): bool {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    $st = admin_pdo()->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$table]);
    $cache[$table] = ((int)$st->fetchColumn()) > 0;
    return $cache[$table];
}

function admin_column_exists(string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (isset($cache[$key])) return $cache[$key];
    $st = admin_pdo()->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    $st->execute([$table, $column]);
    $cache[$key] = ((int)$st->fetchColumn()) > 0;
    return $cache[$key];
}

function admin_save_config(string $key, string $value): bool {
    $pdo = admin_pdo();
    $exists = admin_fetch_one("SELECT chave FROM config WHERE chave = ? LIMIT 1", [$key]);
    if ($exists) {
        return (bool)$pdo->prepare("UPDATE config SET valor=? WHERE chave=?")->execute([$value, $key]);
    }
    return (bool)$pdo->prepare("INSERT INTO config (chave, valor) VALUES (?, ?)")->execute([$key, $value]);
}

function admin_get_config(string $key, string $default = ''): string {
    return (string)getConfig($key, $default);
}

function admin_update_file_value(string $filePath, string $pattern, string $replacement): bool {
    if (!file_exists($filePath)) return false;
    $content = file_get_contents($filePath);
    if ($content === false) return false;
    $updated = preg_replace($pattern, $replacement, $content, 1);
    if ($updated === null || $updated === $content) return false;
    return file_put_contents($filePath, $updated) !== false;
}

function admin_handle_upload(string $field, string $targetFilename, string $targetDir = 'imagens'): bool {
    if (empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        return false;
    }
    $tmp = $_FILES[$field]['tmp_name'];
    $dir = dirname(__DIR__) . '/' . $targetDir;
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return move_uploaded_file($tmp, $dir . '/' . $targetFilename);
}

function admin_datetime_local(?string $value): string {
    if (!$value) return '-';
    try {
        $dt = new DateTime($value);
        $dt->modify('-3 hours');
        return $dt->format('d/m/Y H:i');
    } catch (Throwable $e) {
        return (string)$value;
    }
}
?>
