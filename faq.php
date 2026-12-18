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


include_once __DIR__ . '/header.php';

$activeCategory = isset($_GET['category']) ? htmlspecialchars($_GET['category']) : 'delivery';
$searchQuery = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';

$categories = [
    'delivery' => t('faq', 'categories')['delivery'],
    'pickup' => t('faq', 'categories')['pickup'],
    'account' => t('faq', 'categories')['account'],
    'tracking' => t('faq', 'categories')['tracking'],
    'returns' => t('faq', 'categories')['returns'],
    'payment' => t('faq', 'categories')['payment']
];

$questions = [];
foreach (array_keys($categories) as $category) {
    for ($i = 1; $i <= 5; $i++) {
        $key = "{$category}_{$i}";
        if (isset(t('faq', 'questions')[$key])) {
            $questions[$category][] = [
                'id' => $key,
                'question' => t('faq', 'questions')[$key]['question'],
                'answer' => t('faq', 'questions')[$key]['answer']
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo strtolower($translator->getCurrentLanguage()); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('faq', 'page_title'); ?> - Mondial Relay</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #96154a;
            --primary-light: #b72a62;
            --primary-dark: #7a0c39;
            --secondary-color: #333333;
            --light-gray: #f5f5f5;
            --medium-gray: #e0e0e0;
            --dark-gray: #666666;
            --shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }

        .faq-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .faq-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .faq-header h1 {
            font-size: 32px;
            color: var(--primary-color);
            margin-bottom: 15px;
        }

        .faq-header p {
            font-size: 16px;
            color: var(--secondary-color);
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .faq-search {
            margin-bottom: 40px;
            text-align: center;
        }

        .search-box {
            display: flex;
            max-width: 600px;
            margin: 0 auto;
            box-shadow: var(--shadow);
            border-radius: var(--border-radius);
            overflow: hidden;
        }

        .search-input {
            flex: 1;
            padding: 15px 20px;
            border: none;
            font-size: 16px;
        }

        .search-input:focus {
            outline: none;
        }

        .search-button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 0 25px;
            cursor: pointer;
            font-size: 16px;
            transition: var(--transition);
        }

        .search-button:hover {
            background-color: var(--primary-dark);
        }

        .faq-categories {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
            margin-bottom: 40px;
        }

        .category-tab {
            padding: 12px 20px;
            background-color: white;
            border: 1px solid var(--medium-gray);
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 15px;
            font-weight: 500;
            transition: var(--transition);
            color: var(--secondary-color);
            text-decoration: none;
        }

        .category-tab:hover {
            background-color: #f0f0f0;
        }

        .category-tab.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .faq-item {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 20px;
            overflow: hidden;
        }

        .faq-question {
            padding: 20px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: var(--primary-color);
            transition: var(--transition);
        }

        .faq-question:hover {
            background-color: var(--light-gray);
        }

        .faq-question i {
            transition: var(--transition);
        }

        .faq-answer {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
        }

        .faq-answer-content {
            padding-bottom: 20px;
            color: var(--secondary-color);
            line-height: 1.6;
        }

        .faq-item.active .faq-question {
            background-color: #f9f9f9;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }

        .faq-item.active .faq-answer {
            max-height: 1000px;
            padding-top: 10px;
            padding-bottom: 10px;
        }

        .no-results {
            text-align: center;
            padding: 40px;
            color: var(--dark-gray);
            font-style: italic;
        }

        .faq-contact {
            background-color: #f9f9f9;
            border-radius: var(--border-radius);
            padding: 30px;
            text-align: center;
            margin-top: 40px;
        }

        .faq-contact h3 {
            font-size: 20px;
            color: var(--secondary-color);
            margin-bottom: 15px;
        }

        .contact-button {
            display: inline-block;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: var(--border-radius);
            font-weight: 600;
            margin-top: 10px;
            transition: var(--transition);
        }

        .contact-button:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }

        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .back-to-top.show {
            opacity: 1;
            visibility: visible;
        }

        .back-to-top:hover {
            background-color: var(--primary-dark);
        }

        @media (max-width: 768px) {
            .faq-categories {
                flex-direction: column;
                gap: 10px;
            }

            .category-tab {
                width: 100%;
                text-align: center;
            }

            .search-box {
                flex-direction: column;
            }

            .search-button {
                padding: 12px 0;
            }
        }
    </style>
</head>
<body>
    <div class="faq-container">
        <div class="faq-header">
            <h1><?php echo t('faq', 'page_title'); ?></h1>
            <p><?php echo t('faq', 'page_subtitle'); ?></p>
        </div>

        <div class="faq-search">
            <form action="faq.php" method="GET">
                <div class="search-box">
                    <input type="text" name="search" class="search-input" placeholder="<?php echo t('faq', 'search_placeholder'); ?>" value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <button type="submit" class="search-button"><?php echo t('faq', 'search_button'); ?></button>
                </div>
            </form>
        </div>

        <div class="faq-categories">
            <?php foreach ($categories as $catKey => $catName): ?>
                <a href="?category=<?php echo $catKey; ?>" class="category-tab <?php echo $activeCategory === $catKey ? 'active' : ''; ?>">
                    <?php echo $catName; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="faq-content">
            <?php
            $displayedQuestions = [];
            
            if (!empty($searchQuery)) {
                // Afficher les résultats de recherche
                $found = false;
                foreach ($questions as $category => $categoryQuestions) {
                    foreach ($categoryQuestions as $question) {
                        if (
                            stripos($question['question'], $searchQuery) !== false ||
                            stripos($question['answer'], $searchQuery) !== false
                        ) {
                            $displayedQuestions[] = $question;
                            $found = true;
                        }
                    }
                }
                
                if (!$found): ?>
                    <div class="no-results"><?php echo t('faq', 'no_results'); ?></div>
                <?php endif;
            } else {
                // Afficher les questions de la catégorie active
                $displayedQuestions = $questions[$activeCategory] ?? [];
            }
            
            foreach ($displayedQuestions as $question): ?>
                <div class="faq-item" id="<?php echo $question['id']; ?>">
                    <div class="faq-question">
                        <span><?php echo $question['question']; ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content"><?php echo $question['answer']; ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="faq-contact">
            <h3><?php echo t('faq', 'still_need_help'); ?></h3>
            <a href="contact.php" class="contact-button"><?php echo t('faq', 'contact_us'); ?></a>
        </div>

        <div class="back-to-top" id="backToTop">
            <i class="fas fa-arrow-up"></i>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const faqItems = document.querySelectorAll('.faq-item');
            const backToTopButton = document.getElementById('backToTop');

            // Gestion des FAQ items
            faqItems.forEach(item => {
                const question = item.querySelector('.faq-question');
                
                question.addEventListener('click', () => {
                    const isActive = item.classList.contains('active');
                    
                    // Fermer tous les autres éléments
                    faqItems.forEach(otherItem => {
                        if (otherItem !== item) {
                            otherItem.classList.remove('active');
                        }
                    });
                    
                    // Basculer l'état actif de l'élément cliqué
                    item.classList.toggle('active', !isActive);
                });
            });

            // Gestion du bouton "retour en haut"
            window.addEventListener('scroll', () => {
                if (window.pageYOffset > 300) {
                    backToTopButton.classList.add('show');
                } else {
                    backToTopButton.classList.remove('show');
                }
            });

            backToTopButton.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });

            // Si une ancre est spécifiée dans l'URL, ouvrir cette FAQ
            const hash = window.location.hash;
            if (hash) {
                const targetFaq = document.querySelector(hash);
                if (targetFaq) {
                    targetFaq.classList.add('active');
                    setTimeout(() => {
                        targetFaq.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }, 100);
                }
            }
        });
    </script>
</body>
</html>

<?php include_once __DIR__ . '/footer.php'; ?>
