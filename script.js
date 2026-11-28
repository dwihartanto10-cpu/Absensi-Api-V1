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
// 5. GENERATOR QR CODE & KARTU (SATUAN & MASSAL EXCEL)
function createCardElement(id, nama, peran, kelas) {
  const card = document.createElement('div');
  card.className = 'id-card';

  const qrPayload = JSON.stringify({ id: String(id), nama, peran, kelas });

  card.innerHTML = `
    <div class="id-card-header">KARTU ABSENSI DIGITAL</div>
    <div class="qr-box"></div>
    <div class="id-card-body">
      <h3>${nama}</h3>
      <p>ID: ${id}</p>
      <span class="badge">${peran} - ${kelas}</span>
    </div>
  `;

  const qrBox = card.querySelector('.qr-box');
  new QRCode(qrBox, {
    text: qrPayload,
    width: 140,
    height: 140,
    colorDark: "#000000",
    colorLight: "#ffffff",
    correctLevel: QRCode.CorrectLevel.M
  });

  return card;
}

function generateQRCard(e) {
  e.preventDefault();
  const id = document.getElementById('input-id').value.trim();
  const nama = document.getElementById('input-nama').value.trim();
  const peran = document.getElementById('input-peran').value;
  const kelas = document.getElementById('input-kelas').value.trim();

  const grid = document.getElementById('cards-grid');
  grid.innerHTML = '';
  grid.appendChild(createCardElement(id, nama, peran, kelas));

  document.getElementById('single-card-actions').style.display = 'flex';
  document.getElementById('bulk-actions').style.display = 'none';
}

function downloadSingleQR() {
  const canvas = document.querySelector('#cards-grid canvas');
  if (!canvas) return;
  
  const nama = document.querySelector('#cards-grid h3').textContent.replace(/\s+/g, '_');
  const link = document.createElement('a');
  link.download = `QR_${nama}.png`;
  link.href = canvas.toDataURL('image/png');
  link.click();
}

// Unduh Template Excel Siap Pakai
function downloadExcelTemplate() {
  const sampleData = [
    { ID: '0081234567', Nama: 'Ahmad Fauzi', Peran: 'Siswa', Kelas: 'XII TKJ 1' },
    { ID: '0087654321', Nama: 'Siti Aminah', Peran: 'Siswa', Kelas: 'XII TKJ 1' },
    { ID: '198504122010011001', Nama: 'Dwi Aji Hartanto', Peran: 'Guru', Kelas: 'Guru Produktif' }
  ];

  const worksheet = XLSX.utils.json_to_sheet(sampleData);
  const workbook = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(workbook, worksheet, 'Data_Anggota');
  XLSX.writeFile(workbook, 'Template_Data_QR_Absensi.xlsx');
}

// Baca File Excel yang Diunggah
function handleExcelUpload(event) {
  const file = event.target.files[0];
  if (!file) return;

  const reader = new FileReader();
  reader.onload = function(e) {
    try {
      const data = new Uint8Array(e.target.result);
      const workbook = XLSX.read(data, { type: 'array' });
      const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
      const rows = XLSX.utils.sheet_to_json(firstSheet);

      if (rows.length === 0) {
        Swal.fire('Kosong', 'File Excel tidak memiliki baris data.', 'warning');
        return;
      }

      const grid = document.getElementById('cards-grid');
      grid.innerHTML = '';
      let validCount = 0;

      rows.forEach(row => {
        // Mendukung variasi penulisan nama kolom (huruf besar/kecil)
        const id = row.ID || row.id || row.NISN || row.NIP;
        const nama = row.Nama || row.nama || row['Nama Lengkap'];
        const peran = row.Peran || row.peran || 'Siswa';
        const kelas = row.Kelas || row.kelas || row.Jabatan || '-';

        if (id && nama) {
          grid.appendChild(createCardElement(id, nama, peran, kelas));
          validCount++;
        }
      });

      if (validCount > 0) {
        document.getElementById('single-card-actions').style.display = 'none';
        document.getElementById('bulk-actions').style.display = 'block';
        document.getElementById('total-cards-count').textContent = validCount;
        Swal.fire('Berhasil', `${validCount} kartu QR berhasil dibuat dari file Excel.`, 'success');
      } else {
        Swal.fire('Format Salah', 'Pastikan file Excel memiliki kolom ID dan Nama.', 'error');
      }
    } catch (err) {
      Swal.fire('Gagal Membaca File', 'Pastikan file berformat .xlsx, .xls, atau .csv yang valid.', 'error');
    }
  };
  reader.readAsArrayBuffer(file);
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
