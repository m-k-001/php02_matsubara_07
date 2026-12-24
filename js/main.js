
// 処理のながれ---------------------------------------------------------------------------------------------------
// 1.ひな型一覧の表示：get_templates.php からデータを取得し、カード形式で一覧を生成
// コード番号リンク 2. 初期表示
// 2.撮影画面への切り替え：ユーザーがひな型を選ぶと、1カット目のガイド画像を表示
// コード番号リンク 4. ひな型選択時
// 3.カメラと裏側描画の起動：背面カメラを起動し、非表示 <canvas> に 9:16 で切り抜いた映像を毎フレーム描く
// コード番号リンク 3. カメラ起動 ＋ 6. 描画ループ
// 4.1カットずつ撮影（ループ）：ボタンを押すたびに録画開始（または再開）、指定秒数待機後に一時停止して次のガイド画像へ切替
// コード番号リンク 5. カットごとの撮影
// 5.動画の自動結合・生成：全カット終了後に録画を完全停止し、溜まった動画データから1本の動画URL（Blob）を作成
// コード番号リンク 5. カットごとの撮影（後半）
// 6.完成画面への遷移：生成した動画URLをプレイヤーと保存ボタンにセットし、結果画面を表示
// コード番号リンク 5. カットごとの撮影（最後）
// ---------------------------------------------------------------------------------------------------------------



// ==========================================
// 1. グローバル変数（アプリ全体で共有するデータ）
// ==========================================

// APIから取得した全ひな型データの配列
let allTemplates = [];
// ユーザーが選択した1つのひな型データ
let selectedTemplate = null;

// ==========================================
// 2. 初期表示：ひな型一覧の取得とカード生成
// ==========================================

$.getJSON('get_templates.php', function (data) {
    // クリック時にインデックス番号で参照できるよう、取得データを変数に保存
    allTemplates = data;

    data.forEach(function (template, index) {
        // 1カット目のガイド画像をカードのサムネイルとして使用（未登録時の安全対策付き）
        const thumbUrl = template.cuts.length > 0 ? template.cuts[0].guide_image_path : '';

        // ひな型カードのHTMLを動的に組み立てて一覧に追加
        $('#template-list').append(`
        <button type="button" class="template-card" data-index="${index}">
            <div class="card-thumb">
                <img src="${thumbUrl}" alt="${template.title}">
            </div>
            <div class="card-info">
                <span class="card-category">${template.category}</span>
                <h3 class="card-title">${template.title}</h3>
            </div>
        </button>
        `)
    });

});


// ==========================================
// 3. カメラ起動処理
// ==========================================

// カメラの映像ストリームを保持（後で停止処理などに利用可能）
let cameraStream = null;

async function startCamera() {
    try {
        // スマホの背面カメラ（environment）を起動（音声なし）
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment' }, audio: false
        });
        // 画面プレビュー用の <video> にカメラ映像を流し込む
        $('#camera-video')[0].srcObject = stream;
        // 録画用 <canvas> へのリアルタイム切り抜き描画ループを開始
        drawCanvas();

        cameraStream = stream;

    } catch (err) {
        // カメラ権限が拒否された場合や、HTTPS環境でない場合のエラー処理
        alert('カメラを起動できませんでした');
    }

};


// ==========================================
// 4. ひな型選択時の画面切り替え
// ==========================================
// 動的に追加されたカード要素のため、親要素（#template-list）でイベントを待ち受ける
$('#template-list').on('click', '.template-card', async function () {
    // data-index 属性から、配列内のどのひな型が選ばれたか特定
    const index = $(this).data('index');
    selectedTemplate = allTemplates[index];

    // 選択画面を隠して撮影画面を表示し、1カット目のガイド画像をセット
    $('#select-screen').hide();
    $('#camera-screen').show();
    $('#guide-overlay').attr('src', selectedTemplate.cuts[0].guide_image_path);

    // 画面切り替え後にカメラを起動
    await startCamera();
});


// ==========================================
// 5. カットごとの撮影＆自動結合処理
// ==========================================

/**
 * 指定した秒数だけ処理を待機（一時停止）させる汎用タイマー関数
 * 
 * 【仕組み】
 * JavaScript標準の setTimeout（ミリ秒指定）を Promise で包み、
 * async 関数の中で「await」を使って処理を止められるようにしたもの。
 * ※ 定義内の「1000」は秒をミリ秒に変換する固定値なので書き換えない。
 * 
 * 【使用例】
 * await wait(1); // 1秒待つ
 * await wait(3); // 3秒待つ
 */
const wait = (sec) => new Promise(resolve => setTimeout(resolve, sec * 1000));
// 省略を全部ほどいた姿
// function wait(sec) {
//     return new Promise(function (resolve) {
//         setTimeout(function () {
//             resolve();
//         }, sec * 1000);
//     });
// }


// 現在何カット目を撮影しているか（0始まり）
let currentCutIndex = 0;
// MediaRecorderインスタンス
let recorder = null;
// 録画された動画データの断片（チャンク）を溜める配列
let recordedChunks = [];

$('#start-btn').on('click', async function () {
    // --- 初回（1カット目）だけの初期セットアップ ---
    if (currentCutIndex === 0) {
        recordedChunks = [];

        // 9:16に整形された <canvas> から映像ストリーム（30fps）を取得
        const canvasStream = $('#record-canvas')[0].captureStream(30);
        recorder = new MediaRecorder(canvasStream);

        // 録画データが生成されるたびに配列へ蓄積
        recorder.ondataavailable = (e) => {
            if (e.data.size > 0) recordedChunks.push(e.data);
        };

        // 全カット終了後（recorder.stop() 実行時）に1本の動画へまとめる処理
        recorder.onstop = () => {
            // 蓄積したチャンクを結合して1つの動画ファイル（Blob）を生成
            const blob = new Blob(recordedChunks, { type: recorder.mimeType });
            // ブラウザ内で再生・ダウンロードできる一時URLを発行
            const videoUrl = URL.createObjectURL(blob);

            // ダウンロードボタンと結果再生プレイヤーにURLをセット
            $('#download-btn').attr('href', videoUrl);
            $('#result-video').attr('src', videoUrl);

            // 撮影画面を隠して完成動画画面へ遷移
            $('#camera-screen').hide();
            $('#result-screen').show();
        };
    }

    // 撮影中の連打防止のためボタンを無効化
    $(this).prop('disabled', true);

    // 現在のカット情報（秒数・ガイド画像など）を取得
    const cut = selectedTemplate.cuts[currentCutIndex];

    // 1カット目は録画開始（start）、2カット目以降は一時停止から再開（resume）
    if (currentCutIndex === 0) {
        recorder.start();
    } else {
        recorder.resume();
    }

    // 汎用タイマー関数 wait(1)を利用して、残り録画秒数表示-----------------
    // DBから取得した秒数（文字列の可能性があるため）を数値に変換
    const duration = Number(cut.duration);
    // 残り秒数を大きい順（例: 3 → 2 → 1）にカウントダウンしながら待機
    for (let i = duration; i > 0; i--) {
        // ボタン内の表示を毎秒更新して、残り時間をユーザーに伝える
        $(this).text('撮影中\nあと' + i + '秒');

        // 1秒間だけ処理を止める（この間も裏側のカメラ描画と録画は継続）
        await wait(1);
    }
    // -------------------------------------------------------------------


    // 次のカットへインデックスを進める
    currentCutIndex++;

    // --- 次のカットがまだ残っているか判定 ---
    if (currentCutIndex < selectedTemplate.cuts.length) {
        // 録画を一時停止（pause）することで、複数カットを1本の動画ファイルに繋げる
        recorder.pause();

        // 次のカットのガイド画像に差し替え、ボタンを再度押せるようにする
        $('#guide-overlay').attr('src', selectedTemplate.cuts[currentCutIndex].guide_image_path);
        $(this).text('次の\n撮影開始').prop('disabled', false);
    } else {
        // 全カット完了したら録画を完全終了（上記の recorder.onstop が発火する）
        recorder.stop();
    }
});


// ==========================================
// 6. カメラ映像の9:16中央トリミング描画ループ
// ==========================================

function drawCanvas() {

    const video = $('#camera-video')[0];
    const canvas = $('#record-canvas')[0];
    const ctx = canvas.getContext('2d');

    // カメラ映像の読み込みが完了し、縦横サイズが取得できてから描画する
    if (video.videoWidth > 0 && video.videoHeight > 0) {
        // 元カメラの比率
        const videoAspect = video.videoWidth / video.videoHeight;
        // 出力動画の比率（縦長ショート動画）
        const targetAspect = 9 / 16;

        // 元映像から切り抜く範囲（幅・高さ・開始X座標・開始Y座標）
        let sWidth, sHeight, sx, sy;

        if (videoAspect > targetAspect) {
            // 元映像が9:16より横長の場合：高さを基準にし、左右の余分な部分を中央揃えでカット
            sHeight = video.videoHeight;
            sWidth = video.videoHeight * targetAspect;
            sx = (video.videoWidth - sWidth) / 2, sy = 0;
        } else {
            // 元映像が9:16より縦長の場合：幅を基準にし、上下の余分な部分を中央揃えでカット
            sWidth = video.videoWidth;
            sHeight = video.videoWidth / targetAspect;
            sx = 0, sy = (video.videoHeight - sHeight) / 2;
        }

        // 元映像の計算した範囲（sx, sy, sWidth, sHeight）を、Canvas全体（720x1280）に引き伸ばして描画
        ctx.drawImage(video, sx, sy, sWidth, sHeight, 0, 0, canvas.width, canvas.height);
    }

    // ブラウザの描画タイミングに合わせて毎フレーム（約60fps）この関数を再帰呼び出し
    requestAnimationFrame(drawCanvas);
}