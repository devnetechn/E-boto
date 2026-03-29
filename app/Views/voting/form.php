<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cast Your Vote - SOCSARGEN Annual</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= APP_URL ?>/css/app.css" rel="stylesheet">
</head>
<body class="page-vote-form">
    <div class="vote-page">
        <div class="vote-header">
            <h2>Cast Your Vote</h2>
            <p class="voter-name"><?= htmlspecialchars($voterName) ?></p>
            <p class="dept"><?= htmlspecialchars($department) ?></p>
            <span id="current-time"></span>
        </div>

        <?php $isStockVoting = ($maxStocks ?? 1) > 1; ?>

        <form action="<?= APP_URL ?>/vote" method="POST" id="voteForm">
            <input type="hidden" name="_token" value="<?= $csrf_token ?>">

            <?php if ($isStockVoting): ?>
                <div class="stock-info-banner">
                    You have <strong><?= (int)$maxStocks ?> stocks</strong> per position to distribute among candidates.
                </div>
            <?php endif; ?>

            <?php
            $positionFields = [
                'PRESIDENT' => 'president',
                'VICE PRESIDENT' => 'vice_pres',
                'SECRETARY' => 'secretary',
                'TREASURER' => 'treasurer',
                'AUDITOR' => 'auditor',
                'REPRESENTATIVE' => 'representative'
            ];

            foreach ($positionFields as $position => $fieldName):
                $candidates = $candidatesByPosition[$position] ?? [];
            ?>
                <div class="position-section">
                    <div class="position-title">
                        <?= htmlspecialchars($position) ?>
                        <?php if ($isStockVoting && !empty($candidates)): ?>
                            <span class="stock-counter" id="counter-<?= $fieldName ?>">0 / <?= (int)$maxStocks ?> stocks used</span>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($candidates)): ?>
                        <p class="no-candidate">No candidates for this position</p>
                    <?php elseif ($isStockVoting): ?>
                        <!-- STOCK VOTING MODE: number input per candidate -->
                        <div class="candidates-stock-grid">
                            <?php foreach ($candidates as $candidate): ?>
                                <?php $fullName = htmlspecialchars($candidate['fname'] . ' ' . $candidate['lname']); ?>
                                <div class="candidate-stock-card" data-position="<?= $fieldName ?>">
                                    <div class="card-content">
                                        <img src="<?= APP_URL ?>/candidate/<?= htmlspecialchars($candidate['photo'] ?? 'default.png') ?>"
                                             alt="<?= $fullName ?>"
                                             onerror="this.src='<?= APP_URL ?>/images/default-avatar.png'">
                                        <span class="name"><?= $fullName ?></span>
                                        <div class="stock-input-row">
                                            <button type="button" class="stock-btn stock-minus" data-position="<?= $fieldName ?>">−</button>
                                            <input type="number"
                                                   name="stock[<?= $fieldName ?>][<?= $fullName ?>]"
                                                   class="stock-input"
                                                   data-position="<?= $fieldName ?>"
                                                   min="0" max="<?= (int)$maxStocks ?>"
                                                   value="0">
                                            <button type="button" class="stock-btn stock-plus" data-position="<?= $fieldName ?>">+</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <!-- NORMAL MODE: radio buttons (1 stock per voter) -->
                        <div class="candidates-grid">
                            <?php $first = true; ?>
                            <?php foreach ($candidates as $candidate): ?>
                                <?php $fullName = htmlspecialchars($candidate['fname'] . ' ' . $candidate['lname']); ?>
                                <label class="candidate-card">
                                    <input type="radio" name="<?= $fieldName ?>" value="<?= $fullName ?>" <?= $first ? 'required' : '' ?>>
                                    <div class="card-content">
                                        <img src="<?= APP_URL ?>/candidate/<?= htmlspecialchars($candidate['photo'] ?? 'default.png') ?>"
                                             alt="<?= $fullName ?>"
                                             onerror="this.src='<?= APP_URL ?>/images/default-avatar.png'">
                                        <span class="name"><?= $fullName ?></span>
                                        <span class="check-mark"></span>
                                    </div>
                                </label>
                            <?php $first = false; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div class="vote-actions">
                <a href="<?= APP_URL ?>/dashboard" class="btn-later">Vote Later</a>
                <button type="submit" class="btn-submit">Submit Vote</button>
            </div>
        </form>
    </div>

    <footer class="footer">
        <small>&copy; <span id="year"></span> SOCSARGEN Annual - E-Boto System</small>
    </footer>

    <style>
    .stock-info-banner {
        background: #e3f2fd;
        border: 1px solid #90caf9;
        border-radius: 8px;
        padding: 12px 18px;
        margin-bottom: 20px;
        text-align: center;
        font-size: 14px;
        color: #1565c0;
    }
    .stock-counter {
        font-size: 12px;
        font-weight: 400;
        color: #666;
        margin-left: 10px;
    }
    .stock-counter.over-limit {
        color: #d32f2f;
        font-weight: 600;
    }
    .stock-counter.at-limit {
        color: #2e7d32;
        font-weight: 600;
    }
    .candidates-stock-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 12px;
        padding: 10px 0;
    }
    .candidate-stock-card {
        border: 2px solid #e0e0e0;
        border-radius: 12px;
        padding: 12px;
        text-align: center;
        transition: all 0.2s ease;
        background: #fff;
    }
    .candidate-stock-card.has-stocks {
        border-color: #4caf50;
        background: #f1f8e9;
    }
    .candidate-stock-card .card-content img {
        width: 65px;
        height: 65px;
        border-radius: 50%;
        object-fit: cover;
        margin-bottom: 6px;
    }
    .candidate-stock-card .name {
        display: block;
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 8px;
        color: #333;
    }
    .stock-input-row {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }
    .stock-btn {
        width: 32px;
        height: 32px;
        border: 2px solid #ccc;
        border-radius: 50%;
        background: #fff;
        font-size: 18px;
        font-weight: 700;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s;
        color: #555;
        line-height: 1;
        padding: 0;
    }
    .stock-btn:hover {
        background: #4caf50;
        color: #fff;
        border-color: #4caf50;
    }
    .stock-btn:active {
        transform: scale(0.9);
    }
    .stock-input {
        width: 50px;
        padding: 4px;
        border: 2px solid #4caf50;
        border-radius: 6px;
        font-size: 18px;
        font-weight: 700;
        text-align: center;
        outline: none;
        -moz-appearance: textfield;
    }
    .stock-input::-webkit-inner-spin-button,
    .stock-input::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .stock-input:focus {
        border-color: #2e7d32;
        box-shadow: 0 0 0 3px rgba(76,175,80,0.2);
    }
    </style>

    <script>
    function updateTime() {
        const now = new Date();
        document.getElementById('current-time').textContent = now.toLocaleTimeString();
    }
    setInterval(updateTime, 1000);
    updateTime();
    document.getElementById('year').textContent = new Date().getFullYear();

    var maxStocks = <?= (int)($maxStocks ?? 1) ?>;
    var isStockVoting = maxStocks > 1;

    if (isStockVoting) {
        // Get total stocks used for a position
        function getPositionTotal(position) {
            var total = 0;
            document.querySelectorAll('.stock-input[data-position="' + position + '"]').forEach(function(input) {
                total += parseInt(input.value) || 0;
            });
            return total;
        }

        // Update the counter display
        function updateCounter(position) {
            var total = getPositionTotal(position);
            var counter = document.getElementById('counter-' + position);
            if (!counter) return;

            counter.textContent = total + ' / ' + maxStocks + ' stocks used';
            counter.className = 'stock-counter';
            if (total > maxStocks) {
                counter.classList.add('over-limit');
            } else if (total === maxStocks) {
                counter.classList.add('at-limit');
            }

            // Update card highlights
            document.querySelectorAll('.candidate-stock-card[data-position="' + position + '"]').forEach(function(card) {
                var input = card.querySelector('.stock-input');
                var val = parseInt(input.value) || 0;
                card.classList.toggle('has-stocks', val > 0);
            });
        }

        // Plus/minus buttons
        document.querySelectorAll('.stock-plus').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var position = this.getAttribute('data-position');
                var input = this.closest('.stock-input-row').querySelector('.stock-input');
                var val = parseInt(input.value) || 0;
                var total = getPositionTotal(position);
                if (total < maxStocks) {
                    input.value = val + 1;
                    updateCounter(position);
                }
            });
        });

        document.querySelectorAll('.stock-minus').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var position = this.getAttribute('data-position');
                var input = this.closest('.stock-input-row').querySelector('.stock-input');
                var val = parseInt(input.value) || 0;
                if (val > 0) {
                    input.value = val - 1;
                    updateCounter(position);
                }
            });
        });

        // Manual input change
        document.querySelectorAll('.stock-input').forEach(function(input) {
            input.addEventListener('input', function() {
                var val = parseInt(this.value) || 0;
                if (val < 0) { this.value = 0; val = 0; }
                var position = this.getAttribute('data-position');
                updateCounter(position);
            });
        });

        // Validate on submit
        document.getElementById('voteForm').addEventListener('submit', function(e) {
            var positions = <?= json_encode(array_values($positionFields)) ?>;
            for (var i = 0; i < positions.length; i++) {
                var pos = positions[i];
                var total = getPositionTotal(pos);
                if (total > maxStocks) {
                    e.preventDefault();
                    alert('You exceeded the stock limit for ' + pos.toUpperCase() + '. Max is ' + maxStocks + '.');
                    return;
                }
                if (total === 0) {
                    e.preventDefault();
                    alert('Please assign at least 1 stock for ' + pos.toUpperCase() + '.');
                    return;
                }
            }
        });
    }
    </script>
</body>
</html>
