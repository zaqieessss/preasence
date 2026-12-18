@if (now()->month === 12)
    @php
        $snowDuration = (int) ($durationMs ?? 0);
    @endphp
    <canvas
        id="preasenceSnowCanvas"
        class="pointer-events-none fixed inset-0 w-full h-full transition-opacity duration-700"
        style="z-index: 60;"
        aria-hidden="true"
    ></canvas>
    <script>
        (function () {
            const canvas = document.getElementById('preasenceSnowCanvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;

            const durationMs = {{ $snowDuration }};
            let width = canvas.width = window.innerWidth;
            let height = canvas.height = window.innerHeight;
            let running = true;
            let rafId = null;

            const count = Math.min(85, Math.max(40, Math.floor(width / 18)));
            const flakes = Array.from({ length: count }, () => ({
                x: Math.random() * width,
                y: Math.random() * height,
                r: Math.random() * 2.6 + 1.2,
                vy: Math.random() * 1.15 + 0.55,
                vx: Math.random() * 0.6 - 0.3,
                alpha: Math.random() * 0.55 + 0.35,
                phase: Math.random() * Math.PI * 2,
            }));

            function resize() {
                width = canvas.width = window.innerWidth;
                height = canvas.height = window.innerHeight;
            }
            window.addEventListener('resize', resize);

            function draw() {
                if (!running) return;
                ctx.clearRect(0, 0, width, height);

                for (const f of flakes) {
                    f.phase += 0.02;
                    f.x += f.vx + Math.sin(f.phase) * 0.35;
                    f.y += f.vy;

                    if (f.y > height + 6) {
                        f.y = -6;
                        f.x = Math.random() * width;
                    }
                    if (f.x > width + 6) f.x = -6;
                    if (f.x < -6) f.x = width + 6;

                    ctx.beginPath();
                    ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                    ctx.fillStyle = `rgba(255, 255, 255, ${f.alpha})`;
                    ctx.shadowColor = 'rgba(186, 230, 253, 0.7)';
                    ctx.shadowBlur = 4;
                    ctx.fill();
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
