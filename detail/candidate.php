<?php
session_start();
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/config.php';

$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);
$pdo->exec("SET time_zone = '+08:00'");

$baseUrl = APP_URL;
$defaultAvatar = $baseUrl . '/images/default-avatar.png';

// Create default avatar if it doesn't exist
$defaultAvatarPath = APP_ROOT . '/public/images/default-avatar.png';
if (!file_exists($defaultAvatarPath)) {
    // Create a simple 200x200 default avatar
    if (function_exists('imagecreatetruecolor')) {
        $img = imagecreatetruecolor(200, 200);
        $bg = imagecolorallocate($img, 200, 200, 200);
        $fg = imagecolorallocate($img, 150, 150, 150);
        imagefill($img, 0, 0, $bg);
        imagefilledellipse($img, 100, 80, 80, 80, $fg);
        imagefilledellipse($img, 100, 180, 120, 100, $fg);
        imagepng($img, $defaultAvatarPath);
        imagedestroy($img);
    }
}

// Get all candidates grouped by position
$positions = ['PRESIDENT', 'VICE PRESIDENT', 'SECRETARY', 'TREASURER', 'AUDITOR', 'REPRESENTATIVE'];

// Filter by department if provided
$deptFilter = $_GET['dept'] ?? '';
$candidates = [];

foreach ($positions as $position) {
    if ($deptFilter) {
        $stmt = $pdo->prepare("SELECT * FROM candidate WHERE position = ? AND department = ? ORDER BY lname, fname");
        $stmt->execute([$position, $deptFilter]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM candidate WHERE position = ? ORDER BY lname, fname");
        $stmt->execute([$position]);
    }
    $candidates[$position] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidate Profiles - SOCSARGEN Annual</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            background: #f0f2f5;
            font-family: 'Poppins', sans-serif;
            color: #333;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            color: white;
            text-align: center;
            padding: 30px 20px;
        }
        .page-header img {
            width: 60px;
            height: 60px;
            margin-bottom: 10px;
        }
        .page-header h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .page-header p {
            font-size: 13px;
            opacity: 0.85;
        }

        .container {
            max-width: 960px;
            margin: 0 auto;
            padding: 20px 15px;
        }

        /* Filter Bar */
        .filter-bar {
            display: flex;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }
        .filter-btn {
            padding: 8px 18px;
            border: 2px solid #1b5e20;
            border-radius: 20px;
            background: white;
            color: #1b5e20;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }
        .filter-btn:hover, .filter-btn.active {
            background: #1b5e20;
            color: white;
        }

        /* Position Section */
        .position-section {
            margin-bottom: 30px;
        }
        .position-title {
            font-size: 16px;
            font-weight: 700;
            color: #1b5e20;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding-bottom: 10px;
            margin-bottom: 15px;
            border-bottom: 2px solid #1b5e20;
            text-align: center;
        }

        /* Candidate Cards */
        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        .candidate-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .candidate-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.12);
        }
        .card-top {
            text-align: center;
            padding: 20px 15px 15px;
        }
        .card-top img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #1b5e20;
            margin-bottom: 10px;
        }
        .card-top .name {
            font-size: 14px;
            font-weight: 700;
            color: #333;
            margin-bottom: 4px;
        }
        .card-top .party {
            font-size: 11px;
            color: #777;
            font-weight: 500;
        }
        .card-top .dept-tag {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
            color: white;
            margin-top: 6px;
        }
        .dept-elementary { background: #11998e; }
        .dept-jhs { background: #667eea; }
        .dept-shs { background: #f5576c; }
        .dept-college { background: #4facfe; }

        .card-bottom {
            padding: 0 15px 15px;
            text-align: center;
        }
        .view-btn {
            display: inline-block;
            width: 100%;
            padding: 8px;
            background: #e8f5e9;
            color: #1b5e20;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .view-btn:hover {
            background: #c8e6c9;
        }

        .no-candidates {
            text-align: center;
            color: #999;
            padding: 30px;
            grid-column: 1 / -1;
            font-size: 14px;
        }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-box {
            background: white;
            border-radius: 14px;
            width: 100%;
            max-width: 450px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }
        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-header {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }
        .modal-header img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid rgba(255,255,255,0.5);
            margin-bottom: 10px;
        }
        .modal-header .m-name {
            font-size: 20px;
            font-weight: 700;
        }
        .modal-header .m-position {
            display: inline-block;
            padding: 3px 14px;
            background: rgba(255,255,255,0.2);
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 6px;
        }
        .modal-close {
            position: absolute;
            top: 12px;
            right: 14px;
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            font-size: 18px;
            cursor: pointer;
            line-height: 30px;
        }
        .modal-close:hover {
            background: rgba(255,255,255,0.3);
        }
        .modal-body {
            padding: 20px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
            font-size: 13px;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            color: #888;
            font-weight: 500;
        }
        .info-value {
            font-weight: 600;
            color: #333;
        }
        .info-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 14px;
            margin-top: 12px;
        }
        .info-section h4 {
            font-size: 13px;
            font-weight: 700;
            color: #1b5e20;
            margin-bottom: 6px;
        }
        .info-section p {
            font-size: 13px;
            color: #555;
            line-height: 1.6;
            white-space: pre-wrap;
            margin: 0;
        }
        .vote-now-btn {
            display: block;
            width: 100%;
            padding: 14px;
            margin-top: 18px;
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: background 0.2s;
        }
        .vote-now-btn:hover {
            background: linear-gradient(135deg, #145218, #256d28);
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #1b5e20;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
        .back-link:hover {
            text-decoration: underline;
        }

        .container {
            flex: 1;
        }
        .footer {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            color: white;
            padding: 15px 0;
            font-size: 12px;
            text-align: center;
            margin-top: auto;
        }

        @media (max-width: 480px) {
            .page-header { padding: 20px 15px; }
            .page-header h1 { font-size: 20px; }
            .candidates-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            .card-top { padding: 15px 10px 10px; }
            .card-top img { width: 70px; height: 70px; }
            .card-top .name { font-size: 12px; }
            .modal-box { max-width: 100%; }
        }
    </style>
</head>
<body>

    <div class="page-header">
        <img src="<?= $baseUrl ?>/images/sch.png" alt="SOCSARGEN Logo">
        <h1>Candidate Profiles</h1>
        <p>Meet the candidates running for student council</p>
    </div>

    <div class="container">
        <a href="<?= $baseUrl ?>/login" class="back-link">&larr; Back to Login</a>

        <!-- Department Filter -->
        <div class="filter-bar">
            <a href="?dept=" class="filter-btn <?= !$deptFilter ? 'active' : '' ?>">All</a>
            <a href="?dept=Elementary" class="filter-btn <?= $deptFilter === 'Elementary' ? 'active' : '' ?>">Elementary</a>
            <a href="?dept=JHS" class="filter-btn <?= $deptFilter === 'JHS' ? 'active' : '' ?>">JHS</a>
            <a href="?dept=SHS" class="filter-btn <?= $deptFilter === 'SHS' ? 'active' : '' ?>">SHS</a>
            <a href="?dept=College" class="filter-btn <?= $deptFilter === 'College' ? 'active' : '' ?>">College</a>
        </div>

        <?php foreach ($positions as $position):
            $list = $candidates[$position];
            if (empty($list)) continue;
        ?>
            <div class="position-section">
                <div class="position-title"><?= htmlspecialchars($position) ?></div>
                <div class="candidates-grid">
                    <?php foreach ($list as $c):
                        $fullName = htmlspecialchars(trim($c['fname'] . ' ' . ($c['mname'] ?? '') . ' ' . $c['lname']));
                        $photoVal = trim($c['photo'] ?? '');
                        $photo = ($photoVal !== '') ? $baseUrl . '/candidate/' . htmlspecialchars($photoVal) : $defaultAvatar;
                        $dept = strtolower($c['department'] ?? '');
                    ?>
                        <div class="candidate-card" onclick="showDetail(this)"
                             data-name="<?= $fullName ?>"
                             data-photo="<?= $photo ?>"
                             data-position="<?= htmlspecialchars($c['position']) ?>"
                             data-party="<?= htmlspecialchars($c['party'] ?? '') ?>"
                             data-department="<?= htmlspecialchars($c['department'] ?? '') ?>"
                             data-year="<?= htmlspecialchars($c['year'] ?? '') ?>"
                             data-gender="<?= htmlspecialchars($c['gender'] ?? '') ?>"
                             data-platform="<?= htmlspecialchars($c['platform'] ?? '') ?>"
                             data-reason="<?= htmlspecialchars($c['reason'] ?? '') ?>">
                            <div class="card-top">
                                <img src="<?= $photo ?>" alt="<?= $fullName ?>" onerror="this.src='<?= $defaultAvatar ?>'">
                                <div class="name"><?= $fullName ?></div>
                                <div class="party"><?= htmlspecialchars($c['party'] ?? 'Independent') ?></div>
                                <span class="dept-tag dept-<?= $dept ?>"><?= htmlspecialchars($c['department'] ?? '') ?></span>
                            </div>
                            <div class="card-bottom">
                                <button class="view-btn" onclick="event.stopPropagation(); showDetail(this.closest('.candidate-card'))">View Profile</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Detail Modal -->
    <div class="modal-overlay" id="detailModal" onclick="if(event.target===this)closeModal()">
        <div class="modal-box">
            <div class="modal-header">
                <button class="modal-close" onclick="closeModal()">&times;</button>
                <img id="m_photo" src="" alt="" onerror="this.src='<?= $defaultAvatar ?>'">
                <div class="m-name" id="m_name"></div>
                <span class="m-position" id="m_position"></span>
            </div>
            <div class="modal-body">
                <div class="info-row">
                    <span class="info-label">Party</span>
                    <span class="info-value" id="m_party"></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Department</span>
                    <span class="info-value" id="m_department"></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Year / Course</span>
                    <span class="info-value" id="m_year"></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Gender</span>
                    <span class="info-value" id="m_gender"></span>
                </div>

                <div class="info-section" id="m_platform_section">
                    <h4>Platform</h4>
                    <p id="m_platform"></p>
                </div>

                <div class="info-section" id="m_reason_section">
                    <h4>Reason for Running</h4>
                    <p id="m_reason"></p>
                </div>

                <a href="<?= $baseUrl ?>/login" class="vote-now-btn">Vote Now &rarr;</a>
            </div>
        </div>
    </div>

    <footer class="footer">
        <small>&copy; <script>document.write(new Date().getFullYear())</script> SOCSARGEN Annual - E-Boto System</small>
    </footer>

    <script>
    function showDetail(card) {
        document.getElementById('m_photo').src = card.dataset.photo;
        document.getElementById('m_name').textContent = card.dataset.name;
        document.getElementById('m_position').textContent = card.dataset.position;
        document.getElementById('m_party').textContent = card.dataset.party || 'N/A';
        document.getElementById('m_department').textContent = card.dataset.department || 'N/A';
        document.getElementById('m_year').textContent = card.dataset.year || 'N/A';
        document.getElementById('m_gender').textContent = card.dataset.gender || 'N/A';

        var platformSection = document.getElementById('m_platform_section');
        var reasonSection = document.getElementById('m_reason_section');

        if (card.dataset.platform && card.dataset.platform.trim()) {
            document.getElementById('m_platform').textContent = card.dataset.platform;
            platformSection.style.display = 'block';
        } else {
            platformSection.style.display = 'none';
        }

        if (card.dataset.reason && card.dataset.reason.trim()) {
            document.getElementById('m_reason').textContent = card.dataset.reason;
            reasonSection.style.display = 'block';
        } else {
            reasonSection.style.display = 'none';
        }

        document.getElementById('detailModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        document.getElementById('detailModal').classList.remove('active');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeModal();
    });
    </script>
</body>
</html>
