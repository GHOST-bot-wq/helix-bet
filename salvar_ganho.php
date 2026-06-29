<?php
require_once 'conexao.php';

header('Content-Type: application/json');

// Verificar se é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Metodo invalido']);
    exit;
}

// Obter dados JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Dados invalidos']);
    exit;
}

$partidaId = intval($input['partida_id'] ?? 0);
$valorGanho = floatval($input['valor_ganho'] ?? 0);
$obstaculos = intval($input['obstaculos'] ?? 0);
$resultado = $input['resultado'] ?? 'vitoria';

// Verificar se usuario esta logado
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Usuario nao logado']);
    exit;
}

$usuarioId = $_SESSION['usuario_id'];

try {
    $pdo = getConnection();
    
    // Verificar se a partida pertence ao usuario
    $stmt = $pdo->prepare("SELECT * FROM partidas WHERE id = ? AND usuario_id = ? AND resultado = 'em_andamento'");
    $stmt->execute([$partidaId, $usuarioId]);
    $partida = $stmt->fetch();
    
    if (!$partida) {
        echo json_encode(['success' => false, 'error' => 'Partida nao encontrada']);
        exit;
    }
    
    // Finalizar partida
    finalizarPartida($partidaId, $valorGanho, $obstaculos, $resultado);
    
    // Se ganhou, adicionar saldo
    if ($resultado === 'vitoria' && $valorGanho > 0) {
        atualizarSaldo($usuarioId, $valorGanho, 'ganho', 'Ganho em partida #' . $partidaId);
    }
    
    echo json_encode(['success' => true, 'valor_ganho' => $valorGanho]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Erro ao salvar: ' . $e->getMessage()]);
}
?>
