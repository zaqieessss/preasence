@php
    $theme = $activeTheme ?? \App\Services\SeasonalThemeService::activeTheme();
    $particleDuration = (int) ($durationMs ?? 0);
@endphp

@if ($theme && $theme !== 'eid_adha')
    <canvas
        id="preasenceSeasonalCanvas"
        class="pointer-events-none fixed inset-0 w-full h-full transition-opacity duration-700"
        style="z-index: 60;"
        aria-hidden="true"
    ></canvas>
    <script>
        (function () {
            const canvas = document.getElementById('preasenceSeasonalCanvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;

            const theme = @json($theme);
            const durationMs = {{ $particleDuration }};
            let width = canvas.width = window.innerWidth;
            let height = canvas.height = window.innerHeight;
            let running = true;
            let rafId = null;

            const palette = {
                christmas: ['rgba(255,255,255,0.85)', 'rgba(224,242,254,0.8)'],
                imlek: ['rgba(250,204,21,0.85)', 'rgba(239,68,68,0.75)', 'rgba(254,240,138,0.85)'],
                eid_fitri: ['rgba(250,204,21,0.78)', 'rgba(16,185,129,0.65)', 'rgba(255,255,255,0.75)'],
                eid_adha: ['rgba(250,204,21,0.75)', 'rgba(16,185,129,0.6)'],
                valentine: ['rgba(244,63,94,0.72)', 'rgba(251,113,133,0.78)', 'rgba(244,114,182,0.78)'],
                halloween: ['rgba(249,115,22,0.65)', 'rgba(245,158,11,0.65)', 'rgba(168,85,247,0.45)'],
            }[theme] || ['rgba(255,255,255,0.8)'];

            const count = theme === 'eid_fitri'
                ? Math.min(12, Math.max(8, Math.floor(width / 130)))
                : (theme === 'halloween'
                    ? Math.min(14, Math.max(8, Math.floor(width / 110)))
                    : (theme === 'valentine'
                        ? Math.min(36, Math.max(18, Math.floor(width / 42)))
                        : Math.min(80, Math.max(36, Math.floor(width / 20)))));
            const isShapeTheme = theme === 'valentine' || theme === 'eid_fitri' || theme === 'halloween';
            const particles = Array.from({ length: count }, (_, idx) => ({
                x: Math.random() * width,
                y: Math.random() * height,
                r: isShapeTheme ? (Math.random() * 5 + 8) : (Math.random() * 2.6 + 1.4),
                vy: theme === 'halloween' ? (Math.random() * 0.5 + 0.2) : (Math.random() * 1.15 + 0.65),
                vx: theme === 'halloween' ? (Math.random() * 1.4 + 0.8) * (idx % 2 === 0 ? 1 : -1) : (Math.random() * 0.6 - 0.3),
                phase: Math.random() * Math.PI * 2,
                tilt: (Math.random() - 0.5) * 0.4,
                color: palette[idx % palette.length],
            }));

            function resize() {
                width = canvas.width = window.innerWidth;
                height = canvas.height = window.innerHeight;
            }
            window.addEventListener('resize', resize);

            function drawHeart(x, y, size, tilt, color) {
                ctx.save();
                ctx.translate(x, y);
                ctx.rotate(tilt);
                ctx.beginPath();
                const topCurveHeight = size * 0.3;
                ctx.moveTo(0, topCurveHeight);
                ctx.bezierCurveTo(0, 0, -size / 2, 0, -size / 2, topCurveHeight);
                ctx.bezierCurveTo(-size / 2, (size + topCurveHeight) / 2, 0, (size + topCurveHeight) / 1.35, 0, size);
                ctx.bezierCurveTo(0, (size + topCurveHeight) / 1.35, size / 2, (size + topCurveHeight) / 2, size / 2, topCurveHeight);
                ctx.bezierCurveTo(size / 2, 0, 0, 0, 0, topCurveHeight);
                ctx.closePath();
                ctx.fillStyle = color;
                ctx.fill();
                ctx.restore();
            }

            function drawKetupat(x, y, size, tilt) {
                ctx.save();
                ctx.translate(x, y);
                ctx.rotate(tilt);
                const half = size * 0.55;
                ctx.beginPath();
                ctx.moveTo(0, -half);
                ctx.lineTo(half, 0);
                ctx.lineTo(0, half);
                ctx.lineTo(-half, 0);
                ctx.closePath();
                ctx.fillStyle = 'rgba(34, 197, 94, 0.85)';
                ctx.fill();
                ctx.strokeStyle = 'rgba(21, 128, 61, 0.9)';
                ctx.lineWidth = 1;
                ctx.stroke();

                // Woven lines
                ctx.beginPath();
                ctx.moveTo(-half * 0.5, -half * 0.5);
                ctx.lineTo(half * 0.5, half * 0.5);
                ctx.moveTo(half * 0.5, -half * 0.5);
                ctx.lineTo(-half * 0.5, half * 0.5);
                ctx.strokeStyle = 'rgba(187, 247, 208, 0.9)';
                ctx.lineWidth = 0.9;
                ctx.stroke();

                // Two little bottom ribbons
                ctx.beginPath();
                ctx.moveTo(-1.5, half);
                ctx.lineTo(-3, half + 4);
                ctx.moveTo(1.5, half);
                ctx.lineTo(3, half + 4);
                ctx.strokeStyle = 'rgba(21, 128, 61, 0.85)';
                ctx.lineWidth = 1.1;
                ctx.stroke();
                ctx.restore();
            }

            function drawBat(x, y, size, flap, tilt) {
                ctx.save();
                ctx.translate(x, y);
                ctx.rotate(tilt);
                const w = size * 0.9;
                const wingLift = Math.sin(flap) * (size * 0.35);

                // Cute bat wings & body
                ctx.beginPath();
                ctx.moveTo(0, -size * 0.15);
                ctx.quadraticCurveTo(-w * 0.55, -size * 0.45 - wingLift, -w, -wingLift * 0.6);
                ctx.quadraticCurveTo(-w * 0.65, size * 0.15, -size * 0.2, size * 0.15);
                ctx.quadraticCurveTo(0, size * 0.38, size * 0.2, size * 0.15);
                ctx.quadraticCurveTo(w * 0.65, size * 0.15, w, -wingLift * 0.6);
                ctx.quadraticCurveTo(w * 0.55, -size * 0.45 - wingLift, 0, -size * 0.15);
                ctx.closePath();
                ctx.fillStyle = 'rgba(30, 41, 59, 0.85)';
                ctx.fill();

                // Tiny amber eyes
                ctx.fillStyle = 'rgba(251, 191, 36, 0.95)';
                ctx.beginPath();
                ctx.arc(-size * 0.08, -size * 0.02, 0.9, 0, Math.PI * 2);
                ctx.arc(size * 0.08, -size * 0.02, 0.9, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }

            function draw() {
                if (!running) return;
                ctx.clearRect(0, 0, width, height);

                for (const p of particles) {
                    p.phase += theme === 'halloween' ? 0.09 : 0.02;
                    p.x += p.vx + (theme === 'halloween' ? 0 : Math.sin(p.phase) * 0.35);
                    p.y += p.vy + (theme === 'halloween' ? Math.sin(p.phase * 0.6) * 0.35 : 0);

                    if (p.y > height + 20) {
                        p.y = -20;
                        p.x = Math.random() * width;
                    }
                    if (p.x > width + 20) p.x = -20;
                    if (p.x < -20) p.x = width + 20;

                    if (theme === 'valentine') {
                        drawHeart(p.x, p.y, p.r, p.tilt + Math.sin(p.phase) * 0.15, p.color);
                    } else if (theme === 'eid_fitri') {
                        drawKetupat(p.x, p.y, p.r * 1.15, p.tilt + Math.sin(p.phase) * 0.18);
                    } else if (theme === 'halloween') {
                        drawBat(p.x, p.y, p.r * 1.1, p.phase, p.tilt * 0.4);
                    } else {
                        ctx.beginPath();
                        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                        ctx.fillStyle = p.color;
                        ctx.fill();
                    }
                }

                rafId = requestAnimationFrame(draw);
            }

            draw();

            if (durationMs > 0) {
                setTimeout(() => {
                    canvas.style.opacity = '0';
                    setTimeout(() => {
                        running = false;
                        if (rafId) cancelAnimationFrame(rafId);
                        window.removeEventListener('resize', resize);
                        canvas.remove();
                    }, 750);
                }, durationMs);
            }
        })();
    </script>
@endif
