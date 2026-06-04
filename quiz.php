<?php 
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$folder_id = $_GET['folder_id'] ?? null;
$mode = $_GET['mode'] ?? null;

if($folder_id){
    $stmt = $pdo->prepare("SELECT * FROM vocabulary WHERE user_id=? AND folder_id=?");
    $stmt->execute([$_SESSION['user_id'], $folder_id]);
}else{
    $stmt = $pdo->prepare("SELECT * FROM vocabulary WHERE user_id=?");
    $stmt->execute([$_SESSION['user_id']]);
}
$words = $stmt->fetchAll();

$foldersStmt = $pdo->prepare("SELECT * FROM folders WHERE user_id=?");
$foldersStmt->execute([$_SESSION['user_id']]);
$folders = $foldersStmt->fetchAll();

if(!$words){
    include "header.php";
    echo "<p>単語がありません。まず単語を追加してください。</p>";
    echo '<a href="index.php" class="btn">戻る</a>';
    include "footer.php";
    exit;
}

if($mode === null){
    include "header.php";
    ?>
    <h2><?php echo t('select_mode'); ?></h2>
    <p><?php echo t('select_learning_method'); ?>:</p>
    <form method="GET" style="margin-top: 20px;">
        <div style="margin-bottom: 10px;">
            <label for="folder_id"><?php echo t('learning_range'); ?>:</label>
            <select name="folder_id" id="folder_id">
                <option value=""><?php echo t('all_words'); ?></option>
                <?php foreach($folders as $f): ?>
                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex; gap:10px;">
            <button type="submit" name="mode" value="mc" class="btn" style="background-color:#4CAF50;"><?php echo t('learn_multiple_choice'); ?></button>
            <button type="submit" name="mode" value="card" class="btn" style="background-color:#2196F3;"><?php echo t('learn_flashcard'); ?></button>
        </div>
    </form>
    <a href="index.php" class="btn" style="margin-top: 20px; display:inline-block;"><?php echo t('back'); ?></a>
    <?php
    include "footer.php";
    exit;
}

if($mode == 'mc') unset($_SESSION['card_order'], $_SESSION['card_index'], $_SESSION['card_folder']);
if($mode == 'card') unset($_SESSION['mc_order'], $_SESSION['mc_index'], $_SESSION['mc_correct'], $_SESSION['mc_folder']);

$wordsById = [];
foreach($words as $w) $wordsById[$w['id']] = $w;

// ============= FLASHCARD MODE =============
if($mode == 'card'){
    if(!isset($_SESSION['card_order']) || ($_SESSION['card_folder'] ?? '') !== ($folder_id ?? '')){
        $_SESSION['card_order'] = array_values(array_column($words, 'id'));
        shuffle($_SESSION['card_order']);
        $_SESSION['card_index'] = 0;
        $_SESSION['card_folder'] = $folder_id ?? '';
        $_SESSION['quiz_start_time'] = time();
    }

    $order = $_SESSION['card_order'];
    $index = $_SESSION['card_index'];

    if(isset($_POST['next'])){
        $_SESSION['card_index']++;
        header("Location: quiz.php?mode=card".($folder_id ? "&folder_id=$folder_id" : ""));
        exit;
    }

    include "header.php";

    if($index >= count($order)):
    ?>
        <h2>フラッシュカード完了！</h2>
        <p>すべての単語を確認しました。もう一度学習しますか？</p>
        <a href="quiz.php" class="btn">モード選択に戻る</a>
        <a href="index.php" class="btn">ホームへ戻る</a>
        <?php include "footer.php"; exit; endif;

    $current_id = $order[$index];
    $current_word = $wordsById[$current_id];
    $show_answer = isset($_POST['show_answer']);
    $show_reading = isset($_GET['show_reading']) ? true : false;
    ?>

    <style>
    .timer-container {
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        text-align: center;
        min-width: 150px;
        z-index: 999;
        cursor: move;
        user-select: none;
    }
    .timer-container.dragging {
        opacity: 0.8;
        box-shadow: 0 6px 20px rgba(0,0,0,0.3);
    }
    .timer-display {
        font-size: 2em;
        font-weight: bold;
        margin: 10px 0;
    }
    .timer-label {
        font-size: 0.9em;
        opacity: 0.9;
    }
    .timer-progress {
        width: 100%;
        height: 8px;
        background-color: rgba(255,255,255,0.3);
        border-radius: 4px;
        margin-top: 10px;
        overflow: hidden;
    }
    .timer-progress-bar {
        height: 100%;
        background-color: #4CAF50;
        transition: width 1s linear;
    }
    .timer-message {
        font-size: 0.85em;
        margin-top: 10px;
        font-weight: bold;
    }
    </style>

    <div class="timer-container" id="timerBox">
        <div class="timer-label">⏱️ 学習時間</div>
        <div class="timer-display" id="timer">10:00</div>
        <div class="timer-progress">
            <div class="timer-progress-bar" id="progressBar"></div>
        </div>
        <div class="timer-message" id="timerMessage">頑張って！</div>
    </div>

    <script>
    var timerBox = document.getElementById('timerBox');
    var offsetX = 0, offsetY = 0, isMouseDown = false;
    var savedPos = localStorage.getItem('timerPosition');
    if(savedPos) {
        var pos = JSON.parse(savedPos);
        timerBox.style.left = pos.left;
        timerBox.style.top = pos.top;
        timerBox.style.right = 'auto';
        timerBox.style.bottom = 'auto';
    }
    timerBox.addEventListener('mousedown', function(e) {
        isMouseDown = true;
        offsetX = e.clientX - timerBox.getBoundingClientRect().left;
        offsetY = e.clientY - timerBox.getBoundingClientRect().top;
        timerBox.classList.add('dragging');
    });
    document.addEventListener('mousemove', function(e) {
        if(isMouseDown) {
            timerBox.style.right = 'auto';
            timerBox.style.bottom = 'auto';
            var newLeft = (e.clientX - offsetX) + 'px';
            var newTop = (e.clientY - offsetY) + 'px';
            timerBox.style.left = newLeft;
            timerBox.style.top = newTop;
            localStorage.setItem('timerPosition', JSON.stringify({left: newLeft, top: newTop}));
        }
    });
    document.addEventListener('mouseup', function() {
        isMouseDown = false;
        timerBox.classList.remove('dragging');
    });
    var startTime = <?= $_SESSION['quiz_start_time'] ?>;
    function updateTimer() {
        var now = Math.floor(Date.now() / 1000);
        var elapsed = now - startTime;
        var remaining = Math.max(0, 600 - elapsed);
        var minutes = Math.floor(remaining / 60);
        var seconds = remaining % 60;
        document.getElementById('timer').textContent = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
        document.getElementById('progressBar').style.width = Math.min(100, (elapsed / 600) * 100) + '%';
        var msg = document.getElementById('timerMessage');
        if(remaining === 0) {
            msg.textContent = '🎉 目標達成！';
            msg.style.color = '#FFD700';
        } else if(remaining <= 120) {
            msg.textContent = 'もう少し！';
        } else if(remaining <= 300) {
            msg.textContent = '半分以上！';
        } else {
            msg.textContent = '頑張って！';
        }
        if(remaining > 0) setTimeout(updateTimer, 1000);
    }
    updateTimer();
    </script>

    <h2><?php echo t('flashcard_learning'); ?></h2>
    <p><?php echo t('progress'); ?>: <?= $index+1 ?> / <?= count($order) ?></p>

    <div style="border: 3px solid #2196F3; padding: 40px; text-align: center; border-radius: 10px; margin: 20px 0; min-height: 200px; display: flex; align-items: center; justify-content: center;">
        <div>
            <p style="font-size: 0.9em; color: #666; margin-bottom: 20px;"><?php echo t('japanese'); ?>:</p>
            <h2 style="font-size: 3em; color: #FF6B6B; margin: 0;">
                <?= htmlspecialchars($current_word['word']) ?>
            </h2>
            
            <?php if($current_word['reading'] && !$show_answer): ?>
                <div style="margin: 20px 0; padding: 10px;">
                    <?php if(!$show_reading): ?>
                        <a href="quiz.php?mode=card&show_reading=1<?= $folder_id ? "&folder_id=$folder_id" : "" ?>" class="btn" style="background-color: #FF9800;">📖 <?php echo t('show_reading'); ?></a>
                    <?php else: ?>
                        <p style="font-size: 1.4em; color: #FF9800; font-weight: bold; margin: 0; padding: 10px; background-color: #fff8e1; border-radius: 4px;">
                            <?php echo t('reading'); ?>: <?= htmlspecialchars($current_word['reading']) ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if($show_answer): ?>
                <hr style="margin: 30px 0; border: 1px solid #ddd;">
                <p style="font-size: 0.9em; color: #666;"><?php echo t('german'); ?>:</p>
                <p style="font-size: 1.8em; color: #4CAF50; font-weight: bold;">
                    <?= htmlspecialchars($current_word['translation']) ?>
                </p>
                <?php if($current_word['reading']): ?>
                    <p style="font-size: 1.6em; color: #FF9800; font-weight: bold; margin-top: 20px; padding: 15px; background-color: #fff8e1; border-radius: 8px;">
                        <?php echo t('reading'); ?>: <?= htmlspecialchars($current_word['reading']) ?>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <form method="POST" style="text-align: center;">
        <?php if(!$show_answer): ?>
            <button name="show_answer" value="1" class="btn" style="font-size: 1.1em; padding: 10px 30px;"><?php echo t('show_answer'); ?></button>
        <?php else: ?>
            <button name="next" class="btn" style="font-size: 1.1em; padding: 10px 30px; background-color: #4CAF50;"><?php echo t('next_card'); ?></button>
        <?php endif; ?>
    </form>

    <a href="quiz.php" class="btn"><?php echo t('back_to_mode_selection'); ?></a>

    <?php
    include "footer.php";
    exit;
}

// ============= MULTIPLE CHOICE MODE =============
if($mode == 'mc'){
    if(!isset($_SESSION['mc_order']) || ($_SESSION['mc_folder'] ?? '') !== ($folder_id ?? '')){
        $_SESSION['mc_order'] = array_values(array_column($words, 'id'));
        shuffle($_SESSION['mc_order']);
        $_SESSION['mc_index'] = 0;
        $_SESSION['mc_correct'] = 0;
        $_SESSION['mc_folder'] = $folder_id ?? '';
        $_SESSION['quiz_start_time'] = time();
        unset($_SESSION['mc_options']);
        unset($_SESSION['mc_answer_result']);
    }

    $order = $_SESSION['mc_order'];
    $index = $_SESSION['mc_index'];

    if(isset($_POST['next_question'])){
        $_SESSION['mc_index']++;
        unset($_SESSION['mc_options'][$index]);
        unset($_SESSION['mc_answer_result']);
        header("Location: quiz.php?mode=mc".($folder_id ? "&folder_id=$folder_id" : ""));
        exit;
    }

    if(isset($_POST['submit_answer']) && isset($_POST['answer'])){
        $current_id = $order[$index];
        $current_word = $wordsById[$current_id];
        $is_correct = $_POST['answer'] == $current_word['translation'];
        if($is_correct){
            $_SESSION['mc_correct']++;
        }
        $_SESSION['mc_answer_result'] = [
            'is_correct' => $is_correct,
            'user_answer' => $_POST['answer'],
            'correct_answer' => $current_word['translation'],
            'word' => $current_word['word']
        ];
    }

    include "header.php";

    if($index >= count($order)):
    ?>
        <h2>多肢選択式クイズ終了！</h2>
        <p>あなたのスコアは <strong><?= $_SESSION['mc_correct'] ?> / <?= count($order) ?></strong></p>
        <a href="quiz.php" class="btn">モード選択に戻る</a>
        <a href="index.php" class="btn">ホームへ戻る</a>
        <?php $_SESSION['mc_index']=0; $_SESSION['mc_correct']=0; include "footer.php"; exit; endif;

    $current_id = $order[$index];
    $current_word = $wordsById[$current_id];

    if(!isset($_SESSION['mc_options'][$index])){
        $optionsPool = array_filter($words, fn($w) => $w['id'] != $current_id);
        shuffle($optionsPool);
        $options = array_slice($optionsPool, 0, 3);
        $options[] = $current_word;
        shuffle($options);
        $_SESSION['mc_options'][$index] = $options;
    }else{
        $options = $_SESSION['mc_options'][$index];
    }

    $show_hint = isset($_GET['show_hint']) ? true : false;
    ?>

    <style>
    .timer-container {
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        text-align: center;
        min-width: 150px;
        z-index: 999;
        cursor: move;
        user-select: none;
    }
    .timer-container.dragging {
        opacity: 0.8;
        box-shadow: 0 6px 20px rgba(0,0,0,0.3);
    }
    .timer-display {
        font-size: 2em;
        font-weight: bold;
        margin: 10px 0;
    }
    .timer-label {
        font-size: 0.9em;
        opacity: 0.9;
    }
    .timer-progress {
        width: 100%;
        height: 8px;
        background-color: rgba(255,255,255,0.3);
        border-radius: 4px;
        margin-top: 10px;
        overflow: hidden;
    }
    .timer-progress-bar {
        height: 100%;
        background-color: #4CAF50;
        transition: width 1s linear;
    }
    .timer-message {
        font-size: 0.85em;
        margin-top: 10px;
        font-weight: bold;
    }
    </style>

    <div class="timer-container" id="timerBox">
        <div class="timer-label">⏱️ 学習時間</div>
        <div class="timer-display" id="timer">10:00</div>
        <div class="timer-progress">
            <div class="timer-progress-bar" id="progressBar"></div>
        </div>
        <div class="timer-message" id="timerMessage">頑張って！</div>
    </div>

    <script>
    var timerBox = document.getElementById('timerBox');
    var offsetX = 0, offsetY = 0, isMouseDown = false;
    var savedPos = localStorage.getItem('timerPosition');
    if(savedPos) {
        var pos = JSON.parse(savedPos);
        timerBox.style.left = pos.left;
        timerBox.style.top = pos.top;
        timerBox.style.right = 'auto';
        timerBox.style.bottom = 'auto';
    }
    timerBox.addEventListener('mousedown', function(e) {
        isMouseDown = true;
        offsetX = e.clientX - timerBox.getBoundingClientRect().left;
        offsetY = e.clientY - timerBox.getBoundingClientRect().top;
        timerBox.classList.add('dragging');
    });
    document.addEventListener('mousemove', function(e) {
        if(isMouseDown) {
            timerBox.style.right = 'auto';
            timerBox.style.bottom = 'auto';
            var newLeft = (e.clientX - offsetX) + 'px';
            var newTop = (e.clientY - offsetY) + 'px';
            timerBox.style.left = newLeft;
            timerBox.style.top = newTop;
            localStorage.setItem('timerPosition', JSON.stringify({left: newLeft, top: newTop}));
        }
    });
    document.addEventListener('mouseup', function() {
        isMouseDown = false;
        timerBox.classList.remove('dragging');
    });
    var startTime = <?= $_SESSION['quiz_start_time'] ?>;
    function updateTimer() {
        var now = Math.floor(Date.now() / 1000);
        var elapsed = now - startTime;
        var remaining = Math.max(0, 600 - elapsed);
        var minutes = Math.floor(remaining / 60);
        var seconds = remaining % 60;
        document.getElementById('timer').textContent = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
        document.getElementById('progressBar').style.width = Math.min(100, (elapsed / 600) * 100) + '%';
        var msg = document.getElementById('timerMessage');
        if(remaining === 0) {
            msg.textContent = '🎉 目標達成！';
            msg.style.color = '#FFD700';
        } else if(remaining <= 120) {
            msg.textContent = 'もう少し！';
        } else if(remaining <= 300) {
            msg.textContent = '半分以上！';
        } else {
            msg.textContent = '頑張って！';
        }
        if(remaining > 0) setTimeout(updateTimer, 1000);
    }
    updateTimer();
    </script>

    <h2><?php echo t('multiple_choice_quiz'); ?></h2>
    <p><?php echo t('question'); ?> <?= $index+1 ?> / <?= count($order) ?></p>

    <?php if(isset($_SESSION['mc_answer_result'])): 
        $result = $_SESSION['mc_answer_result'];
        $is_correct = $result['is_correct'];
    ?>
        <div style="padding: 30px; text-align: center; border-radius: 10px; margin: 20px 0; <?= $is_correct ? 'background-color: #d4edda; border: 2px solid #28a745;' : 'background-color: #f8d7da; border: 2px solid #dc3545;' ?>">
            <h2 style="margin: 0 0 20px 0; <?= $is_correct ? 'color: #155724;' : 'color: #721c24;' ?>">
                <?= $is_correct ? '✅ '.t('correct').'!' : '❌ '.t('incorrect') ?>
            </h2>
            <p style="font-size: 1.2em; margin: 10px 0;"><strong><?php echo t('japanese_word'); ?>:</strong> <?= htmlspecialchars($result['word']) ?></p>
            <p style="font-size: 1.1em; margin: 10px 0;"><strong><?php echo t('correct_answer'); ?>:</strong> <?= htmlspecialchars($result['correct_answer']) ?></p>
            <?php if(!$is_correct): ?>
                <p style="font-size: 1.1em; margin: 10px 0; color: #dc3545;"><strong><?php echo t('your_answer'); ?>:</strong> <?= htmlspecialchars($result['user_answer']) ?></p>
            <?php endif; ?>
        </div>
        <div style="text-align: center;">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="next_question" value="1">
                <button type="submit" class="btn" style="background-color: #007bff; font-size: 1.1em; padding: 10px 30px;"><?php echo t('next_question'); ?></button>
            </form>
        </div>
    <?php else: ?>
        <h3 style="font-size: 2em; color: #FF6B6B;">
            <?= htmlspecialchars($current_word['word']) ?>
        </h3>
        <p><?php echo t('select_german_translation'); ?>:</p>
        
        <?php if($current_word['reading']): ?>
            <div style="margin: 15px 0; padding: 10px; background-color: #f0f0f0; border-radius: 4px;">
                <?php if(!$show_hint): ?>
                    <a href="quiz.php?mode=mc&show_hint=1<?= $folder_id ? "&folder_id=$folder_id" : "" ?>" class="btn" style="background-color: #FF9800;">📖 <?php echo t('hint'); ?>: <?php echo t('show_reading'); ?></a>
                <?php else: ?>
                    <p style="font-size: 1.1em; color: #FF9800; font-weight: bold;"><?php echo t('reading'); ?>: <?= htmlspecialchars($current_word['reading']) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" style="margin-top: 20px;">
            <?php foreach($options as $opt): ?>
                <div class="option">
                    <label>
                        <input type="radio" name="answer" value="<?= htmlspecialchars($opt['translation']) ?>" required>
                        <?= htmlspecialchars($opt['translation']) ?>
                    </label>
                </div>
            <?php endforeach; ?>
            <button type="submit" name="submit_answer" value="1" class="btn"><?php echo t('submit_answer'); ?></button>
        </form>

        <a href="quiz.php" class="btn"><?php echo t('back_to_mode_selection'); ?></a>
    <?php endif; ?>

    <?php
    include "footer.php";
    exit;
}
?>
