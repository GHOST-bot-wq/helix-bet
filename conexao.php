<?php
/**
 * HELIX JUMP - Arquivo de Conexão com o Banco de Dados
 */

// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'dbname');
define('DB_USER', 'usuario');
define('DB_PASS', 'senha');
define('DB_CHARSET', 'utf8mb4');

// Conexão PDO
function getConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // Migração Automática - Saldo de Bônus
            $pdo->exec("ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS saldo_bonus DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER saldo");
            
        } catch (PDOException $e) {
            die("Erro de conexão: " . $e->getMessage());
        }
    }
    
    return $pdo;
}


// Função para buscar múltiplos registros
function db_fetch_all($sql, $params = []) {
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function db_scalar($sql, $params = [], $default = null) {
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() ?? $default;
    } catch (Exception $e) {
        return $default;
    }
}


// Função para buscar configuração do sistema
function getConfig($chave, $padrao = null) {
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT valor FROM config WHERE chave = ?");
        $stmt->execute([$chave]);
        $result = $stmt->fetch();
        return $result ? $result['valor'] : $padrao;
    } catch (Exception $e) {
        return $padrao;
    }
}

// Função para atualizar configuração
function setConfig($chave, $valor) {
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("UPDATE config SET valor = ? WHERE chave = ?");
        return $stmt->execute([$valor, $chave]);
    } catch (Exception $e) {
        return false;
    }
}

// Função para verificar se usuário está logado
function isLoggedIn() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
}

// Função para obter dados do usuário logado
function getUsuarioLogado() {
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ? AND status = 'ativo'");
        $stmt->execute([$_SESSION['usuario_id']]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}


// Função para atualizar saldo do usuário
function atualizarSaldo($usuario_id, $valor, $tipo, $descricao = '') {
    try {
        $pdo = getConnection();
        
        // Buscar saldo atual
        $stmt = $pdo->prepare("SELECT saldo, saldo_bonus FROM usuarios WHERE id = ?");
        $stmt->execute([$usuario_id]);
        $usuario = $stmt->fetch();
        
        if (!$usuario) {
            return false;
        }
        
        $saldo_anterior = (float)$usuario['saldo'];
        $bonus_anterior = (float)$usuario['saldo_bonus'];
        
        $novo_saldo = $saldo_anterior;
        $novo_bonus = $bonus_anterior;
        
        if ($valor < 0) {
            // Dedução (Aposta): Usar bônus primeiro
            $valor_abs = abs($valor);
            if ($novo_bonus >= $valor_abs) {
                $novo_bonus -= $valor_abs;
            } else {
                $restante = $valor_abs - $novo_bonus;
                $novo_bonus = 0;
                $novo_saldo -= $restante;
            }
        } else {
            // Ganho ou Depósito: Sempre vai para o saldo real (a menos que explicitamente bônus por fora)
            $novo_saldo += $valor;
        }
        
        // Atualizar ambos os saldos
        $stmt = $pdo->prepare("UPDATE usuarios SET saldo = ?, saldo_bonus = ? WHERE id = ?");
        $stmt->execute([$novo_saldo, $novo_bonus, $usuario_id]);
        
        // Registrar transação (baseada no saldo real para histórico)
        $stmt = $pdo->prepare("INSERT INTO transacoes (usuario_id, tipo, valor, saldo_anterior, saldo_posterior, descricao) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$usuario_id, $tipo, abs($valor), $saldo_anterior, $novo_saldo, $descricao]);
        
        return $novo_saldo + $novo_bonus; // Retorna total disponível para jogo
    } catch (Exception $e) {
        return false;
    }
}


// Função para registrar partida
function registrarPartida($usuario_id, $valor_inicial, $valor_meta, $tipo = 'real') {
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("INSERT INTO partidas (usuario_id, valor_inicial, valor_meta, tipo_partida) VALUES (?, ?, ?, ?)");
        $stmt->execute([$usuario_id, $valor_inicial, $valor_meta, $tipo]);
        return $pdo->lastInsertId();
    } catch (Exception $e) {
        return false;
    }
}

// Função para finalizar partida
function finalizarPartida($partida_id, $valor_ganho, $obstaculos, $resultado) {
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("UPDATE partidas SET valor_ganho = ?, obstaculos_passados = ?, resultado = ?, finalizada_at = NOW() WHERE id = ?");
        return $stmt->execute([$valor_ganho, $obstaculos, $resultado, $partida_id]);
    } catch (Exception $e) {
        return false;
    }
}

// Função para redirecionar
function redirect($url) {
    header("Location: $url");
    exit;
}

// Função para verificar autenticação e redirecionar se não logado
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('index.php');
    }
}
?>
