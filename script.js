// GANTI DENGAN URL WEB APP GOOGLE APPS SCRIPT ANDA
const GAS_WEB_APP_URL = 'https://script.google.com/macros/s/AKfycbyRcNc9gXX79qpTmDr6y2Ycc4f8eev_jQ-4j_oK2Ka389OdgwnpZLVIV0S-sxgwgoU/exec';

let allAttendanceData = [];
let isProcessingScan = false;
let html5QrcodeScanner = null;

// Inisialisasi saat halaman dimuat
document.addEventListener('DOMContentLoaded', () => {
  loadSettings();
  startClock();
  initScanner();
  
  // Set filter tanggal default ke hari ini
  const today = new Date().toISOString().split('T')[0];
  document.getElementById('filter-tanggal').value = today;
});

// 1. JAM REAL-TIME & DETEKSI MODE ABSENSI
function startClock() {
  setInterval(() => {
    const now = new Date();
    const timeString = now.toLocaleTimeString('id-ID', { hour12: false });
    document.getElementById('live-clock').textContent = `${timeString} WIB`;
    updateModeBadge(now);
  }, 1000);
}

function updateModeBadge(now) {
  const jamPulangStr = document.getElementById('jam-pulang').value || '14:00';
  const [pulangH, pulangM] = jamPulangStr.split(':').map(Number);
  
  const currentMinutes = now.getHours() * 60 + now.getMinutes();
  const pulangMinutes = pulangH * 60 + pulangM;
  
  const badge = document.getElementById('status-mode-badge');
  if (currentMinutes >= pulangMinutes) {
    badge.textContent = 'Mode: Absen Pulang';
    badge.style.background = '#d97706';
  } else {
    badge.textContent = 'Mode: Absen Masuk';
    badge.style.background = '#2563eb';
  }
}

function saveSettings() {
  localStorage.setItem('jamMasuk', document.getElementById('jam-masuk').value);
  localStorage.setItem('jamPulang', document.getElementById('jam-pulang').value);
}

function loadSettings() {
  if (localStorage.getItem('jamMasuk')) {
    document.getElementById('jam-masuk').value = localStorage.getItem('jamMasuk');
  }
  if (localStorage.getItem('jamPulang')) {
    document.getElementById('jam-pulang').value = localStorage.getItem('jamPulang');
  }
}

// 2. NAVIGASI TAB
function switchTab(tabName) {
  document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
  
  document.getElementById(`tab-${tabName}`).classList.add('active');
  event.target.classList.add('active');

  if (tabName === 'rekap') {
    fetchAttendanceData();
  }
}

// 3. EFEK SUARA (WEB AUDIO API - TANPA FILE MP3 EKSTERNAL)
function playBeep(type) {
  const ctx = new (window.AudioContext || window.webkitAudioContext)();
  const osc = ctx.createOscillator();
  const gain = ctx.createGain();
  osc.connect(gain);
  gain.connect(ctx.destination);

  if (type === 'success') {
    osc.type = 'sine';
    osc.frequency.setValueAtTime(880, ctx.currentTime); // Nada tinggi (A5)
    osc.frequency.setValueAtTime(1108.73, ctx.currentTime + 0.1); // Nada naik (C#6)
    gain.gain.setValueAtTime(0.3, ctx.currentTime);
    osc.start();
    osc.stop(ctx.currentTime + 0.25);
  } else {
    osc.type = 'sawtooth';
    osc.frequency.setValueAtTime(220, ctx.currentTime); // Nada rendah error
    gain.gain.setValueAtTime(0.3, ctx.currentTime);
    osc.start();
    osc.stop(ctx.currentTime + 0.4);
  }
}

// 4. PEMINDAI QR CODE & LOGIKA STATUS OTOMATIS
function initScanner() {
  html5QrcodeScanner = new Html5QrcodeScanner(
    "reader", 
    { fps: 10, qrbox: { width: 250, height: 250 } },
    false
  );
  html5QrcodeScanner.render(onScanSuccess, () => {});
}

async function onScanSuccess(decodedText) {
  if (isProcessingScan) return;
  isProcessingScan = true;

  try {
    // Format QR Code diharapkan berupa JSON: {"id":"...","nama":"...","peran":"...","kelas":"..."}
    const qrData = JSON.parse(decodedText);
    if (!qrData.id || !qrData.nama) throw new Error('Format QR tidak valid');

    const statusAbsen = determineAttendanceStatus();
    const payload = {
      id: qrData.id,
      nama: qrData.nama,
      peran: qrData.peran || 'Siswa',
      kelas: qrData.kelas || '-',
      status: statusAbsen
    };

    Swal.fire({
      title: 'Memproses Absensi...',
      text: `${payload.nama} (${payload.status})`,
      allowOutsideClick: false,
      didOpen: () => Swal.showLoading()
    });

    const response = await fetch(GAS_WEB_APP_URL, {
      method: 'POST',
      body: JSON.stringify(payload)
    });
    const result = await response.json();

    if (result.status === 'success') {
      playBeep('success');
      Swal.fire({
        icon: 'success',
        title: payload.nama,
        text: result.message,
        timer: 2500,
        showConfirmButton: false
      });
    } else {
      playBeep('error');
      Swal.fire({
        icon: 'warning',
        title: 'Perhatian',
        text: result.message,
        timer: 3000,
        showConfirmButton: false
      });
    }

  } catch (err) {
    playBeep('error');
    Swal.fire({
      icon: 'error',
      title: 'QR Code Tidak Dikenali',
      text: 'Pastikan menggunakan kartu QR Code resmi dari sistem ini.',
      timer: 2500,
      showConfirmButton: false
    });
  } finally {
    // Jeda 2.5 detik sebelum kamera siap memindai orang berikutnya
    setTimeout(() => { isProcessingScan = false; }, 2500);
  }
}

function determineAttendanceStatus() {
  const now = new Date();
  const currentMinutes = now.getHours() * 60 + now.getMinutes();

  const [masukH, masukM] = (document.getElementById('jam-masuk').value || '07:00').split(':').map(Number);
  const [pulangH, pulangM] = (document.getElementById('jam-pulang').value || '14:00').split(':').map(Number);

  const masukMinutes = masukH * 60 + masukM;
  const pulangMinutes = pulangH * 60 + pulangM;

  if (currentMinutes >= pulangMinutes) {
    return 'Absen Pulang';
  } else if (currentMinutes > masukMinutes) {
    return 'Terlambat';
  } else {
    return 'Hadir';
  }
}

// 5. GENERATOR QR CODE & KARTU
function generateQRCard(e) {
  e.preventDefault();
  const id = document.getElementById('input-id').value.trim();
  const nama = document.getElementById('input-nama').value.trim();
  const peran = document.getElementById('input-peran').value;
  const kelas = document.getElementById('input-kelas').value.trim();

  // Data yang disematkan ke dalam QR Code
  const qrPayload = JSON.stringify({ id, nama, peran, kelas });

  const qrContainer = document.getElementById('qrcode-container');
  qrContainer.innerHTML = '';

  new QRCode(qrContainer, {
    text: qrPayload,
    width: 160,
    height: 160,
    colorDark: "#000000",
    colorLight: "#ffffff",
    correctLevel: QRCode.CorrectLevel.M
  });

  document.getElementById('card-nama').textContent = nama;
  document.getElementById('card-id').textContent = `ID: ${id}`;
  document.getElementById('card-role').textContent = `${peran} - ${kelas}`;
  document.getElementById('card-actions').style.display = 'flex';
}

function downloadQR() {
  const canvas = document.querySelector('#qrcode-container canvas');
  if (!canvas) return;
  
  const nama = document.getElementById('card-nama').textContent.replace(/\s+/g, '_');
  const link = document.createElement('a');
  link.download = `QR_${nama}.png`;
  link.href = canvas.toDataURL('image/png');
  link.click();
}

// 6. DASHBOARD REKAP & EKSPOR CSV
async function fetchAttendanceData() {
  const tbody = document.getElementById('rekap-tbody');
  tbody.innerHTML = '<tr><td colspan="7" class="text-center">Mengambil data terbaru...</td></tr>';

  try {
    const response = await fetch(GAS_WEB_APP_URL);
    const result = await response.json();
    
    if (result.status === 'success') {
      allAttendanceData = result.data;
      applyFilters();
    } else {
      tbody.innerHTML = `<tr><td colspan="7" class="text-center">Gagal memuat data: ${result.message}</td></tr>`;
    }
  } catch (error) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Gagal terhubung ke Google Sheets. Periksa URL Apps Script.</td></tr>';
  }
}

function applyFilters() {
  const filterTanggal = document.getElementById('filter-tanggal').value;
  const filterPeran = document.getElementById('filter-peran').value;
  const filterText = document.getElementById('filter-kelas').value.toLowerCase();

  const filtered = allAttendanceData.filter(item => {
    const matchTanggal = !filterTanggal || item.tanggal === filterTanggal;
    const matchPeran = !filterPeran || item.peran === filterPeran;
    const matchText = !filterText || 
      item.kelas.toLowerCase().includes(filterText) || 
      item.nama.toLowerCase().includes(filterText) ||
      item.id.toLowerCase().includes(filterText);

    return matchTanggal && matchPeran && matchText;
  });

  renderTable(filtered);
}

function resetFilters() {
  document.getElementById('filter-tanggal').value = '';
  document.getElementById('filter-peran').value = '';
  document.getElementById('filter-kelas').value = '';
  renderTable(allAttendanceData);
}

function renderTable(data) {
  const tbody = document.getElementById('rekap-tbody');
  if (data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Tidak ada data absensi yang cocok.</td></tr>';
    return;
  }

  tbody.innerHTML = data.map(row => {
    let pillClass = 'status-hadir';
    if (row.status === 'Terlambat') pillClass = 'status-terlambat';
    if (row.status === 'Absen Pulang') pillClass = 'status-pulang';

    return `
      <tr>
        <td>${row.tanggal}</td>
        <td>${row.waktu}</td>
        <td>${row.id}</td>
        <td><strong>${row.nama}</strong></td>
        <td>${row.peran}</td>
        <td>${row.kelas}</td>
        <td><span class="status-pill ${pillClass}">${row.status}</span></td>
      </tr>
    `;
  }).join('');
}

function exportToCSV() {
  const rows = document.querySelectorAll('#rekap-table tr');
  if (rows.length <= 1) {
    Swal.fire('Info', 'Tidak ada data di tabel untuk diekspor.', 'info');
    return;
  }

  let csvContent = "data:text/csv;charset=utf-8,";
  rows.forEach(row => {
    const cols = row.querySelectorAll('th, td');
    const rowData = Array.from(cols).map(col => `"${col.innerText.replace(/"/g, '""')}"`);
    csvContent += rowData.join(",") + "\r\n";
  });

  const encodedUri = encodeURI(csvContent);
  const link = document.createElement("a");
  const tanggal = document.getElementById('filter-tanggal').value || 'Semua_Tanggal';
  link.setAttribute("href", encodedUri);
  link.setAttribute("download", `Rekap_Absensi_${tanggal}.csv`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}