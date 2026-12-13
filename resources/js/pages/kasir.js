const startScannerButton = document.getElementById('start-scanner');
const scannerMessage = document.getElementById('scanner-message');
const verifyForm = document.getElementById('verify-form');
const transactionCode = document.getElementById('kode_transaksi');

if (startScannerButton && scannerMessage && verifyForm && transactionCode) {
    startScannerButton.addEventListener('click', async () => {
        if (!window.Html5Qrcode) {
            scannerMessage.textContent = 'Scanner gagal dimuat. Masukkan kode transaksi secara manual.';
            return;
        }

        startScannerButton.disabled = true;
        try {
            const scanner = new Html5Qrcode('qr-reader');
            let alreadySubmitted = false;
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                (code) => {
                    if (alreadySubmitted) return;
                    alreadySubmitted = true;
                    transactionCode.value = code.trim();
                    verifyForm.requestSubmit();
                },
                () => {},
            );
            scannerMessage.textContent = 'Arahkan kamera ke QR pada struk.';
        } catch (error) {
            startScannerButton.disabled = false;
            scannerMessage.textContent = 'Kamera tidak dapat digunakan. Izinkan akses kamera atau masukkan kode manual.';
            console.error('Scanner kasir gagal dijalankan:', error);
        }
    });
}
