<script>
(() => {
    const defaultLogoUrl = @js($liga->appIconUrl());
    const defaultSeason = @js($liga->musim ?? '');

    function roundRectPath(ctx, x, y, w, h, r) {
        const radius = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.arcTo(x + w, y, x + w, y + h, radius);
        ctx.arcTo(x + w, y + h, x, y + h, radius);
        ctx.arcTo(x, y + h, x, y, radius);
        ctx.arcTo(x, y, x + w, y, radius);
        ctx.closePath();
    }

    function fitText(ctx, text, maxWidth) {
        const raw = String(text || '');
        if (ctx.measureText(raw).width <= maxWidth) return raw;
        let out = raw;
        while (out.length > 1 && ctx.measureText(out + '...').width > maxWidth) {
            out = out.slice(0, -1);
        }
        return out + '...';
    }

    function drawPill(ctx, x, y, text, bg, border, color, font) {
        ctx.font = font || '700 14px system-ui, -apple-system, sans-serif';
        const padX = 14;
        const height = 30;
        const width = Math.ceil(ctx.measureText(text).width) + padX * 2;
        roundRectPath(ctx, x, y, width, height, 15);
        ctx.fillStyle = bg;
        ctx.fill();
        if (border) {
            ctx.strokeStyle = border;
            ctx.lineWidth = 1.25;
            ctx.stroke();
        }
        ctx.fillStyle = color;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText(text, x + padX, y + height / 2 + 0.5);
        return width;
    }

    function loadOptionalImage(url) {
        if (!url) return Promise.resolve(null);
        return new Promise((resolve) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => resolve(null);
            img.src = url;
        });
    }

    function drawLogoBox(ctx, img, x, y, size, radius) {
        roundRectPath(ctx, x, y, size, size, radius);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.4)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        const pad = 8;
        const maxSide = size - pad * 2;
        const scale = Math.min(maxSide / (img.naturalWidth || size), maxSide / (img.naturalHeight || size));
        const dw = Math.max(1, Math.round((img.naturalWidth || size) * scale));
        const dh = Math.max(1, Math.round((img.naturalHeight || size) * scale));
        const dx = x + Math.round((size - dw) / 2);
        const dy = y + Math.round((size - dh) / 2);
        ctx.drawImage(img, dx, dy, dw, dh);
    }

    function parseScoreParts(scoreStr) {
        const parts = String(scoreStr || '0 - 0').split('-').map((s) => parseInt(s.trim(), 10));
        const home = Number.isFinite(parts[0]) ? parts[0] : 0;
        const away = Number.isFinite(parts[1]) ? parts[1] : 0;
        return { home, away, diff: Math.abs(home - away) };
    }

    function drawTeamSubCard(ctx, opts) {
        const { x, y, w, h, label, name, players, score, isWinner } = opts;
        roundRectPath(ctx, x, y, w, h, 16);
        ctx.fillStyle = isWinner ? '#fffbeb' : '#f8fafc';
        ctx.fill();
        ctx.strokeStyle = isWinner ? '#fde68a' : '#e2e8f0';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        if (isWinner) {
            ctx.save();
            roundRectPath(ctx, x, y, w, h, 16);
            ctx.clip();
            ctx.fillStyle = '#f59e0b';
            ctx.fillRect(x, y, 7, h);
            ctx.restore();
        }

        const scoreBoxW = 146;
        const scoreBoxH = 98;
        const scoreBoxX = x + w - scoreBoxW - 22;
        const scoreBoxY = y + Math.round((h - scoreBoxH) / 2);

        roundRectPath(ctx, scoreBoxX, scoreBoxY, scoreBoxW, scoreBoxH, 14);
        ctx.fillStyle = isWinner ? '#312e81' : '#e2e8f0';
        ctx.fill();

        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = isWinner ? '#ffffff' : '#0f172a';
        ctx.font = '800 54px ui-monospace, SFMono-Regular, Menlo, monospace';
        ctx.fillText(String(score), scoreBoxX + scoreBoxW / 2, scoreBoxY + scoreBoxH / 2 + 2);

        const textX = x + 28;
        const textMaxW = scoreBoxX - textX - 20;

        // Top tag line (TIM HOME / TIM AWAY + PEMENANG badge)
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = isWinner ? '#92400e' : '#64748b';
        ctx.font = '800 13px system-ui, -apple-system, sans-serif';
        ctx.fillText(label, textX, y + 34);

        if (isWinner) {
            const labelW = Math.ceil(ctx.measureText(label).width);
            drawPill(ctx, textX + labelW + 12, y + 16, '★ PEMENANG', '#fef3c7', '#fcd34d', '#92400e', '800 11px system-ui, -apple-system, sans-serif');
        }

        // Team name
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = '#0f172a';
        ctx.font = '800 32px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, name, textMaxW), textX, players ? y + 78 : y + 88);

        if (players) {
            ctx.fillStyle = '#64748b';
            ctx.font = '600 17px system-ui, -apple-system, sans-serif';
            ctx.fillText(fitText(ctx, players, textMaxW), textX, y + 112);
        }
    }

    window.downloadMatchResultPng = async function (payload, triggerBtn, statusEl) {
        if (triggerBtn) triggerBtn.disabled = true;

        const size = 1080;
        const canvas = document.createElement('canvas');
        canvas.width = size;
        canvas.height = size;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            if (triggerBtn) triggerBtn.disabled = false;
            if (statusEl) statusEl.textContent = 'Kartu hasil gagal dibuat.';
            return;
        }

        const logoImg = await loadOptionalImage(payload.logoUrl || defaultLogoUrl);
        const leagueName = payload.league || 'Liga Dam Batu';
        const season = payload.season || defaultSeason;
        const { home: homeScore, away: awayScore, diff } = parseScoreParts(payload.score);
        const homeWinner = homeScore > awayScore;
        const awayWinner = awayScore > homeScore;

        // Background matching Klasemen PNG
        const bgGrad = ctx.createLinearGradient(0, 0, size, size);
        bgGrad.addColorStop(0, '#0f172a');
        bgGrad.addColorStop(0.45, '#1e1b4b');
        bgGrad.addColorStop(1, '#172554');
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, size, size);

        // Top accent bar matching Klasemen PNG
        const accentGrad = ctx.createLinearGradient(0, 0, size, 0);
        accentGrad.addColorStop(0, '#4f46e5');
        accentGrad.addColorStop(1, '#f59e0b');
        ctx.fillStyle = accentGrad;
        ctx.fillRect(0, 0, size, 10);

        // Top header pills
        drawPill(ctx, 54, 42, 'HASIL AKHIR', 'rgba(99, 102, 241, 0.25)', 'rgba(165, 180, 252, 0.45)', '#e0e7ff', '800 13px system-ui, -apple-system, sans-serif');
        const rightPillText = 'LAGA #' + payload.matchNumber + '  ·  RONDE ' + payload.round;
        ctx.font = '700 13px system-ui, -apple-system, sans-serif';
        const rightPillW = Math.ceil(ctx.measureText(rightPillText).width) + 28;
        drawPill(ctx, size - 54 - rightPillW, 42, rightPillText, 'rgba(16, 185, 129, 0.2)', 'rgba(110, 231, 183, 0.4)', '#a7f3d0', '700 13px system-ui, -apple-system, sans-serif');

        // Brand Header (+ Optional Logo)
        let titleX = 54;
        if (logoImg) {
            drawLogoBox(ctx, logoImg, 54, 104, 76, 18);
            titleX = 148;
        }
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = '#ffffff';
        ctx.font = '800 36px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, String(leagueName).toUpperCase(), size - titleX - 54), titleX, 138);

        const subParts = [];
        if (season) subParts.push('Musim ' + season);
        subParts.push('Hasil Resmi Pertandingan');
        ctx.fillStyle = '#cbd5e1';
        ctx.font = '600 18px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, subParts.join('  ·  '), size - titleX - 54), titleX, 172);

        // Main rounded white scoreboard card
        const cardX = 54;
        const cardY = 228;
        const cardW = 972;
        const cardH = 664;

        ctx.save();
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 24);
        ctx.clip();

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(cardX, cardY, cardW, cardH);

        // Card header bar
        ctx.fillStyle = '#1e293b';
        ctx.fillRect(cardX, cardY, cardW, 62);
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#e2e8f0';
        ctx.font = '800 15px system-ui, -apple-system, sans-serif';
        ctx.fillText('SKOR AKHIR PERTANDINGAN', cardX + 28, cardY + 32);

        const diffText = 'SELISIH: Δ ' + diff;
        ctx.font = '800 14px system-ui, -apple-system, sans-serif';
        const diffW = Math.ceil(ctx.measureText(diffText).width) + 28;
        ctx.fillStyle = '#312e81';
        ctx.fillRect(cardX + cardW - diffW - 18, cardY + 13, diffW, 36);
        ctx.fillStyle = '#fcd34d';
        ctx.textAlign = 'center';
        ctx.fillText(diffText, cardX + cardW - diffW / 2 - 18, cardY + 32);

        // Home Team sub-card
        const subX = cardX + 28;
        const subW = cardW - 56;
        drawTeamSubCard(ctx, {
            x: subX,
            y: cardY + 90,
            w: subW,
            h: 142,
            label: 'TIM HOME',
            name: payload.home || '',
            players: payload.homePlayers || '',
            score: homeScore,
            isWinner: homeWinner,
        });

        // VS divider
        const vsY = cardY + 258;
        ctx.fillStyle = '#e2e8f0';
        ctx.fillRect(subX, vsY, subW, 2);
        roundRectPath(ctx, size / 2 - 34, vsY - 17, 68, 34, 17);
        ctx.fillStyle = '#1e1b4b';
        ctx.fill();
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#fcd34d';
        ctx.font = '800 15px system-ui, -apple-system, sans-serif';
        ctx.fillText('VS', size / 2, vsY + 1);

        // Away Team sub-card
        drawTeamSubCard(ctx, {
            x: subX,
            y: cardY + 284,
            w: subW,
            h: 142,
            label: 'TIM AWAY',
            name: payload.away || '',
            players: payload.awayPlayers || '',
            score: awayScore,
            isWinner: awayWinner,
        });

        // Dedicated real/input date clarification box
        const dateBoxY = cardY + 462;
        const dateBoxH = 166;
        roundRectPath(ctx, subX, dateBoxY, subW, dateBoxH, 16);
        ctx.fillStyle = '#f1f5f9';
        ctx.fill();
        ctx.strokeStyle = '#cbd5e1';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        ctx.textAlign = 'center';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = '#4338ca';
        ctx.font = '800 14px system-ui, -apple-system, sans-serif';
        ctx.fillText('TANGGAL PERTANDINGAN (INPUT APLIKASI)', size / 2, dateBoxY + 42);

        const mainDateText = (payload.date || '-') + (payload.inputTime ? '  ·  ' + payload.inputTime : '');
        ctx.fillStyle = '#0f172a';
        ctx.font = '800 28px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, mainDateText, subW - 40), size / 2, dateBoxY + 90);

        ctx.fillStyle = '#475569';
        ctx.font = '600 15px system-ui, -apple-system, sans-serif';
        ctx.fillText('Tanggal pencatatan hasil real pertandingan di aplikasi (bukan tanggal jadwal awal)', size / 2, dateBoxY + 132);

        ctx.restore();

        // Card border
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 24);
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.25)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        // Footer matching Klasemen PNG
        const footerLeft = 'Laga #' + payload.matchNumber + ' · Ronde ' + payload.round + (payload.lokasi ? ' · ' + payload.lokasi : '');
        ctx.textBaseline = 'alphabetic';
        ctx.font = '600 15px system-ui, -apple-system, sans-serif';
        ctx.fillStyle = '#cbd5e1';
        ctx.textAlign = 'left';
        ctx.fillText(fitText(ctx, footerLeft, 560), 54, 962);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#94a3b8';
        ctx.fillText(fitText(ctx, leagueName + ' · 3 Poin Menang · 0 Kalah', 420), size - 54, 962);

        canvas.toBlob((blob) => {
            if (triggerBtn) triggerBtn.disabled = false;
            if (!blob) {
                if (statusEl) statusEl.textContent = 'Kartu hasil gagal dibuat.';
                return;
            }

            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'hasil-pertandingan-' + payload.matchNumber + '.png';
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            if (statusEl) statusEl.textContent = 'Kartu PNG siap dibagikan.';
        }, 'image/png');
    };

    if (!window.__matchResultPngDelegated) {
        window.__matchResultPngDelegated = true;
        document.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-download-match-png]');
            if (!btn) return;
            const statusTarget = btn.dataset.statusTarget || 'admin-match-png-status';
            const statusEl = document.getElementById(statusTarget);
            window.downloadMatchResultPng({
                league: btn.dataset.league || '',
                season: btn.dataset.season || defaultSeason,
                logoUrl: btn.dataset.logoUrl || defaultLogoUrl,
                home: btn.dataset.home || '',
                away: btn.dataset.away || '',
                homePlayers: btn.dataset.homePlayers || '',
                awayPlayers: btn.dataset.awayPlayers || '',
                score: btn.dataset.score || '',
                matchNumber: btn.dataset.matchNumber || '',
                round: btn.dataset.round || '',
                lokasi: btn.dataset.lokasi || '',
                date: btn.dataset.date || '',
                inputTime: btn.dataset.inputTime || '',
            }, btn, statusEl);
        });
    }

    @if (isset($m))
    const button = document.getElementById('unduh-kartu-hasil');
    const status = document.getElementById('unduh-kartu-status');
    if (button) {
        const singlePayload = {
            league: @js($liga->nama_liga),
            season: defaultSeason,
            logoUrl: defaultLogoUrl,
            home: @js($homeLabel ?? ($m->homeTeam->nama_tim ?? ('Tim #' . $m->tim_home))),
            away: @js($awayLabel ?? ($m->awayTeam->nama_tim ?? ('Tim #' . $m->tim_away))),
            homePlayers: @js(\App\Services\TournamentService::pemainLabel($m->homeTeam?->pemain1, $m->homeTeam?->pemain2, false)),
            awayPlayers: @js(\App\Services\TournamentService::pemainLabel($m->awayTeam?->pemain1, $m->awayTeam?->pemain2, false)),
            score: @js((int) $m->skor_home . ' - ' . (int) $m->skor_away),
            matchNumber: @js((int) $m->nomor_pertandingan),
            round: @js((int) $m->ronde),
            lokasi: @js($m->lokasi ?? ''),
            date: @js(($m->updated_at ?? $m->tanggal)?->locale('id')->translatedFormat('d F Y')),
            inputTime: @js($m->updated_at ? $m->updated_at->format('H:i') . ' WIB' : ''),
        };
        button.addEventListener('click', () => {
            window.downloadMatchResultPng(singlePayload, button, status);
        });
    }
    @endif
})();
</script>
