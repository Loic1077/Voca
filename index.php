<?php

/**
 * システムタイトル：単語学習アプリ
 * 
 * 機能：
 * ・単語の管理（追加・編集・削除）
 * ・フォルダで単語を整理
 * ・フラッシュカード学習
 * ・多肢選択クイズ
 * ・学習タイマー
 * ・単語のエクスポート・インポート
 * 
 * できること：
 * ・日本語の単語を効率的に学習
 * ・自分のペースで復習
 * ・学習時間を管理
 * ・単語データをバックアップ
 */

include "header.php";
include "db.php";

if(!isset($_SESSION['user_id'])){
    // ログインしていない場合、ログインページへ
    header("Location: login.php");
    exit;
}

// フォルダのID（オプション）
$folder_id = (int)($_GET['folder_id'] ?? 0);

if($folder_id){
    // このフォルダ内の単語を取得
    $stmt = $pdo->prepare("SELECT * FROM vocabulary WHERE user_id=? AND folder_id=? ORDER BY word");
    $stmt->execute([$_SESSION['user_id'], $folder_id]);
    $words = $stmt->fetchAll();

    // フォルダの名前を取得
    $stmtFolder = $pdo->prepare("SELECT name FROM folders WHERE id=? AND user_id=?");
    $stmtFolder->execute([$folder_id, $_SESSION['user_id']]);
    $folder = $stmtFolder->fetch();

    if(!$folder){
        echo "<p>".t('folder_not_found')."</p>";
        include "footer.php";
        exit;
    }

    echo "<h2>".t('folder').": ".htmlspecialchars($folder['name'])."</h2>";
    echo "<div class='folder-actions'>";
    echo "<a href='add.php?folder_id=$folder_id' class='btn'>".t('add_word')."</a> ";
    echo "<form class='action-form' method='post' action='delete_folder.php' onsubmit='return confirm(\"".t('really_delete')."\")'>";
    echo csrf_field();
    echo "<input type='hidden' name='id' value='".(int)$folder_id."'>";
    echo "<button type='submit' class='btn btn-delete'>".t('delete_folder')."</button>";
    echo "</form> ";
    echo "<a href='index.php' class='btn'>".t('back_to_all_folders')."</a>";
    echo "</div>";

    if(!$words){
        // フォルダが空の場合
        echo "<p>".t('folder_empty')."</p>";
        include "footer.php";
        exit;
    }

    // 単語のテーブル
    echo "<table class='word-table'>";
    echo "<thead><tr><th>".t('japanese')."</th><th>".t('german')."</th><th>".t('difficulty')."</th><th>".t('actions')."</th></tr></thead><tbody>";
    foreach($words as $w){
        echo "<tr>";
        echo "<td>".htmlspecialchars($w['word'])."</td>";
        echo "<td>".htmlspecialchars($w['translation'])."</td>";
        echo "<td>".htmlspecialchars($w['difficulty_level'])."</td>";
        echo "<td class='action-links'>
                <a href='edit.php?id={$w['id']}'>".t('edit')."</a>
                <form class='action-form' method='post' action='delete.php' onsubmit='return confirm(\"".t('really_delete')."\")'>
                    ".csrf_field()."
                    <input type='hidden' name='id' value='{$w['id']}'>
                    <input type='hidden' name='folder_id' value='{$folder_id}'>
                    <button type='submit' class='delete'>".t('delete')."</button>
                </form>
              </td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
    include "footer.php";
    exit;
}

// すべてのフォルダと、フォルダなしの単語を表示
$stmt = $pdo->prepare("SELECT * FROM folders WHERE user_id=? ORDER BY name");
$stmt->execute([$_SESSION['user_id']]);
$folders = $stmt->fetchAll();

// フォルダなしの単語を取得
$stmt = $pdo->prepare("SELECT * FROM vocabulary WHERE user_id=? AND folder_id IS NULL ORDER BY word");
$stmt->execute([$_SESSION['user_id']]);
$wordsNoFolder = $stmt->fetchAll();
?>

<h2><?php echo t('folders'); ?></h2>
<div class="folders">
<?php if($folders): ?>
    <?php foreach($folders as $f): ?>
        <div class="folder-card">
            <div class="folder-header">
                <a href="index.php?folder_id=<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></a>
                <div class="actions">
                    <form class="action-form" method="post" action="delete_folder.php" onsubmit="return confirm('<?php echo t('really_delete'); ?>')">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?= $f['id'] ?>">
                        <button type="submit" class="btn btn-delete"><?php echo t('delete'); ?></button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p><?php echo t('no_folders'); ?></p>
<?php endif; ?>
</div>
<!-- 新しいフォルダを作成 -->
<a href="add_folder.php" class="btn"><?php echo t('create_new_folder'); ?></a>

<h2><?php echo t('words_without_folder'); ?></h2>
<?php if($wordsNoFolder): ?>
    <div class="words-no-folder">
    <?php foreach($wordsNoFolder as $w): ?>
        <div class="word-card">
            <p><strong><?= htmlspecialchars($w['word']) ?></strong></p>
            <p><?= htmlspecialchars($w['translation']) ?></p>
            <p><?php echo t('difficulty'); ?>: <?= htmlspecialchars($w['difficulty_level']) ?></p>
            <div class="actions">
                <a href="edit.php?id=<?= $w['id'] ?>"><?php echo t('edit'); ?></a>
                <form class="action-form" method="post" action="delete.php" onsubmit="return confirm('<?php echo t('really_delete'); ?>')">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?= $w['id'] ?>">
                    <button type="submit" class="delete"><?php echo t('delete'); ?></button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
<?php else: ?>
    <p><?php echo t('no_words_without_folder'); ?></p>
<?php endif; ?>
<!-- 新しい単語を追加 -->
<a href="add.php" class="btn"><?php echo t('add_new_word'); ?></a>

<?php include "footer.php"; ?>
