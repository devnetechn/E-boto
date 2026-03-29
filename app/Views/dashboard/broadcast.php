<div class="broadcast-page" style="padding: 20px;">
    <div class="card">
        <div class="broadcast-header">
            <div>
                <h3>Live Stream Monitor</h3>
                <span class="viewer-count" id="viewerCount">0 students connected</span>
            </div>
            <div>
                <span id="statusBadge" class="status-badge inactive">Inactive</span>
                <button id="btnStart" class="btn btn-success" style="margin-left: 10px;" onclick="startSession()">Start Session</button>
                <button id="btnStop" class="btn btn-danger" style="margin-left: 5px; display:none;" onclick="stopSession()">End Session</button>
            </div>
        </div>

        <div id="videoGrid" class="video-grid"></div>

        <div id="emptyState" class="empty-state">
            <h4>No Active Session</h4>
            <p>Click "Start Session" to allow students to stream their cameras.</p>
        </div>
    </div>
</div>

<?php
$extraScripts = 'var BROADCAST_BASE = ' . json_encode(APP_URL) . ";\n";
$extraScripts .= <<<'JS'
document.addEventListener('DOMContentLoaded', function() {
    var BASE = BROADCAST_BASE;
    var isSessionActive = false;
    var pollInterval = null;
    var peerConnections = {};
    var processedStudents = {};

    var iceServers = {
        iceServers: [
            { urls: 'stun:stun.l.google.com:19302' },
            { urls: 'stun:stun1.l.google.com:19302' }
        ]
    };

    checkStatus();

    function checkStatus() {
        $.get(BASE + '/api/broadcast/status', function(data) {
            if (data.active) {
                isSessionActive = true;
                showActive();
                startPolling();
            } else {
                isSessionActive = false;
                showInactive();
            }
        });
    }

    function showActive() {
        document.getElementById('statusBadge').className = 'status-badge active';
        document.getElementById('statusBadge').textContent = 'Active';
        document.getElementById('btnStart').style.display = 'none';
        document.getElementById('btnStop').style.display = 'inline-block';
        document.getElementById('emptyState').style.display = 'none';
    }

    function showInactive() {
        document.getElementById('statusBadge').className = 'status-badge inactive';
        document.getElementById('statusBadge').textContent = 'Inactive';
        document.getElementById('btnStart').style.display = 'inline-block';
        document.getElementById('btnStop').style.display = 'none';
        document.getElementById('emptyState').style.display = 'block';
        document.getElementById('videoGrid').innerHTML = '';
    }

    window.startSession = function() {
        $.post(BASE + '/api/broadcast/start', function(data) {
            if (data.success) {
                isSessionActive = true;
                showActive();
                startPolling();
            }
        });
    };

    window.stopSession = function() {
        if (!confirm('End the broadcast session? All student streams will disconnect.')) return;
        stopPolling();
        closeAllConnections();
        $.post(BASE + '/api/broadcast/stop', function(data) {
            if (data.success) {
                isSessionActive = false;
                processedStudents = {};
                showInactive();
            }
        });
    };

    function startPolling() {
        if (pollInterval) return;
        pollForStudents();
        pollInterval = setInterval(pollForStudents, 2000);
    }

    function stopPolling() {
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }
    }

    function pollForStudents() {
        $.get(BASE + '/api/broadcast/students', function(data) {
            if (!data.students) return;
            var count = Object.keys(peerConnections).length;
            document.getElementById('viewerCount').textContent = count + ' student' + (count !== 1 ? 's' : '') + ' connected';

            data.students.forEach(function(student) {
                if (!processedStudents[student.student_id]) {
                    processedStudents[student.student_id] = true;
                    handleStudentOffer(student);
                }
            });
        });
    }

    function handleStudentOffer(student) {
        var pc = new RTCPeerConnection(iceServers);
        peerConnections[student.student_id] = pc;

        addVideoCard(student.student_id, student.student_name);

        pc.ontrack = function(event) {
            var video = document.getElementById('video-' + student.student_id);
            if (video && event.streams && event.streams[0]) {
                video.srcObject = event.streams[0];
            }
        };

        pc.oniceconnectionstatechange = function() {
            updateConnectionStatus(student.student_id, pc.iceConnectionState);
            if (pc.iceConnectionState === 'disconnected' || pc.iceConnectionState === 'failed' || pc.iceConnectionState === 'closed') {
                removeVideoCard(student.student_id);
                delete peerConnections[student.student_id];
                delete processedStudents[student.student_id];
            }
        };

        var offer;
        try {
            offer = JSON.parse(student.offer);
        } catch(e) {
            console.error('Invalid offer from', student.student_id);
            return;
        }

        pc.setRemoteDescription(new RTCSessionDescription(offer))
            .then(function() {
                return pc.createAnswer();
            })
            .then(function(answer) {
                return pc.setLocalDescription(answer);
            })
            .then(function() {
                return waitForICE(pc, 10000);
            })
            .then(function() {
                var answerSDP = JSON.stringify(pc.localDescription);
                $.ajax({
                    url: BASE + '/api/broadcast/answer',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        student_id: student.student_id,
                        answer: answerSDP
                    }),
                    success: function() {
                        updateConnectionStatus(student.student_id, 'connected');
                        updateViewerCount();
                    }
                });
            })
            .catch(function(err) {
                console.error('WebRTC error for', student.student_id, err);
                updateConnectionStatus(student.student_id, 'failed');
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

    function addVideoCard(studentId, name) {
        if (document.getElementById('card-' + studentId)) return;
        var grid = document.getElementById('videoGrid');
        var card = document.createElement('div');
        card.className = 'video-card';
        card.id = 'card-' + studentId;
        card.innerHTML =
            '<video id="video-' + studentId + '" autoplay muted playsinline></video>' +
            '<div class="video-label">' +
                '<span><span class="conn-status connecting" id="status-' + studentId + '"></span>' + escapeHtml(name || studentId) + '</span>' +
                '<button class="unmute-btn" onclick="toggleMute(\'' + studentId + '\', this)">Unmute</button>' +
            '</div>';
        grid.appendChild(card);
    }

    function removeVideoCard(studentId) {
        var card = document.getElementById('card-' + studentId);
        if (card) {
            var video = document.getElementById('video-' + studentId);
            if (video && video.srcObject) {
                video.srcObject.getTracks().forEach(function(t) { t.stop(); });
                video.srcObject = null;
            }
            card.remove();
            updateViewerCount();
        }
    }

    function updateConnectionStatus(studentId, state) {
        var dot = document.getElementById('status-' + studentId);
        if (!dot) return;
        dot.className = 'conn-status';
        if (state === 'connected' || state === 'completed') {
            dot.classList.add('connected');
        } else if (state === 'checking' || state === 'new' || state === 'connecting') {
            dot.classList.add('connecting');
        } else {
            dot.classList.add('failed');
        }
    }

    function updateViewerCount() {
        var count = document.querySelectorAll('.video-card').length;
        document.getElementById('viewerCount').textContent = count + ' student' + (count !== 1 ? 's' : '') + ' connected';
    }

    window.toggleMute = function(studentId, btn) {
        var video = document.getElementById('video-' + studentId);
        if (video) {
            video.muted = !video.muted;
            btn.textContent = video.muted ? 'Unmute' : 'Mute';
        }
    };

    function closeAllConnections() {
        Object.keys(peerConnections).forEach(function(id) {
            try {
                peerConnections[id].close();
            } catch(e) {}
            removeVideoCard(id);
        });
        peerConnections = {};
    }

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
});
JS;
?>
