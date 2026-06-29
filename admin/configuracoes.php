<?php
require_once __DIR__ . '/auth.php';
$pageTitle = 'Editar site';
$currentPage = 'configuracoes';

$root = dirname(__DIR__);
$initialPath = $root . '/inicial.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['salvar_configs'])) {
            admin_save_config('multiplicador_meta', trim((string)($_POST['multiplicador_meta'] ?? '5')));
            admin_save_config('valor_teste_inicial', trim((string)($_POST['valor_teste_inicial'] ?? '3.00')));
            admin_save_config('valor_teste_meta', trim((string)($_POST['valor_teste_meta'] ?? '10.00')));
            admin_save_config('saque_minimo', trim((string)($_POST['saque_minimo'] ?? '20.00')));
            admin_save_config('deposito_valor_1', trim((string)($_POST['deposito_valor_1'] ?? '2')));
            admin_save_config('deposito_valor_2', trim((string)($_POST['deposito_valor_2'] ?? '5')));
            admin_save_config('deposito_valor_3', trim((string)($_POST['deposito_valor_3'] ?? '10')));
            admin_save_config('deposito_valor_4', trim((string)($_POST['deposito_valor_4'] ?? '20')));
            admin_save_config('deposito_minimo', trim((string)($_POST['deposito_minimo'] ?? '10.00')));

            $st = admin_pdo()->prepare("UPDATE gateway_settings SET client_id=? WHERE id=1");
            $st->execute([
                trim((string)($_POST['client_id'] ?? ''))
            ]);

            admin_flash_set('ok', 'Configurações salvas no banco.');
            header('Location: configuracoes.php');
            exit;
        }

        if (isset($_POST['salvar_visual'])) {
            if (file_exists($initialPath)) {
                admin_update_file_value($initialPath, '/(<img src="imagens\/)banner\.jpg(" alt="Banner 1">)/', '$1' . preg_quote(basename((string)($_POST['banner_1_nome'] ?? 'banner.jpg')), '/') . '$2');
                admin_update_file_value($initialPath, '/(<img src="imagens\/)banner1\.jpg(" alt="Banner 2">)/', '$1' . preg_quote(basename((string)($_POST['banner_2_nome'] ?? 'banner1.jpg')), '/') . '$2');
                admin_update_file_value($initialPath, '/(<img src="imagens\/)logo\.png(" alt="Logo">)/', '$1' . preg_quote(basename((string)($_POST['logo_nome'] ?? 'logo.png')), '/') . '$2');
            }
            admin_handle_upload('upload_logo', basename((string)($_POST['logo_nome'] ?? 'logo.png')));
            admin_handle_upload('upload_banner_1', basename((string)($_POST['banner_1_nome'] ?? 'banner.jpg')));
            admin_handle_upload('upload_banner_2', basename((string)($_POST['banner_2_nome'] ?? 'banner1.jpg')));
            admin_flash_set('ok', 'Visual do site atualizado.');
            header('Location: configuracoes.php');
            exit;
        }
    } catch (Throwable $e) {
        admin_flash_set('erro', 'Erro ao salvar as configurações.');
        header('Location: configuracoes.php');
        exit;
    }
}

$configs = [
    'multiplicador_meta' => admin_get_config('multiplicador_meta', '5'),
    'valor_teste_inicial' => admin_get_config('valor_teste_inicial', '3.00'),
    'valor_teste_meta' => admin_get_config('valor_teste_meta', '10.00'),
    'saque_minimo' => admin_get_config('saque_minimo', '20.00'),
    'deposito_valor_1' => admin_get_config('deposito_valor_1', '2'),
    'deposito_valor_2' => admin_get_config('deposito_valor_2', '5'),
    'deposito_valor_3' => admin_get_config('deposito_valor_3', '10'),
    'deposito_valor_4' => admin_get_config('deposito_valor_4', '20'),
    'deposito_minimo' => admin_get_config('deposito_minimo', '10.00'),
];
$gateway = admin_fetch_one("SELECT * FROM gateway_settings WHERE id=1 LIMIT 1") ?: ['client_id'=>''];

include __DIR__ . '/partials/header.php'; ?>
<div class="row">
  <div class="card">
    <h3 class="section-title">Configurações do sistema</h3>
    <form method="post">
      <div class="form-grid">
        <div class="field"><label>Multiplicador meta</label><input name="multiplicador_meta" value="<?php echo admin_h($configs['multiplicador_meta']); ?>"></div>
        <div class="field"><label>Saque mínimo</label><input name="saque_minimo" value="<?php echo admin_h($configs['saque_minimo']); ?>"></div>
        <div class="field"><label>Aposta mínima</label><input name="deposito_minimo" value="<?php echo admin_h($configs['deposito_minimo']); ?>"></div>
        <div class="field"><label>Valor teste inicial</label><input name="valor_teste_inicial" value="<?php echo admin_h($configs['valor_teste_inicial']); ?>"></div>
        <div class="field"><label>Valor teste meta</label><input name="valor_teste_meta" value="<?php echo admin_h($configs['valor_teste_meta']); ?>"></div>
        <div class="field"><label>Depósito rápido 1</label><input name="deposito_valor_1" value="<?php echo admin_h($configs['deposito_valor_1']); ?>"></div>
        <div class="field"><label>Depósito rápido 2</label><input name="deposito_valor_2" value="<?php echo admin_h($configs['deposito_valor_2']); ?>"></div>
        <div class="field"><label>Depósito rápido 3</label><input name="deposito_valor_3" value="<?php echo admin_h($configs['deposito_valor_3']); ?>"></div>
        <div class="field"><label>Depósito rápido 4</label><input name="deposito_valor_4" value="<?php echo admin_h($configs['deposito_valor_4']); ?>"></div>
        <div class="field"><label>Gateway API Key (GGPix)</label><input name="client_id" value="<?php echo admin_h($gateway['client_id'] ?? ''); ?>" placeholder="gk_xxxxxxxxxxxx"></div>
      </div>
      <div class="actions"><button class="btn" type="submit" name="salvar_configs" value="1">Salvar configurações</button></div>
    </form>
  </div>

  <div class="card">
    <h3 class="section-title">Arquivos visuais</h3>
    <form method="post" enctype="multipart/form-data">
      <div class="form-grid">
        <div class="field"><label>Nome do logo</label><input name="logo_nome" value="logo.png"></div>
        <div class="field"><label>Enviar novo logo</label><input type="file" name="upload_logo"></div>
        <div class="field"><label>Nome banner 1</label><input name="banner_1_nome" value="banner.jpg"></div>
        <div class="field"><label>Enviar banner 1</label><input type="file" name="upload_banner_1"></div>
        <div class="field"><label>Nome banner 2</label><input name="banner_2_nome" value="banner1.jpg"></div>
        <div class="field"><label>Enviar banner 2</label><input type="file" name="upload_banner_2"></div>
      </div>
      <div class="actions"><button class="btn" type="submit" name="salvar_visual" value="1">Salvar visual</button></div>
    </form>
    <div class="footer-note">Os arquivos são salvos em <strong>/imagens</strong>. O painel não altera o funcionamento do jogo.</div>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
