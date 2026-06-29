<?php
require_once __DIR__ . '/auth.php';
$pageTitle = 'Bônus e Dificuldade';
$currentPage = 'bonus';

// Processar Atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dificuldadeGeral = $_POST['dificuldade_geral'] ?? 'medio';
    $valorBonus = (float)str_replace(',', '.', $_POST['valor_bonus'] ?? 0);

    admin_save_config('dificuldade_geral', $dificuldadeGeral);
    admin_save_config('valor_bonus_primeiro_deposito', (string)$valorBonus);
    
    admin_flash_set('ok', 'Configurações atualizadas com sucesso!');
    header("Location: bonus.php");
    exit;
}

// Buscar configurações atuais
$dificuldadeGeral = admin_get_config('dificuldade_geral', 'medio');
$valorBonus = admin_get_config('valor_bonus_primeiro_deposito', '50.00');

include __DIR__ . '/partials/header.php'; ?>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <h3 class="section-title">Configurações Gerais</h3>
    <p class="muted" style="margin-bottom: 20px; font-size: 13px;">Defina a dificuldade padrão e o valor do bônus para novos jogadores.</p>

    <form method="POST">
        <div class="field" style="margin-bottom: 15px;">
            <label>Dificuldade Geral da Plataforma</label>
            <select name="dificuldade_geral">
                <option value="facil" <?php echo $dificuldadeGeral === 'facil' ? 'selected' : ''; ?>>Fácil</option>
                <option value="medio" <?php echo $dificuldadeGeral === 'medio' ? 'selected' : ''; ?>>Médio</option>
                <option value="dificil" <?php echo $dificuldadeGeral === 'dificil' ? 'selected' : ''; ?>>Difícil</option>
            </select>
        </div>

        <div class="field" style="margin-bottom: 20px;">
            <label>Valor do Bônus (Primeiro Depósito)</label>
            <input type="text" name="valor_bonus" value="<?php echo number_format((float)$valorBonus, 2, ',', ''); ?>" required placeholder="Ex: 50,00">
            <small class="muted">Este valor será exibido no pop-up do jogo para jogadores no modo teste.</small>
        </div>

        <div class="actions">
            <button type="submit" class="btn">Salvar Configurações</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
