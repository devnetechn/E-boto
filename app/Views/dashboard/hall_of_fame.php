<div class="hall-page" style="padding: 20px;">
    <div class="page-header">
        <h2>Hall of Fame</h2>
        <p class="text-muted">Elected Officers Through the Years</p>
    </div>


    <?php if (empty($records)): ?>
        <div class="card text-center" style="padding: 50px;">
            <p class="text-muted" style="font-size: 18px;">No records yet.</p>
            <p class="text-muted">Winners will be saved here when you start a New Election.</p>
        </div>
    <?php else: ?>
        <?php foreach ($records as $year => $data): ?>
            <?php if ($currentDepartment): ?>
                <!-- Single department view -->
                <div class="card year-card">
                    <h3 class="year-title"><?= $year ?> <?= $currentDepartment ?> Elected Officers</h3>
                    <div class="officers-grid">
                        <?php foreach ($data as $winner): ?>
                            <div class="officer-card">
                                <div class="photo-container">
                                    <?php if (!empty($winner['photo'])): ?>
                                        <img src="<?= APP_URL ?>/candidate/<?= htmlspecialchars($winner['photo']) ?>"
                                             alt="<?= htmlspecialchars($winner['candidate_name']) ?>"
                                             onerror="this.src='<?= APP_URL ?>/images/default-avatar.png'">
                                    <?php else: ?>
                                        <img src="<?= APP_URL ?>/images/default-avatar.png" alt="No photo">
                                    <?php endif; ?>
                                </div>
                                <div class="officer-info">
                                    <div class="position"><?= htmlspecialchars($winner['position']) ?></div>
                                    <div class="name"><?= htmlspecialchars($winner['candidate_name']) ?></div>
                                    <div class="votes"><?= number_format($winner['votes']) ?> votes</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <!-- All departments view - grouped by department -->
                <?php foreach ($data as $department => $winners): ?>
                    <div class="card year-card">
                        <h3 class="year-title"><?= $year ?> <?= $department ?> Elected Officers</h3>
                        <div class="officers-grid">
                            <?php foreach ($winners as $winner): ?>
                                <div class="officer-card">
                                    <div class="photo-container">
                                        <?php if (!empty($winner['photo'])): ?>
                                            <img src="<?= APP_URL ?>/candidate/<?= htmlspecialchars($winner['photo']) ?>"
                                                 alt="<?= htmlspecialchars($winner['candidate_name']) ?>"
                                                 onerror="this.src='<?= APP_URL ?>/images/default-avatar.png'">
                                        <?php else: ?>
                                            <img src="<?= APP_URL ?>/images/default-avatar.png" alt="No photo">
                                        <?php endif; ?>
                                    </div>
                                    <div class="officer-info">
                                        <div class="position"><?= htmlspecialchars($winner['position']) ?></div>
                                        <div class="name"><?= htmlspecialchars($winner['candidate_name']) ?></div>
                                        <div class="votes"><?= number_format($winner['votes']) ?> votes</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="text-center" style="margin-top: 20px;">
        <a href="<?= APP_URL ?>/admin" class="btn btn-default">Back to Dashboard</a>
    </div>
</div>
