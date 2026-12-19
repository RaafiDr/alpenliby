import Alpine from 'alpinejs';
import { initPwa } from './pwa';

window.Alpine = Alpine;

Alpine.data('scannerInput', ({ inputId, autoSubmit = false }) => ({
    cameraOpen: false,
    starting: false,
    error: '',
    scanner: null,

    async toggleCamera() {
        if (this.cameraOpen) {
            await this.stopCamera();

            return;
        }

        await this.startCamera();
    },

    async startCamera() {
        this.error = '';
        this.cameraOpen = true;
        this.starting = true;

        await this.$nextTick();

        try {
            const { Html5Qrcode } = await import('html5-qrcode');

            this.scanner = new Html5Qrcode(`${inputId}-camera`, { verbose: false });

            await this.scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                (decodedText) => this.applyScan(decodedText),
                () => undefined,
            );
        } catch (error) {
            this.error =
                'Kamera tidak dapat diakses. Periksa izin kamera dan pastikan aplikasi dibuka melalui HTTPS.';
            this.cameraOpen = false;
        } finally {
            this.starting = false;
        }
    },

    async stopCamera() {
        this.cameraOpen = false;
        this.starting = false;

        const scanner = this.scanner;
        this.scanner = null;

        if (scanner === null) {
            return;
        }

        try {
            await scanner.stop();
            await scanner.clear();
        } catch (error) {
            // Scanner sudah berhenti atau belum sempat berjalan.
        }
    },

    applyScan(decodedText) {
        if (!this.cameraOpen) {
            return;
        }

        const code = decodedText.trim();

        if (code === '') {
            return;
        }

        this.stopCamera();

        const input = this.$refs.input;
        input.value = code;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(
            new KeyboardEvent('keydown', {
                key: 'Enter',
                code: 'Enter',
                keyCode: 13,
                which: 13,
                bubbles: true,
                cancelable: true,
            }),
        );

        if (autoSubmit && input.form !== null) {
            setTimeout(() => input.form.requestSubmit(), 0);
        }

        input.focus();
    },
}));

Alpine.start();

initPwa();
