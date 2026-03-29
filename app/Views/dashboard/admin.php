<div class="admin-page" style="padding: 20px;">
    <!-- Voting Session Control -->
    <div class="card session-control">
        <h4 class="text-center">Voting Session Control</h4>
        <div class="session-status text-center">
            <?php if ($isVotingActive): ?>
                <span class="status-text status-open">Status: <strong>OPEN</strong></span>
            <?php else: ?>
                <span class="status-text status-closed">Status: <strong>CLOSED</strong></span>
            <?php endif; ?>
        </div>
        <div class="session-buttons">
            <form method="POST" action="<?= APP_URL ?>/admin/toggle-voting">
                <input type="hidden" name="_token" value="<?= $csrf_token ?>">
                <?php if ($isVotingActive): ?>
                    <button type="submit" name="action" value="end" class="btn btn-danger">
                        End Voting
                    </button>
                <?php else: ?>
                    <button type="submit" name="action" value="start" class="btn btn-success">
                        Start Voting
                    </button>
                <?php endif; ?>
            </form>
            <form method="POST" action="<?= APP_URL ?>/admin/reset-votes"
                  onsubmit="return confirmNewElection()">
                <input type="hidden" name="_token" value="<?= $csrf_token ?>">
                <button type="submit" class="btn btn-warning">
                    New Election
                </button>
            </form>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-4">
            <div class="stat-card">
                <h3><?= number_format($totalVoters) ?></h3>
                <p>Total Registered Voters</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <h3><?= number_format($totalVotes) ?></h3>
                <p>Total Votes Cast</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <h3><?= $totalVoters > 0 ? round(($totalVotes / $totalVoters) * 100, 1) : 0 ?>%</h3>
                <p>Voter Turnout</p>
            </div>
        </div>
    </div>

    <!-- Position Filter -->
    <div class="card">
        <h4>Filter by Position</h4>
        <div class="position-filters">
            <?php foreach ($positions as $key => $title): ?>
                <a href="?position=<?= $key ?>" class="filter-btn <?= ($currentPosition === $key) ? 'active' : '' ?>">
                    <?= $title ?>
                </a>
            <?php endforeach; ?>
            <a href="?position=all" class="filter-btn <?= ($currentPosition === 'all') ? 'active' : '' ?>">
                All Positions
            </a>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row">
        <!-- Main Bar Chart -->
        <div class="col-md-8">
            <div class="card chart-card">
                <h4>Stock Distribution by Candidate</h4>
                <div class="chart-container">
                    <canvas id="barChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Doughnut Chart -->
        <div class="col-md-4">
            <div class="card chart-card">
                <h4>Party Distribution</h4>
                <div class="chart-container-small">
                    <canvas id="doughnutChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Line Chart -->
        <div class="col-md-6">
            <div class="card chart-card">
                <h4>Voting Activity Timeline</h4>
                <div class="chart-container">
                    <canvas id="lineChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Horizontal Bar Chart -->
        <div class="col-md-6">
            <div class="card chart-card">
                <h4>Top Candidates Ranking</h4>
                <div class="chart-container">
                    <canvas id="horizontalBarChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity Log -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 10px;">
            <h4 style="margin: 0;">Recent Activity</h4>
            <div>
                <span class="label label-success" style="font-size: 13px; padding: 5px 10px;"><?= number_format($totalVotes) ?> Voted</span>
                <span class="label label-danger" style="font-size: 13px; padding: 5px 10px;"><?= number_format($notVotedCount) ?> Not Yet</span>
            </div>
        </div>
        <?php if (empty($activities)): ?>
            <p class="text-muted text-center">No activity recorded yet.</p>
        <?php else: ?>
            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                <table class="table activity-table">
                    <thead style="position: sticky; top: 0; background: #fff; z-index: 1;">
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Action</th>
                            <th>Vote Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activities as $activity): ?>
                            <tr>
                                <td class="activity-time"><?= date('M j, g:i A', strtotime($activity['created_at'])) ?></td>
                                <td><?= htmlspecialchars($activity['user_name']) ?></td>
                                <td><span class="role-badge role-<?= htmlspecialchars($activity['role']) ?>"><?= ucfirst(htmlspecialchars($activity['role'])) ?></span></td>
                                <td>
                                    <?php
                                        $actionClass = 'action-default';
                                        if (stripos($activity['action'], 'Logged In') !== false) $actionClass = 'action-login';
                                        elseif (stripos($activity['action'], 'Logged Out') !== false) $actionClass = 'action-logout';
                                        elseif (stripos($activity['action'], 'Submitted Vote') !== false) $actionClass = 'action-vote';
                                        elseif (stripos($activity['action'], 'PDF') !== false || stripos($activity['action'], 'Download') !== false) $actionClass = 'action-pdf';
                                    ?>
                                    <span class="action-badge <?= $actionClass ?>"><?= htmlspecialchars($activity['action']) ?></span>
                                    <?php if (!empty($activity['details'])): ?>
                                        <small class="text-muted"> - <?= htmlspecialchars($activity['details']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($activity['role'] === 'student'): ?>
                                        <?php
                                            $hasVoted = isset($voterVoteStatus[$activity['user_id']]);
                                        ?>
                                        <?php if ($hasVoted): ?>
                                            <span class="label label-success" style="font-size: 11px;">Voted</span>
                                        <?php else: ?>
                                            <span class="label label-danger" style="font-size: 11px;">Not Voted</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #999;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Export Section -->
    <div class="text-center card">
        <h4>Export Data</h4>
        <button id="exportExcel" class="btn btn-success">Export to Excel</button>
        <button id="exportCSV" class="btn btn-primary">Export to CSV</button>
        <a href="<?= APP_URL ?>/admin/results" class="btn btn-info">View Full Results</a>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
<script>
const overallResults = <?= json_encode($overallResults) ?>;
const labels = Object.keys(overallResults);
const data = Object.values(overallResults);
const partyData = <?= json_encode($partyData) ?>;
const timeLabels = <?= json_encode($timeLabels) ?>;
const timeData = <?= json_encode($timeCounts) ?>;

// Colorful palette - different colors for each bar
const colorPalette = [
    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40',
    '#E7E9ED', '#7C4DFF', '#00E676', '#FF5252', '#448AFF', '#69F0AE',
    '#FF4081', '#18FFFF', '#FFFF00', '#EA80FC', '#B388FF', '#82B1FF'
];

// Generate colors for data
function getColors(count) {
    const result = [];
    for (let i = 0; i < count; i++) {
        result.push(colorPalette[i % colorPalette.length]);
    }
    return result;
}

const barColors = getColors(labels.length);

// Bar Chart
new Chart(document.getElementById('barChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Stocks',
            data: data,
            backgroundColor: barColors,
            borderRadius: 4,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f0f0f0' }, ticks: { stepSize: 1 } },
            x: { grid: { display: false } }
        }
    }
});

// Doughnut Chart
const doughnutColors = getColors(Object.keys(partyData).length);
new Chart(document.getElementById('doughnutChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: Object.keys(partyData),
        datasets: [{
            data: Object.values(partyData),
            backgroundColor: doughnutColors,
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '60%',
        plugins: {
            legend: { position: 'bottom', labels: { padding: 10, font: { size: 11 } } }
        }
    }
});

// Line Chart with gradient
const lineCtx = document.getElementById('lineChart').getContext('2d');
const gradient = lineCtx.createLinearGradient(0, 0, 0, 200);
gradient.addColorStop(0, 'rgba(54, 162, 235, 0.5)');
gradient.addColorStop(1, 'rgba(255, 99, 132, 0.1)');

new Chart(lineCtx, {
    type: 'line',
    data: {
        labels: timeLabels.length ? timeLabels : ['No data'],
        datasets: [{
            label: 'Stocks',
            data: timeData.length ? timeData : [0],
            borderColor: '#36A2EB',
            backgroundColor: gradient,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#FF6384',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f0f0f0' }, ticks: { stepSize: 1 } },
            x: { grid: { display: false } }
        }
    }
});

// Horizontal Bar Chart
const sortedData = labels.map((label, i) => ({ label, value: data[i] }))
    .sort((a, b) => b.value - a.value).slice(0, 6);

const horizontalColors = getColors(sortedData.length);
new Chart(document.getElementById('horizontalBarChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: sortedData.map(d => d.label),
        datasets: [{
            label: 'Stocks',
            data: sortedData.map(d => d.value),
            backgroundColor: horizontalColors,
            borderRadius: 4,
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, grid: { color: '#f0f0f0' }, ticks: { stepSize: 1 } },
            y: { grid: { display: false } }
        }
    }
});

// Export to Excel
document.getElementById('exportExcel').addEventListener('click', function() {
    const wb = XLSX.utils.book_new();
    const ws = XLSX.utils.json_to_sheet(
        labels.map((label, i) => ({
            Candidate: label,
            Stocks: data[i]
        }))
    );
    XLSX.utils.book_append_sheet(wb, ws, "Voting Results");
    XLSX.writeFile(wb, "voting_results_<?= date('Y-m-d') ?>.xlsx");
});

// Export to CSV
document.getElementById('exportCSV').addEventListener('click', function() {
    let csv = 'Candidate,Stocks\n';
    labels.forEach((label, i) => {
        csv += `"${label}",${data[i]}\n`;
    });

    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'voting_results_<?= date('Y-m-d') ?>.csv';
    a.click();
    URL.revokeObjectURL(url);
});

// New Election confirmation
function confirmNewElection() {
    return confirm('Start New Election?\n\nThis will:\n1. Save current winners to Hall of Fame\n2. Delete all votes\n3. Reset all voter statuses\n\nThis cannot be undone!');
}

</script>
