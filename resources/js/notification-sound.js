let audioCtx = null;
let audioUnlocked = false;
let lastPlayedAt = 0;

function getAudioContext() {
    if (audioCtx) return audioCtx;
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return null;
    audioCtx = new Ctx();
    return audioCtx;
}

function unlockAudio() {
    const ctx = getAudioContext();
    if (!ctx) return;

    if (ctx.state === 'running') {
        audioUnlocked = true;
        cleanupUnlockListeners();
        return;
    }

    ctx.resume()
        .then(() => {
            if (ctx.state === 'running') {
                audioUnlocked = true;
                cleanupUnlockListeners();
            }
        })
        .catch(() => {});
}

const unlockEvents = ['pointerdown', 'click', 'keydown'];

function cleanupUnlockListeners() {
    unlockEvents.forEach((evt) => {
        window.removeEventListener(evt, unlockAudio, true);
    });
}

unlockEvents.forEach((evt) => {
    window.addEventListener(evt, unlockAudio, { capture: true, passive: true });
});

export function isNotificationMuted() {
    try {
        return localStorage.getItem('artiv_notif_muted') === '1';
    } catch {
        return false;
    }
}

export function toggleNotificationMute() {
    const next = !isNotificationMuted();
    try {
        localStorage.setItem('artiv_notif_muted', next ? '1' : '0');
    } catch {}
    return next;
}

export function playNotificationSound() {
    if (isNotificationMuted()) return;
    if (!audioUnlocked && (!audioCtx || audioCtx.state !== 'running')) return;

    const nowMs = Date.now();
    if (nowMs - lastPlayedAt < 2500) return;

    const ctx = getAudioContext();
    if (!ctx || ctx.state !== 'running') return;

    lastPlayedAt = nowMs;
    const now = ctx.currentTime;

    // Nada "cling": dua harmonic tinggi + shimmer cepat
    const partials = [
        { freq: 1318.51, gain: 0.20, start: 0.00, dur: 0.28 }, // E6
        { freq: 1975.53, gain: 0.10, start: 0.00, dur: 0.18 }, // B6 (harmonic)
        { freq: 2637.02, gain: 0.06, start: 0.02, dur: 0.12 }, // E7 (sparkle)
    ];

    partials.forEach(({ freq, gain: peak, start, dur }) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();

        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, now + start);

        gain.gain.setValueAtTime(0.0001, now + start);
        gain.gain.exponentialRampToValueAtTime(peak, now + start + 0.008);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + start + dur);

        osc.connect(gain);
        gain.connect(ctx.destination);

        osc.start(now + start);
        osc.stop(now + start + dur + 0.03);
    });

    const echo = ctx.createOscillator();
    const echoGain = ctx.createGain();
    echo.type = 'sine';
    echo.frequency.setValueAtTime(1318.51, now + 0.09);
    echoGain.gain.setValueAtTime(0.0001, now + 0.09);
    echoGain.gain.exponentialRampToValueAtTime(0.07, now + 0.10);
    echoGain.gain.exponentialRampToValueAtTime(0.0001, now + 0.30);
    echo.connect(echoGain);
    echoGain.connect(ctx.destination);
    echo.start(now + 0.09);
    echo.stop(now + 0.32);
}

window.playNotificationSound = playNotificationSound;
window.isNotificationMuted = isNotificationMuted;
window.toggleNotificationMute = toggleNotificationMute;
