<?php
// admin.php

// Include necessary files
require_once __DIR__ . '/../../Controllers/AdminController.php';
require_once __DIR__ . '/../../Controllers/CameraController.php';

// Initialize controllers
$adminController = new AdminController();
$cameraController = new CameraController();

// Fetch active streams
$liveFeeds = $cameraController->getLiveFeeds();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/hack/php-camera-project/src/public/css/style.css">
    <title>Live Streams</title>
</head>
<body>
    <div class="admin-container">
        <h1>Live Streams</h1>
        <div class="video-feeds-grid" id="videoGrid">
            <?php if (empty($liveFeeds)): ?>
                <p id="noStreams">No active streams at the moment</p>
            <?php else: ?>
                <?php foreach ($liveFeeds as $feed): ?>
                    <div class="video-feed-card" data-stream-key="<?php echo htmlspecialchars($feed['stream_key']); ?>">
                        <div class="feed-header">
                            <h3>Stream #<?php echo htmlspecialchars($feed['id']); ?></h3>
                            <span class="status active">Live</span>
                        </div>
                        <div class="video-container">
                            <video autoplay playsinline>
                                <source src="<?php echo htmlspecialchars($feed['stream_url']); ?>" type="video/webm">
                                Your browser doesn't support video playback.
                            </video>
                        </div>
                        <div class="feed-info">
                            <p>Started: <?php echo date('H:i:s', strtotime($feed['created_at'])); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-refresh live streams every 5 seconds
        function refreshStreams() {
            fetch('/hack/php-camera-project/src/public/get-live-streams')
                .then(response => response.json())
                .then(data => {
                    const grid = document.getElementById('videoGrid');
                    const noStreams = document.getElementById('noStreams');
                    
                    if (data.length === 0) {
                        if (!noStreams) {
                            grid.innerHTML = '<p id="noStreams">No active streams at the moment</p>';
                        }
                        return;
                    }

                    // Remove the no streams message if it exists
                    if (noStreams) {
                        noStreams.remove();
                    }

                    // Update existing streams and add new ones
                    data.forEach(feed => {
                        let card = document.querySelector(`[data-stream-key="${feed.stream_key}"]`);
                        if (!card) {
                            // Create new card for new stream
                            card = document.createElement('div');
                            card.className = 'video-feed-card';
                            card.setAttribute('data-stream-key', feed.stream_key);
                            card.innerHTML = `
                                <div class="feed-header">
                                    <h3>Stream #${feed.id}</h3>
                                    <span class="status active">Live</span>
                                </div>
                                <div class="video-container">
                                    <video autoplay playsinline>
                                        <source src="${feed.stream_url}" type="video/webm">
                                        Your browser doesn't support video playback.
                                    </video>
                                </div>
                                <div class="feed-info">
                                    <p>Started: ${new Date(feed.created_at).toLocaleTimeString()}</p>
                                </div>
                            `;
                            grid.appendChild(card);
                        }
                    });

                    // Remove cards of ended streams
                    const currentKeys = data.map(feed => feed.stream_key);
                    document.querySelectorAll('.video-feed-card').forEach(card => {
                        const streamKey = card.getAttribute('data-stream-key');
                        if (!currentKeys.includes(streamKey)) {
                            card.remove();
                        }
                    });
                })
                .catch(console.error);
        }

        // Refresh initially and then every 5 seconds
        refreshStreams();
        setInterval(refreshStreams, 5000);
    </script>
</body>
</html>