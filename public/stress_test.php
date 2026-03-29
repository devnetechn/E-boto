<?php
/**
 * Stress Test Script for SIS E-BOTO Voting System
 * Simulates multiple CONCURRENT users voting at the same time
 */

set_time_limit(0);
ini_set('memory_limit', '512M');

// Handle AJAX requests for concurrent testing
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');

    $conn = new mysqli('localhost', 'root', '', 'voting');
    if ($conn->connect_error) {
        echo json_encode(['success' => false, 'error' => 'DB connection failed']);
        exit;
    }

    $action = $_GET['ajax'];

    if ($action === 'vote') {
        $userId = $_GET['user_id'] ?? rand(1, 1500);
        $schoolID = "CONCURRENT" . str_pad($userId, 5, "0", STR_PAD_LEFT);

        $candidates = ['John Doe', 'Jane Smith', 'Bob Johnson', 'Alice Brown', 'Charlie Wilson'];

        $start = microtime(true);

        // Check if already voted
        $checkStmt = $conn->prepare("SELECT 1 FROM score WHERE schoolID = ?");
        $checkStmt->bind_param("s", $schoolID);
        $checkStmt->execute();
        $exists = $checkStmt->get_result()->num_rows > 0;
        $checkStmt->close();

        if (!$exists) {
            $president = $candidates[array_rand($candidates)];
            $vicePresident = $candidates[array_rand($candidates)];
            $secretary = $candidates[array_rand($candidates)];
            $treasurer = $candidates[array_rand($candidates)];
            $auditor = $candidates[array_rand($candidates)];
            $voteTime = date("d-m-Y H:i:s");

            $stmt = $conn->prepare("INSERT INTO score (schoolID, president, vice_pres, secretary, treasurer, auditor, vote_time, vote_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'submitted')");
            $stmt->bind_param("sssssss", $schoolID, $president, $vicePresident, $secretary, $treasurer, $auditor, $voteTime);

            $success = $stmt->execute();
            $stmt->close();

            $end = microtime(true);
            $duration = round(($end - $start) * 1000, 2);

            echo json_encode([
                'success' => $success,
                'user_id' => $userId,
                'time_ms' => $duration
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'user_id' => $userId,
                'error' => 'Already voted',
                'time_ms' => round((microtime(true) - $start) * 1000, 2)
            ]);
        }
    }

    elseif ($action === 'login') {
        $userId = $_GET['user_id'] ?? rand(1, 1500);
        $schoolID = "TEST" . str_pad($userId, 5, "0", STR_PAD_LEFT);

        $start = microtime(true);

        $stmt = $conn->prepare("SELECT * FROM voters_college WHERE schoolID = ? AND password = ?");
        $password = "test123";
        $stmt->bind_param("ss", $schoolID, $password);
        $stmt->execute();
        $result = $stmt->get_result();
        $success = $result->num_rows > 0;
        $stmt->close();

        $end = microtime(true);

        echo json_encode([
            'success' => $success,
            'user_id' => $userId,
            'time_ms' => round(($end - $start) * 1000, 2)
        ]);
    }

    elseif ($action === 'cleanup') {
        $conn->query("DELETE FROM voters_college WHERE schoolID LIKE 'TEST%'");
        $users = $conn->affected_rows;

        $conn->query("DELETE FROM score WHERE schoolID LIKE 'CONCURRENT%'");
        $votes = $conn->affected_rows;

        echo json_encode([
            'success' => true,
            'deleted_users' => $users,
            'deleted_votes' => $votes
        ]);
    }

    elseif ($action === 'create_users') {
        $batchStart = intval($_GET['batch_start'] ?? 1);
        $batchEnd = intval($_GET['batch_end'] ?? 100);

        $values = [];
        for ($i = $batchStart; $i <= $batchEnd; $i++) {
            $schoolID = "TEST" . str_pad($i, 5, "0", STR_PAD_LEFT);
            $password = "test123";
            $fullName = "Test User $i";
            $course = "BSIT";
            $year = rand(1, 4) . "st Year";
            $values[] = "('$schoolID', '$password', 1, '$fullName', '$course', '$year')";
        }

        $sql = "INSERT IGNORE INTO voters_college (schoolID, password, status, full_name, course, year) VALUES " . implode(", ", $values);
        $success = $conn->query($sql);

        echo json_encode([
            'success' => $success,
            'created' => $conn->affected_rows,
            'batch_start' => $batchStart,
            'batch_end' => $batchEnd
        ]);
    }

    elseif ($action === 'stats') {
        $result = $conn->query("SELECT COUNT(*) as count FROM voters_college WHERE schoolID LIKE 'TEST%'");
        $testUsers = $result->fetch_assoc()['count'];

        $result = $conn->query("SELECT COUNT(*) as count FROM score WHERE schoolID LIKE 'CONCURRENT%'");
        $testVotes = $result->fetch_assoc()['count'];

        echo json_encode([
            'test_users' => $testUsers,
            'test_votes' => $testVotes
        ]);
    }

    $conn->close();
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Concurrent Stress Test - SIS E-BOTO</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; margin: 0; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 10px; }
        .subtitle { color: #666; margin-bottom: 30px; }

        .config-section { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .config-section h3 { margin-top: 0; color: #333; }
        .config-row { display: flex; gap: 20px; flex-wrap: wrap; align-items: center; margin-bottom: 15px; }
        .config-row label { font-weight: bold; min-width: 150px; }
        .config-row input { padding: 10px; border: 1px solid #ddd; border-radius: 5px; width: 150px; font-size: 16px; }

        .btn-group { display: flex; gap: 10px; flex-wrap: wrap; margin: 20px 0; }
        .btn { padding: 12px 25px; font-size: 16px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover:not(:disabled) { background: #5a6fd6; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover:not(:disabled) { background: #218838; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover:not(:disabled) { background: #c82333; }
        .btn-warning { background: #ffc107; color: #333; }

        .progress-container { margin: 20px 0; }
        .progress { background: #e0e0e0; border-radius: 10px; height: 30px; overflow: hidden; position: relative; }
        .progress-bar { background: linear-gradient(90deg, #667eea, #764ba2); height: 100%; transition: width 0.1s; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; }
        .progress-text { position: absolute; width: 100%; text-align: center; line-height: 30px; color: #333; font-weight: bold; }

        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-box { background: #f8f9fa; padding: 20px; border-radius: 8px; text-align: center; border: 1px solid #eee; }
        .stat-box h3 { margin: 0; font-size: 32px; color: #667eea; }
        .stat-box p { margin: 5px 0 0; color: #666; font-size: 14px; }
        .stat-box.success h3 { color: #28a745; }
        .stat-box.danger h3 { color: #dc3545; }
        .stat-box.warning h3 { color: #ff9800; }

        .log { background: #1e1e1e; color: #0f0; padding: 15px; border-radius: 8px; height: 200px; overflow-y: auto; font-family: monospace; font-size: 12px; margin: 20px 0; }
        .log .error { color: #f44336; }
        .log .success { color: #4caf50; }
        .log .info { color: #2196f3; }

        .result-card { padding: 20px; border-radius: 8px; text-align: center; margin: 20px 0; }
        .result-card.excellent { background: #4caf50; color: white; }
        .result-card.good { background: #ff9800; color: white; }
        .result-card.poor { background: #f44336; color: white; }
        .result-card h3 { margin: 0 0 10px; }

        .live-counter { font-size: 48px; font-weight: bold; color: #667eea; text-align: center; margin: 20px 0; }

        @media (max-width: 600px) {
            .stats { grid-template-columns: repeat(2, 1fr); }
            .config-row { flex-direction: column; align-items: flex-start; }
            .config-row input { width: 100%; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Concurrent Stress Test - SIS E-BOTO</h1>
    <p class="subtitle">Simulate <strong>1500 users voting simultaneously</strong></p>

    <!-- Configuration -->
    <div class="config-section">
        <h3>Configuration</h3>
        <div class="config-row">
            <label>Total Concurrent Users:</label>
            <input type="number" id="totalUsers" value="1500" min="10" max="5000">
        </div>
        <div class="config-row">
            <label>Batch Size (requests at once):</label>
            <input type="number" id="batchSize" value="50" min="10" max="200">
            <small style="color:#666;">Higher = more concurrent, but may crash browser</small>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="btn-group">
        <button class="btn btn-primary" onclick="createTestUsers()">1. Create Test Users</button>
        <button class="btn btn-success" onclick="runConcurrentLoginTest()">2. Test Concurrent Login</button>
        <button class="btn btn-success" onclick="runConcurrentVoteTest()">3. Test Concurrent Voting</button>
        <button class="btn btn-danger" onclick="cleanup()">4. Cleanup Test Data</button>
    </div>

    <!-- Live Counter -->
    <div id="liveCounter" class="live-counter" style="display:none;">
        <span id="counterValue">0</span> / <span id="counterTotal">1500</span>
    </div>

    <!-- Progress -->
    <div class="progress-container" id="progressContainer" style="display:none;">
        <div class="progress">
            <div class="progress-bar" id="progressBar" style="width: 0%"></div>
            <div class="progress-text" id="progressText">0%</div>
        </div>
    </div>

    <!-- Real-time Stats -->
    <div class="stats" id="liveStats" style="display:none;">
        <div class="stat-box success">
            <h3 id="statSuccess">0</h3>
            <p>Successful</p>
        </div>
        <div class="stat-box danger">
            <h3 id="statFailed">0</h3>
            <p>Failed</p>
        </div>
        <div class="stat-box">
            <h3 id="statAvgTime">0ms</h3>
            <p>Avg Response</p>
        </div>
        <div class="stat-box warning">
            <h3 id="statRPS">0</h3>
            <p>Requests/sec</p>
        </div>
    </div>

    <!-- Log -->
    <div class="log" id="log"></div>

    <!-- Final Results -->
    <div id="finalResults" style="display:none;"></div>

    <!-- Current DB Stats -->
    <div class="config-section" style="margin-top: 30px;">
        <h3>Current Test Data in Database</h3>
        <div class="stats">
            <div class="stat-box">
                <h3 id="dbTestUsers">-</h3>
                <p>Test Users</p>
            </div>
            <div class="stat-box">
                <h3 id="dbTestVotes">-</h3>
                <p>Test Votes</p>
            </div>
        </div>
        <button class="btn btn-warning" onclick="refreshStats()">Refresh Stats</button>
    </div>
</div>

<script>
let isRunning = false;
let testResults = { success: 0, failed: 0, times: [], startTime: null };

function log(message, type = '') {
    const logDiv = document.getElementById('log');
    const className = type ? `class="${type}"` : '';
    logDiv.innerHTML += `<div ${className}>[${new Date().toLocaleTimeString()}] ${message}</div>`;
    logDiv.scrollTop = logDiv.scrollHeight;
}

function clearLog() {
    document.getElementById('log').innerHTML = '';
}

function updateProgress(current, total) {
    const percent = Math.round((current / total) * 100);
    document.getElementById('progressBar').style.width = percent + '%';
    document.getElementById('progressText').textContent = percent + '%';
    document.getElementById('counterValue').textContent = current;
    document.getElementById('counterTotal').textContent = total;
}

function updateLiveStats() {
    document.getElementById('statSuccess').textContent = testResults.success;
    document.getElementById('statFailed').textContent = testResults.failed;

    if (testResults.times.length > 0) {
        const avg = Math.round(testResults.times.reduce((a, b) => a + b, 0) / testResults.times.length);
        document.getElementById('statAvgTime').textContent = avg + 'ms';
    }

    if (testResults.startTime) {
        const elapsed = (Date.now() - testResults.startTime) / 1000;
        const total = testResults.success + testResults.failed;
        const rps = Math.round(total / elapsed);
        document.getElementById('statRPS').textContent = rps;
    }
}

function showUI(show) {
    document.getElementById('liveCounter').style.display = show ? 'block' : 'none';
    document.getElementById('progressContainer').style.display = show ? 'block' : 'none';
    document.getElementById('liveStats').style.display = show ? 'grid' : 'none';
}

async function createTestUsers() {
    if (isRunning) return;
    isRunning = true;

    const totalUsers = parseInt(document.getElementById('totalUsers').value);
    const batchSize = 100;

    clearLog();
    showUI(true);
    testResults = { success: 0, failed: 0, times: [], startTime: Date.now() };

    log(`Creating ${totalUsers} test users...`, 'info');

    let created = 0;
    for (let i = 1; i <= totalUsers; i += batchSize) {
        const batchEnd = Math.min(i + batchSize - 1, totalUsers);

        try {
            const response = await fetch(`?ajax=create_users&batch_start=${i}&batch_end=${batchEnd}`);
            const data = await response.json();

            if (data.success) {
                created += data.created;
                testResults.success += data.created;
                log(`Batch ${Math.ceil(i/batchSize)}: Created ${data.created} users`, 'success');
            } else {
                testResults.failed += (batchEnd - i + 1);
                log(`Batch failed`, 'error');
            }
        } catch (e) {
            log(`Error: ${e.message}`, 'error');
        }

        updateProgress(batchEnd, totalUsers);
        updateLiveStats();
    }

    log(`Done! Created ${created} test users.`, 'success');
    refreshStats();
    isRunning = false;
}

async function runConcurrentVoteTest() {
    if (isRunning) return;
    isRunning = true;

    const totalUsers = parseInt(document.getElementById('totalUsers').value);
    const batchSize = parseInt(document.getElementById('batchSize').value);

    clearLog();
    showUI(true);
    testResults = { success: 0, failed: 0, times: [], startTime: Date.now() };

    log(`Starting CONCURRENT vote test with ${totalUsers} users...`, 'info');
    log(`Sending ${batchSize} requests simultaneously per batch`, 'info');

    let completed = 0;

    for (let i = 1; i <= totalUsers; i += batchSize) {
        const batchEnd = Math.min(i + batchSize - 1, totalUsers);
        const promises = [];

        // Create batch of concurrent requests
        for (let j = i; j <= batchEnd; j++) {
            promises.push(
                fetch(`?ajax=vote&user_id=${j}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            testResults.success++;
                            testResults.times.push(data.time_ms);
                        } else {
                            testResults.failed++;
                        }
                        completed++;
                        return data;
                    })
                    .catch(e => {
                        testResults.failed++;
                        completed++;
                        return { error: e.message };
                    })
            );
        }

        // Wait for all concurrent requests in this batch
        await Promise.all(promises);

        updateProgress(completed, totalUsers);
        updateLiveStats();

        const batchNum = Math.ceil(i / batchSize);
        log(`Batch ${batchNum}: ${batchSize} concurrent requests completed`, 'info');
    }

    // Final results
    const totalTime = (Date.now() - testResults.startTime) / 1000;
    const avgTime = testResults.times.length > 0
        ? Math.round(testResults.times.reduce((a, b) => a + b, 0) / testResults.times.length)
        : 0;
    const votesPerSecond = Math.round((testResults.success + testResults.failed) / totalTime);

    log(`\n=== FINAL RESULTS ===`, 'info');
    log(`Total Time: ${totalTime.toFixed(2)} seconds`, 'info');
    log(`Successful Votes: ${testResults.success}`, 'success');
    log(`Failed Votes: ${testResults.failed}`, 'error');
    log(`Average Response: ${avgTime}ms`, 'info');
    log(`Throughput: ${votesPerSecond} votes/second`, 'info');

    // Show result card
    let resultClass = 'excellent';
    let resultText = 'EXCELLENT! System handles concurrent load very well.';
    if (avgTime > 100) {
        resultClass = 'poor';
        resultText = 'POOR. System struggles with concurrent load.';
    } else if (avgTime > 50) {
        resultClass = 'good';
        resultText = 'GOOD. System handles concurrent load acceptably.';
    }

    document.getElementById('finalResults').innerHTML = `
        <div class="result-card ${resultClass}">
            <h3>${resultText}</h3>
            <p>Processed ${testResults.success + testResults.failed} concurrent votes in ${totalTime.toFixed(2)}s</p>
            <p>Throughput: <strong>${votesPerSecond} votes/second</strong> | Avg Response: <strong>${avgTime}ms</strong></p>
        </div>
    `;
    document.getElementById('finalResults').style.display = 'block';

    refreshStats();
    isRunning = false;
}

async function runConcurrentLoginTest() {
    if (isRunning) return;
    isRunning = true;

    const totalUsers = parseInt(document.getElementById('totalUsers').value);
    const batchSize = parseInt(document.getElementById('batchSize').value);

    clearLog();
    showUI(true);
    testResults = { success: 0, failed: 0, times: [], startTime: Date.now() };

    log(`Starting CONCURRENT login test with ${totalUsers} users...`, 'info');

    let completed = 0;

    for (let i = 1; i <= totalUsers; i += batchSize) {
        const batchEnd = Math.min(i + batchSize - 1, totalUsers);
        const promises = [];

        for (let j = i; j <= batchEnd; j++) {
            promises.push(
                fetch(`?ajax=login&user_id=${j}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            testResults.success++;
                            testResults.times.push(data.time_ms);
                        } else {
                            testResults.failed++;
                        }
                        completed++;
                        return data;
                    })
                    .catch(e => {
                        testResults.failed++;
                        completed++;
                    })
            );
        }

        await Promise.all(promises);
        updateProgress(completed, totalUsers);
        updateLiveStats();
    }

    const totalTime = (Date.now() - testResults.startTime) / 1000;
    const avgTime = testResults.times.length > 0
        ? Math.round(testResults.times.reduce((a, b) => a + b, 0) / testResults.times.length)
        : 0;
    const rps = Math.round((testResults.success + testResults.failed) / totalTime);

    log(`\n=== FINAL RESULTS ===`, 'info');
    log(`Total Time: ${totalTime.toFixed(2)} seconds`, 'info');
    log(`Successful: ${testResults.success} | Failed: ${testResults.failed}`, 'info');
    log(`Throughput: ${rps} logins/second | Avg: ${avgTime}ms`, 'info');

    isRunning = false;
}

async function cleanup() {
    if (isRunning) return;

    clearLog();
    log('Cleaning up test data...', 'info');

    try {
        const response = await fetch('?ajax=cleanup');
        const data = await response.json();

        if (data.success) {
            log(`Deleted ${data.deleted_users} test users`, 'success');
            log(`Deleted ${data.deleted_votes} test votes`, 'success');
            log('Cleanup complete!', 'success');
        }
    } catch (e) {
        log(`Error: ${e.message}`, 'error');
    }

    refreshStats();
}

async function refreshStats() {
    try {
        const response = await fetch('?ajax=stats');
        const data = await response.json();
        document.getElementById('dbTestUsers').textContent = data.test_users;
        document.getElementById('dbTestVotes').textContent = data.test_votes;
    } catch (e) {
        console.error(e);
    }
}

// Load stats on page load
refreshStats();
</script>
</body>
</html>
