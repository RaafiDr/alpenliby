import Alpine from 'alpinejs';
import { initPwa } from './pwa';

window.Alpine = Alpine;

Alpine.data('scannerInput', ({ inputId, autoSubmit = false }) => ({
    cameraOpen: false,
    starting: false,
    scanningFile: false,
    insecureContext: false,
    originUrl: window.location.origin,
    copiedOrigin: false,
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
        this.insecureContext = false;
        this.cameraOpen = true;
        this.starting = true;

        await this.$nextTick();

        if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.starting = false;
            this.insecureContext = true;
            this.error =
                'Browser memblokir kamera live karena halaman dibuka lewat HTTP non-localhost. Gunakan HTTPS, aktifkan izin origin di Chrome/Edge, atau gunakan tombol "Scan dari Foto".';

            return;
        }

        try {
            const { Html5Qrcode } = await import('html5-qrcode');
            const config = { fps: 10, qrbox: { width: 240, height: 240 } };

            this.scanner = new Html5Qrcode(`${inputId}-camera`, { verbose: false });

            try {
                await this.scanner.start(
                    { facingMode: 'environment' },
                    config,
                    (decodedText) => this.applyScan(decodedText),
                    () => undefined,
                );
            } catch (envError) {
                const cameras = await Html5Qrcode.getCameras();
                if (!Array.isArray(cameras) || cameras.length === 0) {
                    throw envError;
                }

                await this.scanner.start(
                    cameras[0].id,
                    config,
                    (decodedText) => this.applyScan(decodedText),
                    () => undefined,
                );
            }
        } catch (error) {
            this.error =
                'Kamera tidak dapat diakses. Pastikan kamera terpasang, tidak dipakai aplikasi lain, dan izin kamera di browser sudah diizinkan.';
            this.scanner = null;
        } finally {
            this.starting = false;
        }
    },

    async scanImageFile(event) {
        const file = event?.target?.files?.[0];
        if (!file) {
            return;
        }

        this.error = '';
        this.scanningFile = true;

        try {
            const { Html5Qrcode } = await import('html5-qrcode');
            const fileScanner = new Html5Qrcode(`${inputId}-file-reader`, { verbose: false });
            const decodedText = await fileScanner.scanFile(file, false);
            await fileScanner.clear();
            this.applyScan(decodedText, true);
        } catch (error) {
            this.error = 'QR / barcode tidak terbaca pada gambar. Pastikan foto jelas, terang, dan tidak buram.';
        } finally {
            this.scanningFile = false;
            if (event?.target) {
                event.target.value = '';
            }
        }
    },

    copyOrigin() {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(this.originUrl).then(() => {
                this.copiedOrigin = true;
                setTimeout(() => {
                    this.copiedOrigin = false;
                }, 2000);
            }).catch(() => {});
        }
    },

    async stopCamera() {
        this.cameraOpen = false;
        this.starting = false;
        this.insecureContext = false;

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

    applyScan(decodedText, fromFile = false) {
        if (!fromFile && !this.cameraOpen) {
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
