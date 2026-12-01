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
    $updatedLabel = now()->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';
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
    const logoUrl = @js($liga->appIconUrl());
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

    function drawPill(ctx, x, y, text, bg, border, color, font) {
        ctx.font = font || '700 13px system-ui, -apple-system, sans-serif';
        const padX = 11;
        const height = 26;
        const width = Math.ceil(ctx.measureText(text).width) + padX * 2;
        roundRectPath(ctx, x, y, width, height, 13);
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
        const logoImg = await loadOptionalImage(logoUrl);

        const width = 1200;
        const showChampion = leagueStatus === 'selesai' && rows.length > 0;
        const headerHeight = 210 + (showChampion ? 76 : 0);
        const cardX = 44;
        const cardW = 1112;
        const tableHeaderH = 56;
        const rowH = 68;
        const footerH = 76;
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

        // Background
        const bgGrad = ctx.createLinearGradient(0, 0, width, height);
        bgGrad.addColorStop(0, '#0f172a');
        bgGrad.addColorStop(0.45, '#1e1b4b');
        bgGrad.addColorStop(1, '#172554');
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, width, height);

        // Top accent bar
        const accentGrad = ctx.createLinearGradient(0, 0, width, 0);
        accentGrad.addColorStop(0, '#4f46e5');
        accentGrad.addColorStop(1, '#f59e0b');
        ctx.fillStyle = accentGrad;
        ctx.fillRect(0, 0, width, 10);

        // Header badges
        drawPill(ctx, 44, 38, 'KLASEMEN RESMI', 'rgba(99, 102, 241, 0.25)', 'rgba(165, 180, 252, 0.45)', '#e0e7ff', '800 13px system-ui, -apple-system, sans-serif');
        if (totalMatch > 0) {
            const progText = totalSelesai + ' / ' + totalMatch + ' Laga Selesai';
            ctx.font = '700 13px system-ui, -apple-system, sans-serif';
            const progW = Math.ceil(ctx.measureText(progText).width) + 22;
            drawPill(ctx, width - 44 - progW, 38, progText, 'rgba(16, 185, 129, 0.2)', 'rgba(110, 231, 183, 0.4)', '#a7f3d0', '700 13px system-ui, -apple-system, sans-serif');
        }

        // Title & subtitle (+ optional uploaded logo)
        let titleX = 44;
        if (logoImg) {
            drawLogoBox(ctx, logoImg, 44, 82, 72, 16);
            titleX = 132;
        }
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = '#ffffff';
        ctx.font = '800 40px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, String(leagueName).toUpperCase(), width - titleX - 44), titleX, 120);

        const subtitleParts = [];
        if (season) subtitleParts.push('Musim ' + season);
        subtitleParts.push('3 Poin Menang');
        subtitleParts.push('0 Kalah');
        ctx.fillStyle = '#cbd5e1';
        ctx.font = '600 18px system-ui, -apple-system, sans-serif';
        ctx.fillText(fitText(ctx, subtitleParts.join('  ·  '), width - titleX - 44), titleX, 154);

        // Champion banner when league finished
        if (showChampion) {
            const winner = rows[0];
            const champY = 186;
            const champGrad = ctx.createLinearGradient(44, champY, width - 44, champY);
            champGrad.addColorStop(0, '#fbbf24');
            champGrad.addColorStop(1, '#f59e0b');
            roundRectPath(ctx, 44, champY, cardW, 66, 14);
            ctx.fillStyle = champGrad;
            ctx.fill();

            ctx.textAlign = 'left';
            ctx.fillStyle = '#78350f';
            ctx.font = '800 12px system-ui, -apple-system, sans-serif';
            ctx.fillText('JUARA LIGA DAM BATU', 66, champY + 23);

            ctx.fillStyle = '#0f172a';
            ctx.font = '800 22px system-ui, -apple-system, sans-serif';
            const champLabel = winner.nama_tim + ' (' + winner.pemain1 + ' & ' + winner.pemain2 + ')';
            ctx.fillText(fitText(ctx, champLabel, cardW - 240), 66, champY + 49);

            ctx.textAlign = 'right';
            ctx.font = '800 18px system-ui, -apple-system, sans-serif';
            const sbSigned = (winner.sb > 0 ? '+' : '') + winner.sb;
            ctx.fillText(winner.pts + ' PTS  (' + sbSigned + ')', width - 66, champY + 42);
        }

        // Table card container with rounded clip
        const cardY = headerHeight;
        ctx.save();
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 18);
        ctx.clip();

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(cardX, cardY, cardW, cardH);

        const cols = [
            { key: 'pos', label: 'POS', w: 78, align: 'center' },
            { key: 'tim', label: 'TIM & PEMAIN', w: 458, align: 'left' },
            { key: 'mp', label: 'MP', w: 74, align: 'center' },
            { key: 'w', label: 'W', w: 70, align: 'center' },
            { key: 'l', label: 'L', w: 70, align: 'center' },
            { key: 'bm', label: '+', w: 82, align: 'center', color: '#6ee7b7' },
            { key: 'bk', label: '-', w: 82, align: 'center', color: '#fda4af' },
            { key: 'sb', label: 'Δ', w: 88, align: 'center' },
            { key: 'pts', label: 'PTS', w: 110, align: 'center', isPts: true },
        ];

        // Table header
        ctx.fillStyle = '#1e293b';
        ctx.fillRect(cardX, cardY, cardW, tableHeaderH);
        let colX = cardX;
        cols.forEach((col) => {
            if (col.isPts) {
                ctx.fillStyle = '#312e81';
                ctx.fillRect(colX, cardY, col.w, tableHeaderH);
            }
            ctx.fillStyle = col.color || '#e2e8f0';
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
            ctx.fillStyle = isLeader ? '#fffbeb' : (index % 2 === 1 ? '#f8fafc' : '#ffffff');
            ctx.fillRect(cardX, ry, cardW, rowH);

            if (isLeader) {
                ctx.fillStyle = '#f59e0b';
                ctx.fillRect(cardX, ry, 5, rowH);
            }

            // Divider
            if (index > 0) {
                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(cardX, ry, cardW, 1);
            }

            // PTS column background
            const ptsColX = cardX + cardW - 110;
            ctx.fillStyle = isLeader ? '#fef3c7' : '#f1f5f9';
            ctx.fillRect(ptsColX, ry + (index > 0 ? 1 : 0), 110, rowH - (index > 0 ? 1 : 0));

            let x = cardX;
            // POS
            const posCenterX = x + 39;
            const posCenterY = ry + rowH / 2;
            if (row.pos >= 1 && row.pos <= 3) {
                const badgeBg = row.pos === 1 ? '#fef3c7' : (row.pos === 2 ? '#e2e8f0' : '#ffedd5');
                const badgeText = row.pos === 1 ? '#92400e' : (row.pos === 2 ? '#334155' : '#9a3412');
                roundRectPath(ctx, posCenterX - 18, posCenterY - 18, 36, 36, 10);
                ctx.fillStyle = badgeBg;
                ctx.fill();
                ctx.fillStyle = badgeText;
                ctx.font = '800 16px system-ui, -apple-system, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(String(row.pos), posCenterX, posCenterY + 1);
            } else {
                ctx.fillStyle = '#64748b';
                ctx.font = '700 15px system-ui, -apple-system, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(String(row.pos), posCenterX, posCenterY + 1);
            }
            x += 78;

            // TIM & PEMAIN
            const timStartX = x + 18;
            const timMaxArea = 458 - 32;
            const showStreak = row.badge_recent && row.streak_count >= 2 && (row.streak_type === 'W' || row.streak_type === 'L');
            const badges = [];
            if (isLeader) {
                badges.push({ text: '#1', bg: '#fef3c7', border: '#fcd34d', color: '#92400e' });
            }
            if (showStreak) {
                badges.push({
                    text: (row.streak_type === 'W' ? '▲ ' : '▼ ') + row.streak_count + (row.streak_type === 'W' ? 'M' : 'K'),
                    bg: row.streak_type === 'W' ? '#ecfdf5' : '#fff1f2',
                    border: row.streak_type === 'W' ? '#a7f3d0' : '#fecdd3',
                    color: row.streak_type === 'W' ? '#047857' : '#be123c',
                });
            }

            let reservedBadgesW = 0;
            ctx.font = '800 11px system-ui, -apple-system, sans-serif';
            badges.forEach((b) => {
                reservedBadgesW += Math.ceil(ctx.measureText(b.text).width) + 20;
            });

            ctx.font = '800 18px system-ui, -apple-system, sans-serif';
            const teamNameText = fitText(ctx, row.nama_tim, Math.max(140, timMaxArea - reservedBadgesW));
            ctx.fillStyle = '#0f172a';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'alphabetic';
            ctx.fillText(teamNameText, timStartX, ry + 30);

            let badgeCursorX = timStartX + Math.ceil(ctx.measureText(teamNameText).width) + 10;
            badges.forEach((b) => {
                ctx.font = '800 11px system-ui, -apple-system, sans-serif';
                const bw = Math.ceil(ctx.measureText(b.text).width) + 14;
                roundRectPath(ctx, badgeCursorX, ry + 14, bw, 20, 6);
                ctx.fillStyle = b.bg;
                ctx.fill();
                ctx.strokeStyle = b.border;
                ctx.lineWidth = 1;
                ctx.stroke();
                ctx.fillStyle = b.color;
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.fillText(b.text, badgeCursorX + 7, ry + 24.5);
                badgeCursorX += bw + 6;
            });

            const playersText = [row.pemain1, row.pemain2].filter(Boolean).join(' & ');
            if (playersText) {
                ctx.font = '500 13px system-ui, -apple-system, sans-serif';
                ctx.fillStyle = '#64748b';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'alphabetic';
                ctx.fillText(fitText(ctx, playersText, timMaxArea), timStartX, ry + 51);
            }
            x += 458;

            // Numeric stats
            const stats = [
                { val: String(row.mp), w: 74, color: '#334155', font: '600 17px ui-monospace, SFMono-Regular, Menlo, monospace' },
                { val: String(row.w), w: 70, color: '#059669', font: '700 17px ui-monospace, SFMono-Regular, Menlo, monospace' },
                { val: String(row.l), w: 70, color: '#e11d48', font: '600 17px ui-monospace, SFMono-Regular, Menlo, monospace' },
                { val: String(row.bm), w: 82, color: '#047857', font: '700 17px ui-monospace, SFMono-Regular, Menlo, monospace' },
                { val: String(row.bk), w: 82, color: '#e11d48', font: '700 17px ui-monospace, SFMono-Regular, Menlo, monospace' },
                {
                    val: (row.sb > 0 ? '+' : '') + row.sb,
                    w: 88,
                    color: row.sb > 0 ? '#047857' : (row.sb < 0 ? '#e11d48' : '#64748b'),
                    font: '700 17px ui-monospace, SFMono-Regular, Menlo, monospace',
                },
                { val: String(row.pts), w: 110, color: '#0f172a', font: '800 22px ui-monospace, SFMono-Regular, Menlo, monospace' },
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

        // Card border
        roundRectPath(ctx, cardX, cardY, cardW, cardH, 18);
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.25)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        // Footer
        const footerY = cardY + cardH + 42;
        ctx.textBaseline = 'alphabetic';
        ctx.font = '600 14px system-ui, -apple-system, sans-serif';
        ctx.fillStyle = '#cbd5e1';
        ctx.textAlign = 'left';
        ctx.fillText('Tiebreaker: PTS -> W -> Δ -> (+) -> H2H', 44, footerY);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#94a3b8';
        ctx.fillText('Diperbarui: ' + updatedLabel, width - 44, footerY);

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
            if (status) status.textContent = 'Gambar klasemen PNG berhasil diunduh.';
        }, 'image/png');
    });
})();
</script>
