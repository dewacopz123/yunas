# 01. Skema Basis Data ERD Yunas Studio (29 Tabel)

Referensi resmi dari `ERD_Yunas_Studio_Revisi.drawio` (Page 3) menggunakan standar penamaan `TB_M_` (Master) dan `TB_T_` (Transaksi) serta *Foreign Key* fisik `journal_id` ke `TB_T_JOURNALS`.

## Daftar Tabel & Kolom

### `TB_M_CUSTOMERS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `-` | `name: VARCHAR(100)` |
| `UQ` | `phone: VARCHAR(25)` |
| `-` | `email?: VARCHAR(100)` |
| `-` | `portal_password?: VARCHAR(255)` |
| `-` | `source: ENUM(web_booking,walk_in)` |
| `UQ` | `legacy_user_id?: BIGINT UNSIGNED` |
| `-` | `created_at?: TIMESTAMP` |
| `-` | `updated_at?: TIMESTAMP` |

### `TB_M_ROLES`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `UQ` | `role_name: VARCHAR(50)` |
| `-` | `description?: TEXT` |
| `-` | `created_at?: TIMESTAMP` |
| `-` | `updated_at?: TIMESTAMP` |

### `TB_M_USERS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `role_id: BIGINT UNSIGNED` |
| `-` | `name: VARCHAR(100)` |
| `UQ` | `username: VARCHAR(100)` |
| `UQ` | `email?: VARCHAR(100)` |
| `-` | `password: VARCHAR(255)` |
| `-` | `employment_type: ENUM(tetap,freelance)` |
| `-` | `base_salary: DECIMAL(14,2)` |
| `UQ` | `fingerprint_uid?: VARCHAR(50)` |
| `-` | `is_active: BOOLEAN` |
| `-` | `created_at?: TIMESTAMP` |
| `-` | `updated_at?: TIMESTAMP` |

### `TB_T_ATTENDANCES`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK,UQ` | `user_id: BIGINT UNSIGNED` |
| `UQ` | `attendance_date: DATE` |
| `-` | `check_in?: TIME` |
| `-` | `check_out?: TIME` |
| `-` | `sync_source: ENUM(adms,manual_retry)` |
| `-` | `status: ENUM(hadir,izin,alpha,libur)` |

### `TB_M_ASSETS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `UQ` | `asset_code: VARCHAR(25)` |
| `-` | `asset_name: VARCHAR(100)` |
| `FK` | `requested_by: BIGINT UNSIGNED` |
| `FK` | `approved_by?: BIGINT UNSIGNED` |
| `-` | `acquisition_date?: DATE` |
| `-` | `acquisition_cost: DECIMAL(14,2)` |
| `-` | `useful_life_months: INT UNSIGNED` |
| `-` | `status: ENUM(pending,aktif,rawat,non_aktif,ditolak)` |
| `-` | `rejection_note?: TEXT` |
| `FK` | `journal_id?: BIGINT UNSIGNED` |

### `TB_M_EDITING_CAPACITIES`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `UQ` | `date_key: VARCHAR(20)` |
| `-` | `target_date?: DATE` |
| `-` | `capacity: INT UNSIGNED` |
| `-` | `note?: VARCHAR(255)` |
| `FK` | `updated_by?: BIGINT UNSIGNED` |
| `-` | `updated_at?: TIMESTAMP` |

### `TB_T_SALE_PAYMENTS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `sale_id: BIGINT UNSIGNED` |
| `UQ` | `payment_code: VARCHAR(50)` |
| `-` | `payment_type: ENUM(dp,pelunasan,lunas,tambahan,refund)` |
| `-` | `payment_method: ENUM(kas,transfer,qris,payment_gateway)` |
| `-` | `amount: DECIMAL(12,2)` |
| `-` | `status: ENUM(pending,paid,failed,expired,void)` |
| `-` | `paid_at?: DATETIME` |
| `UQ` | `gateway_order_id?: VARCHAR(100)` |
| `-` | `gateway_token?: VARCHAR(255)` |
| `-` | `source: ENUM(kasir,gateway,backfill)` |
| `-` | `proof_file?: VARCHAR(255)` |
| `FK` | `recorded_by?: BIGINT UNSIGNED` |
| `-` | `voided_at?: DATETIME` |
| `-` | `void_reason?: VARCHAR(191)` |
| `UQ` | `backfill_key?: VARCHAR(40)` |
| `-` | `note?: TEXT` |
| `FK` | `journal_id?: BIGINT UNSIGNED` |

### `TB_T_RESCHEDULE_REQUESTS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK,UQ` | `sale_id: BIGINT UNSIGNED` |
| `-` | `old_schedule_date: DATE` |
| `-` | `old_schedule_time: TIME` |
| `-` | `new_schedule_date: DATE` |
| `-` | `new_schedule_time: TIME` |
| `-` | `reason?: TEXT` |
| `-` | `status: ENUM(pending,approved,rejected)` |
| `FK` | `approved_by?: BIGINT UNSIGNED` |
| `-` | `approved_at?: TIMESTAMP` |

### `TB_T_DAILY_TASKS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `user_id: BIGINT UNSIGNED` |
| `FK` | `sale_id?: BIGINT UNSIGNED` |
| `-` | `task_date: DATE` |
| `-` | `task_type: ENUM(checklist_kpi,apresiasi_non_kpi)` |
| `-` | `description: VARCHAR(191)` |
| `-` | `is_completed: BOOLEAN` |
| `-` | `verification_status: ENUM(pending,approved,revisi,rejected)` |
| `FK` | `verified_by?: BIGINT UNSIGNED` |
| `-` | `review_note?: TEXT` |

### `TB_T_ASSET_DEPRECIATIONS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK,UQ` | `asset_id: BIGINT UNSIGNED` |
| `FK` | `journal_id?: BIGINT UNSIGNED` |
| `UQ` | `period_month: CHAR(7)` |
| `-` | `depreciation_amount: DECIMAL(12,2)` |
| `-` | `accumulated_amount: DECIMAL(14,2)` |
| `-` | `book_value: DECIMAL(14,2)` |

### `TB_M_PACKAGES`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `-` | `product_category: VARCHAR(50)` |
| `-` | `package_tier: VARCHAR(80)` |
| `-` | `description?: TEXT` |
| `-` | `current_price: DECIMAL(12,2)` |
| `-` | `max_photos_for_edit: INT UNSIGNED` |
| `-` | `duration_minutes: INT UNSIGNED` |
| `-` | `image?: VARCHAR(255)` |
| `-` | `is_active: BOOLEAN` |
| `-` | `deleted_at?: TIMESTAMP` |

### `TB_T_SALES`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `UQ` | `order_code: VARCHAR(25)` |
| `UQ` | `invoice_number: VARCHAR(50)` |
| `FK` | `customer_id: BIGINT UNSIGNED` |
| `FK` | `package_id?: BIGINT UNSIGNED` |
| `FK` | `handled_by: BIGINT UNSIGNED` |
| `-` | `order_source: ENUM(web_booking,walk_in)` |
| `-` | `package_name_snapshot: VARCHAR(120)` |
| `-` | `price_snapshot: DECIMAL(12,2)` |
| `-` | `session_date?: DATE` |
| `-` | `session_time?: TIME` |
| `-` | `process_status: ENUM(belum_foto,pilih_foto,siap_edit,edit,cetak,selesai,batal)` |
| `-` | `edit_selection_status?: ENUM(draft,submitted,approved,revisi)` |
| `-` | `editing_queued_at?: TIMESTAMP` |
| `-` | `editing_completed_at?: TIMESTAMP` |
| `-` | `drive_link_raw?: VARCHAR(255)` |
| `-` | `drive_link_result?: VARCHAR(255)` |
| `-` | `discount_amount: DECIMAL(12,2)` |
| `-` | `additional_fee: DECIMAL(12,2)` |
| `-` | `total_amount: DECIMAL(12,2)` |
| `-` | `amount_paid: DECIMAL(12,2)` |
| `-` | `payment_status: ENUM(belum_bayar,dp,lunas,batal)` |
| `-` | `revenue_recognized_at?: DATETIME` |
| `-` | `note?: TEXT` |
| `-` | `created_at?: TIMESTAMP` |
| `-` | `updated_at?: TIMESTAMP` |

### `TB_T_KPI_EVALUATIONS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK,UQ` | `user_id: BIGINT UNSIGNED` |
| `FK` | `evaluator_id: BIGINT UNSIGNED` |
| `UQ` | `period_month: CHAR(7)` |
| `-` | `base_score: DECIMAL(5,2)` |
| `-` | `appreciation_pts: DECIMAL(5,2)` |
| `-` | `total_score: DECIMAL(5,2)` |
| `-` | `objection_status: ENUM(none,open,resolved)` |
| `-` | `major_violation: BOOLEAN` |
| `-` | `status: ENUM(draft,revisi,approved)` |
| `-` | `objection_deadline?: DATETIME` |

### `TB_T_PAYROLLS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK,UQ` | `user_id: BIGINT UNSIGNED` |
| `FK` | `kpi_id?: BIGINT UNSIGNED` |
| `UQ` | `period_month: CHAR(7)` |
| `-` | `base_salary: DECIMAL(14,2)` |
| `-` | `bonus_a_omzet: DECIMAL(14,2)` |
| `-` | `bonus_b_kpi: DECIMAL(14,2)` |
| `-` | `total_payout: DECIMAL(14,2)` |
| `-` | `paid_date?: DATE` |
| `-` | `payment_status: ENUM(draft,paid)` |
| `FK` | `journal_id?: BIGINT UNSIGNED` |

### `TB_M_PACKAGE_ITEMS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `package_id: BIGINT UNSIGNED` |
| `-` | `item_category: ENUM(soft_file,cetak,busana,rias,durasi,lain)` |
| `-` | `item_name: VARCHAR(120)` |
| `-` | `default_qty: INT UNSIGNED` |
| `-` | `print_size_label?: VARCHAR(50)` |
| `-` | `note?: TEXT` |

### `TB_T_SALE_CHECKLISTS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `sale_id: BIGINT UNSIGNED` |
| `-` | `item_category: ENUM(soft_file,cetak,busana,rias,lainnya)` |
| `-` | `item_name: VARCHAR(120)` |
| `-` | `target_qty: INT UNSIGNED` |
| `-` | `is_completed: BOOLEAN` |
| `FK` | `verified_by?: BIGINT UNSIGNED` |
| `-` | `verified_at?: DATETIME` |
| `-` | `note?: TEXT` |

### `TB_T_SELECTED_PHOTOS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `sale_id: BIGINT UNSIGNED` |
| `FK` | `sale_addon_id?: BIGINT UNSIGNED` |
| `-` | `file_url: VARCHAR(255)` |
| `-` | `selection_type: ENUM(edit,print,extra_addon)` |
| `-` | `print_size?: VARCHAR(50)` |
| `-` | `qty: INT UNSIGNED` |
| `-` | `status: ENUM(submitted,approved,revisi)` |
| `-` | `note?: TEXT` |
| `-` | `created_at?: TIMESTAMP` |

### `TB_T_EXPENSES`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `UQ` | `expense_code: VARCHAR(25)` |
| `FK` | `recorded_by: BIGINT UNSIGNED` |
| `FK` | `verified_by?: BIGINT UNSIGNED` |
| `-` | `expense_date: DATETIME` |
| `-` | `category: VARCHAR(60)` |
| `-` | `description?: VARCHAR(191)` |
| `-` | `input_source: ENUM(copy_prev,new)` |
| `-` | `total_amount: DECIMAL(14,2)` |
| `-` | `amount_paid: DECIMAL(14,2)` |
| `-` | `payment_status: ENUM(belum_bayar,dp,lunas,batal)` |
| `-` | `receipt_file: VARCHAR(255)` |
| `-` | `is_verified: BOOLEAN` |
| `FK` | `journal_id?: BIGINT UNSIGNED` |

### `TB_T_JOURNALS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `UQ` | `journal_code: VARCHAR(25)` |
| `-` | `transaction_code?: VARCHAR(30)` |
| `-` | `journal_date: DATE` |
| `-` | `reference_type: ENUM(sale,payment,exp,asset,depr,pay,bap,adj)` |
| `-` | `reference_id?: BIGINT UNSIGNED` |
| `FK` | `reversed_journal_id?: BIGINT UNSIGNED` |
| `-` | `pic_name?: VARCHAR(100)` |
| `-` | `description?: TEXT` |
| `FK` | `created_by: BIGINT UNSIGNED` |
| `-` | `is_balanced: BOOLEAN` |

### `TB_M_ADDITIONALS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `-` | `name: VARCHAR(120)` |
| `-` | `category?: VARCHAR(50)` |
| `-` | `current_price: DECIMAL(12,2)` |
| `-` | `is_active: BOOLEAN` |
| `-` | `deleted_at?: TIMESTAMP` |

### `TB_T_SALE_ADDONS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `sale_id: BIGINT UNSIGNED` |
| `FK` | `additional_id: BIGINT UNSIGNED` |
| `-` | `item_name_snapshot: VARCHAR(120)` |
| `-` | `qty: INT UNSIGNED` |
| `-` | `unit_price_snapshot: DECIMAL(12,2)` |
| `-` | `subtotal: DECIMAL(12,2)` |
| `-` | `request_source: ENUM(kasir,portal_customer)` |
| `-` | `request_status: ENUM(approved,pending,rejected)` |
| `FK` | `reviewed_by?: BIGINT UNSIGNED` |
| `-` | `reviewed_at?: TIMESTAMP` |
| `-` | `admin_note?: TEXT` |

### `TB_T_PROMO_SHARES`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `promo_id: BIGINT UNSIGNED` |
| `FK` | `sale_id: BIGINT UNSIGNED` |
| `-` | `phone_number?: VARCHAR(30)` |
| `FK` | `shared_by?: BIGINT UNSIGNED` |
| `-` | `shared_at: TIMESTAMP` |

### `TB_M_PROMOS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `-` | `name: VARCHAR(150)` |
| `-` | `content: TEXT` |
| `-` | `color: VARCHAR(20)` |
| `-` | `is_active: BOOLEAN` |
| `FK` | `created_by?: BIGINT UNSIGNED` |

### `TB_T_EXPENSE_ITEMS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `expense_id: BIGINT UNSIGNED` |
| `FK` | `coa_id: BIGINT UNSIGNED` |
| `-` | `item_name: VARCHAR(100)` |
| `-` | `qty: INT UNSIGNED` |
| `-` | `unit_price: DECIMAL(12,2)` |
| `-` | `amount: DECIMAL(14,2)` |
| `-` | `is_verified: BOOLEAN` |

### `TB_M_COA_ACCOUNTS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `UQ` | `account_code: VARCHAR(15)` |
| `-` | `account_name: VARCHAR(100)` |
| `-` | `account_type: ENUM(aset,kwj,eku,pnd,bbn)` |
| `-` | `normal_balance: ENUM(D,K)` |
| `-` | `usage_note?: TEXT` |

### `TB_T_JOURNAL_LINES`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `journal_id: BIGINT UNSIGNED` |
| `FK` | `coa_id: BIGINT UNSIGNED` |
| `-` | `debit: DECIMAL(14,2)` |
| `-` | `credit: DECIMAL(14,2)` |

### `TB_M_APP_SETTINGS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `UQ` | `setting_key: VARCHAR(100)` |
| `-` | `setting_value?: TEXT` |
| `FK` | `updated_by?: BIGINT UNSIGNED` |

### `TB_T_AUDIT_LOGS`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `FK` | `user_id?: BIGINT UNSIGNED` |
| `-` | `action: VARCHAR(50)` |
| `-` | `entity_type: VARCHAR(60)` |
| `-` | `entity_id: BIGINT UNSIGNED` |
| `-` | `old_values?: JSON` |
| `-` | `new_values?: JSON` |
| `-` | `reason?: TEXT` |
| `-` | `created_at: TIMESTAMP` |

### `TB_T_PROFIT_SHARING`
| Key | Kolom & Tipe Data |
| :---: | :--- |
| `PK` | `id: BIGINT UNSIGNED` |
| `UQ` | `period_month: CHAR(7)` |
| `-` | `total_revenue: DECIMAL(14,2)` |
| `-` | `total_cash_expense: DECIMAL(14,2)` |
| `-` | `cash_profit: DECIMAL(14,2)` |
| `-` | `owner_share_80: DECIMAL(14,2)` |
| `-` | `manager_share_20: DECIMAL(14,2)` |
| `-` | `status: ENUM(draft,rugi_tanpa_bagi_hasil,final)` |
| `FK` | `approved_by?: BIGINT UNSIGNED` |
| `-` | `bap_date?: DATE` |
| `-` | `bap_file?: VARCHAR(255)` |
| `FK` | `journal_id?: BIGINT UNSIGNED` |

## Constraint Unique Komposit Wajib
- `TB_T_ATTENDANCES`: `UNIQUE(user_id, attendance_date)`
- `TB_T_KPI_EVALUATIONS`: `UNIQUE(user_id, period_month)`
- `TB_T_PAYROLLS`: `UNIQUE(user_id, period_month)`
- `TB_T_ASSET_DEPRECIATIONS`: `UNIQUE(asset_id, period_month)`

## Daftar Relasi Utama
- `TB_T_JOURNALS` -> `TB_T_JOURNALS` (koreksi)
- `TB_M_USERS` -> `TB_M_ROLES` (1 : N)
- `TB_M_PACKAGE_ITEMS` -> `TB_M_PACKAGES` (rincian paket)
- `TB_T_SALES` -> `TB_M_CUSTOMERS` (memesan)
- `TB_T_SALES` -> `TB_M_PACKAGES` (dipilih pada)
- `TB_T_SALE_PAYMENTS` -> `TB_T_SALES` (riwayat bayar)
- `TB_T_RESCHEDULE_REQUESTS` -> `TB_T_SALES` (reschedule)
- `TB_T_SALE_CHECKLISTS` -> `TB_T_SALES` (checklist 4 item)
- `TB_T_SELECTED_PHOTOS` -> `TB_T_SALES` (pilih foto)
- `TB_T_SELECTED_PHOTOS` -> `TB_T_SALE_ADDONS` (extra foto)
- `TB_T_SALE_ADDONS` -> `TB_T_SALES` (add-on)
- `TB_T_SALE_ADDONS` -> `TB_M_ADDITIONALS` (master add-on)
- `TB_T_PROMO_SHARES` -> `TB_M_PROMOS` (promo)
- `TB_T_PROMO_SHARES` -> `TB_T_SALES` (kirim ke nota)
- `TB_T_EXPENSE_ITEMS` -> `TB_T_EXPENSES` (item nota)
- `TB_T_EXPENSE_ITEMS` -> `TB_M_COA_ACCOUNTS` (pos COA)
- `TB_T_ASSET_DEPRECIATIONS` -> `TB_M_ASSETS` (susut 60 bln)
- `TB_T_ASSET_DEPRECIATIONS` -> `TB_T_JOURNALS` (jurnal susut)
- `TB_T_JOURNAL_LINES` -> `TB_T_JOURNALS` (entri D/K)
- `TB_T_JOURNAL_LINES` -> `TB_M_COA_ACCOUNTS` (akun COA)
- `TB_T_PROFIT_SHARING` -> `TB_T_JOURNALS` (jurnal 20:80)
- `TB_T_ATTENDANCES` -> `TB_M_USERS` (presensi ADMS)
- `TB_T_DAILY_TASKS` -> `TB_M_USERS` (tugas harian)
- `TB_T_DAILY_TASKS` -> `TB_T_SALES` (sesi foto)
- `TB_T_KPI_EVALUATIONS` -> `TB_M_USERS` (dinilai KPI)
- `TB_T_PAYROLLS` -> `TB_M_USERS` (gaji & bonus)
- `TB_T_PAYROLLS` -> `TB_T_KPI_EVALUATIONS` (dasar Bonus B)
- `TB_T_SALES` -> `TB_M_USERS` (relasi FK)
- `TB_T_SALE_PAYMENTS` -> `TB_M_USERS` (relasi FK)
- `TB_T_RESCHEDULE_REQUESTS` -> `TB_M_USERS` (relasi FK)
- `TB_M_EDITING_CAPACITIES` -> `TB_M_USERS` (relasi FK)
- `TB_T_SALE_CHECKLISTS` -> `TB_M_USERS` (relasi FK)
- `TB_T_SALE_ADDONS` -> `TB_M_USERS` (relasi FK)
- `TB_T_DAILY_TASKS` -> `TB_M_USERS` (relasi FK)
- `TB_T_KPI_EVALUATIONS` -> `TB_M_USERS` (relasi FK)
- `TB_M_ASSETS` -> `TB_M_USERS` (relasi FK)
- `TB_M_ASSETS` -> `TB_M_USERS` (relasi FK)
- `TB_T_EXPENSES` -> `TB_M_USERS` (relasi FK)
- `TB_T_EXPENSES` -> `TB_M_USERS` (relasi FK)
- `TB_T_JOURNALS` -> `TB_M_USERS` (relasi FK)
- `TB_T_PROFIT_SHARING` -> `TB_M_USERS` (relasi FK)
- `TB_T_AUDIT_LOGS` -> `TB_M_USERS` (relasi FK)
- `TB_M_PROMOS` -> `TB_M_USERS` (relasi FK)
- `TB_T_PROMO_SHARES` -> `TB_M_USERS` (relasi FK)
- `TB_M_APP_SETTINGS` -> `TB_M_USERS` (relasi FK)
- `TB_T_EXPENSES` -> `TB_T_JOURNALS` (jurnal beban)
- `TB_T_PAYROLLS` -> `TB_T_JOURNALS` (jurnal gaji)
- `TB_M_ASSETS` -> `TB_T_JOURNALS` (jurnal aset)
- `TB_T_SALE_PAYMENTS` -> `TB_T_JOURNALS` (jurnal bayar)
