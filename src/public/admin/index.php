<?php
// dashboard.php
session_start();

// Include Composer autoloader
require_once __DIR__ . '/../../../vendor/autoload.php';

// Use the namespaced classes
use App\Controllers\CameraController;

$cameraController = new CameraController();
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
            <?php endif; ?>
        </div>
    </div>

    <script>
        const peerConnections = {};
        const RTCConfig = {
            iceServers: [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' },
                { urls: 'stun:stun2.l.google.com:19302' }
            ],
            iceCandidatePoolSize: 10,
            bundlePolicy: 'max-bundle'
        };

        const ws = new WebSocket('ws://' + window.location.hostname + ':8080');
        
        ws.onopen = () => {
            console.log('Connected to WebSocket server');
        };

        ws.onmessage = async (event) => {
            try {
                const data = JSON.parse(event.data);
                console.log('Received message:', data.type);
                
                if (data.type === 'newStream') {
                    console.log('Setting up new stream:', data.streamKey);
                    const card = createStreamCard(data.streamKey);
                    
                    const pc = new RTCPeerConnection(RTCConfig);
                    
                    pc.ontrack = (event) => {
                        console.log('Track received:', event.track.kind);
                        const video = card.querySelector('video');
                        if (video) {
                            if (!video.srcObject) {
                                video.srcObject = new MediaStream();
                            }
                            video.srcObject.addTrack(event.track);
                            video.play().catch(e => {
                                console.error('Error playing video:', e);
                                // Show play button if autoplay fails
                                showPlayButton(video);
                            });
                        }
                    };

                    pc.onicecandidate = (event) => {
                        if (event.candidate) {
                            console.log('Sending ICE candidate');
                            ws.send(JSON.stringify({
                                type: 'ice-candidate',
                                streamKey: data.streamKey,
                                candidate: event.candidate
                            }));
                        }
                    };

                    pc.oniceconnectionstatechange = () => {
                        console.log('ICE connection state:', pc.iceConnectionState);
                        const statusEl = card.querySelector('.status');
                        
                        switch(pc.iceConnectionState) {
                            case 'checking':
                                updateStreamStatus(card, 'Connecting...', 'connecting');
                                break;
                            case 'connected':
                            case 'completed':
                                updateStreamStatus(card, 'Live', 'active');
                                break;
                            case 'disconnected':
                                updateStreamStatus(card, 'Connection Lost', 'connecting');
                                break;
                            case 'failed':
                                updateStreamStatus(card, 'Connection Failed', 'inactive');
                                // Attempt to restart ICE
                                if (pc.restartIce) {
                                    pc.restartIce();
                                }
                                break;
                        }
                    };

                    pc.onconnectionstatechange = () => {
                        console.log('Connection state:', pc.connectionState);
                        if (pc.connectionState === 'failed') {
                            const statusEl = card.querySelector('.status');
                            updateStreamStatus(card, 'Connection Failed', 'inactive');
                        }
                    };
                    
                    peerConnections[data.streamKey] = pc;
                    
                    try {
                        console.log('Setting remote description');
                        await pc.setRemoteDescription(new RTCSessionDescription(data.sdp));
                        
                        console.log('Creating answer');
                        const answer = await pc.createAnswer();
                        await pc.setLocalDescription(answer);
                        
                        ws.send(JSON.stringify({
                            type: 'answer',
                            streamKey: data.streamKey,
                            sdp: answer
                        }));
                    } catch (e) {
                        console.error('Error in WebRTC setup:', e);
                        updateStreamStatus(card, 'Setup Failed', 'inactive');
                    }
                }
                else if (data.type === 'ice-candidate') {
                    const pc = peerConnections[data.streamKey];
                    if (pc) {
                        try {
                            await pc.addIceCandidate(new RTCIceCandidate(data.candidate));
                        } catch (e) {
                            console.error('Error adding ICE candidate:', e);
                        }
                    }
                }
                else if (data.type === 'streamEnded') {
                    removeStream(data.streamKey);
                }
            } catch (error) {
                console.error('Error processing message:', error);
            }
        };

        function createStreamCard(streamKey) {
            const noStreams = document.getElementById('noStreams');
            if (noStreams) {
                noStreams.remove();
            }

            const card = document.createElement('div');
            card.className = 'video-feed-card';
            card.setAttribute('data-stream-key', streamKey);
            
            card.innerHTML = `
                <div class="feed-header">
                    <h3>Live Stream</h3>
                    <span class="status connecting">Initializing...</span>
                </div>
                <div class="video-container">
                    <video autoplay playsinline></video>
                </div>
                <div class="feed-info">
                    <p>Started: ${new Date().toLocaleTimeString()}</p>
                </div>
            `;
            
            document.getElementById('videoGrid').appendChild(card);
            return card;
        }

        function updateStreamStatus(card, message, status) {
            const statusEl = card.querySelector('.status');
            statusEl.textContent = message;
            statusEl.className = `status ${status}`;
        }

        function showPlayButton(video) {
            const container = video.parentElement;
            let playButton = container.querySelector('.play-button');
            
            if (!playButton) {
                playButton = document.createElement('button');
                playButton.textContent = 'Click to Play';
                playButton.className = 'play-button';
                playButton.onclick = () => {
                    video.play()
                        .then(() => playButton.remove())
                        .catch(e => console.error('Error playing video:', e));
                };
                container.appendChild(playButton);
            }
        }

        function removeStream(streamKey) {
            const card = document.querySelector(`[data-stream-key="${streamKey}"]`);
            if (card) {
                const video = card.querySelector('video');
                if (video && video.srcObject) {
                    video.srcObject.getTracks().forEach(track => track.stop());
                    video.srcObject = null;
                }
                card.remove();
            }
            
            if (peerConnections[streamKey]) {
                peerConnections[streamKey].close();
                delete peerConnections[streamKey];
            }
            
            if (document.querySelectorAll('.video-feed-card').length === 0) {
                document.getElementById('videoGrid').innerHTML = 
                    '<p id="noStreams">No active streams at the moment</p>';
            }
        }

        ws.onerror = (error) => {
            console.error('WebSocket error:', error);
        };

        ws.onclose = () => {
            console.log('WebSocket connection closed');
            // Clean up all streams
            Object.keys(peerConnections).forEach(removeStream);
        };
    </script>
</body>
</html>