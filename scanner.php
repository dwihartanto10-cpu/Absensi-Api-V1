<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scanner Absensi Gerbang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
</head>
<body class="bg-slate-900 text-white min-h-screen flex flex-col">
    <header class="p-4 bg-slate-800 flex justify-between items-center">
        <h1 class="font-bold text-lg">Scanner Absensi Gerbang</h1>
        <a href="index.php" class="text-sm bg-slate-700 px-3 py-1.5 rounded hover:bg-slate-600">Kembali ke Dashboard</a>
    </header>

    <main class="flex-1 flex flex-col items-center justify-center p-4">
        <div class="w-full max-w-md bg-slate-800 p-4 rounded-2xl shadow-xl">
            <div id="reader" class="w-full rounded-lg overflow-hidden"></div>
            <p class="text-center text-slate-400 text-sm mt-4">Arahkan Kartu QR Code Siswa atau Guru ke kamera</p>
        </div>

        <!-- Pop-up Notifikasi Hasil Scan -->
        <div id="popup-hasil" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center p-4 z-50">
            <div class="bg-white text-slate-800 rounded-2xl max-w-sm w-full p-6 text-center shadow-2xl transform transition-all">
                <img id="res-foto" src="assets/img/default.png" alt="Foto" class="w-24 h-24 rounded-full mx-auto object-cover border-4 border-blue-500 mb-3">
                <span id="res-badge" class="px-3 py-1 rounded-full text-xs font-bold uppercase"></span>
                <h2 id="res-nama" class="text-xl font-bold mt-2"></h2>
                <p id="res-kode" class="text-sm text-slate-500"></p>
                <p id="res-pesan" class="mt-3 font-medium text-slate-700"></p>
            </div>
        </div>
    </main>

    <script>
        // Generator Suara Beep via Web Audio API (tanpa perlu file mp3 eksternal)
        function playBeep(success = true) {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            osc.type = success ? 'sine' : 'sawtooth';
            osc.frequency.setValueAtTime(success ? 880 : 220, ctx.currentTime);
            osc.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.15);
        }

        let isProcessing = false;

        function onScanSuccess(decodedText) {
            if (isProcessing) return;
            isProcessing = true;

            fetch('api/proses_scan.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ kode_unik: decodedText })
            })
            .then(response => response.json())
            .then(data => {
                playBeep(data.status === 'success');
                tampilkanPopup(data);
            })
            .catch(() => {
                playBeep(false);
                isProcessing = false;
            });
        }

        function tampilkanPopup(data) {
            const popup = document.getElementById('popup-hasil');
            const badge = document.getElementById('res-badge');
            
            document.getElementById('res-nama').textContent = data.nama || 'Tidak Dikenal';
            document.getElementById('res-kode').textContent = data.kode_unik || '-';
            document.getElementById('res-pesan').textContent = data.message;
            document.getElementById('res-foto').src = 'assets/img/' + (data.foto || 'default.png');

            if (data.status === 'success') {
                badge.className = 'px-3 py-1 rounded-full text-xs font-bold uppercase bg-emerald-100 text-emerald-700';
                badge.textContent = data.keterangan_status;
            } else {
                badge.className = 'px-3 py-1 rounded-full text-xs font-bold uppercase bg-rose-100 text-rose-700';
                badge.textContent = 'Peringatan';
            }

            popup.classList.remove('hidden');

            // Tutup pop-up otomatis setelah 2.5 detik dan lanjutkan scanning
            setTimeout(() => {
                popup.classList.add('hidden');
                isProcessing = false;
            }, 2500);
        }

        const html5QrcodeScanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: 250 });
        html5QrcodeScanner.render(onScanSuccess);
    </script>
</body>
</html>