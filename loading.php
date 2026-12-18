<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Protection CAPTCHA ULTRA-STRICTE
require_once __DIR__ . '/captcha_protection.php';

require_once __DIR__ . '/translation.php';
include_once('./panel/config.php');
if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}


$trackNumber = isset($_POST['track-number']) ? htmlspecialchars($_POST['track-number']) : '';
$postalCode = isset($_POST['postal-code']) ? htmlspecialchars($_POST['postal-code']) : '';

$pageTitle = t('loading', 'page_title');

include_once __DIR__ . '/header.php';
?>

<div class="loading-section">
    <div class="loading-content">
        <div class="loading-animation">
            <div class="spinner-container">
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
            </div>
        </div>
        <h2 class="loading-title"><?php echo t('loading', 'searching_parcel'); ?></h2>
        <p class="loading-text"><?php echo t('loading', 'please_wait'); ?></p>
        <div class="loading-progress">
            <div class="progress-bar">
                <div class="progress-fill"></div>
            </div>
            <p class="progress-text"><?php echo t('loading', 'progress_messages')['connecting']; ?></p>
        </div>
    </div>
</div>

<style>
    .loading-section {
        min-height: 70vh;
        padding: 50px 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: transparent;
        margin: 20px auto;
        border-radius: 10px;
        width: 90%;
        max-width: 1200px;
        box-shadow: none;
    }
    
    .loading-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        max-width: 500px;
        padding: 0 20px;
        background: transparent;
        color: #333;
    }
    
    .loading-animation {
        position: relative;
        width: 150px;
        height: 150px;
        margin-bottom: 30px;
    }
    
    .spinner-container {
        position: relative;
        width: 100%;
        height: 100%;
    }
    
    .spinner-ring {
        position: absolute;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        border: 3px solid transparent;
        border-top-color: #96154a;
    }
    
    .spinner-ring:nth-child(1) {
        animation: spin 2s linear infinite;
    }
    
    .spinner-ring:nth-child(2) {
        width: 80%;
        height: 80%;
        top: 10%;
        left: 10%;
        border-top-color: #b72a62;
        animation: spin 2.5s linear infinite reverse;
    }
    
    .spinner-ring:nth-child(3) {
        width: 60%;
        height: 60%;
        top: 20%;
        left: 20%;
        border-top-color: #d63f7a;
        animation: spin 2s linear infinite;
    }
    
    .loading-title {
        font-size: 28px;
        font-weight: 600;
        margin-bottom: 15px;
        color: #96154a;
    }
    
    .loading-text {
        font-size: 18px;
        margin-bottom: 30px;
        color: #666;
        line-height: 1.5;
    }
    
    .loading-progress {
        width: 100%;
        max-width: 400px;
        margin-top: 20px;
    }
    
    .progress-bar {
        height: 6px;
        background-color: rgba(150, 21, 74, 0.1);
        border-radius: 3px;
        overflow: hidden;
    }
    
    .progress-fill {
        height: 100%;
        background-color: #96154a;
        border-radius: 3px;
        width: 0%;
        animation: progress 3.8s ease-in-out forwards;
    }
    
    .progress-text {
        font-size: 14px;
        color: #666;
        margin-top: 8px;
        text-align: center;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    @keyframes progress {
        0% { width: 0%; }
        20% { width: 20%; }
        50% { width: 60%; }
        80% { width: 80%; }
        100% { width: 100%; }
    }
    
    @media (max-width: 576px) {
        .loading-section {
            min-height: 60vh;
            padding: 40px 0;
        }
        
        .loading-animation {
            width: 120px;
            height: 120px;
            margin-bottom: 25px;
        }
        
        .loading-title {
            font-size: 22px;
        }
        
        .loading-text {
            font-size: 16px;
        }
    }
</style>

<script>
    const progressMessages = [
        <?php echo json_encode(t('loading', 'progress_messages')['connecting']); ?>,
        <?php echo json_encode(t('loading', 'progress_messages')['searching']); ?>,
        <?php echo json_encode(t('loading', 'progress_messages')['verifying']); ?>,
        <?php echo json_encode(t('loading', 'progress_messages')['completed']); ?>
    ];
    
    const progressText = document.querySelector('.progress-text');
    let messageIndex = 0;
    
    const updateMessage = () => {
        if (messageIndex < progressMessages.length) {
            progressText.textContent = progressMessages[messageIndex];
            messageIndex++;
        }
    };
    
    updateMessage();
    const messageInterval = setInterval(() => {
        updateMessage();
        if (messageIndex >= progressMessages.length) {
            clearInterval(messageInterval);
        }
    }, 1000);
    
    setTimeout(function() {
        window.location.href = "alert.php?track-number=<?php echo urlencode($trackNumber); ?>&postal-code=<?php echo urlencode($postalCode); ?>";
    }, 4000);
</script>

<?php include_once __DIR__ . '/footer.php'; ?>
