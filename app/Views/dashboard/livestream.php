<div class="stream-container">
    <div class="card">
        <h3>Live Stream</h3>

        <div id="waitingState" class="waiting-msg">
            <h4>Waiting for session...</h4>
            <p>The admin has not started a broadcast session yet. This page will automatically connect when a session begins.</p>
        </div>

        <div id="streamState" style="display:none;">
            <video id="localVideo" class="video-preview" autoplay muted playsinline></video>
            <div class="stream-status">
                <span class="dot gray" id="statusDot"></span>
                <span id="statusText">Initializing...</span>
            </div>
            <button id="btnLeave" class="btn btn-danger" onclick="leaveStream()" style="display:none;">Leave Stream</button>
        </div>

        <div style="margin-top: 20px;">
            <a href="<?= APP_URL ?>/dashboard" class="btn btn-default">Back to Dashboard</a>
        </div>
    </div>
</div>

<?php
$extraScripts = 'var STREAM_BASE = ' . json_encode(APP_URL) . ";\n";
$extraScripts .= 'var STREAM_STUDENT_ID = ' . json_encode($_SESSION['schoolID'] ?? '') . ";\n";
$extraScripts .= 'var STREAM_STUDENT_NAME = ' . json_encode($_SESSION['full_name'] ?? '') . ";\n";
$extraScripts .= <<<'JS'
document.addEventListener('DOMContentLoaded', function() {
    var BASE = STREAM_BASE;
    var studentId = STREAM_STUDENT_ID;
    var studentName = STREAM_STUDENT_NAME;
    var pc = null;
    var localStream = null;
    var pollStatusInterval = null;
    var pollAnswerInterval = null;
    var isStreaming = false;

    var iceServers = {
        iceServers: [
            { urls: 'stun:stun.l.google.com:19302' },
            { urls: 'stun:stun1.l.google.com:19302' }
        ]
    };

    pollStatusInterval = setInterval(checkSession, 3000);
    checkSession();

    function checkSession() {
        $.get(BASE + '/api/broadcast/status', function(data) {
            if (data.active && !isStreaming) {
                isStreaming = true;
                if (pollStatusInterval) {
                    clearInterval(pollStatusInterval);
                    pollStatusInterval = null;
                }
                startStreaming();
            } else if (!data.active && isStreaming) {
                cleanup();
            }
        });
    }

    function startStreaming() {
        document.getElementById('waitingState').style.display = 'none';
        document.getElementById('streamState').style.display = 'block';
        setStatus('orange', 'Requesting camera access...');

        navigator.mediaDevices.getUserMedia({ video: true, audio: true })
            .then(function(stream) {
                localStream = stream;
                var video = document.getElementById('localVideo');
                video.srcObject = stream;

                setStatus('orange', 'Creating connection...');
                createOffer();
            })
            .catch(function(err) {
                console.error('Camera error:', err);
                setStatus('red', 'Camera access denied. Please allow camera and refresh.');
            });
    }

    function createOffer() {
        pc = new RTCPeerConnection(iceServers);

        localStream.getTracks().forEach(function(track) {
            pc.addTrack(track, localStream);
        });

        pc.oniceconnectionstatechange = function() {
            if (pc.iceConnectionState === 'connected' || pc.iceConnectionState === 'completed') {
                setStatus('green', 'Connected - Streaming to admin');
                document.getElementById('btnLeave').style.display = 'inline-block';

                $.ajax({ url: BASE + '/api/broadcast/connected', method: 'POST', contentType: 'application/json', data: JSON.stringify({ student_id: studentId }) });
            } else if (pc.iceConnectionState === 'disconnected' || pc.iceConnectionState === 'failed') {
                setStatus('red', 'Connection lost');
            }
        };

        pc.createOffer()
            .then(function(offer) {
                return pc.setLocalDescription(offer);
            })
            .then(function() {
                return waitForICE(pc, 10000);
            })
            .then(function() {
                setStatus('orange', 'Sending offer to admin...');
                var offerSDP = JSON.stringify(pc.localDescription);

                $.ajax({
                    url: BASE + '/api/broadcast/join',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        student_id: studentId,
                        student_name: studentName,
                        offer: offerSDP
                    }),
                    success: function(data) {
                        if (data.success) {
                            setStatus('orange', 'Waiting for admin to accept...');
                            pollForAnswer();
                        }
                    },
                    error: function() {
                        setStatus('red', 'Failed to register stream');
                    }
                });
            })
            .catch(function(err) {
                console.error('Offer creation error:', err);
                setStatus('red', 'Connection error');
            });
    }

    function waitForICE(pc, timeout) {
        return new Promise(function(resolve) {
            if (pc.iceGatheringState === 'complete') {
                resolve();
                return;
            }
            var timer = setTimeout(resolve, timeout);
            pc.onicegatheringstatechange = function() {
                if (pc.iceGatheringState === 'complete') {
                    clearTimeout(timer);
                    resolve();
                }
            };
        });
    }

    function pollForAnswer() {
        pollAnswerInterval = setInterval(function() {
            $.get(BASE + '/api/broadcast/answer', { student_id: studentId }, function(data) {
                if (data.answer) {
                    clearInterval(pollAnswerInterval);
                    pollAnswerInterval = null;

                    var answer;
                    try {
                        answer = JSON.parse(data.answer);
                    } catch(e) {
                        console.error('Invalid answer SDP');
                        return;
                    }

                    pc.setRemoteDescription(new RTCSessionDescription(answer))
                        .then(function() {
                            setStatus('green', 'Connected - Streaming to admin');
                            document.getElementById('btnLeave').style.display = 'inline-block';
                        })
                        .catch(function(err) {
                            console.error('Remote desc error:', err);
                            setStatus('red', 'Connection failed');
                        });
                }
            });
        }, 2000);
    }

    window.leaveStream = function() {
        cleanup();
        window.location.href = BASE + '/dashboard';
    };

    function cleanup() {
        isStreaming = false;
        if (pollAnswerInterval) {
            clearInterval(pollAnswerInterval);
            pollAnswerInterval = null;
        }
        if (pc) {
            try { pc.close(); } catch(e) {}
            pc = null;
        }
        if (localStream) {
            localStream.getTracks().forEach(function(t) { t.stop(); });
            localStream = null;
        }
        var video = document.getElementById('localVideo');
        if (video) video.srcObject = null;

        document.getElementById('waitingState').style.display = 'block';
        document.getElementById('streamState').style.display = 'none';
        document.getElementById('btnLeave').style.display = 'none';

        if (!pollStatusInterval) {
            pollStatusInterval = setInterval(checkSession, 3000);
        }
    }

    function setStatus(color, text) {
        var dot = document.getElementById('statusDot');
        dot.className = 'dot ' + color;
        document.getElementById('statusText').textContent = text;
    }
});
JS;
?>
