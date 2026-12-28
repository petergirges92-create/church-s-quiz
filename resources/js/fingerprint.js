function canvasHash() {
    try {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        canvas.width = 220;
        canvas.height = 40;

        ctx.textBaseline = 'top';
        ctx.font = "14px 'Arial'";
        ctx.fillStyle = '#f60';
        ctx.fillRect(0, 0, 100, 20);
        ctx.fillStyle = '#069';
        ctx.fillText('church-quiz-fp-\u{1F600}', 2, 15);
        ctx.fillStyle = 'rgba(102, 204, 0, 0.7)';
        ctx.fillText('church-quiz-fp-\u{1F600}', 4, 17);

        const dataUrl = canvas.toDataURL();

        let hash = 0;
        for (let i = 0; i < dataUrl.length; i++) {
            hash = (hash << 5) - hash + dataUrl.charCodeAt(i);
            hash |= 0;
        }
        return hash.toString(36);
    } catch (e) {
        return 'no-canvas';
    }
}

export function buildClientFingerprint() {
    const parts = [
        screen.width + 'x' + screen.height,
        screen.colorDepth,
        Intl.DateTimeFormat().resolvedOptions().timeZone,
        navigator.language,
        navigator.platform,
        navigator.hardwareConcurrency || 0,
        canvasHash(),
    ];

    return parts.join('|');
}

window.buildClientFingerprint = buildClientFingerprint;
