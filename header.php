<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once "lang.php";
include_once "security.php";
$cacheBuster = date('YmdH'); // Changes every hour
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
<meta charset="UTF-8">
<title><?php echo t('app_title'); ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?php echo $cacheBuster; ?>">
<style>
.top-bar {
    background: #f8f9fa;
    padding: 8px 20px;
    display: flex;
    justify-content: flex-end;
    border-bottom: 1px solid #e0e0e0;
}
.lang-switcher-top {
    position: relative;
}
.lang-button {
    background: white;
    padding: 6px 14px;
    border-radius: 20px;
    border: 1px solid #ddd;
    cursor: pointer;
    color: #333;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.9em;
    transition: all 0.2s;
}
.lang-button:hover {
    border-color: #3b49df;
    box-shadow: 0 2px 8px rgba(59, 73, 223, 0.15);
}
.lang-dropdown {
    display: none;
    position: absolute;
    right: 0;
    top: 100%;
    margin-top: 5px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
    min-width: 150px;
    overflow: hidden;
    z-index: 1000;
    border: 1px solid #e0e0e0;
}
.lang-switcher-top:hover .lang-dropdown {
    display: block;
}
.lang-dropdown a {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 16px;
    color: #333;
    text-decoration: none;
    transition: background 0.2s;
    font-size: 0.95em;
}
.lang-dropdown a:hover {
    background: #f5f5f5;
}
.lang-dropdown a.active {
    background: linear-gradient(135deg, #3b49df 0%, #5560ff 100%);
    color: white;
    font-weight: 600;
}
</style>
</head>
<body>
<div class="top-bar">
    <div class="lang-switcher-top">
        <div class="lang-button">
            <span><?php echo $lang == 'ja' ? '🇯🇵' : '🇩🇪'; ?></span>
            <span><?php echo $lang == 'ja' ? '日本語' : 'Deutsch'; ?></span>
            <span style="font-size: 0.7em;">▼</span>
        </div>
        <div class="lang-dropdown">
            <a href="?lang=ja<?php echo isset($_GET['folder_id']) ? '&folder_id='.$_GET['folder_id'] : ''; ?>" class="<?php echo $lang == 'ja' ? 'active' : ''; ?>">
                <span>🇯🇵</span>
                <span><?php echo $lang == 'ja' ? '日本語' : 'Japanisch'; ?></span>
            </a>
            <a href="?lang=de<?php echo isset($_GET['folder_id']) ? '&folder_id='.$_GET['folder_id'] : ''; ?>" class="<?php echo $lang == 'de' ? 'active' : ''; ?>">
                <span>🇩🇪</span>
                <span><?php echo $lang == 'de' ? 'Deutsch' : 'ドイツ語'; ?></span>
            </a>
        </div>
    </div>
</div>
<header>
    <h1><?php echo t('app_title'); ?></h1>
    <?php if(isset($_SESSION['user_id'])): ?>
        <nav>
            <ul>
                <li class="red"><a href="index.php"><?php echo t('home'); ?></a></li>
                <li><a href="add.php"><?php echo t('add_word'); ?></a></li>
                <li><a href="quiz.php"><?php echo t('learning_mode'); ?></a></li>
                <li><a href="import.php"><?php echo t('import_csv'); ?></a></li>
                <li><a href="export.php"><?php echo t('export_csv'); ?></a></li>
                <li><a href="logout.php"><?php echo t('logout'); ?></a></li>
            </ul>
        </nav>
    <?php else: ?>
        <nav>
            <a href="login.php"><?php echo t('login'); ?></a> |
            <a href="register.php"><?php echo t('register'); ?></a>
        </nav>
    <?php endif; ?>
    <hr>
</header>
<?php if ($flash = get_flash_message()): ?>
<div class="flash-message flash-<?php echo htmlspecialchars($flash['type']); ?>">
    <?php echo htmlspecialchars($flash['message']); ?>
</div>
<?php endif; ?>
<main>
