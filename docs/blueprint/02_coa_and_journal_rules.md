# 02. Standar 17 Kode COA, Aturan Jurnal Double-Entry, & Data Uji UAT

## Daftar 17 Akun COA (`TB_M_COA_ACCOUNTS`)

| Kode COA | Nama Akun | Kelompok Akun | Saldo Normal | Keterangan Penggunaan |
| :---: | :--- | :--- | :---: | :--- |
| `1-101` | Kas Studio | `aset` | `D` | Transaksi tunai masuk/keluar di studio |
| `1-102` | Bank Studio (Transfer / QRIS) | `aset` | `D` | Pembayaran DP/lunas non-tunai & transfer operasional |
| `1-201` | Aset Tetap Peralatan Studio | `aset` | `D` | Kamera, lensa, lampu flash, PC, AC, mesin fingerprint |
| `1-202` | Akumulasi Depresiasi Aset | `aset` (Kontra) | `K` | Akumulasi penyusutan peralatan (masa pakai 5 tahun / 60 bulan) |
| `2-101` | Uang Muka Pelanggan (DP) | `kwj` | `K` | Menampung pembayaran DP sebelum jasa selesai/lunas |
| `2-102` | Utang Bonus & Bagi Hasil | `kwj` | `K` | Bonus/bagi hasil yang sudah dihitung sebelum dicairkan |
| `3-101` | Modal Pemilik | `eku` | `K` | Setoran modal awal & pendanaan aset oleh Pemilik |
| `3-201` | Bagi Hasil Pemilik (80%) | `eku` (Distribusi) | `D` | Pencairan porsi 80% laba kas sesuai BAP |
| `3-202` | Bagi Hasil Manajer (20%) | `eku` (Distribusi) | `D` | Pencairan porsi 20% laba kas sesuai BAP |
| `4-101` | Pendapatan Jasa Foto | `pnd` | `K` | Paket foto (Prewedding, Birthday, Wisuda, Keluarga, Event) |
| `4-102` | Pendapatan Jasa Tambahan | `pnd` | `K` | Additional photo, cetak tambahan, properti ekstra (Balon Tiup, dll.) |
| `4-103` | Pendapatan Pembatalan (DP Hangus) | `pnd` | `K` | Pengakuan DP hangus jika pelanggan membatalkan pesanan |
| `5-101` | Beban Operasional Studio | `bbn` | `D` | Listrik/PLN, internet, cetak, kertas foto, konsumsi, admin bank, sewa, Adobe |
| `5-102` | Beban Tenaga Lepas (Freelance) | `bbn` | `D` | Upah harian fotografer freelance saat studio ramai (non-KPI) |
| `5-103` | Beban Gaji Pokok Pegawai | `bbn` | `D` | Gaji pokok bulat staf tetap, Manajer, dan Pemilik |
| `5-104` | Beban Bonus Pegawai (Bonus A + B) | `bbn` | `D` | Bonus omzet tim & kinerja individu (bayar maks tgl 10, ikut bagi hasil) |
| `5-105` | Beban Depresiasi Aset | `bbn` (Non-Kas) | `D` | Pencatatan penyusutan bulanan (Harga Perolehan / 60 bln; **tidak memotong laba kas**) |

## Pola Jurnal Otomatis Per Skenario Bisnis (`TB_T_JOURNALS` & `TB_T_JOURNAL_LINES`)

1. **Case DP (`payment_type = dp`):**
   - `[D]` `1-101` / `1-102` (Nominal DP)
   - `[K]` `2-101` Uang Muka Pelanggan (DP) (Nominal DP)
2. **Case Lunas di Awal (`payment_type = lunas`):**
   - `[D]` `1-101` / `1-102` (Total harga paket)
   - `[K]` `4-101` Pendapatan Jasa Foto (Total harga paket)
3. **Pelunasan DP (`payment_type = pelunasan`):**
   - `[D]` `1-101` / `1-102` (Sisa bayar = Total - DP)
   - `[D]` `2-101` Uang Muka Pelanggan (DP) (Nominal DP sebelumnya)
   - `[K]` `4-101` Pendapatan Jasa Foto (Total harga paket)
4. **Additional Photo / Tambahan (`payment_type = tambahan`):**
   - `[D]` `1-101` / `1-102` (Nominal layanan tambahan)
   - `[K]` `4-102` Pendapatan Jasa Tambahan (Nominal layanan tambahan)
5. **Batal Pesanan — DP Hangus (`payment_status = batal`):**
   - `[D]` `2-101` Uang Muka Pelanggan (DP) (Nominal DP sebelumnya)
   - `[K]` `4-103` Pendapatan Pembatalan (DP Hangus) (Nominal DP sebelumnya)
6. **Batal Pesanan — DP Refund (`payment_type = refund`):**
   - `[D]` `2-101` Uang Muka Pelanggan (DP) (Nominal DP sebelumnya)
   - `[K]` `1-101` / `1-102` (Nominal refund)
7. **Biaya Operasional Studio (`TB_T_EXPENSES`):**
   - `[D]` `5-101` Beban Operasional Studio (Nominal nota)
   - `[K]` `1-101` / `1-102` (Nominal nota)
8. **Upah Tenaga Lepas / Freelance:**
   - `[D]` `5-102` Beban Tenaga Lepas (Upah harian freelance)
   - `[K]` `1-101` / `1-102` (Upah harian freelance)
9. **Pengadaan Aset (Dana Pemilik, `TB_M_ASSETS` disetujui):**
   - `[D]` `1-201` Aset Tetap Peralatan Studio (Harga perolehan)
   - `[K]` `3-101` Modal Pemilik (Harga perolehan)
10. **Depresiasi Aset Bulanan (`TB_T_ASSET_DEPRECIATIONS`):**
    - `[D]` `5-105` Beban Depresiasi Aset (`Harga / 60`)
    - `[K]` `1-202` Akumulasi Depresiasi Aset (`Harga / 60`)
11. **Gaji Pokok & Bonus Pegawai (`TB_T_PAYROLLS` status `paid`):**
    - `[D]` `5-103` Beban Gaji Pokok Pegawai (Total gaji pokok bulat)
    - `[D]` `5-104` Beban Bonus Pegawai (Total Bonus A + B)
    - `[K]` `1-101` / `1-102` (Total pencairan)
12. **Bagi Hasil 20:80 Sesuai BAP (`TB_T_PROFIT_SHARING` status `final`):**
    - Syarat: `Laba Kas = Total Pendapatan (4-xxx) - Total Beban Kas (5-101 s.d. 5-104) > 0`
    - `[D]` `3-201` Bagi Hasil Pemilik (80% × Laba Kas)
    - `[D]` `3-202` Bagi Hasil Manajer (20% × Laba Kas)
    - `[K]` `1-102` Bank Studio (100% × Laba Kas)

## Skenario Uji Wajib (Spreadsheet & Laporan Oktober 2026)
- `ORD-0001` (Relingga, Birthday Silver Rp 650.000): `JRN-001` DP Rp 50.000 (`1-101` D / `2-101` K) -> `JRN-003` Pelunasan Rp 600.000 (`1-101` D Rp 600.000 + `2-101` D Rp 50.000 / `4-101` K Rp 650.000).
- `ORD-0002` (Fadli, Birthday Gold Rp 800.000): `JRN-002` Lunas di awal Rp 800.000 (`1-101` D / `4-101` K).
- `ORD-0003` (Ilham, Birthday Bronze Rp 300.000): `JRN-004` DP Rp 150.000 -> `JRN-005` Pelunasan Rp 150.000.
- `EXP-0001` (Hasan, Beli Kabel multi-item `6 × Rp 33.500 = Rp 201.000`): `JRN-006` (`5-101` D / `1-101` K).
- **Rekonsiliasi Oktober 2026:** Pemasukan `Rp 24.720.000`, Pengeluaran `Rp 13.454.424`, Laba `Rp 11.265.576` - Potongan Kehadiran `Rp 130.000` = Bagi Hasil `Rp 11.135.576` (`Pemilik 80% = Rp 8.908.461`, `Manajer 20% = Rp 2.227.115`).
