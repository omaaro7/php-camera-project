// src\public\js\camera.js

let mediaStream = null;
let streamKey = null;
let peerConnection = null;
let ws = null;

const RTCConfig = {
    iceServers: [
        { urls: 'stun:stun.l.google.com:19302' },
        { urls: 'stun:stun1.l.google.com:19302' },
        { urls: 'stun:stun2.l.google.com:19302' }
    ],
    iceCandidatePoolSize: 10,
    bundlePolicy: 'max-bundle'
};

function initializeWebSocket() {
    const wsUrl = 'ws://' + 'agreed-nhs-participation-legislation.trycloudflare.com' + ':8080';
    ws = new WebSocket(wsUrl);

    ws.onopen = () => {
        console.log('WebSocket connected');
        showStatus('Connected to server', 'success');
    };

    ws.onmessage = async (event) => {
        try {
            const data = JSON.parse(event.data);
            console.log('Received message:', data.type);
            
            if (data.type === 'answer' && peerConnection) {
                console.log('Setting remote description from answer');
                try {
                    await peerConnection.setRemoteDescription(new RTCSessionDescription(data.sdp));
                    showStatus('Stream connection established', 'success');
                } catch (e) {
                    console.error('Error setting remote description:', e);
                    showStatus('Connection error - Please try again', 'error');
                    stopStreaming();
                }
            } else if (data.type === 'ice-candidate' && peerConnection) {
                console.log('Adding ICE candidate');
                try {
                    await peerConnection.addIceCandidate(new RTCIceCandidate(data.candidate));
                } catch (e) {
                    console.error('Error adding received ICE candidate:', e);
                }
            } else if (data.type === 'error') {
                console.error('Server error:', data.message);
                showStatus(data.message, 'error');
                if (streamKey) {
                    stopStreaming();
                }
            }
        } catch (error) {
            console.error('Error processing WebSocket message:', error);
            showStatus('Error processing server message', 'error');
        }
    };

    ws.onerror = (error) => {
        console.error('WebSocket error:', error);
        showStatus('Connection error', 'error');
    };

    ws.onclose = () => {
        console.log('WebSocket closed');
        if (streamKey) {
            stopStreaming();
        }
        showStatus('Connection lost. Please refresh the page.', 'error');
    };
}

// Function to access the device camera and show preview
async function startCamera() {
    const video = document.getElementById('video');
    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({ 
            video: {
                width: { ideal: 1280 },
                height: { ideal: 720 },
                frameRate: { max: 30 }
            },
            audio: true
        });
        video.srcObject = mediaStream;
        await video.play();
        document.getElementById('startButton').disabled = false;
        showStatus('Camera ready', 'success');
    } catch (error) {
        console.error("Error accessing the camera:", error);
        showStatus('Error: ' + (error.message || 'Could not access camera'), 'error');
    }
}

// Start streaming to server
async function startStreaming() {
    if (!mediaStream) {
        showStatus('Camera not ready', 'error');
        return;
    }

    if (!ws || ws.readyState !== WebSocket.OPEN) {
        showStatus('Not connected to server', 'error');
        return;
    }

    try {
        // Get stream key from server
        const response = await fetch('/hack/php-camera-project/src/public/start-stream', {
            method: 'POST'
        });
        const data = await response.json();

        if (data.success) {
            streamKey = data.stream_key;
            document.getElementById('startButton').style.display = 'none';
            document.getElementById('stopButton').style.display = 'block';
            showStatus('Initializing stream...', 'info');

            if (peerConnection) {
                peerConnection.close();
            }
            peerConnection = new RTCPeerConnection(RTCConfig);

            // Add tracks to peer connection
            mediaStream.getTracks().forEach(track => {
                console.log('Adding track:', track.kind);
                peerConnection.addTrack(track, mediaStream);
            });

            // ICE candidate handling
            peerConnection.onicecandidate = (event) => {
                if (event.candidate) {
                    console.log('New ICE candidate:', event.candidate.type);
                    ws.send(JSON.stringify({
                        type: 'ice-candidate',
                        streamKey: streamKey,
                        candidate: event.candidate
                    }));
                }
            };

            // ICE gathering state monitoring
            peerConnection.onicegatheringstatechange = () => {
                console.log('ICE gathering state:', peerConnection.iceGatheringState);
            };

            // ICE connection state monitoring
            peerConnection.oniceconnectionstatechange = () => {
                console.log('ICE connection state:', peerConnection.iceConnectionState);
                switch(peerConnection.iceConnectionState) {
                    case 'checking':
                        showStatus('Establishing connection...', 'info');
                        break;
                    case 'connected':
                        showStatus('Stream connected!', 'success');
                        break;
                    case 'completed':
                        showStatus('Streaming live!', 'success');
                        break;
                    case 'disconnected':
                        showStatus('Connection interrupted - Attempting to reconnect...', 'warning');
                        break;
                    case 'failed':
                        showStatus('Connection failed - Please try again', 'error');
                        stopStreaming();
                        break;
                }
            };

            // Connection state monitoring
            peerConnection.onconnectionstatechange = () => {
                console.log('Connection state:', peerConnection.connectionState);
            };

            // Create and send offer
            const offer = await peerConnection.createOffer({
                offerToReceiveAudio: false,
                offerToReceiveVideo: false
            });
            
            console.log('Setting local description');
            await peerConnection.setLocalDescription(offer);
            
            console.log('Sending offer');
            ws.send(JSON.stringify({
                type: 'offer',
                streamKey: streamKey,
                sdp: offer
            }));
        } else {
            showStatus('Could not start streaming: ' + (data.error || 'Unknown error'), 'error');
        }
    } catch (error) {
        console.error("Error starting stream:", error);
        showStatus('Error starting stream: ' + (error.message || 'Unknown error'), 'error');
        stopStreaming();
    }
}

// Stop streaming
async function stopStreaming() {
    if (!streamKey) return;

    try {
        const response = await fetch('/hack/php-camera-project/src/public/stop-stream', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ streamKey })
        });
        const data = await response.json();

        if (data.success) {
            document.getElementById('startButton').style.display = 'block';
            document.getElementById('stopButton').style.display = 'none';
            showStatus('Stream ended', 'info');

            if (peerConnection) {
                peerConnection.close();
                peerConnection = null;
            }
            streamKey = null;
        }
    } catch (error) {
        console.error("Error stopping stream:", error);
        showStatus('Error stopping stream: ' + (error.message || 'Unknown error'), 'error');
    }
}

function showStatus(message, type = 'info') {
    const statusEl = document.getElementById('streamStatus');
    statusEl.textContent = message;
    statusEl.className = 'status-message ' + type;
}

document.getElementById('startButton').addEventListener('click', startStreaming);
document.getElementById('stopButton').addEventListener('click', stopStreaming);

window.onload = () => {
    document.getElementById('startButton').disabled = true;
    initializeWebSocket();
    startCamera();
};