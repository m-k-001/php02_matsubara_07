<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="js/jquery-2.1.3.min.js"></script>
    <link rel="preconnect" href="https://googleapis.com">
    <link rel="preconnect" href="https://gstatic.com" crossorigin>
    <link
        href="https://googleapis.com/css2?family=Noto+Sans+JP:wght@400;700&family=Noto+Serif+JP:wght@400;700&display=swap"
        rel="stylesheet">
    <link href="https://googleapis.com/css2?family=Dela+Gothic+One&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./css/reset.css">
    <link rel="stylesheet" href="./css/style_admin.css">
    <title>php02</title>
</head>

<body>

    <div class="top">
        <h1>撮影雛形作成</h1>
        <p>管理者画面</p>
        <a href="./index.php">ユーザー画面へ</a>
    </div>

    <div class="wrapper">

        <div class="preview">
            <div class="preview-bg"></div>
            <img class="preview-img" src="" alt="" style="display: none;">
        </div>

        <form action="template_create.php" method="POST" enctype="multipart/form-data">
            <div>ひな型名: <input class="title" type="text" name="title" required /></div>
            <div>シーン分類: <input class="category" type="text" name="category" required /></div>
            <div>ひな型の説明文: <input class="description" type="text" name="description" /></div>
            <div>公開設定:
                <input type="radio" name="is_published" value="1" checked />公開
                <input type="radio" name="is_published" value="0" />非公開
            </div>
            <div id="cuts-container">
                <div class="cut-item">
                    <div>撮影番号: <input class="cut-item-step" type="number" name="cuts[0][step_order]" required /></div>
                    <div>撮影秒数: <input class="cut-item-duration" type="number" name="cuts[0][duration]" required /></div>
                    <div>撮影指示画像: <input type="file" name="cuts[0][guide_image]" accept="image/png" required></div>
                </div>
            </div>
            <div>
                <button type="button" id="add-cut-btn">＋カットを追加</button>
            </div>
            <div>
                <button type="submit">登録</button>
            </div>
        </form>

    </div>




    <script src="./js/admin.js"></script>

</body>

</html>