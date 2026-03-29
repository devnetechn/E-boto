<style>
@media print {
    /* Hide navbar, footer, export buttons */
    .navbar, .footer, .no-pdf, .navbar-fixed-top { display: none !important; }

    /* CRITICAL: Remove flex/vh so content flows to multiple pages */
    body {
        display: block !important;
        min-height: auto !important;
        height: auto !important;
        overflow: visible !important;
        padding-top: 0 !important;
        margin: 0 !important;
        background: #fff !important;
    }
    .main-wrapper {
        flex: none !important;
        display: block !important;
        overflow: visible !important;
        height: auto !important;
    }
    .container-fluid {
        overflow: visible !important;
        height: auto !important;
    }
    .reports-page {
        padding: 10px !important;
        overflow: visible !important;
        height: auto !important;
    }

    /* Print header visible only in print */
    .print-header { display: block !important; }

    /* Clean styles for print */
    .stat-card { border: 1px solid #ddd !important; box-shadow: none !important; background: #fff !important; }
    .stat-icon { display: none !important; }
    .winners-card { background: #f8f8f8 !important; border: 1px solid #ddd !important; box-shadow: none !important; }
    .winner-item { background: #fff !important; border: 1px solid #ccc !important; color: #333 !important; }
    .winner-position, .winner-name, .winner-votes { color: #333 !important; }
    .card { box-shadow: none !important; border: 1px solid #ddd !important; }

    /* Allow content to break across pages but keep cards together */
    .position-card { page-break-inside: avoid; }
    .winners-card { page-break-inside: avoid; }

    /* Full width columns */
    .col-md-4, .col-md-6 { width: 50% !important; float: left !important; }
    .row { display: block !important; overflow: visible !important; }
    .row::after { content: ''; display: table; clear: both; }
}
.print-header { display: none; }
</style>

<div class="reports-page" style="padding: 20px;">
    <!-- Print-only header -->
    <div class="print-header text-center" style="margin-bottom: 15px;">
        <h2 style="margin: 0 0 5px;">Official Voting Results</h2>
        <p style="color: #666; margin: 0;">SOCSARGEN Annual E-BOTO <?= date('Y') ?></p>
        <p style="color: #999; font-size: 12px; margin: 5px 0 0;">Generated: <?= date('F j, Y - h:i A') ?></p>
        <hr>
    </div>

    <!-- Page Header -->
    <div class="text-center" style="margin-bottom: 30px;">
        <h2 class="page-title"><i class="glyphicon glyphicon-stats"></i> Official Voting Results</h2>
        <p class="text-muted">SOCSARGEN Annual E-BOTO <?= date('Y') ?></p>
    </div>

    <!-- Summary Stats -->
    <div class="row">
        <div class="col-md-4">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="glyphicon glyphicon-user"></i></div>
                <div class="stat-info">
                    <h3><?= number_format($totalVoters) ?></h3>
                    <p>Registered Voters</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="glyphicon glyphicon-check"></i></div>
                <div class="stat-info">
                    <h3><?= number_format($totalVotes) ?></h3>
                    <p>Votes Cast</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="glyphicon glyphicon-dashboard"></i></div>
                <div class="stat-info">
                    <h3><?= $participationRate ?>%</h3>
                    <p>Voter Turnout</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Winners Section -->
    <div class="card winners-card">
        <h3 class="text-center section-title"><i class="glyphicon glyphicon-king"></i> Elected Officials</h3>
        <div class="winners-grid">
            <?php foreach ($winners as $position => $winner): ?>
                <div class="winner-item">
                    <div class="winner-position"><?= htmlspecialchars($position) ?></div>
                    <div class="winner-name"><?= htmlspecialchars($winner['candidate'] ?: 'No votes yet') ?></div>
                    <div class="winner-votes">
                        <span class="vote-count"><?= number_format($winner['votes'] ?? 0) ?></span> votes
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Detailed Results by Position -->
    <h3 class="text-center section-title" style="margin: 40px 0 30px;"><i class="glyphicon glyphicon-list-alt"></i> Detailed Results by Position</h3>

    <div class="row">
        <?php $colCount = 0; foreach ($results as $position => $candidates): ?>
            <div class="col-md-6">
                <div class="card position-card">
                    <h4 class="position-title-plain"><?= htmlspecialchars($position) ?></h4>
                    <?php if (empty($candidates)): ?>
                        <p class="text-muted text-center">No votes recorded yet.</p>
                    <?php else: ?>
                        <table class="table table-simple">
                            <thead>
                                <tr>
                                    <th width="10%">#</th>
                                    <th>Candidate</th>
                                    <th width="20%" class="text-center">Votes</th>
                                    <th width="15%" class="text-right">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $totalPositionVotes = array_sum(array_column($candidates, 'votes'));
                                $rank = 1;
                                foreach ($candidates as $candidate):
                                    $percentage = $totalPositionVotes > 0
                                        ? round(($candidate['votes'] / $totalPositionVotes) * 100, 1)
                                        : 0;
                                ?>
                                    <tr>
                                        <td><?= $rank ?></td>
                                        <td><?= htmlspecialchars($candidate['candidate']) ?></td>
                                        <td class="text-center"><strong><?= number_format($candidate['votes']) ?></strong></td>
                                        <td class="text-right"><?= $percentage ?>%</td>
                                    </tr>
                                <?php $rank++; endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        <?php $colCount++; if ($colCount % 2 == 0) echo '</div><div class="row">'; endforeach; ?>
    </div>

    <!-- Export Section -->
    <div class="card text-center export-card no-pdf">
        <h4><i class="glyphicon glyphicon-download-alt"></i> Export Results</h4>
        <div style="margin-top: 20px;">
            <a href="<?= APP_URL ?>/admin/results/export" class="btn btn-success btn-lg">
                <i class="glyphicon glyphicon-file"></i> Export to CSV
            </a>
            <button onclick="saveAsPDF();" class="btn btn-primary btn-lg" id="btnSavePdf">
                <i class="glyphicon glyphicon-save"></i> Save as PDF
            </button>
            <a href="<?= APP_URL ?>/admin" class="btn btn-default btn-lg">
                <i class="glyphicon glyphicon-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<script>
function saveAsPDF() {
    // Log PDF download activity
    fetch('<?= APP_URL ?>/admin/log-activity', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=Downloaded PDF&details=Voting Results PDF'
    });

    // Use browser's built-in print to PDF
    window.print();
}
</script>
