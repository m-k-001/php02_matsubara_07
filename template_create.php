<?php

// ポイント--------------------------------------------------------------------------------
// ◎beginTransaction() と rollBack()
//   例えば「3カット目の画像保存で失敗したのに、1〜2カット目と親データだけDBに残ってしまう」
//   といったデータの不整合（ゴミデータ）を防ぐ設計
// ◎lastInsertId()：親テーブルに INSERT した直後に自動採番された id を安全に取得し、
//   そのまま子テーブルの template_id に紐づけ
// ◎uniqid() によるファイル名生成：違うユーザーが同じ guide.png というファイル名で
//   アップロードしても上書きされないよう、一意なファイル名に変換
// ---------------------------------------------------------------------------------------

// ==========================================
// 1. バリデーション（必須項目の送信チェック）
// ==========================================
// 基本情報と、最低1カット目（[0]）の撮影順・秒数・画像が正常に送られているか確認
// $_FILES[...]['error'] === 0 は「エラーなくアップロード成功」を意味する
if (
    !isset($_POST['title']) || !isset($_POST['category']) ||
    !isset($_POST['is_published']) || !isset($_POST['cuts'][0]['step_order']) ||
    !isset($_POST['cuts'][0]['duration']) ||
    $_FILES['cuts']['error'][0]['guide_image'] !== 0
) {
    exit('ParamError');
}

// フォームから送信された親テーブル用のデータを変数に格納
$title = $_POST['title'];
$category = $_POST['category'];
$is_published = $_POST['is_published'];
// 任意入力のため必須チェックからは除外
$description = $_POST['description'];


// ==========================================
// 2. データベース接続
// ==========================================
include('db_config.php');

try {
    // エラー発生時に例外（Exception）を投げる設定でPDO接続を確立
    $pdo = new PDO($dbn, $user, $pwd, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    
} catch (PDOException $e) {
    echo json_encode(["db error" => "{$e->getMessage()}"]);
    exit();
}


// ==========================================
// 3. データの保存処理（トランザクション制御）
// ==========================================
// 親テーブルと子テーブルの登録途中でエラーが起きた場合、すべて白紙に戻せるようトランザクション開始
try {

    $pdo->beginTransaction();

    // --- 3-1. 親テーブル（templates）への登録 ---
    // SQLインジェクション対策としてプレースホルダ（:title など）を使用

    $sql = 'INSERT INTO templates 
        (title, category, description, is_published) 
        VALUES 
        (:title, :category, :description, :is_published)';

    $stmt = $pdo->prepare($sql);

    $stmt->bindValue(':title', $title, PDO::PARAM_STR);
    $stmt->bindValue(':category', $category, PDO::PARAM_STR);
    $stmt->bindValue(':is_published', $is_published, PDO::PARAM_STR);
    $stmt->bindValue(':description', $description, PDO::PARAM_STR);

    $stmt->execute();

    // 今登録したばかりの親レコードの主キー（id）を取得し、子テーブルの外部キーとして使う
    $template_id = $pdo->lastInsertId();

    // --- 3-2. 子テーブル（template_cuts）への登録＆画像保存ループ ---
    // 送信されたカット数分だけ繰り返し処理を行う
    foreach ($_POST['cuts'] as $index => $cut) {

        $step_order = $cut['step_order'];
        $duration = $cut['duration'];

        // 一時フォルダにあるアップロード画像のパスを取得
        $tmp_name = $_FILES['cuts']['tmp_name'][$index]['guide_image'];

        // ファイル名の重複を防ぐため、uniqid() でランダムな文字列を付けて保存先パスを生成
        $save_path = 'img/guides/' . uniqid() . '_' . $index . '.png';

         // 一時フォルダから指定した保存先（img/guides/）へ画像ファイルを移動
        move_uploaded_file($tmp_name, $save_path);

        // 各カットの指示データと画像の保存パスを子テーブルへ登録
        $sql2 = 'INSERT INTO template_cuts 
        (template_id, step_order, duration, guide_image_path) 
        VALUES 
        (:template_id, :step_order, :duration, :guide_image_path)';

        $stmt2 = $pdo->prepare($sql2);

        $stmt2->bindValue(':template_id', $template_id, PDO::PARAM_STR);
        $stmt2->bindValue(':step_order', $step_order, PDO::PARAM_STR);
        $stmt2->bindValue(':duration', $duration, PDO::PARAM_STR);
        $stmt2->bindValue(':guide_image_path', $save_path, PDO::PARAM_STR);

        $stmt2->execute();

    }

    // ==========================================
    // 4. 確定処理と画面遷移
    // ==========================================
    // すべてのDB登録・画像保存が成功したので変更を確定

    $pdo->commit();

    // 管理画面（admin.php）へリダイレクトして二重送信を防止
    header('Location: admin.php'); 
    exit();
    
} catch (Exception $e) {
    // 途中で1つでもエラーが起きたら、DBへの登録をすべて取り消す（ロールバック）
    $pdo->rollBack();
    exit($e->getMessage());
}
