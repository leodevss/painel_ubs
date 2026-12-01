import { objectUrlFor } from './media-cache';

// Toca a playlist só com o que já está guardado na TV (sem streaming).
// pause() / resume() mantêm a posição do vídeo: a chamada interrompe e ele volta de onde parou.
export class Player {
    constructor({ video, image, idle }) {
        this.video = video;
        this.image = image;
        this.idle = idle;
        this.items = [];
        this.index = -1;
        this.paused = false;
        this.imageTimer = null;
        this.imageRemaining = 0;
        this.imageStartedAt = 0;
        this.currentUrl = null;

        this.video.addEventListener('ended', () => this.next());
        this.video.addEventListener('error', () => this.next());
    }

    setItems(items) {
        const changed = JSON.stringify(items.map((i) => i.url)) !== JSON.stringify(this.items.map((i) => i.url));
        this.items = items;
        if (changed || this.index === -1) {
            if (this.index === -1) this.next();
        }
    }

    async next() {
        this.clearImage();
        if (!this.items.length) return this.showIdle();

        // Procura o próximo item que já esteja guardado.
        for (let tries = 0; tries < this.items.length; tries++) {
            this.index = (this.index + 1) % this.items.length;
            const item = this.items[this.index];
            const src = await objectUrlFor(item.url);
            if (!src) continue;
            return this.show(item, src);
        }

        this.index = -1;
        this.showIdle();
        setTimeout(() => this.index === -1 && this.next(), 30000);
    }

    show(item, src) {
        if (this.currentUrl) URL.revokeObjectURL(this.currentUrl);
        this.currentUrl = src;
        this.idle.classList.add('off');

        if (item.kind === 'imagem') {
            this.video.classList.remove('on');
            this.video.removeAttribute('src');
            this.image.src = src;
            this.image.classList.add('on');
            this.imageRemaining = (item.seconds || 10) * 1000;
            if (!this.paused) this.startImageTimer();
        } else {
            this.image.classList.remove('on');
            this.video.src = src;
            this.video.classList.add('on');
            if (!this.paused) this.video.play().catch(() => {});
        }
    }

    showIdle() {
        this.video.classList.remove('on');
        this.image.classList.remove('on');
        this.idle.classList.remove('off');
    }

    startImageTimer() {
        this.imageStartedAt = Date.now();
        this.imageTimer = setTimeout(() => this.next(), this.imageRemaining);
    }

    clearImage() {
        clearTimeout(this.imageTimer);
        this.imageTimer = null;
    }

    pause() {
        this.paused = true;
        if (!this.video.paused) this.video.pause();
        if (this.imageTimer) {
            this.clearImage();
            this.imageRemaining -= Date.now() - this.imageStartedAt;
        }
    }

    resume() {
        this.paused = false;
        const item = this.items[this.index];
        if (!item) return this.next();
        if (item.kind === 'imagem') {
            if (this.imageRemaining <= 0) return this.next();
            this.startImageTimer();
        } else {
            this.video.play().catch(() => this.next());
        }
    }
}
