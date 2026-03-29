<div class="container">
    <div class="left">
        <img src="<?= APP_URL ?>/images/sch.png" alt="SOCSARGEN Logo">
    </div>
    <div class="right">
        <h2>SOCSARGEN ANNUAL VOTING</h2>

        <?php if (isset($error)): ?>
            <div style="color: red; margin-bottom: 15px; text-align: center;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="<?= APP_URL ?>/login" method="POST">
            <input type="hidden" name="_token" value="<?= $csrf_token ?>">

            <div class="form-group">
                <label for="schoolID">Registration Number:</label>
                <input type="text" id="schoolID" name="schoolID" placeholder="Enter School ID" required
                       value="<?= htmlspecialchars($schoolID ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required>
            </div>

            <button class="login-btn" type="submit">LOGIN</button>

            <a href="<?= APP_URL ?>/../detail/candidate.php" class="candidate-btn">See Candidate Details</a>
        </form>
    </div>
</div>

<script>
function togglePassword() {
    const passwordInput = document.getElementById("password");
    passwordInput.type = passwordInput.type === "password" ? "text" : "password";
}
</script>
