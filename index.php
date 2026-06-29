<?php echo "<!-- VERSAO_NOVA_FEVEREIRO_2026 -->"; ?>
<?php
require_once 'conexao.php';

// Se já está logado, redireciona para inicial
if (isLoggedIn()) {
    redirect('inicial.php');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    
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
    <meta property="og:url" content="<?php echo $baseUrl . $_SERVER['REQUEST_URI']; ?>">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo $seoTitle; ?>">
    <meta name="twitter:description" content="<?php echo $seoDesc; ?>">
    <meta name="twitter:image" content="<?php echo $baseUrl; ?>/imagens/<?php echo $ogImage; ?>">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }

        body {
            background: linear-gradient(135deg, #1a0a2e 0%, #3d1a54 30%, #5c2d6d 60%, #8b4a8c 100%);
            color: #fff;
            position: relative;
        }

        /* Background decorativo */
        .bg-decoration {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .helix-shape {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 500px;
            height: 700px;
            opacity: 0.3;
        }

        .helix-tower {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 200px;
            height: 400px;
            background: linear-gradient(180deg, #1a3a5c 0%, #0d1f33 100%);
            border-radius: 100px 100px 20px 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        }

        .helix-ring {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 280px;
            height: 40px;
            background: linear-gradient(90deg, #c94b7c 0%, #8b3a62 50%, #5c2d45 100%);
            border-radius: 50%;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        }

        .ring-1 { top: 15%; }
        .ring-2 { top: 30%; }
        .ring-3 { top: 45%; }
        .ring-4 { top: 60%; }
        .ring-5 { top: 75%; }

        .ball {
            position: absolute;
            top: 5%;
            left: 50%;
            transform: translateX(-50%);
            width: 30px;
            height: 30px;
            background: radial-gradient(circle at 30% 30%, #7dd3fc, #0ea5e9);
            border-radius: 50%;
            box-shadow: 0 5px 15px rgba(14, 165, 233, 0.5);
            animation: ballBounce 2s ease-in-out infinite;
        }

        @keyframes ballBounce {
            0%, 100% { top: 5%; }
            50% { top: 8%; }
        }

        /* Header */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 24px;
            background: transparent;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logo img {
            height: 40px;
            width: auto;
        }

        .logo-text {
            font-size: 24px;
            font-weight: 800;
            color: #fff;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .logo-text span {
            color: #f97316;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .btn-entrar {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: transparent;
            border: none;
            color: #fff;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: opacity 0.2s;
        }

        .btn-entrar:hover {
            opacity: 0.8;
        }

        .btn-entrar svg {
            width: 20px;
            height: 20px;
        }

        .btn-cadastrar {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 12px 24px;
            background: transparent;
            border: 2px solid #ec4899;
            border-radius: 30px;
            color: #ec4899;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-cadastrar:hover {
            background: #ec4899;
            color: #fff;
        }

        /* Main content */
        .main {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 100px 24px 60px;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 40px;
        }

        .content-left {
            flex: 1;
            max-width: 550px;
        }

        .title {
            font-size: clamp(42px, 8vw, 72px);
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 20px;
        }

        .title-white {
            color: #fff;
        }

        .title-pink {
            color: #ec4899;
        }

        .description {
            font-size: 17px;
            line-height: 1.6;
            color: rgba(255,255,255,0.85);
            margin-bottom: 32px;
            max-width: 450px;
        }

        .btn-jogar {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 18px 40px;
            background: linear-gradient(135deg, #ec4899 0%, #f472b6 100%);
            border: none;
            border-radius: 40px;
            color: #fff;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 8px 30px rgba(236, 72, 153, 0.4);
            text-decoration: none;
        }

        .btn-jogar:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 40px rgba(236, 72, 153, 0.5);
        }

        .btn-jogar svg {
            width: 24px;
            height: 24px;
        }

        .features {
            display: flex;
            gap: 12px;
            margin-top: 28px;
            flex-wrap: wrap;
        }

        .feature-tag {
            padding: 10px 20px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 25px;
            font-size: 14px;
            font-weight: 500;
            color: #fff;
        }

        /* Winners sidebar */
        .content-right {
            width: 320px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .winner-card {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 20px;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            border: 1px solid rgba(255,255,255,0.1);
            animation: slideIn 0.5s ease-out;
        }

        .winner-card:nth-child(2) { animation-delay: 0.1s; }
        .winner-card:nth-child(3) { animation-delay: 0.2s; }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .winner-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255,255,255,0.2);
        }

        .winner-info {
            flex: 1;
        }

        .winner-name {
            font-size: 14px;
            font-weight: 500;
            color: rgba(255,255,255,0.9);
            margin-bottom: 4px;
        }

        .winner-amount {
            font-size: 20px;
            font-weight: 700;
            color: #22c55e;
        }

        .winner-time {
            font-size: 12px;
            color: rgba(255,255,255,0.5);
            margin-top: 2px;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .container {
                flex-direction: column;
                text-align: center;
            }

            .content-left {
                max-width: 100%;
            }

            .description {
                margin-left: auto;
                margin-right: auto;
            }

            .features {
                justify-content: center;
            }

            .content-right {
                width: 100%;
                max-width: 400px;
            }

            .header-actions {
                gap: 8px;
            }

            .btn-entrar span {
                display: none;
            }

            .btn-cadastrar span {
                display: none;
            }

            .btn-cadastrar {
                padding: 12px 16px;
            }
        }

        @media (max-width: 500px) {
            .header {
                padding: 12px 16px;
            }

            .main {
                padding: 80px 16px 40px;
            }

            .title {
                font-size: 36px;
            }

            .description {
                font-size: 15px;
            }

            .btn-jogar {
                padding: 16px 32px;
                font-size: 16px;
            }

            .winner-card {
                padding: 12px 16px;
            }
        }
    </style>
</head>
<body>
    <!-- Background decoration -->
    <div class="bg-decoration">
        <div class="helix-shape">
            <div class="helix-tower">
                <div class="ball"></div>
            </div>
            <div class="helix-ring ring-1"></div>
            <div class="helix-ring ring-2"></div>
            <div class="helix-ring ring-3"></div>
            <div class="helix-ring ring-4"></div>
            <div class="helix-ring ring-5"></div>
        </div>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="logo">
            <img src="imagens/logo.png" alt="Helix Jump" onerror="this.style.display='none'">
            
        </div>

        <div class="header-actions">
            <a href="login.php" class="btn-entrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                    <polyline points="10,17 15,12 10,7"/>
                    <line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
                <span>Entrar</span>
            </a>
            <a href="registro.php" class="btn-cadastrar">
                <span>+</span> Cadastrar
            </a>
        </div>
    </header>

    <!-- Main content -->
    <main class="main">
        <div class="container">
            <div class="content-left">
                <h1 class="title">
                    <span class="title-white">GIRE E</span><br>
                    <span class="title-pink">GANHE</span>
                </h1>
                <p class="description">
                    Jogue Helix Jump e transforme suas habilidades em dinheiro real. 
                    Passe plataformas para ganhar dinheiro real!
                </p>
                <a href="game.php?teste=1" class="btn-jogar">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <polygon points="5,3 19,12 5,21"/>
                    </svg>
                    JOGAR GRATIS
                </a>
                <div class="features">
                    <span class="feature-tag">Saque via PIX</span>
                    <span class="feature-tag">Resultado na hora</span>
                    <span class="feature-tag">Meta transparente</span>
                </div>
            </div>

            <div class="content-right" id="winnerSection">
                <?php 
                // Busca direta para garantir que os dados cheguem aqui
                try {
                    $fakesParaHtml = db_fetch_all("SELECT nome, imagem FROM ganhadores_fake");
                } catch(Exception $e) {
                    $fakesParaHtml = [];
                }
                
                echo "<!-- DEBUG: Ganhadores encontrados: " . count($fakesParaHtml) . " -->";
                
                $numMostrados = min(3, count($fakesParaHtml));
                if ($numMostrados > 0):
                    for ($i=0; $i<$numMostrados; $i++): 
                        $item = $fakesParaHtml[$i];
                        $imgBase = $item['imagem'];
                        $caminhoRelativo = 'imagens/' . $imgBase;
                ?>
                <div class="winner-card">
                    <img src="<?php echo $caminhoRelativo; ?>" 
                         alt="Ganhador" 
                         class="winner-avatar" 
                         onerror="
                            if (!this.src.includes('.jpg') && !this.src.includes('.png')) { this.src = '<?php echo $caminhoRelativo; ?>.jpg'; }
                            else if (this.src.includes('.jpg') && !this.src.includes('.png')) { this.src = '<?php echo $caminhoRelativo; ?>.png'; }
                            else { this.src = 'https://i.pravatar.cc/100?img=<?php echo rand(1, 70); ?>'; }
                         ">
                    <div class="winner-info">
                        <div class="winner-name"><?php echo $item['nome']; ?> ganhou</div>
                        <div class="winner-amount">+R$ <?php echo number_format(rand(50, 250), 2, ',', ''); ?></div>
                        <div class="winner-time">ha 1 minuto</div>
                    </div>
                </div>
                <?php 
                    endfor; 
                endif; 
                ?>
            </div>
        </div>
    </main>

    <script>
        // Injeta os dados para a animação
        const fakesDoBanco = <?php 
            $jsList = [];
            foreach ($fakesParaHtml as $f) {
                $jsList[] = ['nome' => $f['nome'], 'foto' => 'imagens/' . $f['imagem']];
            }
            echo json_encode($jsList); 
        ?>;
        const cards = document.querySelectorAll('.winner-card');
        
        function atualizarGanhadores() {
            if (fakesDoBanco.length === 0) return;
            
            cards.forEach((card, index) => {
                setTimeout(() => {
                    const item = fakesDoBanco[Math.floor(Math.random() * fakesDoBanco.length)];
                    const valor = (Math.random() * 390 + 10).toFixed(2).replace('.', ',');
                    
                    card.querySelector('.winner-name').textContent = item.nome + ' ganhou';
                    card.querySelector('.winner-amount').textContent = '+R$ ' + valor;
                    let foto = item.foto;
                    
                    const avatar = card.querySelector('.winner-avatar');
                    avatar.onerror = function() { 
                        if (!this.src.includes('.jpg') && !this.src.includes('.png')) { this.src = foto + '.jpg'; }
                        else if (this.src.includes('.jpg') && !this.src.includes('.png')) { this.src = foto + '.png'; }
                        else { this.src = 'https://i.pravatar.cc/100?img=' + Math.floor(Math.random() * 70); }
                    };
                    avatar.src = foto;
                    
                    card.style.animation = 'none';
                    card.offsetHeight;
                    card.style.animation = 'slideIn 0.5s ease-out';
                }, index * 200);
            });
        }

        if (fakesDoBanco.length > 0) {
            setInterval(atualizarGanhadores, 5000);
        }
    </script>
</body>
</html>
