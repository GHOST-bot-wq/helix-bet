<?php
require_once 'conexao.php';

if (isLoggedIn()) {
    redirect('inicial.php');
}

$erro = '';

if (!empty($_GET['convite'])) {
    $_SESSION['convite_codigo'] = preg_replace('/[^A-Za-z0-9]/', '', (string)$_GET['convite']);
}

$conviteCodigo = $_SESSION['convite_codigo'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmar_senha = $_POST['confirmar_senha'] ?? '';

    if (empty($nome) || empty($telefone) || empty($senha)) {
        $erro = 'Preencha todos os campos';
    } elseif (strlen($nome) < 3) {
        $erro = 'Nome deve ter pelo menos 3 caracteres';
    } elseif (strlen($senha) < 6) {
        $erro = 'Senha deve ter pelo menos 6 caracteres';
    } elseif ($senha !== $confirmar_senha) {
        $erro = 'As senhas nao coincidem';
    } else {
        try {
            $pdo = getConnection();

            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE telefone = ?");
            $stmt->execute([$telefone]);

            if ($stmt->fetch()) {
                $erro = 'Este telefone ja esta cadastrado';
            } else {
                $indicadoPorId = null;
                if ($conviteCodigo !== '') {
                    $stRef = $pdo->prepare("SELECT id FROM usuarios WHERE codigo_indicacao=? LIMIT 1");
                    $stRef->execute([$conviteCodigo]);
                    $indicadoPorId = $stRef->fetchColumn() ?: null;
                }

                do {
                    $codigoIndicacao = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
                    $ck = $pdo->prepare("SELECT id FROM usuarios WHERE codigo_indicacao=? LIMIT 1");
                    $ck->execute([$codigoIndicacao]);
                    $existeCodigo = $ck->fetchColumn();
                } while ($existeCodigo);

                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO usuarios (nome, telefone, senha, nivel_jogo, codigo_indicacao, indicado_por_id, indicacao_n1_percent, indicacao_n2_percent) VALUES (?, ?, ?, 'medio', ?, ?, 30.00, 10.00)");
                $stmt->execute([$nome, $telefone, $senhaHash, $codigoIndicacao, $indicadoPorId]);

                $usuario_id = $pdo->lastInsertId();
                $_SESSION['usuario_id'] = $usuario_id;
                $_SESSION['usuario_nome'] = $nome;
                unset($_SESSION['convite_codigo']);

                redirect('inicial.php');
            }
        } catch (Exception $e) {
            $erro = 'Erro ao criar conta. Tente novamente.';
        }
    }
}
?>
