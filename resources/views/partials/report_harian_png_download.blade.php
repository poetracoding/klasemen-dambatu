@php
    $dailyPngGroups = [];
    foreach ($matchesByUpdateDate as $ymd => $dayMatches) {
        $items = [];
        foreach ($dayMatches as $m) {
            $homeName = (string) ($m->homeTeam?->nama_tim ?? ('Tim #' . $m->tim_home));
            $awayName = (string) ($m->awayTeam?->nama_tim ?? ('Tim #' . $m->tim_away));
            $homePlayers = \App\Services\TournamentService::pemainLabel($m->homeTeam?->pemain1, $m->homeTeam?->pemain2, false);
            $awayPlayers = \App\Services\TournamentService::pemainLabel($m->awayTeam?->pemain1, $m->awayTeam?->pemain2, false);
            $isHomeWinner = (int) $m->pemenang_id === (int) $m->tim_home;
            $isAwayWinner = (int) $m->pemenang_id === (int) $m->tim_away;
            $winnerName = (string) ($m->pemenang?->nama_tim ?? '');
            $winnerPlayers = $isHomeWinner ? $homePlayers : ($isAwayWinner ? $awayPlayers : '');

            $items[] = [
                'nomor' => (int) $m->nomor_pertandingan,
                'ronde' => (int) $m->ronde,
                'lokasi' => (string) ($m->lokasi ?: '-'),
                'time_wib' => $m->updated_at ? ($m->updated_at->format('H:i') . ' WIB') : '-',
                'date_short' => $m->updated_at ? $m->updated_at->format('d/m/Y') : '-',
                'home_name' => $homeName,
                'home_players' => $homePlayers,
                'away_name' => $awayName,
                'away_players' => $awayPlayers,
                'skor_home' => (int) $m->skor_home,
                'skor_away' => (int) $m->skor_away,
                'selisih' => abs((int) $m->skor_home - (int) $m->skor_away),
                'is_home_winner' => $isHomeWinner,
                'is_away_winner' => $isAwayWinner,
                'winner_name' => $winnerName,
                'winner_players' => $winnerPlayers,
            ];
        }

        $dailyPngGroups[$ymd] = [
            'ymd' => (string) $ymd,
            'tanggal_label' => \App\Http\Controllers\Admin\ReportController::formatTanggalId((string) $ymd),
            'count' => count($items),
            'matches' => $items,
        ];
    }

    $leagueSlug = \Illuminate\Support\Str::slug($liga->nama_liga ?: 'liga') ?: 'liga';
    $updatedLabel = now()->locale('id')->translatedFormat('d M Y, H.i') . ' WIB';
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
    const buttons = document.querySelectorAll('[data-download-daily-report-png]');
    if (!buttons.length) return;

    const statusEl = document.getElementById('admin-match-png-status');
    const dailyGroups = @js($dailyPngGroups);
    const leagueName = @js($liga->nama_liga ?: 'Liga Dam Batu');
    const season = @js($liga->musim ?? '');
    const selectedTeamName = @js($selectedTim?->nama_tim ?? '');
    const leagueSlug = @js($leagueSlug);
    const updatedLabel = @js($updatedLabel);
    const logoUrl = @js($liga->appIconUrl() ?: $defaultLigaLogoUrl);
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

    let cachedAssetsPromise = null;
    function getPosterAssets() {
        if (!cachedAssetsPromise) {
            cachedAssetsPromise = Promise.all([
                loadOptionalImage(logoUrl),
                loadOptionalImage(spPlnLogoUrl),
                loadOptionalImage(sahataLogoUrl),
                loadOptionalImage(dominoAccentUrl),
            ]);
        }
        return cachedAssetsPromise;
    }

    async function exportDailyReportPng(ymd, button) {
        const group = dailyGroups[ymd];
        if (!group || !group.matches || !group.matches.length) {
            if (statusEl) statusEl.textContent = 'Tidak ada data pertandingan untuk tanggal tersebut.';
            return;
        }

        const labelSpan = button.querySelector('span');
        const originalLabel = labelSpan ? labelSpan.textContent : '';
        button.disabled = true;
        if (labelSpan) labelSpan.textContent = 'Menyiapkan...';
        if (statusEl) statusEl.textContent = 'Menyiapkan poster rekap harian PNG...';

        const [logoImg, spPlnImg, sahataImg, dominoImg] = await getPosterAssets();

        const width = 1320;
        const headerHeight = 248;
        const cardX = 42;
        const cardW = width - (cardX * 2); // 1236
        const tableHeaderH = 54;
        const rowH = 78;
        const footerH = 82;
        const cardH = tableHeaderH + (group.matches.length * rowH);
        const height = headerHeight + cardH + footerH;

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            button.disabled = false;
            if (labelSpan) labelSpan.textContent = originalLabel;
            if (statusEl) statusEl.textContent = 'Gagal membuat kanvas PNG.';
            return;
        }

        // 1. Deep Crimson Esports Background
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
        ctx.lineTo(520, 0);
        ctx.lineTo(310, 320);
        ctx.lineTo(0, 320);
        ctx.closePath();
        ctx.fill();

        ctx.fillStyle = 'rgba(0, 0, 0, 0.22)';
        ctx.beginPath();
        ctx.moveTo(700, 0);
        ctx.lineTo(1030, 0);
        ctx.lineTo(870, 290);
        ctx.lineTo(540, 290);
        ctx.closePath();
        ctx.fill();

        // Halftone dot matrix on top-right
        ctx.fillStyle = 'rgba(255, 255, 255, 0.08)';
        for (let gx = width - 310; gx < width - 16; gx += 16) {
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

        // Slanted "REKAP HASIL HARIAN" ribbon badge
        ctx.save();
        ctx.fillStyle = '#fb7185';
        ctx.beginPath();
        ctx.moveTo(titleX + 6, 42);
        ctx.lineTo(titleX + 204, 42);
        ctx.lineTo(titleX + 196, 68);
        ctx.lineTo(titleX - 2, 68);
        ctx.closePath();
        ctx.fill();
        ctx.fillStyle = '#ffffff';
        ctx.font = '800 12px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText('REKAP HASIL HARIAN', titleX + 14, 55.5);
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
        ctx.fillText(fitText(ctx, String(leagueName).toUpperCase(), 540), titleX, 120);
        ctx.restore();

        // Highlighted Date Line
        ctx.fillStyle = '#facc15';
        ctx.font = '800 22px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillText(fitText(ctx, String(group.tanggal_label).toUpperCase(), 560), titleX, 156);

        // Meta Pills Row (Match Count + Season + Optional Team Filter)
        let metaX = titleX;
        const pillY = 172;
        const countLabel = group.count + ' PERTANDINGAN';
        ctx.font = '800 12px system-ui, -apple-system, sans-serif';
        const countW = Math.ceil(ctx.measureText(countLabel).width) + 24;
        roundRectPath(ctx, metaX, pillY, countW, 28, 14);
        ctx.fillStyle = 'rgba(255, 255, 255, 0.16)';
        ctx.fill();
        ctx.strokeStyle = 'rgba(250, 204, 21, 0.55)';
        ctx.lineWidth = 1.2;
        ctx.stroke();
        ctx.fillStyle = '#fef9c3';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(countLabel, metaX + countW / 2, pillY + 14.5);
        metaX += countW + 12;

        const extraParts = [];
        if (season) extraParts.push('Musim ' + season);
        if (selectedTeamName) extraParts.push('Filter: ' + selectedTeamName);
        if (extraParts.length) {
            ctx.fillStyle = '#fecdd3';
            ctx.font = '600 14px system-ui, -apple-system, sans-serif';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.fillText(fitText(ctx, extraParts.join(' · '), 420), metaX, pillY + 14.5);
        }

        // 4. Top-Right Partner Logos (SP PLN + SAHATA)
        if (spPlnImg) {
            ctx.save();
            ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
            ctx.shadowBlur = 10;
            drawContainedImage(ctx, spPlnImg, width - 494, 18, 92, 74, 'center', 'center');
            ctx.restore();

            ctx.fillStyle = '#ffffff';
            ctx.font = '800 10.5px system-ui, -apple-system, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'alphabetic';
            ctx.fillText('DPC SP', width - 448, 106);
            ctx.fillStyle = '#fecdd3';
            ctx.font = '700 10px system-ui, -apple-system, sans-serif';
            ctx.fillText('UP3 PEMATANGSIANTAR', width - 448, 119);
        }

        if (sahataImg) {
            ctx.save();
            ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
            ctx.shadowBlur = 10;
            drawContainedImage(ctx, sahataImg, width - 365, 16, 260, 102, 'left', 'center');
            ctx.restore();
        }

        // 5. White Table Card
        const cardY = headerHeight;
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.38)';
        ctx.shadowBlur = 28;
        ctx.shadowOffsetY = 12;
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 20);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.restore();

        // Clip inside rounded card
        ctx.save();
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 20);
        ctx.clip();

        // Table Header Bar
        ctx.fillStyle = '#7a0b15';
        ctx.fillRect(cardX, cardY, cardW, tableHeaderH);

        // Column X Anchors inside card (cardX = 42, cardW = 1236)
        const colMatchX = cardX + 22;
        const colTimeX = cardX + 148;
        const colHomeX = cardX + 276;
        const colScoreCenter = cardX + 610;
        const colAwayX = cardX + 686;
        const colWinX = cardX + 992;

        ctx.fillStyle = '#ffffff';
        ctx.font = '800 12.5px system-ui, -apple-system, sans-serif';
        ctx.textBaseline = 'middle';
        const thY = cardY + tableHeaderH / 2 + 1;

        ctx.textAlign = 'left';
        ctx.fillText('MATCH', colMatchX, thY);
        ctx.fillText('UPDATE (WIB)', colTimeX, thY);
        ctx.fillText('TIM HOME & PEMAIN', colHomeX, thY);
        ctx.textAlign = 'center';
        ctx.fillText('SKOR', colScoreCenter, thY);
        ctx.textAlign = 'left';
        ctx.fillText('TIM AWAY & PEMAIN', colAwayX, thY);
        ctx.fillText('PEMENANG', colWinX, thY);

        // Rows
        group.matches.forEach((m, idx) => {
            const rowY = cardY + tableHeaderH + (idx * rowH);
            const rowMidY = rowY + rowH / 2;

            // Zebra striping
            ctx.fillStyle = idx % 2 === 1 ? '#fff5f6' : '#ffffff';
            ctx.fillRect(cardX, rowY, cardW, rowH);

            // Row divider
            if (idx > 0) {
                ctx.fillStyle = '#f1f5f9';
                ctx.fillRect(cardX, rowY, cardW, 1);
            }

            // 1. MATCH
            ctx.textAlign = 'left';
            ctx.textBaseline = 'alphabetic';
            ctx.fillStyle = '#0f172a';
            ctx.font = '800 15px ui-monospace, SFMono-Regular, Menlo, monospace';
            ctx.fillText('#' + m.nomor, colMatchX, rowY + 34);

            ctx.fillStyle = '#64748b';
            ctx.font = '600 11.5px system-ui, -apple-system, sans-serif';
            ctx.fillText(fitText(ctx, 'Ronde ' + m.ronde + ' · ' + m.lokasi, 118), colMatchX, rowY + 54);

            // 2. UPDATE (WIB)
            ctx.fillStyle = '#1e293b';
            ctx.font = '700 13.5px ui-monospace, SFMono-Regular, Menlo, monospace';
            ctx.fillText(m.time_wib, colTimeX, rowY + 34);

            ctx.fillStyle = '#94a3b8';
            ctx.font = '600 11.5px ui-monospace, SFMono-Regular, Menlo, monospace';
            ctx.fillText(m.date_short, colTimeX, rowY + 54);

            // 3. TIM HOME & PEMAIN
            ctx.fillStyle = m.is_home_winner ? '#047857' : '#0f172a';
            ctx.font = '800 16px system-ui, -apple-system, sans-serif';
            const homeDisplay = (m.is_home_winner ? '★ ' : '') + String(m.home_name).toUpperCase();
            ctx.fillText(fitText(ctx, homeDisplay, 266), colHomeX, rowY + 34);

            if (m.home_players) {
                ctx.fillStyle = '#64748b';
                ctx.font = '600 11.5px system-ui, -apple-system, sans-serif';
                ctx.fillText(fitText(ctx, String(m.home_players).toUpperCase(), 266), colHomeX, rowY + 54);
            }

            // 4. SKOR BADGE + DELTA
            const scoreW = 104;
            const scoreH = 34;
            const scoreX = colScoreCenter - scoreW / 2;
            const scoreY = rowY + 14;
            roundRectPath(ctx, scoreX, scoreY, scoreW, scoreH, 10);
            ctx.fillStyle = '#f8fafc';
            ctx.fill();
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1.4;
            ctx.stroke();

            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#0f172a';
            ctx.font = '900 17px ui-monospace, SFMono-Regular, Menlo, monospace';
            ctx.fillText(m.skor_home + ' - ' + m.skor_away, colScoreCenter, scoreY + scoreH / 2 + 1);

            ctx.fillStyle = '#64748b';
            ctx.font = '700 11px ui-monospace, SFMono-Regular, Menlo, monospace';
            ctx.fillText('Δ ' + m.selisih, colScoreCenter, rowY + 62);

            // 5. TIM AWAY & PEMAIN
            ctx.textAlign = 'left';
            ctx.textBaseline = 'alphabetic';
            ctx.fillStyle = m.is_away_winner ? '#047857' : '#0f172a';
            ctx.font = '800 16px system-ui, -apple-system, sans-serif';
            const awayDisplay = (m.is_away_winner ? '★ ' : '') + String(m.away_name).toUpperCase();
            ctx.fillText(fitText(ctx, awayDisplay, 286), colAwayX, rowY + 34);

            if (m.away_players) {
                ctx.fillStyle = '#64748b';
                ctx.font = '600 11.5px system-ui, -apple-system, sans-serif';
                ctx.fillText(fitText(ctx, String(m.away_players).toUpperCase(), 286), colAwayX, rowY + 54);
            }

            // 6. PEMENANG
            if (m.winner_name) {
                const winText = '✓ ' + String(m.winner_name).toUpperCase();
                ctx.font = '800 12px system-ui, -apple-system, sans-serif';
                const fittedWin = fitText(ctx, winText, 244);
                const pillW = Math.min(262, Math.ceil(ctx.measureText(fittedWin).width) + 22);
                const pillH = 26;
                const pillTop = rowY + 14;

                roundRectPath(ctx, colWinX, pillTop, pillW, pillH, 13);
                ctx.fillStyle = '#ecfdf5';
                ctx.fill();
                ctx.strokeStyle = '#a7f3d0';
                ctx.lineWidth = 1.2;
                ctx.stroke();

                ctx.fillStyle = '#047857';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.fillText(fittedWin, colWinX + 11, pillTop + pillH / 2 + 0.5);

                if (m.winner_players) {
                    ctx.fillStyle = '#64748b';
                    ctx.font = '600 11px system-ui, -apple-system, sans-serif';
                    ctx.textBaseline = 'alphabetic';
                    ctx.fillText(fitText(ctx, String(m.winner_players).toUpperCase(), 262), colWinX + 4, rowY + 58);
                }
            } else {
                ctx.fillStyle = '#94a3b8';
                ctx.font = '600 13px system-ui, -apple-system, sans-serif';
                ctx.textBaseline = 'middle';
                ctx.fillText('-', colWinX, rowMidY);
            }
        });

        ctx.restore();

        // Subtle card outer border
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 20);
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.25)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        // Decorative Domino Tiles overlapping top-right corner of the table card
        if (dominoImg) {
            ctx.save();
            ctx.shadowColor = 'rgba(0, 0, 0, 0.42)';
            ctx.shadowBlur = 18;
            ctx.shadowOffsetY = 8;
            drawContainedImage(ctx, dominoImg, width - 210, 108, 178, 160, 'center', 'center');
            ctx.restore();
        }

        // 6. Footer
        const footY = cardY + cardH + 34;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = '#fecdd3';
        ctx.font = '700 13px system-ui, -apple-system, sans-serif';
        ctx.fillText('Rekap resmi hasil pertandingan harian · Urutan berdasarkan waktu update (WIB)', cardX, footY);

        ctx.fillStyle = 'rgba(254, 205, 211, 0.72)';
        ctx.font = '600 12px system-ui, -apple-system, sans-serif';
        ctx.fillText('★ Menandakan pemenang pertandingan · Δ Selisih poin akhir', cardX, footY + 22);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#ffffff';
        ctx.font = '700 13px system-ui, -apple-system, sans-serif';
        ctx.fillText('Diperbarui ' + updatedLabel, cardX + cardW, footY + 4);

        const safeDate = String(ymd).replace(/[^0-9]/g, '') || 'harian';
        const filename = 'rekap-harian-' + leagueSlug + '-' + safeDate + '.png';

        const finish = (message) => {
            button.disabled = false;
            if (labelSpan) labelSpan.textContent = originalLabel;
            if (statusEl) statusEl.textContent = message;
        };

        if (canvas.toBlob) {
            canvas.toBlob((blob) => {
                if (!blob) {
                    finish('Gagal menghasilkan file PNG.');
                    return;
                }
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
                finish('Poster rekap harian PNG berhasil diunduh (' + group.tanggal_label + ').');
            }, 'image/png');
        } else {
            const link = document.createElement('a');
            link.href = canvas.toDataURL('image/png');
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            finish('Poster rekap harian PNG berhasil diunduh (' + group.tanggal_label + ').');
        }
    }

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const ymd = button.getAttribute('data-download-daily-report-png');
            if (!ymd) return;
            exportDailyReportPng(ymd, button);
        });
    });
})();
</script>
