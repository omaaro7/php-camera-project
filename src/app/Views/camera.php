<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start Live Stream</title>
    <link rel="stylesheet" href="/hack/php-camera-project/src/public/css/style.css">
</head>
<body>
    <div class="stream-container">
        <h1>Start Live Stream</h1>
        <div class="video-preview">
            <video id="video" width="640" height="480" autoplay muted></video>
        </div>
        <div class="controls">
            <button id="startButton" class="btn">Start Streaming</button>
            <button id="stopButton" class="btn" style="display: none;">Stop Streaming</button>
        </div>
        <div id="streamStatus" class="status-message"></div>
    </div>
    <script src="/hack/php-camera-project/src/public/js/camera.js"></script>
</body>
</html>