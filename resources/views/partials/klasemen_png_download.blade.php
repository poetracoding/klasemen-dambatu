@php
    $pngRows = [];
    foreach ($klasemen as $k) {
        $tr = $trendMap[$k['id']] ?? null;
        $pngRows[] = [
            'pos' => (int) ($k['pos'] ?? 0),
            'nama_tim' => (string) ($k['nama_tim'] ?? ''),
            'pemain1' => (string) ($k['pemain1'] ?? ''),
            'pemain2' => (string) ($k['pemain2'] ?? ''),
            'mp' => (int) ($k['mp'] ?? 0),
            'w' => (int) ($k['w'] ?? 0),
            'l' => (int) ($k['l'] ?? 0),
            'bm' => (int) ($k['bm'] ?? 0),
            'bk' => (int) ($k['bk'] ?? 0),
            'sb' => (int) ($k['sb'] ?? 0),
            'pts' => (int) ($k['pts'] ?? 0),
            'streak_type' => (string) ($tr['streak_type'] ?? 'N'),
            'streak_count' => (int) ($tr['streak_count'] ?? 0),
            'badge_recent' => !empty($tr['badge_recent']),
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
    const button = document.getElementById('unduh-klasemen-png');
    const status = document.getElementById('unduh-klasemen-status');
    if (!button) return;

    const leagueName = @js($liga->nama_liga ?: 'Liga Dam Batu');
    const season = @js($liga->musim ?? '');
    const leagueStatus = @js($liga->status ?? '');
    const totalMatch = @js((int) ($totalMatch ?? 0));
    const totalSelesai = @js((int) ($totalSelesai ?? 0));
    const updatedLabel = @js($updatedLabel);
    const leagueSlug = @js($leagueSlug);
    const logoUrl = @js($liga->appIconUrl() ?: $defaultLigaLogoUrl);
    const spPlnLogoUrl = @js($spPlnLogoUrl);
    const sahataLogoUrl = @js($sahataLogoUrl);
    const dominoAccentUrl = @js($dominoAccentUrl);
    const rows = @js($pngRows);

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

    function buildFilename() {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        const stamp = d.getFullYear() + pad(d.getMonth() + 1) + pad(d.getDate()) + '-' + pad(d.getHours()) + pad(d.getMinutes());
        return 'klasemen-' + leagueSlug + '-' + stamp + '.png';
    }

    button.addEventListener('click', async () => {
        if (!rows.length) {
            if (status) status.textContent = 'Klasemen belum tersedia.';
            return;
        }

        button.disabled = true;
        if (status) status.textContent = 'Menyiapkan poster klasemen PNG...';

        const [logoImg, spPlnImg, sahataImg, dominoImg] = await Promise.all([
            loadOptionalImage(logoUrl),
            loadOptionalImage(spPlnLogoUrl),
            loadOptionalImage(sahataLogoUrl),
            loadOptionalImage(dominoAccentUrl),
        ]);

        const width = 1200;
        const showChampion = leagueStatus === 'selesai' && rows.length > 0;
        const headerHeight = 248 + (showChampion ? 76 : 0);
        const cardX = 42;
        const cardW = 1116;
        const tableHeaderH = 54;
        const rowH = 66;
        const footerH = 88;
        const cardH = tableHeaderH + (rows.length * rowH);
        const height = headerHeight + cardH + footerH;

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            button.disabled = false;
            if (status) status.textContent = 'Gambar klasemen gagal dibuat.';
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

        // Diagonal geometric overlays for dynamic sports poster feel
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

        // Subtle gold/crimson top accent line
        const topLine = ctx.createLinearGradient(0, 0, width, 0);
        topLine.addColorStop(0, '#dc2626');
        topLine.addColorStop(0.5, '#facc15');
        topLine.addColorStop(1, '#dc2626');
        ctx.fillStyle = topLine;
        ctx.fillRect(0, 0, width, 6);

        // 2. Left Emblem (Uploaded App Logo or Fallback)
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

        // 3. Center-Left Title Block
        const titleX = 218;

        // Slanted "KLASEMEN RESMI" ribbon badge
        ctx.save();
        ctx.fillStyle = '#fb7185';
        ctx.beginPath();
        ctx.moveTo(titleX + 6, 46);
        ctx.lineTo(titleX + 166, 46);
        ctx.lineTo(titleX + 158, 72);
        ctx.lineTo(titleX - 2, 72);
        ctx.closePath();
        ctx.fill();
        ctx.fillStyle = '#ffffff';
        ctx.font = '800 12px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText('KLASEMEN RESMI', titleX + 14, 59.5);
        ctx.restore();

        // Main League Title
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
        ctx.shadowBlur = 8;
        ctx.shadowOffsetY = 3;
        ctx.fillStyle = '#ffffff';
        ctx.font = '900 48px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillText(fitText(ctx, String(leagueName).toUpperCase(), 475), titleX, 126);
        ctx.restore();

        // Subtitle: MUSIM + 3 poin menang · 0 poin kalah
        let subCursorX = titleX;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        if (season) {
            const seasonText = 'MUSIM ' + String(season).toUpperCase();
            ctx.fillStyle = '#facc15';
            ctx.font = '800 17px system-ui, -apple-system, sans-serif';
            ctx.fillText(seasonText, subCursorX, 158);
            subCursorX += ctx.measureText(seasonText).width + 14;
        }
        ctx.fillStyle = '#fecdd3';
        ctx.font = '600 15px system-ui, -apple-system, sans-serif';
        ctx.fillText('3 poin menang · 0 poin kalah', subCursorX, 158);

        // Progress bar + laga selesai counter
        if (totalMatch > 0) {
            const barX = titleX;
            const barY = 182;
            const barW = 264;
            const barH = 7;
            const ratio = Math.max(0, Math.min(1, totalSelesai / totalMatch));

            roundRectPath(ctx, barX, barY, barW, barH, 4);
            ctx.fillStyle = 'rgba(255, 255, 255, 0.2)';
            ctx.fill();

            if (ratio > 0) {
                const fillW = Math.max(10, Math.round(barW * ratio));
                const barGrad = ctx.createLinearGradient(barX, barY, barX + fillW, barY);
                barGrad.addColorStop(0, '#facc15');
                barGrad.addColorStop(1, '#fb7185');
                roundRectPath(ctx, barX, barY, fillW, barH, 4);
                ctx.fillStyle = barGrad;
                ctx.fill();
            }

            ctx.fillStyle = '#ffffff';
            ctx.font = '700 14px system-ui, -apple-system, sans-serif';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.fillText(totalSelesai + ' / ' + totalMatch + ' laga selesai', barX + barW + 14, barY + barH / 2);
        }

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

        // Optional Champion Banner when league finished
        if (showChampion) {
            const winner = rows[0];
            const champY = 228;
            const champGrad = ctx.createLinearGradient(cardX, champY, cardX + cardW, champY);
            champGrad.addColorStop(0, '#fde047');
            champGrad.addColorStop(1, '#f59e0b');
            roundRectPath(ctx, cardX, champY, cardW, 64, 14);
            ctx.fillStyle = champGrad;
            ctx.fill();

            ctx.textAlign = 'left';
            ctx.textBaseline = 'alphabetic';
            ctx.fillStyle = '#78350f';
            ctx.font = '800 12px system-ui, -apple-system, sans-serif';
            ctx.fillText('JUARA LIGA DAM BATU', cardX + 22, champY + 23);

            ctx.fillStyle = '#0f172a';
            ctx.font = '900 22px system-ui, -apple-system, sans-serif';
            const champLabel = winner.nama_tim + ' (' + winner.pemain1 + ' & ' + winner.pemain2 + ')';
            ctx.fillText(fitText(ctx, champLabel, cardW - 240), cardX + 22, champY + 49);

            ctx.textAlign = 'right';
            ctx.font = '900 19px system-ui, -apple-system, sans-serif';
            const sbSigned = (winner.sb > 0 ? '+' : '') + winner.sb;
            ctx.fillText(winner.pts + ' PTS  (' + sbSigned + ')', cardX + cardW - 22, champY + 42);
        }

        // 5. Table Card Container
        const cardY = headerHeight;
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.38)';
        ctx.shadowBlur = 24;
        ctx.shadowOffsetY = 10;
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 18);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.restore();

        ctx.save();
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 18);
        ctx.clip();

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(cardX, cardY, cardW, cardH);

        const cols = [
            { key: 'pos', label: 'POS', w: 78, align: 'center' },
            { key: 'tim', label: 'TIM & PEMAIN', w: 462, align: 'left' },
            { key: 'mp', label: 'MP', w: 72, align: 'center' },
            { key: 'w', label: 'W', w: 68, align: 'center' },
            { key: 'l', label: 'L', w: 68, align: 'center' },
            { key: 'bm', label: '+', w: 82, align: 'center' },
            { key: 'bk', label: '-', w: 82, align: 'center' },
            { key: 'sb', label: 'Δ', w: 90, align: 'center' },
            { key: 'pts', label: 'PTS', w: 114, align: 'center', isPts: true },
        ];

        // Crimson Table Header + Gold PTS Cell
        ctx.fillStyle = '#7a0b15';
        ctx.fillRect(cardX, cardY, cardW, tableHeaderH);
        let colX = cardX;
        cols.forEach((col) => {
            if (col.isPts) {
                const ptsHeadGrad = ctx.createLinearGradient(colX, cardY, colX, cardY + tableHeaderH);
                ptsHeadGrad.addColorStop(0, '#fde047');
                ptsHeadGrad.addColorStop(1, '#facc15');
                ctx.fillStyle = ptsHeadGrad;
                ctx.fillRect(colX, cardY, col.w, tableHeaderH);
            }
            ctx.fillStyle = col.isPts ? '#1e293b' : '#ffffff';
            ctx.font = '800 14px system-ui, -apple-system, sans-serif';
            ctx.textBaseline = 'middle';
            if (col.align === 'left') {
                ctx.textAlign = 'left';
                ctx.fillText(col.label, colX + 18, cardY + tableHeaderH / 2 + 1);
            } else {
                ctx.textAlign = 'center';
                ctx.fillText(col.label, colX + col.w / 2, cardY + tableHeaderH / 2 + 1);
            }
            colX += col.w;
        });

        // Rows
        rows.forEach((row, index) => {
            const ry = cardY + tableHeaderH + index * rowH;
            const isLeader = row.pos === 1 && row.mp > 0;
            ctx.fillStyle = isLeader ? '#fef9c3' : (index % 2 === 1 ? '#fff5f6' : '#ffffff');
            ctx.fillRect(cardX, ry, cardW, rowH);

            // Divider
            if (index > 0) {
                ctx.fillStyle = '#f1e4e6';
                ctx.fillRect(cardX, ry, cardW, 1);
            }

            // PTS column highlight
            const ptsColX = cardX + cardW - 114;
            ctx.fillStyle = isLeader ? '#fef08a' : (index % 2 === 1 ? '#fceef0' : '#f8fafc');
            ctx.fillRect(ptsColX, ry + (index > 0 ? 1 : 0), 114, rowH - (index > 0 ? 1 : 0));

            let x = cardX;
            // POS badge (slanted/clean like reference poster)
            const posCenterX = x + 39;
            const posCenterY = ry + rowH / 2;
            if (row.pos >= 1 && row.pos <= 3) {
                const badgeBg = row.pos === 1 ? '#facc15' : (row.pos === 2 ? '#dbeafe' : '#ffedd5');
                const badgeText = row.pos === 1 ? '#422006' : (row.pos === 2 ? '#1e40af' : '#9a3412');
                ctx.save();
                ctx.fillStyle = badgeBg;
                ctx.beginPath();
                ctx.moveTo(posCenterX - 15, posCenterY - 17);
                ctx.lineTo(posCenterX + 19, posCenterY - 17);
                ctx.lineTo(posCenterX + 15, posCenterY + 17);
                ctx.lineTo(posCenterX - 19, posCenterY + 17);
                ctx.closePath();
                ctx.fill();
                ctx.restore();

                ctx.fillStyle = badgeText;
                ctx.font = '900 16px system-ui, -apple-system, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(String(row.pos), posCenterX, posCenterY + 1);
            } else {
                ctx.fillStyle = '#334155';
                ctx.font = '800 15px system-ui, -apple-system, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(String(row.pos), posCenterX, posCenterY + 1);
            }
            x += 78;

            // TIM & PEMAIN
            const timStartX = x + 18;
            const timMaxArea = 462 - 30;
            const showStreak = row.badge_recent && row.streak_count >= 2 && (row.streak_type === 'W' || row.streak_type === 'L');
            const badges = [];
            if (showStreak) {
                badges.push({
                    text: (row.streak_type === 'W' ? '▲ ' : '▼ ') + row.streak_count + (row.streak_type === 'W' ? 'M' : 'K'),
                    bg: row.streak_type === 'W' ? '#dcfce7' : '#ffe4e6',
                    border: row.streak_type === 'W' ? '#86efac' : '#fda4af',
                    color: row.streak_type === 'W' ? '#15803d' : '#be123c',
                });
            }

            let reservedBadgesW = 0;
            ctx.font = '800 11px system-ui, -apple-system, sans-serif';
            badges.forEach((b) => {
                reservedBadgesW += Math.ceil(ctx.measureText(b.text).width) + 22;
            });

            ctx.font = '900 17px system-ui, -apple-system, sans-serif';
            const teamNameText = fitText(ctx, String(row.nama_tim).toUpperCase(), Math.max(150, timMaxArea - reservedBadgesW));
            ctx.fillStyle = '#0f172a';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'alphabetic';
            ctx.fillText(teamNameText, timStartX, ry + 29);

            let badgeCursorX = timStartX + Math.ceil(ctx.measureText(teamNameText).width) + 10;
            badges.forEach((b) => {
                ctx.font = '800 11px system-ui, -apple-system, sans-serif';
                const bw = Math.ceil(ctx.measureText(b.text).width) + 14;
                roundRectPath(ctx, badgeCursorX, ry + 13, bw, 20, 6);
                ctx.fillStyle = b.bg;
                ctx.fill();
                ctx.strokeStyle = b.border;
                ctx.lineWidth = 1;
                ctx.stroke();
                ctx.fillStyle = b.color;
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.fillText(b.text, badgeCursorX + 7, ry + 23.5);
                badgeCursorX += bw + 6;
            });

            const playersText = [row.pemain1, row.pemain2].filter(Boolean).join(' & ').toUpperCase();
            if (playersText) {
                ctx.font = '600 11.5px system-ui, -apple-system, sans-serif';
                ctx.fillStyle = '#64748b';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'alphabetic';
                ctx.fillText(fitText(ctx, playersText, timMaxArea), timStartX, ry + 49);
            }
            x += 462;

            // Numeric stats
            const stats = [
                { val: String(row.mp), w: 72, color: '#1e293b', font: '700 16px system-ui, -apple-system, sans-serif' },
                { val: String(row.w), w: 68, color: '#15803d', font: '800 16px system-ui, -apple-system, sans-serif' },
                { val: String(row.l), w: 68, color: '#dc2626', font: '700 16px system-ui, -apple-system, sans-serif' },
                { val: String(row.bm), w: 82, color: '#15803d', font: '800 16px system-ui, -apple-system, sans-serif' },
                { val: String(row.bk), w: 82, color: '#dc2626', font: '800 16px system-ui, -apple-system, sans-serif' },
                {
                    val: (row.sb > 0 ? '+' : '') + row.sb,
                    w: 90,
                    color: row.sb > 0 ? '#15803d' : (row.sb < 0 ? '#dc2626' : '#64748b'),
                    font: '800 16px system-ui, -apple-system, sans-serif',
                },
                { val: String(row.pts), w: 114, color: '#0f172a', font: '900 22px system-ui, -apple-system, sans-serif' },
            ];

            stats.forEach((st) => {
                ctx.fillStyle = st.color;
                ctx.font = st.font;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(st.val, x + st.w / 2, ry + rowH / 2 + 1);
                x += st.w;
            });
        });

        ctx.restore();

        // Crisp card outer stroke
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 18);
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.35)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        // 6. Decorative 2 Dominoes Illustration (top-right accent resting cleanly above PTS column)
        if (dominoImg) {
            ctx.save();
            ctx.shadowColor = 'rgba(0, 0, 0, 0.42)';
            ctx.shadowBlur = 16;
            ctx.shadowOffsetY = 6;
            drawContainedImage(ctx, dominoImg, width - 216, 102, 168, 152, 'center', 'bottom');
            ctx.restore();
        }

        // 7. Footer
        const footerTopY = cardY + cardH + 34;
        ctx.textBaseline = 'alphabetic';
        ctx.textAlign = 'left';

        const tiePrefix = 'Urutan tiebreaker:  ';
        ctx.font = '600 13px system-ui, -apple-system, sans-serif';
        ctx.fillStyle = '#fda4af';
        ctx.fillText(tiePrefix, cardX, footerTopY);
        const tiePrefixW = ctx.measureText(tiePrefix).width;

        ctx.font = '800 13px system-ui, -apple-system, sans-serif';
        ctx.fillStyle = '#ffffff';
        ctx.fillText('PTS → W → Δ → (+) → H2H', cardX + tiePrefixW, footerTopY);

        ctx.font = '500 12px system-ui, -apple-system, sans-serif';
        ctx.fillStyle = 'rgba(255, 228, 230, 0.78)';
        ctx.fillText('MP Main · W Menang · L Kalah · Δ Selisih · PTS Poin', cardX, footerTopY + 22);

        ctx.textAlign = 'right';
        ctx.font = '600 13.5px system-ui, -apple-system, sans-serif';
        ctx.fillStyle = '#fecdd3';
        ctx.fillText('Diperbarui ' + updatedLabel, cardX + cardW, footerTopY + 4);

        canvas.toBlob((blob) => {
            button.disabled = false;
            if (!blob) {
                if (status) status.textContent = 'Gambar klasemen gagal dibuat.';
                return;
            }

            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = buildFilename();
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            if (status) status.textContent = 'Poster klasemen PNG berhasil diunduh.';
        }, 'image/png');
    });
})();
</script>
