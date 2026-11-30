# 04. Matriks Hak Akses (5 Peran SOTK) & Panduan Prompting Antigravity

## Matriks Hak Akses Modul

| Modul / Fitur | Pemilik (Owner) | Manajer | Fotografer | Editor | Keuangan / Admin | Pelanggan (Portal) |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Sales & Pembayaran (`ORD` / DP / Lunas) | Lihat & Audit | Input & Pantau | Lihat Jadwal | Lihat Antrean | Input, Verifikasi, Void | - |
| Portal Pemilihan Foto & Add-on | Pantau | Pantau | Upload `drive_link_raw` | Upload `drive_link_result` | Approve Add-on | Pilih Foto & Request Add-on |
| Expense (Operasional & Freelance) | Lihat & Audit | Input & Verifikasi | - | - | Input & Bayar | - |
| Pengadaan Aset & Depresiasi | **Approve / Tolak** | Ajukan Aset | Ajukan / Lapor Rawat | Ajukan / Lapor Rawat | Catat Jurnal | - |
| Jurnal Umum & Bagi Hasil 20:80 | **Approve BAP & Koreksi** | Lihat & Cetak BAP | - | - | Kelola Jurnal & Export | - |
| Presensi ADMS & KPI Harian | Isi & Verifikasi KPI | Isi & Verifikasi KPI | Lihat & Keberatan (<=3 hr) | Lihat & Keberatan (<=3 hr) | Rekap Kehadiran | - |
| Payroll (Gaji Pokok + Bonus A & B) | **Approve Pencairan** | Lihat Rekap | Lihat Slip Sendiri | Lihat Slip Sendiri | Hitung & Bayar (<= tgl 10) | - |

## Urutan Eksekusi 5 Fase di Antigravity (Copy-Paste Prompt)

Gunakan mode **Planning** di Antigravity secara berurutan per fase:

1. **Fase 1 (Database & Seeder):**
   > "Baca `@docs/blueprint/01_erd_schema.md` dan `@docs/blueprint/02_coa_and_journal_rules.md`. Buat Laravel migration untuk seluruh 29 tabel beserta FK, `journal_id`, dan composite unique key, serta seeder untuk 5 `TB_M_ROLES` dan 17 `TB_M_COA_ACCOUNTS`. Buat rencana terlebih dahulu sebelum menulis kode, lalu verifikasi dengan `php artisan migrate:fresh --seed`."

2. **Fase 2 (Modul 1 Sales & Modul 2 Expense):**
   > "Baca `@docs/blueprint/01_erd_schema.md` dan `@docs/blueprint/02_coa_and_journal_rules.md`. Implementasikan CRUD `TB_M_CUSTOMERS`, `TB_T_SALES` (dengan `price_snapshot`), `TB_T_SALE_PAYMENTS` (beserta service auto-jurnal `TB_T_JOURNALS`), perbaikan fitur search di portal foto, serta `TB_T_EXPENSES` + `TB_T_EXPENSE_ITEMS` (fitur salin bulan lalu + centang verifikasi). Sertakan PHPUnit test untuk skenario `ORD-0001` s.d. `ORD-0003` dan `EXP-0001`."

3. **Fase 3 (Modul 3 Asset & Modul 4 Jurnal + Bagi Hasil 20:80):**
   > "Baca `@docs/blueprint/01_erd_schema.md` dan `@docs/blueprint/02_coa_and_journal_rules.md`. Implementasikan modul `TB_M_ASSETS` (approval Owner + depresiasi garis lurus 60 bulan ke `TB_T_ASSET_DEPRECIATIONS`), jurnal pembalik (`reversed_journal_id`), serta modul `TB_T_PROFIT_SHARING` (bagi hasil 80:20 tanpa memotong depresiasi non-kas, export Excel, dan cetak BAP). Verifikasi dengan PHPUnit menggunakan angka Laporan Keuangan Oktober 2026."

4. **Fase 4 (Modul 5 Presensi ADMS & KPI):**
   > "Baca `@docs/blueprint/01_erd_schema.md` dan `@docs/blueprint/03_sk_bonus_rules.md`. Implementasikan endpoint sinkronisasi ADMS/Local Bridge ke `TB_T_ATTENDANCES`, `TB_T_DAILY_TASKS`, dan kalkulasi `TB_T_KPI_EVALUATIONS` termasuk validasi `Skor Dasar >= 75` untuk poin apresiasi serta batas keberatan 3 hari kerja. Sertakan PHPUnit test."

5. **Fase 5 (Modul 6 Payroll & Audit Role):**
   > "Baca `@docs/blueprint/03_sk_bonus_rules.md` dan `@docs/blueprint/04_role_permissions_and_roadmap.md`. Implementasikan kalkulasi `TB_T_PAYROLLS` (Bonus A syarat `Laba Kas >= 0` + Bonus B + gaji pokok bulat + auto-jurnal `5-103`/`5-104`) serta middleware otorisasi 5 peran SOTK. Uji seluruh skenario SK Bonus 1 November 2026 dengan PHPUnit."
