<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Already Voted - SOCSARGEN Annual</title>
    <link href="https://fonts.googleapis.com/css?family=Roboto+Condensed" rel="stylesheet">
    <link href="<?= APP_URL ?>/css/app.css" rel="stylesheet">
</head>
<body class="page-already-voted">
    <canvas id="geometric-bg"></canvas>
    <div class="voted-page">
        <div class="voted-card">
            <div class="voted-header">
                <img src="<?= APP_URL ?>/images/sch.png" alt="SOCSARGEN Logo" class="logo">
                <h2>Already Voted</h2>
            </div>

            <div class="voted-content">
                <div class="check-icon">&#10003;</div>
                <h3>Thank You!</h3>
                <?php if (!empty($voterName) && !empty($voterId)): ?>
                    <div class="voter-info">
                        <p class="voter-name"><?= htmlspecialchars($voterName) ?></p>
                        <p class="voter-id"><?= htmlspecialchars($voterId) ?></p>
                    </div>
                <?php endif; ?>
                <p>Your vote has been successfully recorded.</p>
                <p class="sub">You have already cast your vote in this election.</p>
            </div>

            <div class="voted-actions">
                <a href="<?= APP_URL ?>/logout" class="btn-logout">Logout</a>
            </div>
        </div>
    </div>
<script>
const canvas = document.getElementById('geometric-bg');
const ctx = canvas.getContext('2d');

let width, height, particles, mouse;

function init() {
    width = canvas.width = window.innerWidth;
    height = canvas.height = window.innerHeight;

    mouse = { x: width / 2, y: height / 2 };

    particles = [];
    const particleCount = Math.floor((width * height) / 15000);

    for (let i = 0; i < particleCount; i++) {
        particles.push({
            x: Math.random() * width,
            y: Math.random() * height,
            vx: (Math.random() - 0.5) * 0.5,
            vy: (Math.random() - 0.5) * 0.5,
            radius: Math.random() * 2 + 1
        });
    }
}

function animate() {
    ctx.clearRect(0, 0, width, height);

    particles.forEach((p, i) => {
        // Move particles
        p.x += p.vx;
        p.y += p.vy;

        // Bounce off walls
        if (p.x < 0 || p.x > width) p.vx *= -1;
        if (p.y < 0 || p.y > height) p.vy *= -1;

        // Draw glowing particle
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
        ctx.fillStyle = '#fff';
        ctx.shadowBlur = 15;
        ctx.shadowColor = '#fff';
        ctx.fill();
        ctx.shadowBlur = 0;

        // Connect to nearby particles
        for (let j = i + 1; j < particles.length; j++) {
            const p2 = particles[j];
            const dist = Math.hypot(p.x - p2.x, p.y - p2.y);

            if (dist < 120) {
                ctx.beginPath();
                ctx.moveTo(p.x, p.y);
                ctx.lineTo(p2.x, p2.y);
                ctx.strokeStyle = `rgba(255, 255, 255, ${0.6 - dist / 200})`;
                ctx.lineWidth = 0.8;
                ctx.stroke();
            }
        }

        // React to mouse
        const mouseDist = Math.hypot(p.x - mouse.x, p.y - mouse.y);
        if (mouseDist < 150) {
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineTo(mouse.x, mouse.y);
            ctx.strokeStyle = `rgba(255, 255, 255, ${0.8 - mouseDist / 200})`;
            ctx.lineWidth = 1.5;
            ctx.stroke();

            // Push particles away slightly
            const angle = Math.atan2(p.y - mouse.y, p.x - mouse.x);
            p.x += Math.cos(angle) * 0.5;
            p.y += Math.sin(angle) * 0.5;
        }
    });

    requestAnimationFrame(animate);
}

document.addEventListener('mousemove', (e) => {
    mouse.x = e.clientX;
    mouse.y = e.clientY;
});

document.addEventListener('touchmove', (e) => {
    mouse.x = e.touches[0].clientX;
    mouse.y = e.touches[0].clientY;
});

// Add particles on click
document.addEventListener('click', (e) => {
    for (let i = 0; i < 8; i++) {
        particles.push({
            x: e.clientX,
            y: e.clientY,
            vx: (Math.random() - 0.5) * 3,
            vy: (Math.random() - 0.5) * 3,
            radius: Math.random() * 2 + 1
        });
    }
});

// Add particles on touch
document.addEventListener('touchstart', (e) => {
    for (let i = 0; i < 8; i++) {
        particles.push({
            x: e.touches[0].clientX,
            y: e.touches[0].clientY,
            vx: (Math.random() - 0.5) * 3,
            vy: (Math.random() - 0.5) * 3,
            radius: Math.random() * 2 + 1
        });
    }
});

window.addEventListener('resize', init);

init();
animate();
</script>
</body>
</html>
