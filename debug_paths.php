<?php
require_once 'conexao.php';

echo "<h1>Diagnóstico de Caminhos</h1>";
echo "<p>Caminho atual (__FILE__): " . __FILE__ . "</p>";
echo "<p>Caminho da raiz esperado: " . dirname(__FILE__) . "</p>";

$targetDir = 'imagens';
$dir = dirname(__FILE__) . '/' . $targetDir;

echo "<p>Diretório de upload alvo: $dir</p>";
echo "<p>Existe? " . (is_dir($dir) ? "SIM" : "NÃO") . "</p>";
echo "<p>É gravável? " . (is_writable($dir) ? "SIM" : "NÃO") . "</p>";

echo "<h3>Configurações PHP:</h3>";
echo "<ul>";
echo "<li>upload_max_filesize: " . ini_get('upload_max_filesize') . "</li>";
echo "<li>post_max_size: " . ini_get('post_max_size') . "</li>";
echo "<li>upload_tmp_dir: " . ini_get('upload_tmp_dir') . "</li>";
echo "</ul>";

echo "<h3>Teste de Gravação:</h3>";
$testFile = $dir . '/test_write.txt';
if (@file_put_contents($testFile, 'teste')) {
    echo "<p style='color:green'>Sucesso ao gravar arquivo de teste!</p>";
    unlink($testFile);
} else {
    echo "<p style='color:red'>FALHA ao gravar arquivo de teste.</p>";
}
?>
