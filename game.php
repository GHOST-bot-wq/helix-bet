<?php
require_once 'conexao.php';

// Verificar se é modo teste ou partida real
$modoTeste = isset($_GET['teste']) && $_GET['teste'] == '1';

if (!$modoTeste) {
    // Partida real - requer login
    requireLogin();
    $usuario = getUsuarioLogado();
    
    if (!$usuario) {
        redirect('index.php');
    }
    
    $valorAposta = isset($_GET['valor']) ? floatval($_GET['valor']) : 0;
    
    if ($valorAposta <= 0 || $valorAposta > $usuario['saldo']) {
        redirect('inicial.php');
    }
    
    // Obter configurações
    $multiplicadorMeta = floatval(getConfig('multiplicador_meta', '5'));
    $nivelJogo = $usuario['nivel_jogo'] ?? getConfig('dificuldade_geral', 'medio');
    $usuarioId = $usuario['id'];
    $usuarioNome = $usuario['nome'];
    
    // Calcular valores
    $startValue = $valorAposta;
    $targetValue = $valorAposta * $multiplicadorMeta;
    
    // Descontar saldo do usuário
    atualizarSaldo($usuarioId, -$valorAposta, 'aposta', 'Aposta em partida');
    
    // Registrar partida
    $partidaId = registrarPartida($usuarioId, $startValue, $targetValue, 'real');
    
} else {
    // Modo teste - valores fixos
    $startValue = floatval(getConfig('valor_teste_inicial', '3.00'));
    $targetValue = floatval(getConfig('valor_teste_meta', '10.00'));
    $nivelJogo = 'facil'; // Teste grátis é sempre fácil
    $usuarioId = 0;
    $usuarioNome = 'Jogador';
    $partidaId = 0;
}

// Valor do bônus configurado
$valorBonusConfig = floatval(getConfig('valor_bonus_primeiro_deposito', '50.00'));


// Configurações de dificuldade por nível
$dificuldadeConfig = [
    'facil' => [
        'gravity' => 0.008,
        'openPercent' => 0.28,
        'dangerPercent' => 0.12,
        'baseEarn' => 0.15,
        'speedIncrease' => 0.0005
    ],
    'medio' => [
        'gravity' => 0.0105,
        'openPercent' => 0.20,
        'dangerPercent' => 0.20,
        'baseEarn' => 0.10,
        'speedIncrease' => 0.001
    ],
    'dificil' => [
        'gravity' => 0.014,
        'openPercent' => 0.15,
        'dangerPercent' => 0.28,
        'baseEarn' => 0.08,
        'speedIncrease' => 0.002
    ]
];

$config = $dificuldadeConfig[$nivelJogo] ?? $dificuldadeConfig['medio'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Helix Jump</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

       body {
    overflow: hidden;
    touch-action: none;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('imagens/fundo.png') no-repeat center center;
    background-size: cover;
    background-attachment: fixed;
}

        #gameContainer {
            width: 100vw;
            height: 100vh;
            position: relative;
        }

        canvas {
            display: block;
        }

        #ui {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            padding: 20px;
            pointer-events: none;
            z-index: 100;
        }

        #progressBar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        #progressBar .level {
            min-width: 70px;
            height: 36px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 13px;
            padding: 0 12px;
        }

        #progressBar .level.current {
            background: #FFD700;
            color: #333;
        }

        #progressBar .level.next {
            background: #666;
            color: #fff;
        }

        #progressTrack {
            flex: 1;
            max-width: 200px;
            height: 8px;
            background: rgba(255,255,255,0.3);
            border-radius: 4px;
            overflow: hidden;
        }

        #progressFill {
            height: 100%;
            background: linear-gradient(90deg, #FFD700, #FFA500);
            width: 0%;
            transition: width 0.2s ease;
            border-radius: 4px;
        }

        #score {
            text-align: center;
            font-size: 32px;
            font-weight: bold;
            color: #10b981;
        }

        #scoreLabel {
            text-align: center;
            font-size: 12px;
            color: rgba(255,255,255,0.7);
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        #withdrawBtn {
            display: none;
            margin: 15px auto 0;
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: bold;
            color: white;
            border-radius: 25px;
            cursor: pointer;
            pointer-events: auto;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 4px 15px rgba(16,185,129,0.4);
        }

        #withdrawBtn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(16,185,129,0.6);
        }

        #withdrawBtn.show {
            display: block;
        }

        /* Pop-up minimalista */
        .popup-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0,0,0,0.5);
            z-index: 300;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        .popup-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .popup-box {
            background: white;
            border-radius: 20px;
            padding: 40px 50px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            transform: scale(0.8);
            transition: transform 0.3s ease;
            max-width: 90%;
            width: 360px;
        }

        .popup-overlay.show .popup-box {
            transform: scale(1);
        }

        .popup-logo {
            width: 80px;
            height: auto;
            margin-bottom: 20px;
        }

        .popup-box h2 {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .popup-box p {
            font-size: 16px;
            color: #666;
            margin-bottom: 0;
        }

        .popup-box .win-amount {
            font-size: 48px;
            font-weight: bold;
            color: #10b981;
            margin: 20px 0;
        }

        .popup-box .teste-msg {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 10px;
            padding: 12px;
            margin-top: 20px;
            font-size: 14px;
            color: #92400e;
        }

        .popup-box .teste-msg a {
            color: #d97706;
            font-weight: bold;
            text-decoration: underline;
        }

        /* Gain animation */
        .gain-popup {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 36px;
            font-weight: bold;
            color: #10b981;
            pointer-events: none;
            z-index: 150;
            opacity: 0;
            animation: gainAnim 1s ease-out forwards;
        }

        @keyframes gainAnim {
            0% {
                opacity: 0;
                transform: translate(-50%, -50%) scale(0.5);
            }
            20% {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1.2);
            }
            80% {
                opacity: 1;
                transform: translate(-50%, -70%) scale(1);
            }
            100% {
                opacity: 0;
                transform: translate(-50%, -90%) scale(0.8);
            }
        }

        #gameOver, #startScreen {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: rgba(0,0,0,0.72);
            z-index: 200;
            pointer-events: auto;
        }

        #gameOver h1, #startScreen h1 {
            color: white;
            font-size: 48px;
            margin-bottom: 20px;
            text-shadow: 2px 4px 8px rgba(0,0,0,0.5);
        }

        #gameOver p, #startScreen p {
            color: #ddd;
            font-size: 24px;
            margin-bottom: 30px;
            text-align: center;
        }

        .btn {
            background: linear-gradient(135deg, #FFD700, #FFA500);
            border: none;
            padding: 15px 50px;
            font-size: 24px;
            font-weight: bold;
            color: #333;
            border-radius: 50px;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 4px 15px rgba(255,165,0,0.4);
        }

        .btn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(255,165,0,0.6);
        }

        #finalScore {
            font-size: 64px;
            color: #FFD700;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .hidden {
            display: none !important;
        }

        #instructions {
            color: rgba(255,255,255,0.78);
            font-size: 16px;
            margin-top: 20px;
            text-align: center;
            line-height: 1.5;
        }

        #comboText {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 48px;
            font-weight: bold;
            color: #FFD700;
            text-shadow: 2px 4px 8px rgba(0,0,0,0.5);
            opacity: 0;
            pointer-events: none;
            z-index: 150;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }

        #comboText.show {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1.15);
        }

        /* Audio controls container */
        .audio-controls {
            position: absolute;
            top: 100px;
            right: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 250;
        }

        .audio-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s, transform 0.1s;
        }

        .audio-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .audio-btn:active {
            transform: scale(0.9);
        }

        .audio-btn svg {
            width: 20px;
            height: 20px;
            fill: white;
        }

        .nav-btn svg {
            width: 16px;
            height: 16px;
        }

        /* New Teaser Popup Styles */
        .teaser-box {
            background: linear-gradient(180deg, #2d1b4e 0%, #1a0b2e 100%) !important;
            border: 2px solid #3d2b5e;
            color: white !important;
            padding: 30px !important;
            width: 400px !important;
        }
        .trophy-circle {
            width: 80px;
            height: 80px;
            background: #f59e0b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            box-shadow: 0 0 20px rgba(245, 158, 11, 0.5);
        }
        .trophy-circle svg { width: 40px; height: 40px; color: white !important; fill: white !important; }
        .teaser-title { font-size: 28px !important; color: #f59e0b !important; font-weight: 900 !important; margin-bottom: 5px !important; font-family: sans-serif !important; }
        .teaser-subtitle { color: #ccc !important; font-size: 14px !important; margin-bottom: 20px !important; }
        .amount-card {
            background: #120621;
            border: 1px solid #3d2b5e;
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .card-label { display: block; font-size: 11px; color: #8b5cf6; font-weight: bold; margin-bottom: 5px; }
        .card-value { font-size: 36px; font-weight: 900; color: #f59e0b; }
        .teaser-text { font-size: 13px !important; line-height: 1.6 !important; color: #ddd !important; margin-bottom: 25px !important; }
        .teaser-text strong { color: #f472b6; }
        .btn-teaser {
            display: inline-block;
            background: linear-gradient(90deg, #f472b6, #a855f7);
            color: white !important;
            text-decoration: none !important;
            padding: 15px 30px;
            border-radius: 30px;
            font-weight: 900;
            font-size: 16px;
            box-shadow: 0 0 15px rgba(168, 85, 247, 0.5);
            transition: transform 0.2s;
            pointer-events: auto;
        }
        .btn-teaser:hover { transform: scale(1.05); }
    </style>
</head>
<body>
    <div id="gameContainer">
        <div class="audio-controls">
            <button class="audio-btn nav-btn" onclick="prevMusic()" title="Música Anterior">
                <svg viewBox="0 0 24 24"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>
            </button>
            <button id="soundToggle" class="audio-btn" onclick="toggleSound()" title="Alternar Som">
                <svg id="soundOnIcon" viewBox="0 0 24 24"><path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"/></svg>
                <svg id="soundOffIcon" style="display:none" viewBox="0 0 24 24"><path d="M16.5 12c0-1.77-1.02-3.29-2.5-4.03v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51C20.63 14.91 21 13.5 21 12c0-4.28-2.99-7.86-7-8.77v2.06c2.89.86 5 3.54 5 6.71zM4.27 3L3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06c1.38-.31 2.63-.95 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4L9.91 6.09 12 8.18V4z"/></svg>
            </button>
            <button class="audio-btn nav-btn" onclick="nextMusic()" title="Próxima Música">
                <svg viewBox="0 0 24 24"><path d="M6 18l8.5-6L6 6zm9-12v12h2V6z"/></svg>
            </button>
        </div>

        <div id="ui">
            <div id="progressBar">
                <div class="level current" id="currentLevel">R$ <?php echo number_format($startValue, 2, ',', '.'); ?></div>
                <div id="progressTrack">
                    <div id="progressFill"></div>
                </div>
                <div class="level next" id="nextLevel">R$ <?php echo number_format($targetValue, 2, ',', '.'); ?></div>
            </div>
            <div id="scoreLabel">Saldo Atual</div>
            <div id="score">R$ <?php echo number_format($startValue, 2, ',', '.'); ?></div>
            <button id="withdrawBtn" onclick="withdrawWinnings()">SACAR R$ <span id="withdrawAmount">0,00</span></button>
        </div>

        <div id="comboText">COMBO x2</div>

        <!-- Pop-up de perda -->
        <div id="losePopup" class="popup-overlay">
            <?php if ($modoTeste): ?>
            <div class="popup-box teaser-box">
                <div class="trophy-circle">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55.45 1 1 1h2c.55 0 1-.45 1-1v-2.34"/><path d="M18 5H6c0 5 2 9 6 9s6-4 6-9Z"/></svg>
                </div>
                <h2 class="teaser-title">PARABÉNS!</h2>
                <p class="teaser-subtitle">Veja quanto você poderia ter ganho:</p>
                
                <div class="amount-card">
                    <span class="card-label">VOCÊ PODERIA TER GANHADO</span>
                    <span class="card-value">+ R$ <span id="loseTeaserAmount">0,00</span></span>
                </div>

                <p class="teaser-text">
                    Parabéns pelo seu desempenho no teste grátis!<br>
                    <strong>Ganhe R$ <?php echo number_format($valorBonusConfig, 2, ',', '.'); ?> de bônus</strong> no seu primeiro depósito.<br>
                    Comece a ganhar dinheiro de verdade agora!
                </p>

                <a href="registro.php" class="btn-teaser">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px; vertical-align:middle; margin-right:8px"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="16" y1="11" x2="22" y2="11"/></svg>
                    CRIAR CONTA GRÁTIS
                </a>
            </div>
            <?php else: ?>
            <div class="popup-box">
                <h2>Voce perdeu!</h2>
                <p>Tente novamente...</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Pop-up de vitória -->
        <div id="winPopup" class="popup-overlay">
            <div class="popup-box">
                <img src="imagens/logo.png" alt="Helix Jump" class="popup-logo" onerror="this.style.display='none'">
                <h2>Parabens!</h2>
                <p>Voce ganhou</p>
                <div class="win-amount" id="winAmount">R$ 0,00</div>
                <?php if ($modoTeste): ?>
                <div class="teste-msg">
                    Esta foi uma rodada gratis!<br>
                    Para jogar com dinheiro real, <a href="registro.php">crie uma conta</a>.
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="startScreen">
            <h1>HELIX JUMP</h1>
            <p>Passe pelo aberto e evite o vermelho!</p>
            <button class="btn" onclick="startGame()">JOGAR</button>
            <div id="instructions">
                Arraste para girar a torre<br>
                Preto = Seguro | Aberto = Desce | Vermelho = Perde
            </div>
        </div>

        <div id="gameOver" class="hidden">
            <h1>GAME OVER</h1>
            <div id="finalScore">0</div>
            <p>Sua pontuacao</p>
            <button class="btn" onclick="restartGame()">JOGAR NOVAMENTE</button>
        </div>
    </div>

    <script>
        // Configurações do PHP
        const GAME_CONFIG = {
            modoTeste: <?php echo $modoTeste ? 'true' : 'false'; ?>,
            startValue: <?php echo $startValue; ?>,
            targetValue: <?php echo $targetValue; ?>,
            usuarioId: <?php echo $usuarioId; ?>,
            partidaId: <?php echo $partidaId; ?>,
            nivelJogo: '<?php echo $nivelJogo; ?>',
            // Configurações de dificuldade
            gravity: <?php echo $config['gravity']; ?>,
            openPercent: <?php echo $config['openPercent']; ?>,
            dangerPercent: <?php echo $config['dangerPercent']; ?>,
            baseEarn: <?php echo $config['baseEarn']; ?>,
            speedIncrease: <?php echo $config['speedIncrease']; ?>,
            // Configurações de música
            bgmVolume: <?php echo getConfig('bgm_volume', '0.3'); ?>,
            bgmList: <?php 
                $list = getConfig('bgm_list', 'musica_fundo.mp3');
                $tracks = array_filter(explode(',', $list));
                echo json_encode(array_values($tracks)); 
            ?>
        };

        const CONFIG = {
            towerRadius: 0.82,
            platformRadius: 2.55,
            platformThickness: 0.34,
            platformGap: 2.8,
            ballRadius: 0.25,
            gravity: GAME_CONFIG.gravity,
            bounceForce: 0.18,
            startBounceForce: 0.16,
            maxFallSpeed: 0.40,
            rotationSensitivity: 0.006,
            numPlatforms: 24,
            openPercent: GAME_CONFIG.openPercent,
            dangerPercent: GAME_CONFIG.dangerPercent,
            ballDistanceFromCenter: 1.72,
            cameraLerp: 0.08
        };

        const COLORS = {
            safe: 0x171b26,
            danger: 0xe63946,
            tower: 0xf8f9fa,
            ball: 0x3b82f6
        };

        // Obstacle color palette for changing colors
        const OBSTACLE_COLORS = [
            0x171b26, // Original dark
            0x7c3aed, // Purple
            0x0ea5e9, // Cyan
            0xf59e0b, // Amber
            0x10b981, // Green
            0xec4899, // Pink
        ];

        // Game state
        let scene, camera, renderer;
        let towerMesh, platformRoot, ball, fireMesh;
        let platforms = [];
        let score = 0;
        let level = 1;
        let isPlaying = false;
        let isDragging = false;
        let lastMouseX = 0;
        let ballVelocity = 0;
        let currentPlatformIndex = 0;
        let splashParticles = [];
        let breakingPieces = [];
        
        // New game variables
        let startValue = GAME_CONFIG.startValue;
        let targetValue = GAME_CONFIG.targetValue;
        let currentBalance = GAME_CONFIG.startValue;
        let obstaclesPassed = 0;
        let currentObstacleColorIndex = 0;
        let ballOnFire = false;
        let soundEnabled = true;
        let gameFinished = false;

        // Audio context and sounds
        let audioContext;
        let bgMusicBuffers = [], bounceBuffer, breakBuffer, loseBuffer, winBuffer;
        let bgMusicSource = null;
        let currentBgmIndex = 0;

        // Initialize audio
        async function initAudio() {
            try {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
                
                // Create effects programmatically
                bounceBuffer = createBounceSound();
                breakBuffer = createBreakSound();
                loseBuffer = createLoseSound();
                winBuffer = createWinSound();

                // Load BGM files
                if (GAME_CONFIG.bgmList && GAME_CONFIG.bgmList.length > 0) {
                    for (const track of GAME_CONFIG.bgmList) {
                        try {
                            const response = await fetch('musicas/' + track);
                            const arrayBuffer = await response.arrayBuffer();
                            const decodedData = await audioContext.decodeAudioData(arrayBuffer);
                            bgMusicBuffers.push(decodedData);
                        } catch (e) {
                            console.log('Error loading track:', track);
                        }
                    }
                }

                // If no tracks loaded, create fallback synthesized music
                if (bgMusicBuffers.length === 0) {
                    bgMusicBuffers.push(createBgMusic());
                }
            } catch (e) {
                console.log('Audio not supported');
            }
        }

        function createBgMusic() {
            const sampleRate = audioContext.sampleRate;
            const duration = 8;
            const buffer = audioContext.createBuffer(2, sampleRate * duration, sampleRate);
            
            const leftChannel = buffer.getChannelData(0);
            const rightChannel = buffer.getChannelData(1);
            
            const notes = [261.63, 329.63, 392.00, 523.25, 392.00, 329.63, 261.63, 293.66, 349.23, 440.00, 349.23, 293.66];
            const noteLength = sampleRate * 0.25;
            
            for (let i = 0; i < buffer.length; i++) {
                const noteIndex = Math.floor(i / noteLength) % notes.length;
                const freq = notes[noteIndex];
                const t = i / sampleRate;
                
                const melody = Math.sin(2 * Math.PI * freq * t) * 0.15;
                const harmony = Math.sin(2 * Math.PI * (freq * 1.5) * t) * 0.08;
                const bass = Math.sin(2 * Math.PI * (freq / 2) * t) * 0.1;
                
                const notePos = (i % noteLength) / noteLength;
                const envelope = notePos < 0.1 ? notePos * 10 : (1 - notePos) * 1.1;
                
                const sample = (melody + harmony + bass) * envelope * 0.5;
                leftChannel[i] = sample;
                rightChannel[i] = sample;
            }
            
            return buffer;
        }

        function createBounceSound() {
            const sampleRate = audioContext.sampleRate;
            const duration = 0.2;
            const buffer = audioContext.createBuffer(1, sampleRate * duration, sampleRate);
            const data = buffer.getChannelData(0);
            
            for (let i = 0; i < buffer.length; i++) {
                const t = i / sampleRate;
                const lowFreq = Math.sin(2 * Math.PI * 80 * t) * 0.5;
                const midFreq = Math.sin(2 * Math.PI * 150 * t) * 0.3;
                const noise = (Math.random() * 2 - 1) * 0.15;
                const envelope = Math.exp(-t * 15);
                data[i] = (lowFreq + midFreq + noise) * envelope * 0.5;
            }
            
            return buffer;
        }

        function createBreakSound() {
            const sampleRate = audioContext.sampleRate;
            const duration = 0.4;
            const buffer = audioContext.createBuffer(1, sampleRate * duration, sampleRate);
            const data = buffer.getChannelData(0);
            
            for (let i = 0; i < buffer.length; i++) {
                const t = i / sampleRate;
                const highFreq = Math.sin(2 * Math.PI * 2000 * t) * 0.2;
                const midFreq = Math.sin(2 * Math.PI * 3500 * t) * 0.15;
                const shimmer = Math.sin(2 * Math.PI * 5000 * t) * 0.1;
                const noise = (Math.random() * 2 - 1) * 0.4;
                const envelope = Math.exp(-t * 8) + Math.exp(-t * 20) * 0.3;
                data[i] = (highFreq + midFreq + shimmer + noise) * envelope * 0.4;
            }
            
            return buffer;
        }

        function createLoseSound() {
            const sampleRate = audioContext.sampleRate;
            const duration = 0.8;
            const buffer = audioContext.createBuffer(1, sampleRate * duration, sampleRate);
            const data = buffer.getChannelData(0);
            
            for (let i = 0; i < buffer.length; i++) {
                const t = i / sampleRate;
                const freq = 300 - t * 200;
                const envelope = Math.exp(-t * 3);
                data[i] = Math.sin(2 * Math.PI * freq * t) * envelope * 0.4;
            }
            
            return buffer;
        }

        function createWinSound() {
            const sampleRate = audioContext.sampleRate;
            const duration = 1.0;
            const buffer = audioContext.createBuffer(1, sampleRate * duration, sampleRate);
            const data = buffer.getChannelData(0);
            
            const notes = [523.25, 659.25, 783.99, 1046.50];
            const noteLength = sampleRate * 0.2;
            
            for (let i = 0; i < buffer.length; i++) {
                const noteIndex = Math.min(Math.floor(i / noteLength), notes.length - 1);
                const freq = notes[noteIndex];
                const t = i / sampleRate;
                const localT = (i % noteLength) / noteLength;
                const envelope = localT < 0.1 ? localT * 10 : Math.exp(-(localT - 0.1) * 3);
                data[i] = Math.sin(2 * Math.PI * freq * t) * envelope * 0.4;
            }
            
            return buffer;
        }

        function playSound(buffer, loop = false) {
            if (!soundEnabled || !audioContext || !buffer) return null;
            
            try {
                if (audioContext.state === 'suspended') {
                    audioContext.resume();
                }
                
                const source = audioContext.createBufferSource();
                source.buffer = buffer;
                source.loop = loop;
                
                const gainNode = audioContext.createGain();
                // Use configured volume for BGM, or default for effects
                gainNode.gain.value = loop ? (GAME_CONFIG.bgmVolume || 0.3) : 0.6;
                
                source.connect(gainNode);
                gainNode.connect(audioContext.destination);
                source.start(0);
                
                return source;
            } catch (e) {
                return null;
            }
        }

        function startBgMusic(index = null) {
            if (bgMusicSource) {
                try { bgMusicSource.stop(); } catch(e) {}
            }
            
            if (bgMusicBuffers.length > 0) {
                if (index !== null) {
                    currentBgmIndex = index;
                } else {
                    currentBgmIndex = Math.floor(Math.random() * bgMusicBuffers.length);
                }
                
                // Manter índice dentro do intervalo (circular)
                if (currentBgmIndex < 0) currentBgmIndex = bgMusicBuffers.length - 1;
                if (currentBgmIndex >= bgMusicBuffers.length) currentBgmIndex = 0;
                
                bgMusicSource = playSound(bgMusicBuffers[currentBgmIndex], true);
            }
        }

        function nextMusic() {
            if (bgMusicBuffers.length <= 1) return;
            startBgMusic(currentBgmIndex + 1);
        }

        function prevMusic() {
            if (bgMusicBuffers.length <= 1) return;
            startBgMusic(currentBgmIndex - 1);
        }

        function stopBgMusic() {
            if (bgMusicSource) {
                try { bgMusicSource.stop(); } catch(e) {}
                bgMusicSource = null;
            }
        }

        function toggleSound() {
            soundEnabled = !soundEnabled;
            document.getElementById('soundOnIcon').style.display = soundEnabled ? 'block' : 'none';
            document.getElementById('soundOffIcon').style.display = soundEnabled ? 'none' : 'block';
            
            if (soundEnabled && isPlaying) {
                startBgMusic();
            } else {
                stopBgMusic();
            }
        }

        function formatCurrency(value) {
            return 'R$ ' + value.toFixed(2).replace('.', ',');
        }

        function showGainPopup(amount) {
            const popup = document.createElement('div');
            popup.className = 'gain-popup';
            popup.textContent = '+' + formatCurrency(amount);
            document.getElementById('gameContainer').appendChild(popup);
            
            setTimeout(() => popup.remove(), 1000);
        }

        function normalizeAngle(a) {
            while (a < 0) a += Math.PI * 2;
            while (a >= Math.PI * 2) a -= Math.PI * 2;
            return a;
        }

        function isInRange(angle, start, end) {
            angle = normalizeAngle(angle);
            start = normalizeAngle(start);
            end = normalizeAngle(end);

            if (start <= end) return angle >= start && angle <= end;
            return angle >= start || angle <= end;
        }

        function unwrapRange(start, end, wrap = false) {
            start = normalizeAngle(start);
            end = normalizeAngle(end);

            if (wrap || start > end) {
                const out = [];
                if (start < Math.PI * 2) out.push({ start, end: Math.PI * 2 });
                if (end > 0) out.push({ start: 0, end });
                return out;
            }

            if (end - start <= 0.0001) return [];
            return [{ start, end }];
        }

        function subtractSingleRange(base, cut) {
            if (cut.end <= base.start || cut.start >= base.end) return [base];

            const out = [];
            if (cut.start > base.start) out.push({ start: base.start, end: cut.start });
            if (cut.end < base.end) out.push({ start: cut.end, end: base.end });
            return out;
        }

        function subtractWrappedRange(baseRanges, cutRanges) {
            let current = [];

            for (const base of baseRanges) {
                current.push(...unwrapRange(base.start, base.end, base.wrap));
            }

            for (const cut of cutRanges) {
                const cutParts = unwrapRange(cut.start, cut.end, cut.wrap);
                let next = [];

                for (const piece of current) {
                    let pieces = [piece];

                    for (const cutPart of cutParts) {
                        let temp = [];
                        for (const p of pieces) {
                            temp.push(...subtractSingleRange(p, cutPart));
                        }
                        pieces = temp;
                    }

                    next.push(...pieces);
                }

                current = next;
            }

            return current.filter(r => (r.end - r.start) > 0.001);
        }

        function angleToXY(angle, radius) {
            return {
                x: Math.sin(angle) * radius,
                y: Math.cos(angle) * radius
            };
        }

        function createArcMesh(startAngle, endAngle, color) {
            const inner = CONFIG.towerRadius + 0.05;
            const outer = CONFIG.platformRadius;

            const p1 = angleToXY(startAngle, inner);
            const p2 = angleToXY(startAngle, outer);

            const shape = new THREE.Shape();
            shape.moveTo(p1.x, p1.y);
            shape.lineTo(p2.x, p2.y);
            shape.absarc(0, 0, outer, Math.PI / 2 - startAngle, Math.PI / 2 - endAngle, true);

            const p3 = angleToXY(endAngle, inner);
            shape.lineTo(p3.x, p3.y);
            shape.absarc(0, 0, inner, Math.PI / 2 - endAngle, Math.PI / 2 - startAngle, false);

            const geometry = new THREE.ExtrudeGeometry(shape, {
                steps: 1,
                depth: CONFIG.platformThickness,
                bevelEnabled: false
            });

            geometry.rotateX(Math.PI / 2);
            geometry.translate(0, CONFIG.platformThickness / 2, 0);

            const material = new THREE.MeshPhongMaterial({
                color,
                shininess: 30
            });

            return new THREE.Mesh(geometry, material);
        }

        function createTower() {
            const geometry = new THREE.CylinderGeometry(CONFIG.towerRadius, CONFIG.towerRadius, 180, 32);
            const material = new THREE.MeshPhongMaterial({
                color: COLORS.tower,
                shininess: 55
            });

            towerMesh = new THREE.Mesh(geometry, material);
            towerMesh.position.y = -80;
            scene.add(towerMesh);
        }

        function createBall() {
            const geometry = new THREE.SphereGeometry(CONFIG.ballRadius, 32, 32);
            const material = new THREE.MeshPhongMaterial({
                color: COLORS.ball,
                shininess: 85
            });

            ball = new THREE.Mesh(geometry, material);
            scene.add(ball);

            createFireEffect();
        }

        function createFireEffect() {
            const fireGroup = new THREE.Group();
            
            for (let i = 0; i < 8; i++) {
                const flameGeo = new THREE.ConeGeometry(0.08, 0.25, 8);
                const flameMat = new THREE.MeshBasicMaterial({
                    color: 0xff6600,
                    transparent: true,
                    opacity: 0.8
                });
                const flame = new THREE.Mesh(flameGeo, flameMat);
                flame.position.set(
                    (Math.random() - 0.5) * 0.2,
                    CONFIG.ballRadius + 0.1,
                    (Math.random() - 0.5) * 0.2
                );
                flame.rotation.x = Math.PI;
                fireGroup.add(flame);
            }
            
            fireMesh = fireGroup;
            fireMesh.visible = false;
            scene.add(fireMesh);
        }

        function updateFireEffect() {
            if (!fireMesh || !ball) return;
            
            fireMesh.position.copy(ball.position);
            fireMesh.visible = ballOnFire;
            
            if (ballOnFire) {
                fireMesh.children.forEach((flame, i) => {
                    flame.position.y = CONFIG.ballRadius + 0.1 + Math.sin(Date.now() * 0.01 + i) * 0.05;
                    flame.scale.y = 0.8 + Math.sin(Date.now() * 0.015 + i * 0.5) * 0.3;
                    flame.material.opacity = 0.6 + Math.sin(Date.now() * 0.02 + i) * 0.2;
                });
            }
        }

        function updateBallAppearance() {
            if (!ball) return;
            
            if (obstaclesPassed >= 4 && !ballOnFire) {
                ballOnFire = true;
                ball.material.color.setHex(0xff4500);
                ball.material.emissive = new THREE.Color(0xff2200);
                ball.material.emissiveIntensity = 0.3;
            }
        }

        function updateObstacleColors() {
            const newColorIndex = Math.floor(obstaclesPassed / 6) % OBSTACLE_COLORS.length;
            
            if (newColorIndex !== currentObstacleColorIndex && obstaclesPassed > 0 && obstaclesPassed % 6 === 0) {
                currentObstacleColorIndex = newColorIndex;
                const newColor = OBSTACLE_COLORS[newColorIndex];
                
                platforms.forEach(p => {
                    if (!p.broken) {
                        p.segments.forEach(seg => {
                            if (seg.material.color.getHex() !== COLORS.danger) {
                                seg.material.color.setHex(newColor);
                            }
                        });
                    }
                });
            }
        }

        // Aumenta dificuldade conforme passa obstaculos (para nivel dificil)
        function updateDifficulty() {
            if (GAME_CONFIG.nivelJogo === 'dificil') {
                CONFIG.gravity = GAME_CONFIG.gravity + (obstaclesPassed * GAME_CONFIG.speedIncrease);
                CONFIG.gravity = Math.min(CONFIG.gravity, 0.025); // Cap max speed
            }
        }

        function createPlatform(index) {
            const group = new THREE.Group();

            const fullCircle = Math.PI * 2;
            const openSize = fullCircle * CONFIG.openPercent;
            const dangerSize = fullCircle * CONFIG.dangerPercent;

            const openStart = 0;
            const openEnd = openStart + openSize;

            let dangerStart = openEnd + 0.55 + Math.random() * (fullCircle - openSize - dangerSize - 1.1);
            let dangerEnd = dangerStart + dangerSize;
            if (dangerEnd >= fullCircle) dangerEnd -= fullCircle;

            const safeRanges = subtractWrappedRange(
                [{ start: openEnd, end: openStart, wrap: true }],
                [{ start: dangerStart, end: dangerEnd, wrap: dangerStart > dangerEnd }]
            );

            let rotationY = Math.random() * Math.PI * 2;

            if (index === 0) {
                const desiredWorldAngle = 0;
                const firstSafe = safeRanges[0];
                const safeCenter = normalizeAngle((firstSafe.start + firstSafe.end) / 2);
                rotationY = normalizeAngle(desiredWorldAngle - safeCenter);
            }

            group.rotation.y = rotationY;
            group.position.y = 3 - index * CONFIG.platformGap;

            const segments = [];
            const currentSafeColor = OBSTACLE_COLORS[currentObstacleColorIndex];

            safeRanges.forEach(range => {
                const parts = unwrapRange(range.start, range.end);
                parts.forEach(part => {
                    const mesh = createArcMesh(part.start, part.end, currentSafeColor);
                    group.add(mesh);
                    segments.push(mesh);
                });
            });

            const dangerParts = unwrapRange(dangerStart, dangerEnd, dangerStart > dangerEnd);
            dangerParts.forEach(part => {
                const mesh = createArcMesh(part.start, part.end, COLORS.danger);
                group.add(mesh);
                segments.push(mesh);
            });

            platformRoot.add(group);

            return {
                index,
                group,
                segments,
                openStart,
                openEnd,
                dangerStart,
                dangerEnd,
                broken: false
            };
        }

        function createAllPlatforms() {
            platforms.forEach(p => {
                if (p.group.parent) p.group.parent.remove(p.group);
            });

            platforms = [];
            for (let i = 0; i < CONFIG.numPlatforms; i++) {
                platforms.push(createPlatform(i));
            }
        }

        function getPlatformTopY(index) {
            return platforms[index].group.position.y + CONFIG.platformThickness / 2;
        }

        function getBallRelativeAngle(platform) {
            const worldAngle = normalizeAngle(Math.atan2(ball.position.x, ball.position.z));
            const totalRotation = platformRoot.rotation.y + platform.group.rotation.y;
            return normalizeAngle(worldAngle - totalRotation);
        }

        function ballIsOnOpen(platform) {
            return isInRange(getBallRelativeAngle(platform), platform.openStart, platform.openEnd);
        }

        function ballIsOnDanger(platform) {
            return isInRange(getBallRelativeAngle(platform), platform.dangerStart, platform.dangerEnd);
        }

        function placeBallOnPlatform(index, startBounce = false) {
            currentPlatformIndex = index;
            ball.position.x = 0;
            ball.position.z = CONFIG.ballDistanceFromCenter;
            ball.position.y = getPlatformTopY(index) + CONFIG.ballRadius;
            ballVelocity = startBounce ? CONFIG.startBounceForce : CONFIG.bounceForce;
        }

        function clearEffects() {
            breakingPieces.forEach(p => scene.remove(p.mesh));
            breakingPieces = [];

            splashParticles.forEach(p => scene.remove(p));
            splashParticles = [];
        }

        function resetGameState() {
            clearEffects();

            platforms.forEach(p => {
                p.broken = false;
                p.segments.forEach(seg => seg.visible = true);
            });

            platformRoot.rotation.y = 0;
            score = 0;
            level = 1;
            currentBalance = startValue;
            obstaclesPassed = 0;
            currentObstacleColorIndex = 0;
            ballOnFire = false;
            gameFinished = false;
            
            // Reset difficulty
            CONFIG.gravity = GAME_CONFIG.gravity;
            CONFIG.openPercent = GAME_CONFIG.openPercent;
            CONFIG.dangerPercent = GAME_CONFIG.dangerPercent;
            
            if (ball) {
                ball.material.color.setHex(COLORS.ball);
                ball.material.emissive = new THREE.Color(0x000000);
                ball.material.emissiveIntensity = 0;
            }
            
            placeBallOnPlatform(0, true);
            updateUI();
            checkWithdrawButton();
        }

        function startGame() {
            document.getElementById('startScreen').classList.add('hidden');
            resetGameState();
            isPlaying = true;
            
            initAudio().then(() => {
                startBgMusic();
            });
        }

        function restartGame() {
            document.getElementById('gameOver').classList.add('hidden');
            resetGameState();
            isPlaying = true;
            startBgMusic();
        }

        function showLosePopup() {
            stopBgMusic();
            playSound(loseBuffer);
            
            const popup = document.getElementById('losePopup');
            
            if (GAME_CONFIG.modoTeste) {
                const teaserAmountEl = document.getElementById('loseTeaserAmount');
                if (teaserAmountEl) {
                    teaserAmountEl.textContent = currentBalance.toFixed(2).replace('.', ',');
                }
                popup.classList.add('show');
                // No automatic redirect for teaser, let them click the button
            } else {
                popup.classList.add('show');
                setTimeout(() => {
                    popup.classList.remove('show');
                    window.location.href = 'inicial.php';
                }, 3000);
            }
        }

        function showWinPopup() {
            stopBgMusic();
            playSound(winBuffer);
            gameFinished = true;
            
            const popup = document.getElementById('winPopup');
            const amountEl = document.getElementById('winAmount');
            popup.classList.add('show');
            
            // Animate counting
            let currentCount = 0;
            const targetCount = currentBalance;
            const duration = 2000;
            const startTime = Date.now();
            
            function animateCount() {
                const elapsed = Date.now() - startTime;
                const progress = Math.min(elapsed / duration, 1);
                currentCount = progress * targetCount;
                amountEl.textContent = formatCurrency(currentCount);
                
                if (progress < 1) {
                    requestAnimationFrame(animateCount);
                } else {
                    // Salvar no banco e redirecionar
                    if (!GAME_CONFIG.modoTeste) {
                        saveWinnings();
                    }
                    
                    setTimeout(() => {
                        if (GAME_CONFIG.modoTeste) {
                            window.location.href = 'registro.php';
                        } else {
                            window.location.href = 'inicial.php';
                        }
                    }, 2000);
                }
            }
            
            animateCount();
        }

        function saveWinnings() {
            // Envia para o servidor salvar o ganho
            fetch('salvar_ganho.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    partida_id: GAME_CONFIG.partidaId,
                    valor_ganho: currentBalance,
                    obstaculos: obstaclesPassed
                })
            }).catch(err => console.log('Erro ao salvar:', err));
        }

        function gameOver() {
            isPlaying = false;
            
            // Registrar derrota no banco
            if (!GAME_CONFIG.modoTeste && GAME_CONFIG.partidaId > 0) {
                fetch('salvar_ganho.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        partida_id: GAME_CONFIG.partidaId,
                        valor_ganho: 0,
                        obstaculos: obstaclesPassed,
                        resultado: 'derrota'
                    })
                }).catch(err => console.log('Erro ao salvar:', err));
            }
            
            document.getElementById('finalScore').textContent = score;
            showLosePopup();
        }

        function checkWithdrawButton() {
            const btn = document.getElementById('withdrawBtn');
            const amountSpan = document.getElementById('withdrawAmount');
            
            if (currentBalance >= targetValue) {
                btn.classList.add('show');
                amountSpan.textContent = currentBalance.toFixed(2).replace('.', ',');
            } else {
                btn.classList.remove('show');
            }
        }

        function withdrawWinnings() {
            isPlaying = false;
            showWinPopup();
        }

        function updateUI() {
            document.getElementById('score').textContent = formatCurrency(currentBalance);
            document.getElementById('currentLevel').textContent = formatCurrency(startValue);
            document.getElementById('nextLevel').textContent = formatCurrency(targetValue);

            const progress = Math.max(0, Math.min(100, ((currentBalance - startValue) / (targetValue - startValue)) * 100));
            document.getElementById('progressFill').style.width = progress + '%';
            
            checkWithdrawButton();
        }

        function showCombo(num) {
            const el = document.getElementById('comboText');
            el.textContent = `COMBO x${num}!`;
            el.classList.add('show');
            clearTimeout(showCombo._timer);
            showCombo._timer = setTimeout(() => el.classList.remove('show'), 500);
        }

        function createSplash(pos, color) {
            playSound(bounceBuffer);
            
            for (let i = 0; i < 12; i++) {
                const geo = new THREE.SphereGeometry(0.06, 8, 8);
                const mat = new THREE.MeshBasicMaterial({ color });
                const p = new THREE.Mesh(geo, mat);
                p.position.copy(pos);
                p.velocity = new THREE.Vector3(
                    (Math.random() - 0.5) * 0.2,
                    Math.random() * 0.15,
                    (Math.random() - 0.5) * 0.2
                );
                p.life = 1;
                scene.add(p);
                splashParticles.push(p);
            }
        }

        function updateSplash() {
            for (let i = splashParticles.length - 1; i >= 0; i--) {
                const p = splashParticles[i];
                p.position.add(p.velocity);
                p.velocity.y -= 0.008;
                p.life -= 0.04;
                p.scale.setScalar(Math.max(0.01, p.life));

                if (p.life <= 0) {
                    scene.remove(p);
                    splashParticles.splice(i, 1);
                }
            }
        }

        function breakPlatform(index) {
            const platform = platforms[index];
            if (!platform || platform.broken) return;

            platform.broken = true;
            playSound(breakBuffer);

            platform.segments.forEach(seg => {
                const piece = seg.clone();
                piece.geometry = seg.geometry.clone();
                piece.material = seg.material.clone();
                piece.material.transparent = true;

                seg.updateMatrixWorld(true);

                const pos = new THREE.Vector3();
                const quat = new THREE.Quaternion();
                const scl = new THREE.Vector3();
                seg.matrixWorld.decompose(pos, quat, scl);

                piece.position.copy(pos);
                piece.quaternion.copy(quat);
                piece.scale.copy(scl);

                scene.add(piece);

                breakingPieces.push({
                    mesh: piece,
                    velocity: new THREE.Vector3(
                        (Math.random() - 0.5) * 0.1,
                        Math.random() * 0.08,
                        (Math.random() - 0.5) * 0.1
                    ),
                    rotSpeed: new THREE.Vector3(
                        (Math.random() - 0.5) * 0.08,
                        (Math.random() - 0.5) * 0.08,
                        (Math.random() - 0.5) * 0.08
                    ),
                    life: 1
                });

                seg.visible = false;
            });
        }

        function updateBreakingPieces() {
            for (let i = breakingPieces.length - 1; i >= 0; i--) {
                const p = breakingPieces[i];
                p.mesh.position.add(p.velocity);
                p.velocity.y -= 0.005;
                p.mesh.rotation.x += p.rotSpeed.x;
                p.mesh.rotation.y += p.rotSpeed.y;
                p.mesh.rotation.z += p.rotSpeed.z;
                p.life -= 0.025;
                p.mesh.material.opacity = p.life;

                if (p.life <= 0) {
                    scene.remove(p.mesh);
                    breakingPieces.splice(i, 1);
                }
            }
        }

        function addMorePlatforms() {
            const lastPlatform = platforms[platforms.length - 1];
            const lastIndex = lastPlatform.index;
            
            for (let i = 1; i <= 10; i++) {
                const newIndex = lastIndex + i;
                const newPlatform = createPlatformAtIndex(newIndex, platforms.length);
                platforms.push(newPlatform);
            }
            
            // Aumenta dificuldade progressivamente
            if (obstaclesPassed > 20) {
                CONFIG.openPercent = Math.max(0.12, GAME_CONFIG.openPercent - obstaclesPassed * 0.002);
                CONFIG.dangerPercent = Math.min(0.35, GAME_CONFIG.dangerPercent + obstaclesPassed * 0.003);
            }
        }
        
        function createPlatformAtIndex(index, arrayIndex) {
            const group = new THREE.Group();

            const fullCircle = Math.PI * 2;
            const openSize = fullCircle * CONFIG.openPercent;
            const dangerSize = fullCircle * CONFIG.dangerPercent;

            const openStart = 0;
            const openEnd = openStart + openSize;

            let dangerStart = openEnd + 0.55 + Math.random() * (fullCircle - openSize - dangerSize - 1.1);
            let dangerEnd = dangerStart + dangerSize;
            if (dangerEnd >= fullCircle) dangerEnd -= fullCircle;

            const safeRanges = subtractWrappedRange(
                [{ start: openEnd, end: openStart, wrap: true }],
                [{ start: dangerStart, end: dangerEnd, wrap: dangerStart > dangerEnd }]
            );

            let rotationY = Math.random() * Math.PI * 2;

            group.rotation.y = rotationY;
            group.position.y = 3 - arrayIndex * CONFIG.platformGap;

            const segments = [];
            const currentSafeColor = OBSTACLE_COLORS[currentObstacleColorIndex];

            safeRanges.forEach(range => {
                const parts = unwrapRange(range.start, range.end);
                parts.forEach(part => {
                    const mesh = createArcMesh(part.start, part.end, currentSafeColor);
                    group.add(mesh);
                    segments.push(mesh);
                });
            });

            const dangerParts = unwrapRange(dangerStart, dangerEnd, dangerStart > dangerEnd);
            dangerParts.forEach(part => {
                const mesh = createArcMesh(part.start, part.end, COLORS.danger);
                group.add(mesh);
                segments.push(mesh);
            });

            platformRoot.add(group);

            return {
                index,
                group,
                segments,
                openStart,
                openEnd,
                dangerStart,
                dangerEnd,
                broken: false
            };
        }
        
        function goToNextStage() {
            addMorePlatforms();
            level++;
            updateUI();
        }

        function holdOnCurrentPlatform() {
            const current = platforms[currentPlatformIndex];
            if (!current || current.broken) return false;

            const top = getPlatformTopY(currentPlatformIndex);
            const bottom = ball.position.y - CONFIG.ballRadius;
            const dist = Math.abs(bottom - top);

            if (dist <= 0.14) {
                if (ballIsOnDanger(current)) {
                    createSplash(ball.position.clone(), COLORS.danger);
                    gameOver();
                    return true;
                }

                if (!ballIsOnOpen(current)) {
                    ball.position.y = top + CONFIG.ballRadius;
                    if (ballVelocity < 0) {
                        ballVelocity = CONFIG.bounceForce;
                        createSplash(ball.position.clone(), ballOnFire ? 0xff4500 : COLORS.ball);
                    }
                    return true;
                }
            }

            return false;
        }

        function fallToLowerPlatform(prevBottom, currBottom) {
            for (let i = currentPlatformIndex + 1; i < platforms.length; i++) {
                const p = platforms[i];
                if (p.broken) continue;

                const top = getPlatformTopY(i);

                if (prevBottom >= top && currBottom <= top) {
                    if (ballIsOnOpen(p)) {
                        continue;
                    }

                    if (ballIsOnDanger(p)) {
                        createSplash(ball.position.clone(), COLORS.danger);
                        gameOver();
                        return true;
                    }

                    const jumped = i - currentPlatformIndex;

                    for (let j = currentPlatformIndex; j < i; j++) {
                        breakPlatform(j);
                    }

                    // Calculate earnings - aumenta conforme passa mais obstaculos
                    let baseEarn = GAME_CONFIG.baseEarn * (1 + obstaclesPassed * 0.05);
                    let earned = 0;
                    if (jumped > 1) {
                        score += jumped * 5;
                        earned = baseEarn * jumped * 1.5;
                        showCombo(jumped);
                    } else {
                        score += 1;
                        earned = baseEarn;
                    }
                    
                    currentBalance += earned;
                    obstaclesPassed += jumped;
                    
                    showGainPopup(earned);
                    updateBallAppearance();
                    updateObstacleColors();
                    updateDifficulty();

                    placeBallOnPlatform(i, false);

                    if (i > 0 && i % 10 === 0) {
                        level++;
                    }

                    updateUI();
                    createSplash(ball.position.clone(), ballOnFire ? 0xff4500 : COLORS.ball);
                    return true;
                }
            }

            return false;
        }

        function resolveBall() {
            if (ballVelocity < -CONFIG.maxFallSpeed) {
                ballVelocity = -CONFIG.maxFallSpeed;
            }

            const prevBottom = (ball.position.y - ballVelocity) - CONFIG.ballRadius;
            const currBottom = ball.position.y - CONFIG.ballRadius;

            if (holdOnCurrentPlatform()) return;
            fallToLowerPlatform(prevBottom, currBottom);
        }

        function onWindowResize() {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        }

        function onPointerDown(e) {
            if (!isPlaying) return;
            isDragging = true;
            lastMouseX = e.clientX || e.pageX;
        }

        function onTouchStart(e) {
            if (!isPlaying) return;
            e.preventDefault();
            isDragging = true;
            lastMouseX = e.touches[0].clientX;
        }

        function onPointerMove(e) {
            if (!isDragging || !isPlaying) return;

            const currentX = e.clientX || e.pageX || (e.touches && e.touches[0].clientX);
            if (currentX === undefined) return;

            const deltaX = currentX - lastMouseX;
            platformRoot.rotation.y += deltaX * CONFIG.rotationSensitivity;
            lastMouseX = currentX;
        }

        function onTouchMove(e) {
            if (!isDragging || !isPlaying) return;
            e.preventDefault();

            const currentX = e.touches[0].clientX;
            const deltaX = currentX - lastMouseX;
            platformRoot.rotation.y += deltaX * CONFIG.rotationSensitivity;
            lastMouseX = currentX;
        }

        function onPointerUp() {
            isDragging = false;
        }

        function animate() {
            requestAnimationFrame(animate);

            if (isPlaying && !gameFinished) {
                ballVelocity -= CONFIG.gravity;
                ball.position.y += ballVelocity;
                ball.rotation.x -= ballVelocity * 3.2;

                resolveBall();
                updateFireEffect();

                const targetCamY = ball.position.y + 2.2;
                camera.position.y += (targetCamY - camera.position.y) * CONFIG.cameraLerp;
                camera.lookAt(0, ball.position.y - 0.8, 0);

                if (currentPlatformIndex >= platforms.length - 5) {
                    addMorePlatforms();
                }

                updateSplash();
                updateBreakingPieces();
            }

            renderer.render(scene, camera);
        }

        function init() {
            scene = new THREE.Scene();
            scene.background = null;

            camera = new THREE.PerspectiveCamera(50, window.innerWidth / window.innerHeight, 0.1, 1000);
            camera.position.set(0, 4, 10);

            renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
            renderer.setSize(window.innerWidth, window.innerHeight);
            renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
            document.getElementById('gameContainer').insertBefore(renderer.domElement, document.getElementById('ui'));

            const ambientLight = new THREE.AmbientLight(0xffffff, 0.65);
            scene.add(ambientLight);

            const directionalLight = new THREE.DirectionalLight(0xffffff, 0.95);
            directionalLight.position.set(5, 10, 8);
            scene.add(directionalLight);

            platformRoot = new THREE.Group();
            scene.add(platformRoot);

            createTower();
            createBall();
            createAllPlatforms();
            placeBallOnPlatform(0, true);
            updateUI();

            window.addEventListener('resize', onWindowResize);

            renderer.domElement.addEventListener('mousedown', onPointerDown);
            window.addEventListener('mousemove', onPointerMove);
            window.addEventListener('mouseup', onPointerUp);

            renderer.domElement.addEventListener('touchstart', onTouchStart, { passive: false });
            window.addEventListener('touchmove', onTouchMove, { passive: false });
            window.addEventListener('touchend', onPointerUp);

            animate();
        }

        init();
    </script>
</body>
</html>
