<script>
(() => {
    const button = document.getElementById('unduh-kartu-hasil');
    const status = document.getElementById('unduh-kartu-status');
    const league = @js($liga->nama_liga);
    const home = @js($homeLabel);
    const away = @js($awayLabel);
    const score = @js((int) $m->skor_home . ' - ' . (int) $m->skor_away);
    const matchNumber = @js((int) $m->nomor_pertandingan);
    const round = @js((int) $m->ronde);
    const date = @js($m->tanggal?->locale('id')->translatedFormat('d F Y'));

    function drawText(context, text, y, size, color, maxWidth) {
        context.fillStyle = color;
        context.font = '700 ' + size + 'px system-ui, sans-serif';
        context.fillText(text, 540, y, maxWidth);
    }

    button.addEventListener('click', () => {
        const canvas = document.createElement('canvas');
        canvas.width = 1080;
        canvas.height = 1080;
        const context = canvas.getContext('2d');
        if (!context) {
            status.textContent = 'Kartu hasil gagal dibuat.';
            return;
        }

        const background = context.createLinearGradient(0, 0, 1080, 1080);
        background.addColorStop(0, '#1e1b4b');
        background.addColorStop(1, '#101b39');
        context.fillStyle = background;
        context.fillRect(0, 0, 1080, 1080);
        context.fillStyle = '#4338ca';
        context.fillRect(0, 0, 1080, 18);
        context.strokeStyle = '#6366f1';
        context.lineWidth = 3;
        context.strokeRect(46, 46, 988, 988);
        context.textAlign = 'center';

        drawText(context, league, 155, 48, '#ffffff', 880);
        drawText(context, 'HASIL AKHIR', 253, 32, '#c7d2fe', 880);
        drawText(context, home, 403, 68, '#ffffff', 880);
        drawText(context, score, 593, 155, '#c7d2fe', 880);
        drawText(context, away, 734, 68, '#ffffff', 880);
        drawText(context, 'Laga #' + matchNumber + ' | Ronde ' + round, 892, 35, '#e0e7ff', 880);
        if (date) drawText(context, date, 944, 29, '#c7d2fe', 880);

        button.disabled = true;
        canvas.toBlob((blob) => {
            button.disabled = false;
            if (!blob) {
                status.textContent = 'Kartu hasil gagal dibuat.';
                return;
            }

            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'hasil-pertandingan-' + matchNumber + '.png';
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            status.textContent = 'Kartu PNG siap dibagikan.';
        }, 'image/png');
    });
})();
</script>
