/**
 * محرك الصوت الهادئ للإشعارات (Web Audio API — بدون أي روابط خارجية)
 * يراعي قيود المتصفح للتشغيل التلقائي، التجميع الزمني للتنبيهات، ومستوى الصوت الافتراضي (25%).
 */

export const SOUND_TONES = [
    { key: 'chime', label: 'نغمة هادئة (افتراضي)' },
    { key: 'soft_bell', label: 'جرس ناعم' },
    { key: 'bubble', label: 'فقاعة لطيفة' },
    { key: 'crystal', label: 'كريستال خفيف' },
];

let sharedAudioCtx = null;
let unlockBound = false;

function getAudioContext() {
    if (typeof window === 'undefined') return null;
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return null;
    if (!sharedAudioCtx) {
        sharedAudioCtx = new AudioCtx();
    }
    return sharedAudioCtx;
}

export function bindAudioUnlock() {
    if (typeof window === 'undefined' || unlockBound) return;
    unlockBound = true;

    const unlock = () => {
        const ctx = getAudioContext();
        if (ctx && ctx.state === 'suspended') {
            ctx.resume().catch(() => {});
        }
        window.removeEventListener('pointerdown', unlock);
        window.removeEventListener('keydown', unlock);
    };

    window.addEventListener('pointerdown', unlock, { once: true, passive: true });
    window.addEventListener('keydown', unlock, { once: true, passive: true });
}

function playNote(ctx, freq, startOffset, duration, peakGain, type = 'sine') {
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    const startTime = ctx.currentTime + startOffset;

    osc.type = type;
    osc.frequency.setValueAtTime(freq, startTime);

    gain.gain.setValueAtTime(0.0001, startTime);
    gain.gain.exponentialRampToValueAtTime(Math.max(0.0005, peakGain), startTime + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, startTime + duration);

    osc.connect(gain);
    gain.connect(ctx.destination);

    osc.start(startTime);
    osc.stop(startTime + duration + 0.02);
}

/**
 * تشغيل نغمة تنبيه هادئة.
 * @param {Object} options
 * @param {string} [options.tone='chime']
 * @param {number} [options.volume=25] 0..100
 */
export function playGentleNotificationSound({ tone = 'chime', volume = 25 } = {}) {
    const ctx = getAudioContext();
    if (!ctx) return false;

    if (ctx.state === 'suspended') {
        ctx.resume().catch(() => {});
    }

    const clampedVol = Math.max(0, Math.min(100, Number(volume) || 0));
    if (clampedVol === 0) return false;

    // مقياس هادئ: حتى عند 100% لا يتجاوز 0.22 لتفادي الإزعاج
    const gain = (clampedVol / 100) * 0.22;

    try {
        switch (tone) {
            case 'soft_bell':
                playNote(ctx, 587.33, 0, 0.42, gain, 'sine');
                playNote(ctx, 880.0, 0.02, 0.25, gain * 0.35, 'sine');
                break;
            case 'bubble':
                playNote(ctx, 440.0, 0, 0.14, gain * 0.9, 'sine');
                playNote(ctx, 554.37, 0.09, 0.22, gain, 'sine');
                break;
            case 'crystal':
                playNote(ctx, 659.25, 0, 0.22, gain * 0.8, 'triangle');
                playNote(ctx, 783.99, 0.11, 0.32, gain * 0.75, 'sine');
                break;
            case 'chime':
            default:
                playNote(ctx, 523.25, 0, 0.24, gain * 0.85, 'sine');
                playNote(ctx, 659.25, 0.12, 0.34, gain, 'sine');
                break;
        }
        return true;
    } catch {
        return false;
    }
}

/**
 * تحديد ما إذا كان يجب إصدار صوت لدفعة إشعارات واردة:
 * - لا يُصدر صوتاً إذا كان الصوت معطلاً أو مكتوماً
 * - لا يُصدر صوتاً للإشعارات التي سبق رؤيتها (تجنب التكرار عند إعادة الجلب)
 * - يجمع التنبيهات المتقاربة خلال فترة تهدئة (4 ثوانٍ)
 */
export function shouldTriggerNotificationSound({
    incomingNotifications = [],
    seenIds = new Set(),
    preferences = {},
    lastPlayedAt = 0,
    now = Date.now(),
    cooldownMs = 4000,
}) {
    if (!preferences?.sound_enabled || preferences?.is_muted) {
        return false;
    }
    if (Number(preferences?.sound_volume ?? 25) <= 0) {
        return false;
    }
    if (now - lastPlayedAt < cooldownMs) {
        return false;
    }

    return incomingNotifications.some((n) => !n.is_read && !seenIds.has(n.id));
}
