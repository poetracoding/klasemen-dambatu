@php
    $posterAsset = static function (string $relPath): ?string {
        $full = public_path($relPath);
        return is_file($full) ? (asset($relPath) . '?v=' . filemtime($full)) : null;
    };
    $defaultLigaLogoUrl = $posterAsset('assets/images/poster/logo-liga-dambatu.png');
    $spPlnLogoUrl = $posterAsset('assets/images/poster/logo-sp-pln.png');
    $sahataLogoUrl = $posterAsset('assets/images/poster/logo-sahata.png');
    $dominoAccentUrl = $posterAsset('assets/images/poster/domino-accent.png');
@endphp
<script>
(() => {
    const defaultLogoUrl = @js($liga->appIconUrl() ?: $defaultLigaLogoUrl);
    const defaultSeason = @js($liga->musim ?? '');
    const spPlnLogoUrl = @js($spPlnLogoUrl);
    const sahataLogoUrl = @js($sahataLogoUrl);
    const dominoAccentUrl = @js($dominoAccentUrl);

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

    function loadOptionalImage(url) {
        if (!url) return Promise.resolve(null);
        return new Promise((resolve) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => resolve(img);
            img.onerror = () => resolve(null);
            img.src = url;
        });
    }

    function drawContainedImage(ctx, img, x, y, maxW, maxH, alignX = 'center', alignY = 'center') {
        if (!img) return;
        const iw = img.naturalWidth || maxW;
        const ih = img.naturalHeight || maxH;
        const scale = Math.min(maxW / iw, maxH / ih);
        const dw = Math.max(1, Math.round(iw * scale));
        const dh = Math.max(1, Math.round(ih * scale));
        let dx = x + Math.round((maxW - dw) / 2);
        let dy = y + Math.round((maxH - dh) / 2);
        if (alignX === 'left') dx = x;
        if (alignX === 'right') dx = x + (maxW - dw);
        if (alignY === 'top') dy = y;
        if (alignY === 'bottom') dy = y + (maxH - dh);
        ctx.drawImage(img, dx, dy, dw, dh);
    }

    function drawFallbackEmblem(ctx, cx, cy, radius) {
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
        ctx.shadowBlur = 16;
        ctx.shadowOffsetY = 6;
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        const emGrad = ctx.createLinearGradient(cx - radius, cy - radius, cx + radius, cy + radius);
        emGrad.addColorStop(0, '#0284c7');
        emGrad.addColorStop(1, '#1d4ed8');
        ctx.fillStyle = emGrad;
        ctx.fill();
        ctx.lineWidth = 5;
        ctx.strokeStyle = '#facc15';
        ctx.stroke();
        ctx.restore();

        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#facc15';
        ctx.font = '900 18px system-ui, -apple-system, sans-serif';
        ctx.fillText('LIGA', cx, cy - 12);
        ctx.fillStyle = '#ffffff';
        ctx.font = '900 17px system-ui, -apple-system, sans-serif';
        ctx.fillText('DAM BATU', cx, cy + 12);
    }

    function parseScoreParts(scoreStr) {
        const parts = String(scoreStr || '0 - 0').split('-').map((s) => parseInt(s.trim(), 10));
        const home = Number.isFinite(parts[0]) ? parts[0] : 0;
        const away = Number.isFinite(parts[1]) ? parts[1] : 0;
        return { home, away, diff: Math.abs(home - away) };
    }

    let partnerAssetsPromise = null;
    function getPartnerAssets() {
        if (!partnerAssetsPromise) {
            partnerAssetsPromise = Promise.all([
                loadOptionalImage(spPlnLogoUrl),
                loadOptionalImage(sahataLogoUrl),
                loadOptionalImage(dominoAccentUrl),
            ]);
        }
        return partnerAssetsPromise;
    }

    function drawTeamSubCard(ctx, opts) {
        const { x, y, w, h, label, name, players, score, isWinner } = opts;

        roundRectPath(ctx, x, y, w, h, 16);
        ctx.fillStyle = isWinner ? '#fef9c3' : '#fff5f6';
        ctx.fill();
        ctx.strokeStyle = isWinner ? '#facc15' : '#f1e4e6';
        ctx.lineWidth = isWinner ? 2 : 1.5;
        ctx.stroke();

        if (isWinner) {
            ctx.save();
            roundRectPath(ctx, x, y, w, h, 16);
            ctx.clip();
            const stripGrad = ctx.createLinearGradient(x, y, x, y + h);
            stripGrad.addColorStop(0, '#dc2626');
            stripGrad.addColorStop(1, '#f59e0b');
            ctx.fillStyle = stripGrad;
            ctx.fillRect(x, y, 8, h);
            ctx.restore();
        }

        const scoreBoxW = 160;
        const scoreBoxH = 108;
        const scoreBoxX = x + w - scoreBoxW - 24;
        const scoreBoxY = y + Math.round((h - scoreBoxH) / 2);

        roundRectPath(ctx, scoreBoxX, scoreBoxY, scoreBoxW, scoreBoxH, 16);
        if (isWinner) {
            const scoreGrad = ctx.createLinearGradient(scoreBoxX, scoreBoxY, scoreBoxX, scoreBoxY + scoreBoxH);
            scoreGrad.addColorStop(0, '#990d1b');
            scoreGrad.addColorStop(1, '#5a050c');
            ctx.fillStyle = scoreGrad;
            ctx.fill();
            ctx.strokeStyle = '#facc15';
            ctx.lineWidth = 2;
            ctx.stroke();
        } else {
            ctx.fillStyle = '#f1f5f9';
            ctx.fill();
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1.5;
            ctx.stroke();
        }

        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = isWinner ? '#ffffff' : '#334155';
        ctx.font = '900 58px ui-monospace, SFMono-Regular, Menlo, monospace';
        ctx.fillText(String(score), scoreBoxX + scoreBoxW / 2, scoreBoxY + scoreBoxH / 2 + 2);

        const textX = x + 32;
        const textMaxW = scoreBoxX - textX - 24;
        const hasPlayers = Boolean(players && String(players).trim() !== '');

        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = isWinner ? '#7a0b15' : '#64748b';
        ctx.font = '800 13px system-ui, -apple-system, sans-serif';
        ctx.fillText(label, textX, y + 36);

        if (isWinner) {
            const labelW = Math.ceil(ctx.measureText(label).width);
            const pillX = textX + labelW + 12;
            const pillY = y + 19;
            const pillText = '★ PEMENANG';
            ctx.font = '800 11px system-ui, -apple-system, sans-serif';
            const pillW = Math.ceil(ctx.measureText(pillText).width) + 20;
            roundRectPath(ctx, pillX, pillY, pillW, 24, 12);
            ctx.fillStyle = '#ecfdf5';
            ctx.fill();
            ctx.strokeStyle = '#6ee7b7';
            ctx.lineWidth = 1.25;
            ctx.stroke();
            ctx.fillStyle = '#047857';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.fillText(pillText, pillX + 10, pillY + 12.5);
        }

        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = '#0f172a';
        ctx.font = '900 34px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, String(name || '').toUpperCase(), textMaxW), textX, hasPlayers ? y + 84 : y + 96);

        if (hasPlayers) {
            ctx.fillStyle = '#64748b';
            ctx.font = '600 17px system-ui, -apple-system, sans-serif';
            ctx.fillText(fitText(ctx, String(players).toUpperCase(), textMaxW), textX, y + 118);
        }
    }

    window.downloadMatchResultPng = async function (payload, triggerBtn, statusEl) {
        if (triggerBtn) triggerBtn.disabled = true;
        if (statusEl) statusEl.textContent = 'Menyiapkan poster hasil pertandingan PNG...';

        const width = 1200;
        const height = 1030;
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            if (triggerBtn) triggerBtn.disabled = false;
            if (statusEl) statusEl.textContent = 'Kartu hasil gagal dibuat.';
            return;
        }

        const [logoImg, partnerAssets] = await Promise.all([
            loadOptionalImage(payload.logoUrl || defaultLogoUrl),
            getPartnerAssets(),
        ]);
        const [spPlnImg, sahataImg, dominoImg] = partnerAssets;

        const leagueName = payload.league || 'Liga Dam Batu';
        const season = payload.season || defaultSeason;
        const { home: homeScore, away: awayScore, diff } = parseScoreParts(payload.score);
        const homeWinner = homeScore > awayScore;
        const awayWinner = awayScore > homeScore;

        // 1. Deep Crimson Esports Background matching Klasemen & Report PNG
        const bgGrad = ctx.createLinearGradient(0, 0, width, height);
        bgGrad.addColorStop(0, '#5a050c');
        bgGrad.addColorStop(0.22, '#990d1b');
        bgGrad.addColorStop(0.6, '#640710');
        bgGrad.addColorStop(1, '#330308');
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, width, height);

        // Diagonal geometric overlays
        ctx.save();
        ctx.fillStyle = 'rgba(220, 38, 38, 0.16)';
        ctx.beginPath();
        ctx.moveTo(0, 0);
        ctx.lineTo(480, 0);
        ctx.lineTo(280, 320);
        ctx.lineTo(0, 320);
        ctx.closePath();
        ctx.fill();

        ctx.fillStyle = 'rgba(0, 0, 0, 0.22)';
        ctx.beginPath();
        ctx.moveTo(640, 0);
        ctx.lineTo(940, 0);
        ctx.lineTo(790, 290);
        ctx.lineTo(490, 290);
        ctx.closePath();
        ctx.fill();

        // Halftone dot matrix on top-right
        ctx.fillStyle = 'rgba(255, 255, 255, 0.08)';
        for (let gx = width - 290; gx < width - 16; gx += 16) {
            for (let gy = 20; gy < 280; gy += 16) {
                ctx.beginPath();
                ctx.arc(gx, gy, 2.2, 0, Math.PI * 2);
                ctx.fill();
            }
        }
        ctx.restore();

        // Top gold/crimson accent bar
        const topLine = ctx.createLinearGradient(0, 0, width, 0);
        topLine.addColorStop(0, '#dc2626');
        topLine.addColorStop(0.5, '#facc15');
        topLine.addColorStop(1, '#dc2626');
        ctx.fillStyle = topLine;
        ctx.fillRect(0, 0, width, 6);

        // 2. Left Emblem
        if (logoImg) {
            ctx.save();
            ctx.shadowColor = 'rgba(0, 0, 0, 0.4)';
            ctx.shadowBlur = 18;
            ctx.shadowOffsetY = 6;
            drawContainedImage(ctx, logoImg, 36, 36, 162, 162, 'center', 'center');
            ctx.restore();
        } else {
            drawFallbackEmblem(ctx, 116, 116, 68);
        }

        // 3. Title Block
        const titleX = 218;

        // Slanted "HASIL PERTANDINGAN" ribbon badge
        ctx.save();
        ctx.fillStyle = '#fb7185';
        ctx.beginPath();
        ctx.moveTo(titleX + 6, 44);
        ctx.lineTo(titleX + 206, 44);
        ctx.lineTo(titleX + 198, 70);
        ctx.lineTo(titleX - 2, 70);
        ctx.closePath();
        ctx.fill();
        ctx.fillStyle = '#ffffff';
        ctx.font = '800 12px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText('HASIL PERTANDINGAN', titleX + 14, 57.5);
        ctx.restore();

        // Main League Title
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
        ctx.shadowBlur = 8;
        ctx.shadowOffsetY = 3;
        ctx.fillStyle = '#ffffff';
        ctx.font = '900 46px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillText(fitText(ctx, String(leagueName).toUpperCase(), 475), titleX, 124);
        ctx.restore();

        // Gold match identifier subtitle
        const matchSub = 'LAGA #' + payload.matchNumber + '  ·  RONDE ' + payload.round + (payload.lokasi ? '  ·  ' + String(payload.lokasi).toUpperCase() : '');
        ctx.fillStyle = '#facc15';
        ctx.font = '800 20px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillText(fitText(ctx, matchSub, 520), titleX, 158);

        // Meta pill + rules line
        const pillY = 176;
        const badgeText = 'HASIL RESMI';
        ctx.font = '800 12px system-ui, -apple-system, sans-serif';
        const badgeW = Math.ceil(ctx.measureText(badgeText).width) + 24;
        roundRectPath(ctx, titleX, pillY, badgeW, 28, 14);
        ctx.fillStyle = 'rgba(255, 255, 255, 0.16)';
        ctx.fill();
        ctx.strokeStyle = 'rgba(250, 204, 21, 0.55)';
        ctx.lineWidth = 1.2;
        ctx.stroke();
        ctx.fillStyle = '#fef9c3';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(badgeText, titleX + badgeW / 2, pillY + 14.5);

        const metaText = (season ? 'Musim ' + season + ' · ' : '') + '3 poin menang · 0 poin kalah';
        ctx.fillStyle = '#fecdd3';
        ctx.font = '600 14px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText(fitText(ctx, metaText, 400), titleX + badgeW + 12, pillY + 14.5);

        // 4. Top-Right Partner Logos (SP PLN + SAHATA)
        if (spPlnImg) {
            ctx.save();
            ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
            ctx.shadowBlur = 10;
            drawContainedImage(ctx, spPlnImg, 706, 18, 92, 74, 'center', 'center');
            ctx.restore();

            ctx.fillStyle = '#ffffff';
            ctx.font = '800 10.5px system-ui, -apple-system, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'alphabetic';
            ctx.fillText('DPC SP', 752, 106);
            ctx.fillStyle = '#fecdd3';
            ctx.font = '700 10px system-ui, -apple-system, sans-serif';
            ctx.fillText('UP3 PEMATANGSIANTAR', 752, 119);
        }

        if (sahataImg) {
            ctx.save();
            ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
            ctx.shadowBlur = 10;
            drawContainedImage(ctx, sahataImg, 835, 16, 260, 102, 'left', 'center');
            ctx.restore();
        }

        // 5. Main White Card
        const cardX = 42;
        const cardY = 248;
        const cardW = 1116;
        const cardH = 684;

        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.38)';
        ctx.shadowBlur = 26;
        ctx.shadowOffsetY = 10;
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 20);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.restore();

        ctx.save();
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 20);
        ctx.clip();

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(cardX, cardY, cardW, cardH);

        // Crimson Table-style Header Bar + Gold Right Accent Cell
        const barH = 58;
        ctx.fillStyle = '#7a0b15';
        ctx.fillRect(cardX, cardY, cardW, barH);

        const diffCellW = 210;
        const diffCellX = cardX + cardW - diffCellW;
        const diffGrad = ctx.createLinearGradient(diffCellX, cardY, diffCellX, cardY + barH);
        diffGrad.addColorStop(0, '#fde047');
        diffGrad.addColorStop(1, '#facc15');
        ctx.fillStyle = diffGrad;
        ctx.fillRect(diffCellX, cardY, diffCellW, barH);

        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#ffffff';
        ctx.font = '800 15px system-ui, -apple-system, sans-serif';
        ctx.fillText('SKOR AKHIR PERTANDINGAN', cardX + 28, cardY + barH / 2 + 1);

        ctx.textAlign = 'center';
        ctx.fillStyle = '#1e293b';
        ctx.font = '900 16px system-ui, -apple-system, sans-serif';
        ctx.fillText('SELISIH  Δ ' + diff, diffCellX + diffCellW / 2, cardY + barH / 2 + 1);

        const subX = cardX + 28;
        const subW = cardW - 56;

        // Home Team sub-card
        drawTeamSubCard(ctx, {
            x: subX,
            y: cardY + 86,
            w: subW,
            h: 156,
            label: 'TIM HOME',
            name: payload.home || '',
            players: payload.homePlayers || '',
            score: homeScore,
            isWinner: homeWinner,
        });

        // VS Divider
        const vsY = cardY + 270;
        ctx.fillStyle = '#f1e4e6';
        ctx.fillRect(subX, vsY, subW, 2);
        roundRectPath(ctx, width / 2 - 36, vsY - 17, 72, 34, 17);
        ctx.fillStyle = '#7a0b15';
        ctx.fill();
        ctx.strokeStyle = '#facc15';
        ctx.lineWidth = 1.5;
        ctx.stroke();
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#facc15';
        ctx.font = '900 15px system-ui, -apple-system, sans-serif';
        ctx.fillText('VS', width / 2, vsY + 1);

        // Away Team sub-card
        drawTeamSubCard(ctx, {
            x: subX,
            y: cardY + 298,
            w: subW,
            h: 156,
            label: 'TIM AWAY',
            name: payload.away || '',
            players: payload.awayPlayers || '',
            score: awayScore,
            isWinner: awayWinner,
        });

        // Real Input Date Clarification Box
        const dateBoxY = cardY + 484;
        const dateBoxH = 166;
        roundRectPath(ctx, subX, dateBoxY, subW, dateBoxH, 16);
        ctx.fillStyle = '#fff5f6';
        ctx.fill();
        ctx.strokeStyle = '#f1d5d9';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        ctx.save();
        roundRectPath(ctx, subX, dateBoxY, subW, dateBoxH, 16);
        ctx.clip();
        ctx.fillStyle = '#990d1b';
        ctx.fillRect(subX, dateBoxY, subW, 4);
        ctx.restore();

        ctx.textAlign = 'center';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = '#990d1b';
        ctx.font = '800 14px system-ui, -apple-system, sans-serif';
        ctx.fillText('TANGGAL PERTANDINGAN (INPUT APLIKASI)', width / 2, dateBoxY + 44);

        const mainDateText = (payload.date || '-') + (payload.inputTime ? '  ·  ' + payload.inputTime : '');
        ctx.fillStyle = '#0f172a';
        ctx.font = '900 30px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, mainDateText, subW - 48), width / 2, dateBoxY + 92);

        ctx.fillStyle = '#64748b';
        ctx.font = '600 15px system-ui, -apple-system, sans-serif';
        ctx.fillText('Tanggal pencatatan hasil real pertandingan di aplikasi (bukan tanggal jadwal awal)', width / 2, dateBoxY + 134);

        ctx.restore();

        // Crisp card outer stroke
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 20);
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.3)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        // 6. Decorative Domino Tiles resting above top-right card corner
        if (dominoImg) {
            ctx.save();
            ctx.shadowColor = 'rgba(0, 0, 0, 0.42)';
            ctx.shadowBlur = 16;
            ctx.shadowOffsetY = 6;
            drawContainedImage(ctx, dominoImg, width - 216, 102, 168, 152, 'center', 'bottom');
            ctx.restore();
        }

        // 7. Footer matching Klasemen & Report PNG
        const footerTopY = cardY + cardH + 34;
        const footerLeft = 'Laga #' + payload.matchNumber + ' · Ronde ' + payload.round + (payload.lokasi ? ' · ' + payload.lokasi : '');
        ctx.textBaseline = 'alphabetic';
        ctx.textAlign = 'left';
        ctx.fillStyle = '#fecdd3';
        ctx.font = '700 13.5px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, footerLeft, 580), cardX, footerTopY);

        ctx.fillStyle = 'rgba(254, 205, 211, 0.78)';
        ctx.font = '600 12px system-ui, -apple-system, sans-serif';
        ctx.fillText('★ Menandakan pemenang pertandingan · Δ Selisih poin akhir', cardX, footerTopY + 22);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#ffffff';
        ctx.font = '700 13.5px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, leagueName + ' · 3 Poin Menang · 0 Kalah', 480), cardX + cardW, footerTopY + 4);

        const filename = 'hasil-pertandingan-' + payload.matchNumber + '.png';
        const finish = (message) => {
            if (triggerBtn) triggerBtn.disabled = false;
            if (statusEl) statusEl.textContent = message;
        };

        if (canvas.toBlob) {
            canvas.toBlob((blob) => {
                if (!blob) {
                    finish('Kartu hasil gagal dibuat.');
                    return;
                }

                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = filename;
                document.body.append(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
                finish('Kartu PNG siap dibagikan.');
            }, 'image/png');
        } else {
            const link = document.createElement('a');
            link.href = canvas.toDataURL('image/png');
            link.download = filename;
            document.body.append(link);
            link.click();
            link.remove();
            finish('Kartu PNG siap dibagikan.');
        }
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
