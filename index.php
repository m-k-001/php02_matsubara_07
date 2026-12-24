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
    <link rel="stylesheet" href="./css/style.css">
    <title>php02</title>
</head>

<body>

    <div class="top">
        <h1>撮影雛形</h1>
        <p>ユーザー画面</p>
        <a href="./admin.php">管理画面へ</a>
    </div>

    <div id="select-screen">

        <div id="template-list"></div>

    </div>

    <div id="camera-screen">

        <canvas id="record-canvas" width="720" height="1280" style="display: none;"></canvas>

        <div class="camera-box">
            <video id="camera-video" autoplay playsinline muted></video>
            <img id="guide-overlay" src="" alt="">
            <!-- <div id="status-text"></div> -->

            <button type="button" id="start-btn">撮影<br>スタート</button>

            <button type="button" id="start-btn-Re" onclick="location.reload()">最初に戻る</button>

        </div>



    </div>

    <div id="result-screen" style="display: none;">

        <video id="result-video" controls playsinline></video>

        <a id="download-btn" download="movie.webm">動画を保存</a>

        <button type="button" id="download-btn-Re" onclick="location.reload()">最初に戻る</button>

    </div>



    <script src="./js/main.js"></script>

</body>

</html>