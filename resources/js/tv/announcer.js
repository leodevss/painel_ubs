// Som de alerta + voz do navegador (Web Speech API).
//
// O Chrome só libera áudio e voz depois de um clique na página (ou com a flag de
// autoplay do navegador quiosque). Por isso a TV pede um clique ao iniciar e
// confirma falando "Som ativado".
const log = (...a) => console.info('[TV som]', ...a);

export class Announcer {
    constructor({ rate = 0.95, volume = 1, repeat = 2 } = {}) {
        this.settings = { rate, volume, repeat };
        this.audio = null;
        this.voice = null;
        this.hasSpeech = 'speechSynthesis' in window;
        this.pickVoice();
        if (this.hasSpeech) {
            speechSynthesis.addEventListener?.('voiceschanged', () => this.pickVoice());
        }
    }

    configure(settings) {
        Object.assign(this.settings, settings);
    }

    pickVoice() {
        if (!this.hasSpeech) return;
        const all = speechSynthesis.getVoices();
        const voices = all.filter((v) => /^pt[-_]BR/i.test(v.lang));
        // Ordem de preferência: vozes neurais do Edge ("Francisca Online (Natural)"),
        // depois Google, depois vozes melhores do sistema. Evita as robóticas (ex.: "Microsoft Maria Desktop").
        const rank = (v) => {
            const n = v.name;
            if (/natural|neural|online/i.test(n)) return /francisca|thalita/i.test(n) ? 0 : 1;
            if (/google/i.test(n)) return 2;
            if (/luciana|felipe|joana/i.test(n)) return 3;
            if (/desktop|maria|daniel/i.test(n)) return 5;
            return 4;
        };
        this.voice = [...voices].sort((a, b) => rank(a) - rank(b))[0] ?? null;
        log(`${all.length} vozes no navegador, ${voices.length} em pt-BR; usando:`, this.voice?.name ?? 'padrão do sistema');
    }

    /**
     * true quando o navegador permite som nesta página.
     * O alerta usa AudioContext; a voz pode ser bloqueada à parte ("not-allowed"),
     * por isso guardamos quando a fala foi recusada de fato.
     */
    canPlay() {
        return this.audio?.state === 'running' && !this.speechBlocked;
    }

    /**
     * Libera o áudio. Fora de um clique o Chrome deixa resume() pendente para sempre,
     * por isso há tempo-limite: nunca trava quem chamou.
     */
    async unlock({ confirm = false } = {}) {
        try {
            this.audio ??= new (window.AudioContext || window.webkitAudioContext)();
            if (this.audio.state !== 'running') {
                await Promise.race([this.audio.resume(), new Promise((r) => setTimeout(r, 400))]);
            }
        } catch (e) {
            log('AudioContext falhou', e);
        }
        if (navigator.userActivation?.hasBeenActive) this.speechBlocked = false;
        log('áudio:', this.audio?.state, '| ativação do usuário:', navigator.userActivation?.hasBeenActive);
        if (confirm) {
            await this.chime();
            await this.speak('Som ativado.');
        }
        return this.canPlay();
    }

    /**
     * Testa em silêncio se o navegador deixa falar sem clique.
     * O Chrome recusa na hora ("not-allowed") quando falta o clique; navegador quiosque com autoplay aceita.
     */
    probeSpeech() {
        return new Promise((resolve) => {
            if (!this.hasSpeech) return resolve(true);
            const u = new SpeechSynthesisUtterance('.');
            u.volume = 0;
            u.lang = 'pt-BR';
            const done = (ok) => { clearTimeout(timer); resolve(ok); };
            u.onstart = () => { this.speechBlocked = false; speechSynthesis.cancel(); done(true); };
            u.onend = () => done(true);
            u.onerror = (e) => {
                if (e.error === 'not-allowed') this.speechBlocked = true;
                done(e.error !== 'not-allowed');
            };
            const timer = setTimeout(() => done(!this.speechBlocked), 1500);
            speechSynthesis.speak(u);
        });
    }

    chime() {
        if (!this.audio || this.audio.state !== 'running') {
            log('alerta não tocou: áudio bloqueado');
            return Promise.resolve();
        }
        const t = this.audio.currentTime + 0.05;
        const vol = 0.35 * this.settings.volume;
        [[784, 0], [1046, 0.22], [784, 0.55]].forEach(([freq, at]) => {
            const osc = this.audio.createOscillator();
            const gain = this.audio.createGain();
            osc.type = 'sine';
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0, t + at);
            gain.gain.linearRampToValueAtTime(vol, t + at + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, t + at + 0.7);
            osc.connect(gain).connect(this.audio.destination);
            osc.start(t + at);
            osc.stop(t + at + 0.75);
        });
        return new Promise((r) => setTimeout(r, 1300));
    }

    speak(text) {
        return new Promise((resolve) => {
            if (!this.hasSpeech || !text) return resolve();

            const u = new SpeechSynthesisUtterance(text);
            u.lang = 'pt-BR';
            u.rate = this.settings.rate;
            u.volume = this.settings.volume;
            if (this.voice) u.voice = this.voice;

            let done = false;
            const finish = (why) => {
                if (done) return;
                done = true;
                if (why) log('fala terminou com', why);
                resolve();
            };
            u.onend = () => finish();
            u.onstart = () => { this.speechBlocked = false; };
            u.onerror = (e) => {
                // "not-allowed" = navegador bloqueou a voz (falta um clique na página)
                if (e.error === 'not-allowed') {
                    this.speechBlocked = true;
                    this.onBlocked?.();
                }
                finish(e.error);
            };
            // Algumas TVs não disparam onend: limite de segurança.
            setTimeout(() => finish('tempo-limite'), 5000 + text.length * 150);

            // Guarda referência: o Chrome às vezes descarta a fala antes de terminar.
            this.current = u;

            // Bug do Chrome: speak() logo depois de cancel() pode ser ignorado. Só cancela se preciso, com folga.
            const start = () => {
                if (speechSynthesis.paused) speechSynthesis.resume();
                speechSynthesis.speak(u);
            };
            if (speechSynthesis.speaking || speechSynthesis.pending) {
                speechSynthesis.cancel();
                setTimeout(start, 250);
            } else {
                start();
            }
        });
    }

    /** Toca um MP3 (voz da nuvem). Resolve true se tocou até o fim. */
    playBlob(blob) {
        return new Promise((resolve) => {
            const url = URL.createObjectURL(blob);
            const audio = new Audio(url);
            audio.volume = Math.max(0, Math.min(1, this.settings.volume));
            const done = (ok) => { URL.revokeObjectURL(url); resolve(ok); };
            audio.onended = () => done(true);
            audio.onerror = () => done(false);
            audio.play().catch((e) => {
                log('MP3 não tocou:', e.name); // NotAllowedError = falta clique na página
                if (e.name === 'NotAllowedError') { this.speechBlocked = true; this.onBlocked?.(); }
                done(false);
            });
        });
    }

    /**
     * Alerta + fala. Com voz na nuvem, o MP3 é baixado enquanto o alerta toca;
     * se não chegar ou não tocar, usa a voz do navegador.
     */
    async announce(speech, loadAudio = null) {
        log('anunciando:', speech);
        const pending = loadAudio ? loadAudio().catch((e) => { log('voz da nuvem indisponível:', e.message); return null; }) : null;
        await this.chime();
        const blob = pending ? await Promise.race([pending, new Promise((r) => setTimeout(() => r(null), 3500))]) : null;

        for (let i = 0; i < Math.max(1, this.settings.repeat); i++) {
            const played = blob ? await this.playBlob(blob) : false;
            if (!played) await this.speak(speech);
            await new Promise((r) => setTimeout(r, 500));
        }
    }
}
