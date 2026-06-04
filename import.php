<?php
include "header.php";
include "db.php";

// ログイン中のユーザーか確認
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// ファイルがアップロードされたときだけ処理する
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_FILES['csv_file'])){
    // CSRF-Prüfung
    if(!verify_csrf_token($_POST['csrf_token'] ?? null)){
        echo "<p style='color:red;'>".t('invalid_request')."</p>";
    } else {
    
    $file = $_FILES['csv_file']['tmp_name'];
    // 形式を選択する
    $format = $_POST['format'] ?? 'csv';
    $delimiter = $format === 'txt' ? "\t" : ",";

    // ファイルが存在しない場合
    if(!file_exists($file)){
        echo "<p style='color:red;'>".t('error_file_not_uploaded')."</p>";
    }else{
        // ファイルを開く
        $handle = fopen($file,"r");
        if(!$handle){
            echo "<p style='color:red;'>".t('error_file_not_readable')."</p>";
        }else{
            // ユーザーIDを確認する
            $user_id = (int)$_SESSION['user_id'];
            if($user_id <= 0){
                echo "<p style='color:red;'>".t('error_invalid_user_id')."</p>";
            }else{
                // SQL文を準備する
                $insertStmt = $pdo->prepare("INSERT INTO vocabulary (user_id, folder_id, word, reading, translation, difficulty_level) VALUES (?,?,?,?,?,?)");
                $selectFolder = $pdo->prepare("SELECT id FROM folders WHERE user_id=? AND name=?");
                $createFolder = $pdo->prepare("INSERT INTO folders (user_id, name) VALUES (?,?)");
                
                $import_count = 0;
                $import_errors = 0;

                while(($data = fgetcsv($handle, 0, $delimiter)) !== FALSE){
                    // 空行は飛ばす
                    if(count($data) === 1 && trim($data[0]) === '') continue;

                    $word = trim($data[0] ?? '');
                    $reading = trim($data[1] ?? '');
                    $translation = trim($data[2] ?? '');
                    $third_or_folder = $data[3] ?? null; // フォルダー名または難易度の可能性あり
                    $fourth_or_difficulty = $data[4] ?? null; // 難易度の可能性あり

                    // 読み方が入っていない形式なら列をずらして解釈する
                    if($reading !== '' && $translation === ''){
                        // 列の並び: word, translation, folder/difficulty, ...
                        $translation = $reading;
                        $reading = '';
                        $third_or_folder = $data[2] ?? null;
                        $fourth_or_difficulty = $data[3] ?? null;
                    }

                    if($word === '' || $translation === '') continue; // 最低でも単語と訳は必要

                    $folder_id = null;
                    $difficulty = 1;

                    // 難易度とフォルダーを判定する
                    if($fourth_or_difficulty !== null){
                        // 4列以上の形式: 3列目をフォルダー名、4列目以降を難易度として扱う
                        $folderName = trim($third_or_folder);
                        if($folderName !== ''){
                            // フォルダーを取得、なければ作成する
                            try{
                                $selectFolder->execute([$user_id, $folderName]);
                                $f = $selectFolder->fetch();
                                if($f){
                                    $folder_id = $f['id'];
                                }else{
                                    $createFolder->execute([$user_id, $folderName]);
                                    $folder_id = $pdo->lastInsertId();
                                }
                            }catch(Exception $e){
                                echo "<p style='color:orange;'>".t('warning_folder_creation_failed')." " . htmlspecialchars($folderName) . " " . htmlspecialchars($e->getMessage()) . "</p>";
                                $import_errors++;
                                continue;
                            }
                        }
                        $difficulty = is_numeric($fourth_or_difficulty) ? intval($fourth_or_difficulty) : 1;
                    }else{
                        // 3列以下の形式
                        if($third_or_folder !== null){
                            $third_or_folder = trim($third_or_folder);
                            if($third_or_folder !== ''){
                                if(is_numeric($third_or_folder)){
                                    $difficulty = intval($third_or_folder);
                                }else{
                                    // フォルダー名として扱う
                                    try{
                                        $selectFolder->execute([$user_id, $third_or_folder]);
                                        $f = $selectFolder->fetch();
                                        if($f){
                                            $folder_id = $f['id'];
                                        }else{
                                            $createFolder->execute([$user_id, $third_or_folder]);
                                            $folder_id = $pdo->lastInsertId();
                                        }
                                    }catch(Exception $e){
                                        echo "<p style='color:orange;'>".t('warning_folder_creation_failed')." " . htmlspecialchars($third_or_folder) . " " . htmlspecialchars($e->getMessage()) . "</p>";
                                        $import_errors++;
                                        continue;
                                    }
                                }
                            }
                        }
                    }

                    // vocabulary に保存する（folder_id と reading は NULL 可）
                    try{
                        $insertStmt->execute([
                            $user_id,
                            $folder_id,
                            $word,
                            $reading ?: null,
                            $translation,
                            $difficulty
                        ]);
                        $import_count++;
                    }catch(Exception $e){
                        echo "<p style='color:orange;'>".t('warning_word_import_failed')." " . htmlspecialchars($word) . " " . htmlspecialchars($e->getMessage()) . "</p>";
                        $import_errors++;
                    }
                }
                fclose($handle);
                echo "<p style='color:green;'><strong>".t('import_complete')."</strong></p>";
                echo "<p>".sprintf(t('imported_words_count'), $import_count)."</p>";
                if($import_errors > 0){
                    echo "<p>".t('errors')." <strong>$import_errors</strong></p>";
                }
                echo '<a href="index.php">'.t('back').'</a>';
            }
        }
    }
    }
}
?>

<h2><?php echo t('import_title'); ?></h2>
<form method="POST" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <div style="margin-bottom:15px;">
        <label for="csv_file" style="font-weight:bold;"><?php echo t('select_file'); ?>:</label><br>
        <input type="file" id="csv_file" name="csv_file" accept=".csv,.txt" required style="margin-top:5px;">
    </div>
    <div style="margin-bottom:15px;">
        <label style="font-weight:bold;"><?php echo t('file_format'); ?>:</label><br>
        <label style="margin-right:20px;"><input type="radio" name="format" value="csv" checked> CSV (<?php echo t('comma_separated'); ?>)</label>
        <label><input type="radio" name="format" value="txt"> TXT (<?php echo t('tab_separated'); ?>)</label>
    </div>
    <div style="margin-bottom:15px;">
        <input type="submit" value="<?php echo t('import'); ?>" class="btn">
    </div>
    <p style="font-size:0.9em;color:#666;"><strong><?php echo t('format'); ?>:</strong> <?php echo t('format_description'); ?></p>
</form>

<?php include "footer.php"; ?>
