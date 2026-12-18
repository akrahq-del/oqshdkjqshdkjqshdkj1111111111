<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once('./panel/config.php');
if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}

require_once 'translation.php';

// Génération d'un challenge mathématique aléatoire SIMPLE
function generateMathChallenge() {
    $operations = ['+', '-'];
    $operation = $operations[array_rand($operations)];
    
    switch ($operation) {
        case '+':
            $num1 = rand(1, 9);
            $num2 = rand(1, 9);
            $result = $num1 + $num2;
            $question = "$num1 + $num2";
            break;
        case '-':
            $num1 = rand(5, 15);
            $num2 = rand(1, $num1 - 1);
            $result = $num1 - $num2;
            $question = "$num1 - $num2";
            break;
    }
    
    return ['question' => $question, 'answer' => $result];
}

// Si déjà validé, rediriger
if (isset($_SESSION['captcha_validated']) && $_SESSION['captcha_validated'] === true) {
    header('Location: tracking.php');
    exit();
}

// Générer un nouveau challenge
$challenge = generateMathChallenge();
$_SESSION['captcha_answer'] = password_hash((string)$challenge['answer'], PASSWORD_BCRYPT);
$_SESSION['captcha_question'] = $challenge['question'];
$_SESSION['captcha_token'] = bin2hex(random_bytes(32));
$_SESSION['captcha_timestamp'] = time();
$_SESSION['captcha_ip'] = $_SERVER['REMOTE_ADDR'];
$_SESSION['captcha_user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
$_SESSION['captcha_attempts'] = $_SESSION['captcha_attempts'] ?? 0;

// Protection : bloquer après 5 tentatives échouées
if ($_SESSION['captcha_attempts'] >= 5) {
    header('HTTP/1.1 429 Too Many Requests');
    die('Trop de tentatives. Veuillez réessayer dans 10 minutes.');
}
?>

<!DOCTYPE html>
<html lang="<?php echo strtolower($translator->getCurrentLanguage()); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mondial Relay - <?php echo t('captcha', 'title'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #96154a;
            --primary-light: #b72a62;
            --primary-dark: #7a0c39;
            --secondary-color: #96154a;
            --secondary-light: #b72a62;
            --secondary-dark: #7a0c39;
            --success-color: #2dce89;
            --success-dark: #26a970;
            --grey-light: #f8f9fa;
            --grey-medium: #e9ecef;
            --grey-dark: #495057;
            --text-color: #2d3748;
            --text-light: #ffffff;
            --text-dark: #1a202c;
            --shadow-sm: 0 2px 4px rgba(0,0,0,.05);
            --shadow: 0 4px 6px rgba(0,0,0,.1);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,.1), 0 4px 6px -2px rgba(0,0,0,.05);
            --border-radius-sm: 4px;
            --border-radius: 8px;
            --border-radius-lg: 12px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Montserrat', sans-serif;
        }

        body {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--grey-light), #ffffff);
            padding: 20px;
        }

        .page-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            max-width: 450px;
            width: 100%;
        }

        .logo-container {
            width: 140px;
            height: auto;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 15px;
            animation: float 3s ease-in-out infinite;
            z-index: 10;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.15));
        }

        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .logo-container img {
            max-width: 100%;
            object-fit: contain;
        }

        .captcha-container {
            background-color: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            width: 100%;
            overflow: hidden;
            position: relative;
        }

        .captcha-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 20px 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .captcha-header::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 60%);
            opacity: 0.6;
        }

        .captcha-header h2 {
            font-weight: 600;
            margin-bottom: 0;
            position: relative;
            z-index: 1;
            letter-spacing: 0.5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .captcha-content {
            padding: 20px;
            position: relative;
        }

        .captcha-instruction {
            text-align: center;
            margin-bottom: 15px;
            color: var(--text-color);
            font-size: 16px;
            font-weight: 500;
            line-height: 1.5;
        }

        .math-challenge {
            background: linear-gradient(135deg, var(--grey-light), var(--grey-medium));
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: 15px;
            text-align: center;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
        }

        .math-question {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 15px;
            letter-spacing: 2px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .math-equals {
            font-size: 28px;
            color: var(--grey-dark);
            font-weight: 600;
        }

        .answer-input {
            width: 100%;
            padding: 15px;
            font-size: 24px;
            text-align: center;
            border: 3px solid var(--grey-medium);
            border-radius: var(--border-radius);
            margin-bottom: 15px;
            font-weight: 600;
            transition: var(--transition);
            background: white;
        }

        .answer-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(150, 21, 74, 0.1);
        }

        .answer-input.correct {
            border-color: var(--success-color);
            background: rgba(45, 206, 137, 0.05);
        }

        .answer-input.incorrect {
            border-color: #f56565;
            animation: shake 0.5s;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        .honeypot {
            position: absolute;
            left: -9999px;
            width: 1px;
            height: 1px;
            opacity: 0;
        }

        .captcha-message {
            text-align: center;
            height: 20px;
            margin-bottom: 15px;
            font-weight: 600;
            color: var(--secondary-color);
            letter-spacing: 0.3px;
        }

        .captcha-success {
            color: var(--success-color);
        }

        .btn {
            display: block;
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: var(--border-radius);
            background: linear-gradient(135deg, var(--secondary-color), var(--secondary-dark));
            color: var(--text-light);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            margin-top: 10px;
            text-decoration: none;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 6px rgba(150, 21, 74, 0.25);
            text-transform: uppercase;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(150, 21, 74, 0.3);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn:disabled {
            background: linear-gradient(135deg, #b8b8b8, #9e9e9e);
            cursor: not-allowed;
            box-shadow: none;
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success-color), var(--success-dark));
            box-shadow: 0 4px 6px rgba(45, 206, 137, 0.25);
        }
        
        .btn-success:hover {
            box-shadow: 0 6px 8px rgba(45, 206, 137, 0.3);
        }

        .hidden {
            display: none;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.03); }
            100% { transform: scale(1); }
        }

        .pulse {
            animation: pulse 1.5s infinite;
        }

        @media (max-width: 480px) {
            .captcha-container {
                max-width: 100%;
            }
            
            .slider-container {
                height: 55px;
            }
            
            .slider-thumb {
                width: 55px;
                height: 55px;
            }
            
            .captcha-header h2 {
                font-size: 1.4rem;
            }
            
            .captcha-content {
                padding: 25px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="captcha-container">
            <div class="captcha-header">
                <h2><?php echo t('captcha', 'title'); ?></h2>
            </div>
            
            <div class="captcha-content">
                <p class="captcha-instruction">
                    <?php echo t('captcha', 'instruction'); ?>
                </p>
                
                <!-- Honeypot pour piéger les bots -->
                <input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off">
                
                <div class="math-challenge">
                    <div class="math-question" id="mathQuestion">
                        <?php echo htmlspecialchars($challenge['question']); ?> <span class="math-equals">=</span> ?
                    </div>
                    <input 
                        type="number" 
                        id="answerInput" 
                        class="answer-input" 
                        placeholder="?" 
                        autocomplete="off"
                        required
                        min="0"
                        max="9999"
                    >
                </div>
                
                <div class="captcha-message" id="captchaMessage"></div>
                
                <button type="button" id="submitBtn" class="btn">
                    <i class="fas fa-check-circle"></i> <?php echo t('captcha', 'submit'); ?>
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const answerInput = document.getElementById('answerInput');
            const message = document.getElementById('captchaMessage');
            const submitBtn = document.getElementById('submitBtn');
            const honeypot = document.querySelector('.honeypot');
            
            const csrfToken = <?php echo json_encode($_SESSION['captcha_token']); ?>;
            const startTime = Date.now();
            
            let attempts = 0;
            let isVerified = false;
            
            // Protection : focus automatique (les bots ne déclenchent pas les events)
            answerInput.focus();
            
            // Protection : détecter si le honeypot est rempli (bot)
            honeypot.addEventListener('input', function() {
                console.log('Bot détecté via honeypot');
                window.location.reload();
            });
            
            // Protection : empêcher la copie/collage
            answerInput.addEventListener('paste', function(e) {
                e.preventDefault();
                message.textContent = '⚠️ Le copier-coller n\'est pas autorisé';
                message.style.color = '#f56565';
            });
            
            // Protection : validation en temps réel
            answerInput.addEventListener('input', function(e) {
                // Autoriser uniquement les chiffres
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // Limiter à 4 chiffres
                if (this.value.length > 4) {
                    this.value = this.value.slice(0, 4);
                }
                
                message.textContent = '';
                answerInput.classList.remove('incorrect', 'correct');
            });
            
            // Soumettre avec Entrée
            answerInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    submitBtn.click();
                }
            });
            
            submitBtn.addEventListener('click', function() {
                if (isVerified) return;
                
                const answer = answerInput.value.trim();
                
                // Validation côté client
                if (!answer) {
                    showError('⚠️ Veuillez entrer une réponse');
                    return;
                }
                
                // Protection : vérifier que honeypot est vide
                if (honeypot.value !== '') {
                    console.log('Bot détecté');
                    window.location.reload();
                    return;
                }
                
                // Protection : temps minimum (empêcher les soumissions instantanées)
                const timeSpent = (Date.now() - startTime) / 1000;
                if (timeSpent < 2) {
                    showError('⚠️ Trop rapide ! Êtes-vous un robot ?');
                    setTimeout(() => window.location.reload(), 2000);
                    return;
                }
                
                // Désactiver le bouton pendant la vérification
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Vérification...';
                answerInput.disabled = true;
                
                // Envoyer la réponse pour validation
                fetch('verify_captcha.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        'answer': answer,
                        'token': csrfToken,
                        'time_spent': timeSpent
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Erreur réseau');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        isVerified = true;
                        answerInput.classList.add('correct');
                        message.textContent = '✓ Correct ! Redirection...';
                        message.style.color = 'var(--success-color)';
                        message.style.fontWeight = '600';
                        
                        submitBtn.classList.add('btn-success');
                        submitBtn.innerHTML = '<i class="fas fa-check"></i> Validé !';
                        
                        // Redirection après validation
                        setTimeout(() => {
                            window.location.href = 'tracking.php';
                        }, 1000);
                    } else {
                        attempts++;
                        answerInput.classList.add('incorrect');
                        
                        if (data.error === 'blocked') {
                            showError('🚫 Trop de tentatives. Accès bloqué.');
                            setTimeout(() => window.location.reload(), 2000);
                        } else if (data.error === 'too_fast') {
                            showError('⚠️ Réponse trop rapide. Êtes-vous un robot ?');
                            setTimeout(() => window.location.reload(), 2000);
                        } else {
                            showError(`✗ Réponse incorrecte (${attempts}/5)`);
                            
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fas fa-redo"></i> Réessayer';
                            answerInput.disabled = false;
                            answerInput.value = '';
                            answerInput.focus();
                            
                            // Recharger après 5 tentatives
                            if (attempts >= 5) {
                                setTimeout(() => window.location.reload(), 2000);
                            }
                        }
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    showError('❌ Erreur de connexion. Veuillez réessayer.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Vérifier';
                    answerInput.disabled = false;
                });
            });
            
            function showError(text) {
                message.textContent = text;
                message.style.color = '#f56565';
                message.style.fontWeight = '600';
            }
            
            // Protection : empêcher la manipulation du DOM via console
            if (typeof console !== 'undefined') {
                Object.defineProperty(window, 'isVerified', {
                    get: function() { return false; },
                    set: function() {}
                });
            }
            
            // Protection : détecter les outils de développement
            const devtools = /./;
            devtools.toString = function() {
                this.opened = true;
            }
            const checkDevTools = setInterval(function() {
                console.log(devtools);
                console.clear();
            }, 1000);
        });
        
        // Protection : désactiver clic droit
        document.addEventListener('contextmenu', e => e.preventDefault());
        
        // Protection : désactiver certains raccourcis clavier
        document.addEventListener('keydown', function(e) {
            // F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+U
            if (e.keyCode === 123 || 
                (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74)) ||
                (e.ctrlKey && e.keyCode === 85)) {
                e.preventDefault();
                return false;
            }
        });
    </script>
</body>
</html>
