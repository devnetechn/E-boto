<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote Confirmation - SOCSARGEN Annual E-Boto</title>
    <link href="<?= APP_URL ?>/css/app.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;700&display=swap" rel="stylesheet">
</head>
<body class="page-confirmation">

<div class="confirm-page">
    <div class="confirm-header">
        <img src="<?= APP_URL ?>/images/sch.png" alt="SOCSARGEN Logo" class="logo">
        <h2>Vote Submitted!</h2>
        <p>Your vote has been recorded successfully</p>
    </div>

    <div class="vote-summary" id="printArea">
        <div class="summary-title">Official Ballot</div>

        <div class="voter-id">
            <span>Voter ID:</span>
            <strong><?= htmlspecialchars($vote['schoolID']) ?></strong>
        </div>

        <div class="votes-list">
            <?php
            $positionLabels = [
                'President', 'Vice President', 'Secretary',
                'Treasurer', 'Auditor', 'Representative'
            ];

            // Group stock votes by position
            $stockByPosition = [];
            if (!empty($stockVotes)) {
                foreach ($stockVotes as $sv) {
                    $stockByPosition[$sv['position']][] = [
                        'candidate' => $sv['candidate_name'],
                        'stocks' => (int) $sv['stocks']
                    ];
                }
            }

            foreach ($positionLabels as $label):
                $entries = $stockByPosition[$label] ?? [];
                if (!empty($entries)):
            ?>
                <div class="vote-row">
                    <span class="position"><?= $label ?></span>
                    <span class="candidate">
                        <?php foreach ($entries as $idx => $entry): ?>
                            <?= htmlspecialchars($entry['candidate']) ?>
                            <?php if ($entry['stocks'] > 1): ?>
                                <small style="color: #4caf50; font-weight: 600;">(<?= $entry['stocks'] ?> stocks)</small>
                            <?php endif; ?>
                            <?php if ($idx < count($entries) - 1): ?><br><?php endif; ?>
                        <?php endforeach; ?>
                    </span>
                </div>
            <?php
                else:
                    // Fallback to legacy score table
                    $fieldMap = [
                        'President' => 'president', 'Vice President' => 'vice_pres',
                        'Secretary' => 'secretary', 'Treasurer' => 'treasurer',
                        'Auditor' => 'auditor', 'Representative' => 'representative'
                    ];
                    $field = $fieldMap[$label] ?? '';
                    $value = $vote[$field] ?? '';
                    if (!empty($value)):
            ?>
                <div class="vote-row">
                    <span class="position"><?= $label ?></span>
                    <span class="candidate"><?= htmlspecialchars($value) ?></span>
                </div>
            <?php endif; endif; endforeach; ?>
        </div>

        <div class="vote-meta">
            <?php
                date_default_timezone_set('Asia/Manila');
                $datePart = '';
                $timePart = '';

                // 1st priority: vote_time with pipe format "February 7, 2026 | 10:30 AM"
                $voteTime = $vote['vote_time'] ?? '';
                if (strpos($voteTime, '|') !== false) {
                    $parts = explode('|', $voteTime, 2);
                    $datePart = trim($parts[0]);
                    $timePart = trim($parts[1]);
                }

                // 2nd priority: created_at timestamp
                if (empty($datePart)) {
                    $created = $vote['created_at'] ?? '';
                    $parsed = !empty($created) ? strtotime($created) : false;
                    if ($parsed && $parsed > 0) {
                        $datePart = date('F j, Y', $parsed);
                        $timePart = date('h:i A', $parsed);
                    }
                }

                // 3rd fallback: parse vote_time as regular date
                if (empty($datePart) && !empty($voteTime)) {
                    $parsed = strtotime($voteTime);
                    if ($parsed && $parsed > 0) {
                        $datePart = date('F j, Y', $parsed);
                        $timePart = date('h:i A', $parsed);
                    } else {
                        $datePart = $voteTime;
                    }
                }
            ?>
            <div class="meta-row">
                <span>Date:</span>
                <span><?= htmlspecialchars($datePart) ?></span>
            </div>
            <?php if (!empty($timePart)): ?>
            <div class="meta-row">
                <span>Time:</span>
                <span><?= htmlspecialchars($timePart) ?></span>
            </div>
            <?php endif; ?>
            <div class="meta-row">
                <span>Status:</span>
                <span class="status-badge"><?= strtoupper(htmlspecialchars($vote['vote_status'])) ?></span>
            </div>
        </div>
    </div>

    <div class="confirm-actions no-pdf">
        <button onclick="saveAsPDF()" class="btn-print" id="btnSavePdf">Save as PDF</button>
    </div>

    <p class="note">Thank you for participating in the election!</p>
    <p class="note" style="margin-top: 8px; font-size: 12px; color: #888;">You will be redirected in <span id="countdown">15</span> seconds</p>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
var seconds = 15;
var countdown = document.getElementById('countdown');
var redirectUrl = '<?= APP_URL ?>/vote/already-voted';
var timer = setInterval(function() {
    seconds--;
    countdown.textContent = seconds;
    if (seconds <= 0) {
        clearInterval(timer);
        window.location.href = redirectUrl;
    }
}, 1000);

function saveAsPDF() {
    clearInterval(timer);
    var btn = document.getElementById('btnSavePdf');
    btn.textContent = 'Generating PDF...';
    btn.disabled = true;

    // Hide buttons and notes from PDF
    var actions = document.querySelector('.no-pdf');
    var notes = document.querySelectorAll('.note');
    actions.style.display = 'none';
    notes.forEach(function(n) { n.style.display = 'none'; });

    var element = document.querySelector('.confirm-page');
    var voterID = '<?= htmlspecialchars($vote['schoolID']) ?>';

    html2pdf().set({
        margin: [10, 10, 10, 10],
        filename: 'E-BOTO_Ballot_' + voterID + '.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, logging: false },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    }).from(element).save().then(function() {
        // PDF downloaded, redirect immediately
        window.location.href = redirectUrl;
    });
}
</script>
</body>
</html>
