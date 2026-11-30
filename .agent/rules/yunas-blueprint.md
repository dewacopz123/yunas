# Yunas Studio — Antigravity Project Rules (System Analyst Blueprint)

Seluruh perubahan kode pada repository Laravel `Yunas-studio-main` **WAJIB** mematuhi aturan di bawah ini dan merujuk pada folder `docs/blueprint/`:

1. **Single Source of Truth Skema Database (`docs/blueprint/01_erd_schema.md`):**
   - Gunakan nama tabel baku berawalan `TB_M_` (Master) dan `TB_T_` (Transaksi) sesuai 29 tabel pada `01_erd_schema.md`.
   - Jangan membuat kolom atau tabel baru di luar blueprint tanpa instruksi eksplisit.
   - Pastikan seluruh constraint `UQ` komposit terpasang (`TB_T_ATTENDANCES(user_id, attendance_date)`, `TB_T_KPI_EVALUATIONS(user_id, period_month)`, `TB_T_PAYROLLS(user_id, period_month)`, `TB_T_ASSET_DEPRECIATIONS(asset_id, period_month)`).

2. **Larangan Menimpa Histori Pembayaran & Harga:**
   - Pelanggan (`TB_M_CUSTOMERS`) **wajib terpisah** dari akun internal (`TB_M_USERS`).
   - Setiap transaksi `TB_T_SALES` wajib mengunci `package_name_snapshot` dan `price_snapshot` saat order dibuat.
   - Jangan pernah menimpa nominal DP di `TB_T_SALES`; setiap pembayaran (`dp`, `pelunasan`, `lunas`, `tambahan`, `refund`) wajib dicatat sebagai baris baru di `TB_T_SALE_PAYMENTS`, lalu `TB_T_SALES.amount_paid` dan `payment_status` dihitung ulang dari baris berstatus `paid`.

3. **Integritas Akuntansi Double-Entry & Physical FK `journal_id` (`docs/blueprint/02_coa_and_journal_rules.md`):**
   - Setiap transaksi finansial yang sah pada `TB_T_SALE_PAYMENTS` (status `paid`), `TB_T_EXPENSES`, `TB_M_ASSETS` (status `aktif`), `TB_T_ASSET_DEPRECIATIONS`, `TB_T_PAYROLLS` (status `paid`), dan `TB_T_PROFIT_SHARING` (status `final`) wajib membentuk entri berimbang (`SUM(debit) == SUM(credit)`) di `TB_T_JOURNALS` & `TB_T_JOURNAL_LINES` serta mengisi kolom `journal_id` pada tabel sumber.
   - Jangan pernah mengubah atau menghapus baris `TB_T_JOURNALS` yang sudah terbentuk. Koreksi wajib dilakukan dengan membuat jurnal pembalik/penyesuaian yang mengisi `reversed_journal_id`.
   - Depresiasi aset (`5-105 Beban Depresiasi Aset`) adalah beban **non-kas** dan **tidak boleh** memotong Laba Kas pada perhitungan Bagi Hasil 20:80 (`TB_T_PROFIT_SHARING`).

4. **Aturan SK Bonus & Presensi (`docs/blueprint/03_sk_bonus_rules.md`):**
   - Bonus A (Omzet Tim) hanya cair jika `Laba Kas >= 0` dan omzet memenuhi batas bulan berjalan.
   - Bonus B (Kinerja Individu) berasal dari Skor Dasar (0–100) + Poin Apresiasi (maks 15, **hanya dihitung jika `Skor Dasar >= 75`**).
   - KPI hanya memengaruhi Bonus B dan **tidak boleh** memotong `base_salary` (gaji pokok bulat).

5. **Audit Trail & Alur Kerja Pengembangan:**
   - Catat aksi kritis (ubah status, void pembayaran, jurnal koreksi, approval aset, finalisasi BAP/payroll) ke `TB_T_AUDIT_LOGS`.
   - Sebelum menulis kode fitur baru, susun rencana implementasi singkat terlebih dahulu, dan selalu sertakan PHPUnit Feature Test untuk memverifikasi aturan bisnisnya.
