<?php
include "header.php";
include "db.php";

// ログインチェック
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// フォルダリストを取得
$foldersStmt = $pdo->prepare("SELECT id, name FROM folders WHERE user_id=? ORDER BY name");
$foldersStmt->execute([$_SESSION['user_id']]);
$folders = $foldersStmt->fetchAll();

// フォーム送信時にダウンロードを開始
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['format'])){
    // ファイル形式を取得
    $format = $_POST['format'] === 'txt' ? 'txt' : 'csv';
    $folder_id = isset($_POST['folder_id']) && $_POST['folder_id'] !== '' ? $_POST['folder_id'] : null;
    
    // ファイルヘッダーを設定
    if($format === 'txt'){
        header("Content-Type: text/plain; charset=utf-8");
        header("Content-Disposition: attachment; filename=vocabulary.txt");
        $delimiter = "\t";
    }else{
        header("Content-Type: text/csv; charset=utf-8");
        header("Content-Disposition: attachment; filename=vocabulary.csv");
        $delimiter = ",";
    }

    // ファイル出力を準備
    $output = fopen("php://output","w");
    // ヘッダー行を書き込む
    if($format === 'txt'){
        fwrite($output, implode($delimiter, [t('japanese_word'),t('reading'),t('german_word'),t('folder'),t('difficulty')]) . "\n");
    }else{
        fputcsv($output, [t('japanese_word'),t('reading'),t('german_word'),t('folder'),t('difficulty')]);
    }

    // フォルダが選択されている場合、そのフォルダのみ取得
    if($folder_id){
        $stmt = $pdo->prepare("SELECT v.word, v.reading, v.translation, COALESCE(f.name, '') as folder_name, v.difficulty_level FROM vocabulary v LEFT JOIN folders f ON v.folder_id = f.id WHERE v.user_id=? AND v.folder_id=? ORDER BY v.id");
        $stmt->execute([$_SESSION['user_id'], $folder_id]);
    }else{
        // すべての単語を取得
        $stmt = $pdo->prepare("SELECT v.word, v.reading, v.translation, COALESCE(f.name, '') as folder_name, v.difficulty_level FROM vocabulary v LEFT JOIN folders f ON v.folder_id = f.id WHERE v.user_id=? ORDER BY v.id");
        $stmt->execute([$_SESSION['user_id']]);
    }
    
    // データを行ごとに書き込む
    while($row = $stmt->fetch()){
        if($format === 'txt'){
            // テキスト形式で安全に書き込む
            $safe = [
                str_replace(["\t","\r","\n"], [' ', ' ', ' '], $row['word']),
                str_replace(["\t","\r","\n"], [' ', ' ', ' '], $row['reading'] ?? ''),
                str_replace(["\t","\r","\n"], [' ', ' ', ' '], $row['translation']),
                str_replace(["\t","\r","\n"], [' ', ' ', ' '], $row['folder_name']),
                $row['difficulty_level']
            ];
            fwrite($output, implode($delimiter, $safe) . "\n");
        }else{
            fputcsv($output, [
                $row['word'],
                $row['reading'] ?? '',
                $row['translation'],
                $row['folder_name'],
                $row['difficulty_level']
            ]);
        }
    }
    fclose($output);
    exit;
}

// Zeige Exportformular
?>

<h2><?php echo t('export_title'); ?></h2>
<p><?php echo t('select_format_and_range'); ?>:</p>

<form method="POST">
    <div style="margin: 20px 0;">
        <label for="folder_id"><?php echo t('range'); ?>:</label>
        <select name="folder_id" id="folder_id">
            <option value=""><?php echo t('all_words'); ?></option>
            <?php foreach($folders as $f): ?>
                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div style="margin: 20px 0;">
        <label style="margin-right: 20px;">
            <input type="radio" name="format" value="csv" checked> CSV (<?php echo t('comma_separated'); ?>)
        </label>
        <label>
            <input type="radio" name="format" value="txt"> TXT (<?php echo t('tab_separated'); ?>)
        </label>
    </div>
    <button type="submit" class="btn"><?php echo t('download'); ?></button>
</form>

<a href="index.php" class="btn"><?php echo t('back'); ?></a>

<?php include "footer.php"; ?>
