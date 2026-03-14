// src\websocket-server.php
<?php
require __DIR__ . '/../vendor/autoload.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;

class StreamingServer implements MessageComponentInterface {
    private $clients;
    private $streams;
    private $viewers;

    public function __construct() {
        $this->clients = new \SplObjectStorage;
        $this->streams = [];
        $this->viewers = [];
    }

    public function onOpen(ConnectionInterface $conn) {
        $this->clients->attach($conn);
        echo "New connection! ({$conn->resourceId})\n";
    }

    public function onMessage(ConnectionInterface $from, $msg) {
        try {
            $data = json_decode($msg, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON message received');
            }

            if (!isset($data['type'])) {
                throw new \Exception('Message type not specified');
            }

            if ($data['type'] === 'offer') {
                if (!isset($data['streamKey']) || !isset($data['sdp'])) {
                    throw new \Exception('Missing streamKey or SDP in offer');
                }

                // Store the streaming client
                $this->streams[$data['streamKey']] = $from;
                
                // Broadcast the offer to admin viewers
                foreach ($this->clients as $client) {
                    if ($client !== $from) {
                        // Store viewer connection
                        $this->viewers[$data['streamKey']][] = $client;
                        
                        echo "Sending new stream offer to viewer {$client->resourceId}\n";
                        $client->send(json_encode([
                            'type' => 'newStream',
                            'streamKey' => $data['streamKey'],
                            'sdp' => $data['sdp']
                        ]));
                    }
                }
            } else if ($data['type'] === 'answer') {
                if (!isset($data['streamKey']) || !isset($data['sdp'])) {
                    throw new \Exception('Missing streamKey or SDP in answer');
                }

                if (!isset($this->streams[$data['streamKey']])) {
                    throw new \Exception('Stream not found for the given streamKey');
                }

                // Send answer back to the streamer
                $streamer = $this->streams[$data['streamKey']];
                echo "Sending answer from viewer to streamer {$streamer->resourceId}\n";
                $streamer->send(json_encode([
                    'type' => 'answer',
                    'sdp' => $data['sdp']
                ]));
            } else if ($data['type'] === 'ice-candidate') {
                if (!isset($data['streamKey']) || !isset($data['candidate'])) {
                    throw new \Exception('Missing streamKey or candidate in ICE message');
                }

                // Forward ICE candidate to the appropriate peer
                if (isset($this->streams[$data['streamKey']])) {
                    $streamer = $this->streams[$data['streamKey']];
                    
                    // If from streamer, send to all viewers
                    if ($from === $streamer) {
                        if (isset($this->viewers[$data['streamKey']])) {
                            foreach ($this->viewers[$data['streamKey']] as $viewer) {
                                echo "Forwarding ICE candidate from streamer to viewer {$viewer->resourceId}\n";
                                $viewer->send(json_encode([
                                    'type' => 'ice-candidate',
                                    'streamKey' => $data['streamKey'],
                                    'candidate' => $data['candidate']
                                ]));
                            }
                        }
                    } 
                    // If from viewer, send to streamer
                    else {
                        echo "Forwarding ICE candidate from viewer to streamer {$streamer->resourceId}\n";
                        $streamer->send(json_encode([
                            'type' => 'ice-candidate',
                            'streamKey' => $data['streamKey'],
                            'candidate' => $data['candidate']
                        ]));
                    }
                }
            }
        } catch (\Exception $e) {
            // Send error back to the sender
            $from->send(json_encode([
                'type' => 'error',
                'message' => $e->getMessage()
            ]));
            echo "Error processing message: {$e->getMessage()}\n";
        }
    }

    public function onClose(ConnectionInterface $conn) {
        $this->clients->detach($conn);
        
        // Remove stream if it was a streamer
        foreach ($this->streams as $key => $streamer) {
            if ($streamer === $conn) {
                unset($this->streams[$key]);
                
                // Clean up viewers for this stream
                if (isset($this->viewers[$key])) {
                    foreach ($this->viewers[$key] as $viewer) {
                        echo "Notifying viewer {$viewer->resourceId} about ended stream\n";
                        $viewer->send(json_encode([
                            'type' => 'streamEnded',
                            'streamKey' => $key
                        ]));
                    }
                    unset($this->viewers[$key]);
                }
                break;
            }
        }

        // Remove from viewers lists if it was a viewer
        foreach ($this->viewers as $streamKey => $viewers) {
            foreach ($viewers as $index => $viewer) {
                if ($viewer === $conn) {
                    unset($this->viewers[$streamKey][$index]);
                    // Clean up empty viewer arrays
                    if (empty($this->viewers[$streamKey])) {
                        unset($this->viewers[$streamKey]);
                    }
                    break;
                }
            }
        }
        
        echo "Connection {$conn->resourceId} has disconnected\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "Error occurred: {$e->getMessage()}\n";
        
        try {
            $conn->send(json_encode([
                'type' => 'error',
                'message' => 'Connection error: ' . $e->getMessage()
            ]));
        } catch (\Exception $sendError) {
            echo "Could not send error message to client: {$sendError->getMessage()}\n";
        }
        
        $conn->close();
    }
}

// Create and run the WebSocket server
$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new StreamingServer()
        )
    ),
    8080
);

echo "WebSocket server started on port 8080\n";
$server->run();