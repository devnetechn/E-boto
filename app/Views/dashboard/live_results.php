<div class="live-page">
    <div class="live-header">
        <div class="live-indicator">
            <span class="pulse"></span> LIVE
        </div>
        <h2>Election Results</h2>
        <p>Auto-refreshes every 5 seconds</p>
        <small id="lastUpdate">Last update: --:--:-- --</small>
    </div>

    <div class="stats-bar">
        <div class="stat-item">
            <span class="stat-number" id="totalVotes">0</span>
            <span class="stat-label">Voters Cast</span>
        </div>
        <div class="stat-item">
            <span class="stat-number" id="totalStocks">0</span>
            <span class="stat-label">Total Stocks</span>
        </div>
        <div class="stat-item">
            <span class="stat-number" id="totalVoters">0</span>
            <span class="stat-label">Total Voters</span>
        </div>
        <div class="stat-item">
            <span class="stat-number" id="turnout">0%</span>
            <span class="stat-label">Turnout</span>
        </div>
    </div>

    <div id="resultsContainer">
        <div class="loading">Loading results...</div>
    </div>

    <div style="text-align: center; margin-top: 20px;">
        <a href="<?= APP_URL ?>/dashboard" class="back-btn">
            <span class="glyphicon glyphicon-arrow-left"></span> Back to Dashboard
        </a>
    </div>
</div>


<script>
var apiUrl = '<?= APP_URL ?>/api/vote-results';

function fetchResults() {
    var xhr = new XMLHttpRequest();
    xhr.open('GET', apiUrl, true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            try {
                var data = JSON.parse(xhr.responseText);
                renderResults(data);
            } catch(e) {}
        }
    };
    xhr.send();
}

function renderResults(data) {
    document.getElementById('totalVotes').textContent = data.totalVotes;
    document.getElementById('totalStocks').textContent = data.totalStocks || 0;
    document.getElementById('totalVoters').textContent = data.totalVoters;

    var turnout = data.totalVoters > 0 ? Math.round((data.totalVotes / data.totalVoters) * 100) : 0;
    document.getElementById('turnout').textContent = turnout + '%';
    document.getElementById('lastUpdate').textContent = 'Last update: ' + data.timestamp;

    var container = document.getElementById('resultsContainer');
    var html = '';

    var positionOrder = ['President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'Representative'];

    positionOrder.forEach(function(position) {
        var candidates = data.results[position] || [];
        html += '<div class="position-card">';
        html += '<h3>' + position + '</h3>';

        if (candidates.length === 0) {
            html += '<div class="no-votes">No votes yet</div>';
        } else {
            var maxVotes = candidates.length > 0 ? parseInt(candidates[0].votes) : 0;
            candidates.forEach(function(c, index) {
                var votes = parseInt(c.votes);
                var pct = maxVotes > 0 ? (votes / maxVotes) * 100 : 0;
                var rankClass = index === 0 ? 'rank-1' : '';

                html += '<div class="candidate-row">';
                html += '<div class="candidate-rank ' + rankClass + '">' + (index + 1) + '</div>';
                html += '<div class="candidate-info">';
                html += '<div class="candidate-name">' + escapeHtml(c.candidate) + '</div>';
                html += '<div class="candidate-bar-wrap"><div class="candidate-bar" style="width:' + pct + '%"></div></div>';
                html += '</div>';
                html += '<div class="candidate-votes">' + votes + ' stocks</div>';
                html += '</div>';
            });
        }
        html += '</div>';
    });

    container.innerHTML = html;
}

function escapeHtml(text) {
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Fetch immediately and every 5 seconds
fetchResults();
setInterval(fetchResults, 5000);
</script>
