<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?= $pageTitle ?? 'SOCSARGEN Annual' ?> - SOCSARGEN Annual Voting</title>

    <!-- Bootstrap CSS -->
    <link href="<?= APP_URL ?>/css/bootstrap.min.css" rel="stylesheet">

    <!-- App CSS -->
    <link href="<?= APP_URL ?>/css/app.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <?php if (isset($extraHead)): ?>
        <?= $extraHead ?>
    <?php endif; ?>
</head>
<body<?php if (isset($bodyClass)) echo ' class="' . htmlspecialchars($bodyClass) . '"'; ?>>
    <!-- Navbar -->
    <nav class="navbar navbar-default navbar-fixed-top" role="navigation">
        <div class="container-fluid">
            <div class="navbar-header">
                <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#navbar-collapse-main">
                    <span class="sr-only">Toggle navigation</span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                </button>
                <a href="<?= APP_URL ?>/<?= (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'admin' : 'dashboard' ?>" class="navbar-brand">
                    <img src="<?= APP_URL ?>/images/sch.png" alt="SOCSARGEN Logo" width="50" height="50">
                    SOCSARGEN Annual E-BOTO
                </a>
            </div>

            <div class="collapse navbar-collapse" id="navbar-collapse-main">
                <ul class="nav navbar-nav navbar-right">
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <li><a href="<?= APP_URL ?>/admin">Home</a></li>
                        <li><a href="<?= APP_URL ?>/admin/voters/upload">Add Voters</a></li>
                        <li><a href="<?= APP_URL ?>/admin/candidates">Add Candidate</a></li>
                        <li><a href="<?= APP_URL ?>/admin/voters">Voters</a></li>
                        <li><a href="<?= APP_URL ?>/admin/results">Results</a></li>
                        <li><a href="<?= APP_URL ?>/admin/hall-of-fame">Hall of Fame</a></li>
                        <li><a href="<?= APP_URL ?>/admin/broadcast">Live Stream</a></li>
                    <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'staff'): ?>
                        <li><a href="<?= APP_URL ?>/dashboard">Home</a></li>
                        <li><a href="<?= APP_URL ?>/admin/voters">Voters</a></li>
                    <?php else: ?>
                        <li><a href="<?= APP_URL ?>/dashboard">Home</a></li>
                        <li><a href="<?= APP_URL ?>/live-stream">Live Stream</a></li>
                        <li><a href="#" data-toggle="modal" data-target="#changePasswordModal">Change Password</a></li>
                    <?php endif; ?>
                    <li><a href="<?= APP_URL ?>/logout" class="btn btn-danger navbar-btn">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Flash Message - Auto Hide -->
        <?php if (isset($_SESSION['flash'])):
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
        ?>
            <div class="container" style="margin-top: 20px;">
                <div id="flash-alert" class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible alert-auto-hide">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Content -->
        <div class="container-fluid">
            <?= $content ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <small>&copy; <span id="year"></span> SOCSARGEN Annual - E-Boto System</small>
    </footer>

    <!-- Change Password Modal (Students) -->
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'student'):
        if (!isset($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
    ?>
    <div class="modal fade" id="changePasswordModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header change-pw-modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><span class="glyphicon glyphicon-lock"></span> Change Password</h4>
                </div>
                <form method="POST" action="<?= APP_URL ?>/dashboard/change-password">
                    <div class="modal-body">
                        <input type="hidden" name="_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                            <p class="help-block" style="font-size:12px;">Minimum 6 characters</p>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success"><span class="glyphicon glyphicon-ok"></span> Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- JavaScript -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.2/jquery.min.js"></script>
    <script src="<?= APP_URL ?>/js/bootstrap.min.js"></script>
    <script>
        document.getElementById("year").textContent = new Date().getFullYear();

        // Auto-hide flash message after 2 seconds
        setTimeout(function() {
            var alert = document.getElementById('flash-alert');
            if (alert) {
                alert.style.display = 'none';
            }
        }, 2500);
    </script>

    <?php if (isset($extraScripts)): ?>
        <script><?= $extraScripts ?></script>
    <?php endif; ?>
</body>
</html>
