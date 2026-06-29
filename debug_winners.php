<?php
require_once 'conexao.php';

echo "<h1>Debug Ganhadores Fake</h1>";

try {
    $pdo = getConnection();
    echo "<p>Conexão com banco: OK</p>";
    
    // Verificar se tabela existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'ganhadores_fake'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        echo "<p style='color:green'>Tabela 'ganhadores_fake': EXISTE</p>";
        
        $count = $pdo->query("SELECT COUNT(*) FROM ganhadores_fake")->fetchColumn();
        echo "<p>Total de registros: $count</p>";
        
        if ($count > 0) {
            $data = db_fetch_all("SELECT * FROM ganhadores_fake");
            echo "<h3>Dados:</h3><pre>";
            print_r($data);
            echo "</pre>";
        } else {
            echo "<p style='color:orange'>AVISO: A tabela está vaziá! Adicione ganhadores no admin.</p>";
        }
    } else {
        echo "<p style='color:red'>ERRO: Tabela 'ganhadores_fake' NÃO ENCONTRADA!</p>";
        echo "<p>Por favor, execute o código SQL fornecido anteriormente.</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>Erro: " . $e->getMessage() . "</p>";
}
echo "<hr><p>Verifique também a pasta /imagens para ver se as fotos estão lá.</p>";
?>
