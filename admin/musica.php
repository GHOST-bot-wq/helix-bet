<?php
require_once __DIR__ . '/auth.php';
$pageTitle = 'Música e SEO';
$currentPage = 'musica';

// Processar Atualização de Música
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_musica'])) {
    $volume = (float)($_POST['bgm_volume'] ?? 30);
    admin_save_config('bgm_volume', (string)($volume / 100)); // Salvar como 0.0 a 1.0

    $bgmList = [];
    for ($i = 1; $i <= 5; $i++) {
        $fieldName = "bgm_file_$i";
        $currentFile = admin_get_config("bgm_file_$i", "");
        
        if (!empty($_FILES[$fieldName]['name'])) {
            $ext = pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION);
            if (strtolower($ext) === 'mp3') {
                $filename = "bgm_$i.mp3";
                if (admin_handle_upload($fieldName, $filename, 'musicas')) {
                    $currentFile = $filename;
                    admin_save_config("bgm_file_$i", $filename);
                }
            }
        }
        if (!empty($currentFile)) {
            $bgmList[] = $currentFile;
        }
    }
    admin_save_config('bgm_list', implode(',', $bgmList));
    
    admin_flash_set('ok', 'Configurações de música atualizadas!');
    header("Location: musica.php");
    exit;
}

// Processar Atualização de SEO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_seo'])) {
    admin_save_config('seo_title', $_POST['seo_title'] ?? '');
    admin_save_config('seo_description', $_POST['seo_description'] ?? '');
    admin_save_config('seo_keywords', $_POST['seo_keywords'] ?? '');
    
    if (!empty($_FILES['og_image']['name'])) {
        $filename = 'og_image.jpg';
        if (admin_handle_upload('og_image', $filename, 'imagens')) {
            admin_save_config('og_image', $filename);
        } else {
            admin_flash_set('bad', 'Erro ao fazer upload da imagem de redes sociais. Verifique permissões da pasta imagens.');
        }
    }


    admin_flash_set('ok', 'Configurações de SEO atualizadas!');
    header("Location: musica.php");
    exit;
}

// Buscar configs
$bgmVolume = (int)(admin_get_config('bgm_volume', '0.3') * 100);
$seoTitle = admin_get_config('seo_title', 'Helix Jump - Gire e Ganhe');
$seoDesc = admin_get_config('seo_description', 'Jogue Helix Jump e ganhe dinheiro real via PIX.');
$seoKeys = admin_get_config('seo_keywords', 'helix jump, ganhar dinheiro, jogo, pix');
$ogImage = admin_get_config('og_image', 'og_image.jpg');

include __DIR__ . '/partials/header.php'; ?>

<div class="row">
    <!-- Configurações de Música -->
    <div class="card">
        <h3 class="section-title">Música de Fundo (BGM)</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="field" style="margin-bottom: 20px;">
                <label>Volume da Música (0-100%)</label>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <input type="range" name="bgm_volume" min="0" max="100" value="<?php echo $bgmVolume; ?>" style="flex: 1;">
                    <span id="volValue"><?php echo $bgmVolume; ?>%</span>
                </div>
            </div>

            <div class="field-group" style="background: rgba(0,0,0,0.05); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 10px; font-weight: bold;">Arquivos de Música (MP3)</label>
                <?php for ($i = 1; $i <= 5; $i++): 
                    $file = admin_get_config("bgm_file_$i", "");
                ?>
                <div style="margin-bottom: 10px; display: flex; align-items: center; gap: 10px; font-size: 13px;">
                    <span style="width: 70px;">Faixa <?php echo $i; ?>:</span>
                    <input type="file" name="bgm_file_<?php echo $i; ?>" accept=".mp3" style="font-size: 11px;">
                    <?php if ($file): ?>
                        <span class="badge ok">Carregado: <?php echo $file; ?></span>
                    <?php else: ?>
                        <span class="badge bad">Vazio</span>
                    <?php endif; ?>
                </div>
                <?php endfor; ?>
            </div>

            <div class="actions">
                <button type="submit" name="salvar_musica" class="btn">Salvar Música</button>
            </div>
        </form>
    </div>

    <!-- Configurações de SEO -->
    <div class="card">
        <h3 class="section-title">SEO e Meta Tags</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="field">
                <label>Título da Página (Meta Title)</label>
                <input type="text" name="seo_title" value="<?php echo admin_h($seoTitle); ?>">
            </div>

            <div class="field">
                <label>Descrição (Meta Description)</label>
                <textarea name="seo_description" rows="3" style="width: 100%; padding: 10px; border-radius: 4px; border: 1px solid #ddd;"><?php echo admin_h($seoDesc); ?></textarea>
            </div>

            <div class="field">
                <label>Palavras-chave (Keywords)</label>
                <input type="text" name="seo_keywords" value="<?php echo admin_h($seoKeys); ?>">
            </div>

            <div class="field">
                <label>Imagem para Redes Sociais (OG Image)</label>
                <input type="file" name="og_image" accept="image/*">
                <?php 
                $localPath = dirname(__DIR__) . '/imagens/' . $ogImage;
                if ($ogImage && file_exists($localPath)): ?>
                    <div style="margin-top: 10px;">
                        <img src="../imagens/<?php echo $ogImage; ?>?v=<?php echo filemtime($localPath); ?>" style="height: 80px; border-radius: 4px; border: 1px solid #ddd; display: block; margin-bottom: 5px;">
                        <span class="badge ok">Imagem Atual: <?php echo $ogImage; ?></span>
                    </div>
                <?php else: ?>
                    <div style="margin-top: 10px;">
                        <span class="badge bad">Nenhuma imagem de compartilhamento encontrada no servidor</span>
                        <p style="font-size: 11px; color: #666; margin-top: 5px;">Os aplicativos (WhatsApp/Telegram) precisam dessa imagem para mostrar uma prévia do site.</p>
                    </div>
                <?php endif; ?>

            </div>

            <div class="actions">
                <button type="submit" name="salvar_seo" class="btn">Salvar SEO</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelector('input[name="bgm_volume"]').addEventListener('input', function(e) {
    document.getElementById('volValue').textContent = e.target.value + '%';
});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
