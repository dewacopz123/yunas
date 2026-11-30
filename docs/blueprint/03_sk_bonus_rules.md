# 03. Aturan Bisnis Presensi ADMS, KPI, & SK Bonus Pegawai (Berlaku 1 Nov 2026)

## 1. Integrasi Presensi (`TB_T_ATTENDANCES`)
- Sinkronisasi log mesin *fingerprint* melalui **ADMS / Local Bridge** ke `TB_T_ATTENDANCES` (`sync_source = adms`, fallback `manual_retry`).
- Unik per pegawai per hari: `UNIQUE(user_id, attendance_date)` untuk mencegah duplikasi saat *retry* sinkronisasi.
- Status hari: `hadir`, `izin`, `alpha`, `libur`. Hari `libur` tidak dihitung sebagai pembagi skor checklist harian.

## 2. Penilaian KPI Harian & Bulanan (`TB_T_DAILY_TASKS` & `TB_T_KPI_EVALUATIONS`)
- Berlaku bagi pegawai tetap (`employment_type = tetap`), **tidak berlaku** untuk tenaga *freelance* (upah *freelance* masuk ke `5-102` di Modul Expense).
- **Skor Dasar (`base_score`: 0–100):** Dihitung dari penyelesaian *checklist* tugas harian (`task_type = checklist_kpi`) yang diisi dan diverifikasi oleh **Manajer** atau **Pemilik**.
- **Poin Apresiasi (`appreciation_pts`: 0–15):** Tugas tambahan di luar *job desk* (misalnya perawatan alat atau konten saat studio sepi) yang disetujui Manajer/Pemilik.
  - **Syarat Mutlak:** Poin Apresiasi **hanya ditambahkan** ke `total_score` apabila **`base_score >= 75`**. Jika `base_score < 75`, nilai apresiasi dianggap `0`.
- **Skor Total Maksimal:** `115` (`100 + 15`).
- **Mekanisme Keberatan:** Pegawai dapat melihat *checklist* dan mengajukan keberatan (`objection_status = open`) maksimal **3 hari kerja** sebelum `objection_deadline`.
- **Pelanggaran Berat (`major_violation = true`):** Dapat menggugurkan hak Bonus B pada periode berjalan, **tanpa** memotong `base_salary`.

## 3. Perhitungan Payroll & Skema Bonus (`TB_T_PAYROLLS`)
- **Gaji Pokok (`base_salary`):** Dibayarkan bulat sesuai data master `TB_M_USERS` dan tidak dipotong oleh skor KPI.
- **Bonus A (Omzet Tim):**
  - Syarat wajib: **`Laba Kas >= 0`** pada bulan bersangkutan (diambil dari `TB_T_PROFIT_SHARING` / rekap jurnal). Jika `Laba Kas < 0`, maka `bonus_a_omzet = 0` (tidak memengaruhi Bonus B).
  - Tier pencapaian omzet (target bulanan mengacu pada konfigurasi di `TB_M_APP_SETTINGS`):
    - Mencapai batas **Minimum** = `Rp 100.000`
    - Mencapai batas **Target** = `Rp 200.000`
    - Mencapai batas **Stretch** = `Rp 300.000`
- **Bonus B (Kinerja Individu):**
  - Jika `major_violation == true` atau `total_score < 75` -> `Rp 0`
  - `75 <= total_score < 90` -> `Rp 100.000`
  - `90 <= total_score < 105` -> `Rp 150.000`
  - `total_score >= 105` -> `Rp 200.000`
- **Jadwal & Pencatatan:** Dibayarkan maksimal **tanggal 10 bulan berikutnya** (`paid_date`), dicatat ke COA `5-103` (Gaji Pokok) dan `5-104` (Bonus), serta ikut terhitung sebagai beban kas dalam Bagi Hasil 20:80.
