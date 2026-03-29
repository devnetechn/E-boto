<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12">
            <div class="jumbotron text-center text-block" style="padding-top: 30px;">
                <img src="<?= APP_URL ?>/images/sch.png" width="250px" alt="Icon">
                <h1 class="specialHead">SOCSARGEN Annual <br> E-Boto</h1>
                <p class="normalFont">Leading with Innovation, Serving with Compassion</p>

                <?php if ($isVotingActive): ?>
                    <a href="<?= APP_URL ?>/vote" class="btn btn-danger btn-lg specialHead" style="border-radius: 60px">
                        <span class="glyphicon glyphicon-folder-close"></span> Cast Your Votes Now
                    </a>
                <?php else: ?>
                    <div class="alert alert-warning" style="margin: 20px auto; width: 60%;">
                        <strong>Voting is currently closed.</strong><br>
                        Please wait until the voting session is opened by the administrator.
                    </div>
                    <button class="btn btn-danger btn-lg specialHead" style="border-radius: 60px" disabled>
                        <span class="glyphicon glyphicon-folder-close"></span> Voting Closed
                    </button>
                <?php endif; ?>

                <br><br>
                <a href="<?= APP_URL ?>/live-results" class="btn btn-success btn-lg specialHead" style="border-radius: 60px">
                    <span class="glyphicon glyphicon-signal"></span> Live Results
                </a>
                <br><br>
                <a href="<?= APP_URL ?>/../about.html" class="btn btn-info btn-lg specialHead" style="border-radius: 60px">
                    <span class="glyphicon glyphicon-info-sign"></span> About Us
                </a>
                <br><br>
                <a href="<?= APP_URL ?>/logout" class="btn btn-dark btn-lg specialHead" style="border-radius: 60px">
                    <span class="glyphicon glyphicon-log-out"></span> Logout
                </a>
            </div>
        </div>
    </div>
</div>
