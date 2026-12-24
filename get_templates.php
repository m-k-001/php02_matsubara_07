<?php

// ポイント--------------------------------------------------------------------------------
// ◎階層構造（ネスト）のJSON生成：親テーブルと子テーブルを別々にAPIで呼ぶのではなく、
//   バックエンド側で親の中に cuts: [...] を入れ子にして返すことで、
//   フロントエンド側（main.js）が template.cuts[0] のように直感的にデータを扱える
// ◎&$template と unset($template)：PHPの foreach で参照渡しを使った際、
//   ループ終了後に unset() を書くのは「ループの最後の要素への参照が残り続けて次の処理で上書きされる事故」
//   を防ぐための重要なテクニック
// ◎JSON_UNESCAPED_UNICODE：デバッグ時や通信内容を確認する際、
//   日本語のタイトルやカテゴリ名がそのまま読める形式で出力されるように配慮
// ---------------------------------------------------------------------------------------

// ==========================================
// 1. レスポンス形式の指定とDB接続
// ==========================================
// ブラウザやJavaScript（$.getJSON）に対して「HTMLではなくJSONデータを返す」と宣言
header('Content-Type: application/json; charset=utf-8');

include('db_config.php');

try {
    // エラー時に例外を投げる設定でデータベースに接続
    $pdo = new PDO($dbn, $user, $pwd, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    echo json_encode(["db error" => "{$e->getMessage()}"]);
    exit();
}


// ==========================================
// 2. 親テーブル（ひな型一覧）の取得
// ==========================================
// 公開フラグが「1（公開中）」のデータだけを新しい順（id DESC）に取得
$sql = 'SELECT id, title, category, 
    description FROM templates 
    WHERE is_published = 1 
    ORDER BY id DESC';

$stmt = $pdo->prepare($sql);

try {
    $status = $stmt->execute();
} catch (PDOException $e) {
    echo json_encode(["sql error" => "{$e->getMessage()}"]);
    exit();
}

// 取得した全レコードを連想配列のリストとして格納
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// 3. 子テーブル（各カット情報）の紐づけ
// ==========================================
// 取得したひな型1つひとつに対して、紐づくカット配列を 'cuts' キーとして追加していく
// ※ 元の配列（$result）の中身を直接書き換えるため、参照渡し（&$template）を使用
foreach($result as &$template){
    // 該当する template_id のカットを撮影順番通り（step_order ASC）に取得
    $sql2 = 'SELECT step_order, duration, guide_image_path 
        FROM template_cuts 
        WHERE template_id = :template_id 
        ORDER BY step_order ASC';

        $stmt2 = $pdo->prepare($sql2);

        $stmt2->bindValue(':template_id', $template['id'], PDO::PARAM_INT);

        $stmt2->execute();

    // 取得したカット一覧を、親データの中の 'cuts' という箱に格納（ネスト構造の完成）
    $template['cuts'] = $stmt2->fetchAll(PDO::FETCH_ASSOC);
}
// 参照渡し（&）を使った後は、予期せぬバグを防ぐために参照を解除するのがPHPの鉄則
unset($template);

// ==========================================
// 4. JSON形式でフロントエンドへ出力
// ==========================================
// 日本語が \uXXXX のように文字化け（エスケープ）しないよう JSON_UNESCAPED_UNICODE を指定
echo json_encode($result, JSON_UNESCAPED_UNICODE);


