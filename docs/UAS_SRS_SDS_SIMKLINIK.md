# Dokumen Final SRS dan SDS — SIMklinik

**Mata Kuliah:** IF23P1405 — Pemrograman Web Lanjutan  
**Program Studi / Kelas:** Teknik Informatika / PAGI2  
**Dosen Pengampu:** I Made Winardana, S.Kom., M.Kom.  
**Ujian:** Ujian Akhir Semester (UAS) Ganjil TA. 2026/2027  
**Versi Dokumen:** 2.1 (Final Penyesuaian UAS)  
**Tanggal Soal:** Rabu, 23 Desember 2026 *(catatan: kop formulir PDF berlabel UTS meski nama berkas dan isi memuat ketentuan UAS)*  
**Tanggal Pembaruan Dokumen:** 24 Desember 2026  
**Live Deployment (Frontend):** [https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app)  
**Live Deployment (Backend API):** [https://simklinik-backend.onrender.com/api](https://simklinik-backend.onrender.com/api)  
**Status:** Diselaraskan dengan [Soal-UAS-IF23P1405-PAGI2.pdf](./Soal-UAS-IF23P1405-PAGI2.pdf), [RUBRIK PENILAIAN UJIAN AKHIR SEMESTER.pdf](./RUBRIK%20PENILAIAN%20UJIAN%20AKHIR%20SEMESTER.pdf), [UTS_SRS SDS_SIMKlinik_PWEB Lanjutan.pdf](./UTS_SRS%20SDS_SIMKlinik_PWEB%20Lanjutan.pdf), dan implementasi kode backend saat ini.

> **Catatan kesesuaian tugas:** Repository ini berisi layanan **Backend RESTful API** berbasis Laravel 13.31.0 (PHP 8.5.10), database NoSQL **MongoDB** (`mongodb/laravel-mongodb` ^5.10), dan autentikasi **JWT** (`php-open-source-saver/jwt-auth` ^2.9) dengan hashing password **Bcrypt**. Antarmuka **Frontend** (React.js) dikembangkan pada repository terpisah (`amgydala/klinik-pwebj`) dan telah di-deploy di [https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app). Dokumen ini membedakan secara transparan antara kriteria soal UAS, fitur yang terverifikasi pada kode backend, dan luaran eksternal/pengukuran yang masih perlu dilengkapi.

---

## 1. Pendahuluan

### 1.1 Judul dan Ringkasan Proyek

**SIMklinik — Sistem Informasi Manajemen Klinik Terintegrasi Berbasis RESTful API, Database NoSQL, dan Decoupled Architecture**

*(Penyesuaian dari dokumen UTS yang sempat mencantumkan judul SIMRS; seluruh modul dan ruang lingkup disesuaikan dengan operasional klinik.)*

SIMklinik mendukung pendaftaran dan pemantauan antrean pasien, pengelolaan jadwal praktik dokter, pencatatan rekam medis SOAP, rekomendasi poliklinik berbasis keluhan, inventaris obat berbasis batch FEFO (*First-Expired, First-Out*), penagihan/pembayaran (*billing*), serta pencatatan audit akses rekam medis (*audit trail* kepatuhan UU PDP). Sistem menyediakan RESTful API yang dikonsumsi oleh aplikasi web terpisah.

### 1.2 Latar Belakang dan Identifikasi Masalah

Operasional klinik melibatkan berbagai peran (Pasien, Dokter, Apoteker, dan Admin/Kasir) dengan kebutuhan hak akses berbeda. Pencatatan jadwal, antrean, rekam medis, obat, dan pembayaran yang terpisah menyulitkan pemantauan alur pelayanan serta konsistensi data. Selain itu, data klinis seperti rekam medis SOAP, resep, dan batch obat bersifat dinamis dan berulang.

Untuk mengatasi keterbatasan skema relasional yang kaku, SIMklinik menggunakan **MongoDB** sebagai basis data dokumen NoSQL sehingga atribut klinis dan array (`batches`, `prescriptions`, `allergies`, `chronic_diseases`) dapat disimpan secara fleksibel dalam dokumen JSON. Sistem dibangun dengan pendekatan **Decoupled System**, memisahkan layanan **Frontend** ([https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app)) dan **Backend RESTful API** (Laravel) yang berkomunikasi murni melalui protokol HTTP REST (JSON + JWT Bearer Token).

### 1.3 Tujuan

1. Menyediakan RESTful API terproteksi JWT & RBAC untuk mendukung alur layanan klinik (Pasien, Dokter, Apoteker, Admin).
2. Mengelola alur inti janji temu, antrean, jadwal dokter, rekam medis SOAP, inventaris obat FEFO, dan billing.
3. Mengintegrasikan backend Laravel dengan antarmuka frontend React.js yang responsif pada Desktop maupun Mobile.
4. Menyediakan dokumentasi API, bukti pengujian otomatis (PHPUnit), serta rencana uji performa sesuai ketentuan UAS.
5. Menyatakan secara transparan kesesuaian maupun *gap* antara rubrik UAS dan kondisi implementasi saat ini.

### 1.4 Ruang Lingkup dan Batasan Sistem

**Ruang lingkup inti (MVP):**
- Registrasi pasien, login, refresh token, dan logout berbasis JWT (blacklist aktif).
- Registrasi staf klinis (Dokter/Apoteker) oleh Admin dan registrasi dokter melalui endpoint khusus.
- Profil pasien beserta perhitungan tingkat kelengkapan data (`profile_completeness`).
- Jadwal praktik dokter, booking draft janji temu, rekomendasi dokter berbasis keluhan, konfirmasi antrean, dan tiket antrean publik.
- Pemantauan dan pembaruan status alur antrean pasien (`waiting`, `called`, `in_consultation`, `skipped`, `completed`, `cancelled`).
- Pencatatan rekam medis SOAP dan resep obat serta audit log akses rekam medis (`medical_record_audit_logs`).
- CRUD inventaris obat dengan manajemen batch FEFO dan modul billing/pembayaran.

**Batasan teknis terverifikasi pada proyek saat ini:**

| Komponen | Spesifikasi Aktual |
|---|---|
| Bahasa & Runtime | PHP **8.5.10** (`composer.json`: `^8.3`) |
| Backend API | **Laravel Framework 13.31.0** (`laravel/framework: ^13.17`) |
| Database NoSQL | **MongoDB** (`database.default = mongodb`, paket `mongodb/laravel-mongodb: ^5.10`) |
| Autentikasi API | **JWT** via `php-open-source-saver/jwt-auth: ^2.9` pada guard `api` (`HS256`) |
| Hashing Password | **Bcrypt** (`hashing.driver = bcrypt` via Laravel `Hash`) |
| Masa Berlaku Token | Access token `JWT_TTL = 60` menit; rolling refresh window `JWT_REFRESH_TTL = 10080` menit (7 hari); batas absolut sesi `JWT_SESSION_MAX_LIFETIME = 43200` menit (30 hari); blacklist aktif |
| Frontend Web | React.js pada repository terpisah (`amgydala/klinik-pwebj`), live di [https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app) |
| Format Komunikasi | HTTP RESTful API dengan payload JSON dan header `Authorization: Bearer <token>` |

---

## 2. Spesifikasi Kebutuhan Perangkat Lunak (SRS)

### 2.1 Aktor dan Hak Akses (Role-Based Access Control / RBAC)

| Aktor (`role`) | Hak Akses & Kebutuhan Utama |
|---|---|
| **Pasien** (`patient`) | Mengelola profil mandiri & mengecek kelengkapan data, melihat jadwal/dokter tersedia & rekomendasi keluhan, membuat draft & mengonfirmasi janji temu, memantau antrean sendiri, melihat riwayat medis sendiri, dan melihat tagihan miliknya. |
| **Dokter** (`doctor`) | Mengelola jadwal praktik, memantau dan memperbarui status antrean, melihat profil pasien, melihat daftar obat, serta mengisi rekam medis SOAP dan resep. |
| **Apoteker** (`pharmacist`) | Melihat profil pasien, melihat kunjungan `completed`, mengelola inventaris obat dan batch FEFO (tambah/ubah), serta menerbitkan/memperbarui tagihan pembayaran (*billing*). |
| **Admin** (`admin`) | Mendaftarkan akun staf klinis (dokter/apoteker), mengelola jadwal dokter, memantau antrean, mengelola penuh data obat (termasuk hapus), mengelola billing, melihat profil pasien & riwayat medis, serta mengakses **Audit Log** rekam medis. |

### 2.2 Kebutuhan Fungsional (Functional Requirements)

| ID | Modul / Fitur | Kriteria Penerimaan Ringkas | Status Implementasi Backend |
|---|---|---|---|
| FR-001 | Autentikasi JWT & RBAC | Registrasi, login dengan hashing Bcrypt, validasi middleware JWT (`auth:api`) & role (`role:...`), penanganan token expired/invalid (`401`/`403`), refresh token rotasi, dan logout via blacklist. | **Terimplementasi.** Registrasi publik `/register` membuat akun `patient`; staf klinis didaftarkan melalui `/admin/staff/register` (admin) atau `/doctors/register`. |
| FR-002 | CRUD Entitas Utama NoSQL | Operasi Create, Read, Update, Delete pada minimal 2 koleksi NoSQL berelasi (`users`, `appointments`, `medicines`, `doctor_schedules`, `medical_records`, `billings`). | **Terimplementasi.** CRUD penuh tersedia pada `medicines`; baca/tambah/ubah/nonaktifkan (`is_active=false`) tersedia pada `doctor-schedules`; create/read/update status pada `appointments` dan `billings`. |
| FR-003 | Search, Filtering, & Pagination NoSQL | Pencarian, penyaringan data, dan paginasi menggunakan query native NoSQL. | **Sebagian.** Filtering tersedia pada `GET /appointments` (`status`, `date`, `doctor_id`) dan pencarian dokter pada `GET /appointments/available-doctors`. Pagination tersedia pada `GET /medical-records/audit-logs` (`per_page`, default `20`). Daftar `appointments`, `medicines`, dan `billings` belum memakai pagination; pencarian teks umum belum tersedia. |
| FR-004 | Dashboard & Monitoring | Antarmuka menampilkan ringkasan statistik/kartu informasi sesuai role pengguna. | **Sisi Frontend** ([https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app)); belum diverifikasi langsung di workspace backend ini. |
| FR-005 | Profil Pasien & Kelengkapan Data | Pasien melihat/memperbarui profil sendiri; sistem menghitung persentase dan field kritis yang dibutuhkan sebelum booking. Staf klinis/admin dapat melihat profil pasien. | **Terimplementasi** (`GET/PUT /patient/profile`, `GET /patients/{id}/profile`). |
| FR-006 | Janji Temu, Rekomendasi & Antrean | Pasien membuat draft janji temu, memperoleh daftar dokter tersedia atau rekomendasi berbasis keluhan, mengonfirmasi jadwal, mendapat nomor antrean & `ticket_token`. Tiket dapat dicek via endpoint publik. | **Terimplementasi** (`POST /appointments`, `PATCH /appointments/{id}/draft`, `GET /appointments/available-doctors`, `POST /appointments/recommend`, `POST /appointments/{id}/confirm`, `PATCH /appointments/{id}/status`, `GET /tickets/{id}`). |
| FR-007 | Jadwal Praktik Dokter | Dokter/admin menambah, mengubah, dan menonaktifkan jadwal praktik beserta kuota harian; pengguna terautentikasi dapat melihat jadwal aktif dokter. | **Terimplementasi** (`doctor-schedules`). |
| FR-008 | Rekam Medis SOAP & Audit Trail | Dokter menyimpan SOAP dan resep pada dokumen MongoDB; pasien hanya dapat mengakses riwayat miliknya; setiap akses penting dan percobaan ilegal tercatat ke `medical_record_audit_logs`. | **Terimplementasi** (`POST /medical-records`, `GET /medical-records/patient/{patientId}`, `GET /medical-records/audit-logs`). |
| FR-009 | Inventaris Obat FEFO & Billing | Manajemen obat berbasis array `batches` (`batch_no`, `stock`, `exp_date`); billing merekap biaya dokter/tindakan/obat, status bayar, dan pemotongan stok FEFO otomatis saat lunas atau ditanggung BPJS. | **Terimplementasi** (`medicines` dan `billings`). |

### 2.3 Kebutuhan Non-Fungsional (Non-Functional Requirements)

| ID | Aspek | Kriteria & Target UAS | Status Verifikasi |
|---|---|---|---|
| NFR-SEC-01 | Password Hashing | Password wajib di-hash dengan Bcrypt/Argon2 dan tidak pernah dikembalikan dalam JSON. | **Terverifikasi** (`hashing.driver = bcrypt`, `password` masuk `$hidden` di `User`). |
| NFR-SEC-02 | Keamanan Token & RBAC | JWT dikirim melalui header `Authorization: Bearer <token>` di atas HTTPS; akses tanpa token atau token kedaluwarsa ditolak (`401`); role tidak sesuai ditolak (`403`). | **Terverifikasi** di test suite backend. |
| NFR-PERF-01 | Performa Response Time | Rata-rata waktu respons endpoint utama **< 500 ms** pada pengujian Postman Runner / Apache Benchmark / k6. | **Sebagian (4/5 PASS)** — uji live `https://simklinik-backend.onrender.com` (`200 OK`, JWT aktif, `n=15`): `/api` (`120.3 ms`), `/medicines` (`152.4 ms`), `/audit-logs` (`153.0 ms`), `/billings` (`393.5 ms`); `/appointments` **`1074.3 ms`** karena eager-load tanpa pagination. |
| NFR-PERF-02 | Database Indexing | Penerapan indeks MongoDB pada field yang sering dicari/filter (mis. `users.email`, `doctor_schedules.doctor_id + schedule_date`, `appointments.date + status`). | **Terverifikasi** — **13 indeks kustom** aktif via migrasi `2026_12_25_035257_add_mongodb_indexes.php`; `explain()` membuktikan `EXPRESS_IXSCAN` (`users.email`) dan `IXSCAN` (`appointments`). |
| NFR-API-01 | Standar RESTful & Docs | Format respons JSON konsisten (`status`, `message`, `data`), HTTP status code akurat (`200`, `201`, `400`, `401`, `403`, `404`, `422`, `500`), serta dokumentasi Postman/Swagger siap uji. | Format JSON konsisten & docs lokal di [ENDPOINT_API.md](./ENDPOINT_API.md); tautan workspace publik Postman perlu dipastikan aktif. |
| NFR-TEST-01 | Pengujian Otomatis | Minimal **5 skenario** Unit/Integration Test pada PHPUnit yang menguji alur Auth dan CRUD. | **Terpenuhi** (**38 test lulus**, **278 assertion**, 0 risky, 0 failure). |
| NFR-UX-01 | Usability & Responsivitas | Antarmuka konsisten dengan mockup Figma UTS, responsif di Desktop & Mobile, memiliki loading state, toast/alert, dan validasi form klien. | **Sisi Frontend** ([https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app)); perlu diverifikasi saat *live demo*. |
| NFR-MAINT-01 | Kolaborasi & Git Flow | Riwayat commit merata tiap anggota, *feature branching* (`feature/...`) & PR/merge ke `development`/`main`, serta Project Board berstatus **Done**. | Repository backend saat ini hanya menampilkan branch `main`; perlu dilengkapi bukti branch/merge dan status kartu Notion. |

**Bobot Penilaian UAS (mengacu Rubrik):**
$$\text{Nilai Akhir UAS} = (0.30 \times \text{Bag. 1 Backend \& API}) + (0.30 \times \text{Bag. 2 Frontend}) + (0.20 \times \text{Bag. 3 Testing \& Git}) + (0.20 \times \text{Bag. 4 Live Demo})$$

---

## 3. Desain dan Arsitektur Perangkat Lunak (SDS)

### 3.1 Diagram Arsitektur Decoupled System

```mermaid
flowchart LR
    subgraph Client["Frontend Layer (Decoupled — Vercel)"]
        Desktop["Web Desktop"]
        Mobile["Web Mobile"]
        SPA["React.js SPA\nhttps://klinik-pwebj.vercel.app\nState Management + Axios/Fetch"]
        Desktop --> SPA
        Mobile --> SPA
    end

    subgraph API["Backend REST API Layer (Laravel 13.31.0)"]
        Laravel["Laravel API\nRoute + Controller + Service + Repository\nJWT Guard (auth:api) + CheckRole Middleware"]
    end

    subgraph Data["Database NoSQL Layer (MongoDB)"]
        MongoDB[("MongoDB\nusers, patients, doctors,\ndoctor_schedules, appointments,\nmedical_records, medicines,\nbillings, medical_record_audit_logs")]
    end

    SPA -->|"HTTPS / JSON / Authorization: Bearer <JWT>"| Laravel
    Laravel -->|"mongodb/laravel-mongodb ODM"| MongoDB
```

**Alur kerja request:**
1. Pengguna login melalui endpoint `/api/login` dan menerima token JWT (`access_token`, `token_type: bearer`, `expires_in`).
2. Frontend menyimpan token dan mengirimkannya pada header `Authorization: Bearer <token>` di setiap request terproteksi.
3. Middleware `auth:api` memvalidasi signature, masa berlaku, dan status blacklist token; middleware `role:...` memverifikasi hak akses.
4. Layer `Controller -> Service -> Repository -> Model` mengakses koleksi MongoDB dan mengembalikan respons JSON terstandar (`status`, `message`, `data`).

### 3.2 Perancangan Collection MongoDB

Skema berikut diselaraskan dengan atribut `$fillable` aktual pada model di `app/Models/`. Seluruh `_id` menggunakan ObjectId MongoDB, sedangkan relasi antar-koleksi menggunakan string ID/ObjectId yang divalidasi di layer aplikasi.

#### 1. `users` (`App\Models\User`)
```json
{
  "_id": "ObjectId",
  "name": "Nama Pengguna",
  "email": "user@example.test",
  "password": "$2y$12$...bcrypt-hash...",
  "phone": "08xxxxxxxxxx",
  "address": "Alamat pengguna",
  "role": "patient | doctor | pharmacist | admin",
  "created_at": "ISODate",
  "updated_at": "ISODate"
}
```
*Field `password` dan `remember_token` disembunyikan via `$hidden`.*

#### 2. `patients` (`App\Models\Patient`)
```json
{
  "_id": "ObjectId",
  "user_id": "string (users._id)",
  "nik": "string",
  "bpjs_number": "string (13 digit, opsional)",
  "place_of_birth": "string",
  "date_of_birth": "YYYY-MM-DD",
  "gender": "L | P",
  "blood_type": "A | B | AB | O",
  "rhesus": "+ | -",
  "marital_status": "string",
  "occupation": "string",
  "allergies": ["string"],
  "chronic_diseases": ["string"],
  "emergency_contact_name": "string",
  "emergency_contact_phone": "string",
  "emergency_contact_relation": "string"
}
```

#### 3. `doctors` (`App\Models\Doctor`) & `doctor_schedules` (`App\Models\DoctorSchedule`)
```json
// Collection: doctors
{
  "_id": "ObjectId",
  "user_id": "string (users._id)",
  "str_number": "string",
  "sip_number": "string",
  "specialization": "string",
  "consultation_fee": 50000,
  "gender": "L | P",
  "is_active": true
}

// Collection: doctor_schedules
{
  "_id": "ObjectId",
  "doctor_id": "string (doctors._id)",
  "schedule_date": "YYYY-MM-DD",
  "start_time": "08:00",
  "end_time": "12:00",
  "quota": 20,
  "is_active": true
}
```

#### 4. `appointments` (`App\Models\Appointment`) — Collection Utama
```json
{
  "_id": "ObjectId",
  "patient_id": "string (users._id pasien)",
  "doctor_id": "string (doctors._id) | null saat draft",
  "doctor_schedule_id": "string (doctor_schedules._id) | null saat draft",
  "practice_start_time": "08:00",
  "practice_end_time": "12:00",
  "queue_number": "A-001",
  "date": "YYYY-MM-DD",
  "complaint": "Keluhan pasien",
  "guarantor": "umum | BPJS | asuransi",
  "status": "draft | waiting | called | in_consultation | skipped | completed | cancelled",
  "payment_status": "unpaid | paid | covered_by_bpjs",
  "call_count": 0,
  "last_called_at": "ISODate | null",
  "returned_to_waiting_at": "ISODate | null",
  "is_recalled": false,
  "ticket_token": "string (48 char random untuk tiket publik)",
  "created_at": "ISODate",
  "updated_at": "ISODate"
}
```
*Catatan relasi: `appointments.patient_id` menyimpan `users._id` pasien (bukan `patients._id`), sedangkan `appointments.doctor_id` menyimpan `doctors._id`.*

#### 5. `medicines` (`App\Models\Medicine`) — Embedded Array untuk Batch FEFO
```json
{
  "_id": "ObjectId",
  "name": "Paracetamol 500mg",
  "category": "Tablet",
  "base_price": 5000,
  "batches": [
    {
      "batch_no": "BATCH-2026-A1",
      "stock": 40,
      "exp_date": "2026-11-15"
    },
    {
      "batch_no": "BATCH-2026-B2",
      "stock": 100,
      "exp_date": "2027-05-20"
    }
  ],
  "created_at": "ISODate",
  "updated_at": "ISODate"
}
```
*Catatan: field lama `stock`, `unit_price`, dan `expired_date` masih terdaftar pada `$fillable` untuk kompatibilitas, namun alur FEFO menggunakan `base_price` dan array `batches`.*

#### 6. `medical_records` (`App\Models\MedicalRecord`)
```json
{
  "_id": "ObjectId",
  "appointment_id": "string (appointments._id)",
  "patient_id": "string (users._id)",
  "doctor_id": "string (doctors._id)",
  "subjective": "Pasien mengeluh demam dan pusing 2 hari",
  "objective": "Suhu: 38.5C, Tensi: 120/80 mmHg",
  "assessment": "Febris",
  "plan": "Istirahat cukup dan terapi simptomatik",
  "prescriptions": [
    { "medicine_id": "string", "medicine_name": "Paracetamol 500mg", "qty": 10 }
  ],
  "examined_at": "ISODate"
}
```
*Catatan: `MedicalRecordService::store()` menyimpan field datar `subjective`, `objective`, `assessment`, `plan`, `prescriptions`, dan `examined_at`; field `soap` tetap ada di `$fillable` model untuk kompatibilitas rancangan awal UTS.*

#### 7. `billings` (`App\Models\Billing`)
```json
{
  "_id": "ObjectId",
  "appointment_id": "string (appointments._id)",
  "patient_id": "string (users._id)",
  "doctor_fee": 50000,
  "consultation_fee": 50000,
  "action_fee": 0,
  "medicine_fee": 50000,
  "total_amount": 100000,
  "grand_total": 100000,
  "guarantor": "umum | BPJS | asuransi",
  "payment_status": "unpaid | paid | cancelled | covered_by_bpjs",
  "payment_method": "cash | transfer | asuransi",
  "stock_deducted": false
}
```

#### 8. `medical_record_audit_logs` (`App\Models\MedicalRecordAuditLog`)
```json
{
  "_id": "ObjectId",
  "user_id": "string (users._id)",
  "user_name": "string",
  "user_role": "patient | doctor | pharmacist | admin",
  "patient_id": "string (users._id)",
  "action": "view_history | view_detail | create | update | unauthorized_attempt",
  "medical_record_id": "string | null",
  "ip_address": "string",
  "user_agent": "string",
  "details": { "object": "metadata kontekstual" },
  "accessed_at": "ISODate"
}
```

**Strategi Indexing MongoDB (Rencana Optimasi UAS):**
Field yang direkomendasikan dan perlu diverifikasi indeks aktifnya pada environment uji/produksi:
- `users`: indeks unik pada `email`
- `doctor_schedules`: compound index `{ doctor_id: 1, schedule_date: 1, is_active: 1 }`
- `appointments`: compound index `{ date: 1, status: 1, doctor_id: 1 }` dan `{ patient_id: 1, created_at: -1 }`
- `medical_records`: `{ patient_id: 1, examined_at: -1 }`
- `medical_record_audit_logs`: `{ accessed_at: -1 }`, `{ patient_id: 1, action: 1 }`

### 3.3 Spesifikasi Endpoint RESTful API

Base URL lokal: `http://127.0.0.1:8000/api`. Daftar ini disinkronkan langsung dengan [routes/api.php](../routes/api.php). Endpoint terproteksi wajib menyertakan header `Authorization: Bearer <JWT>`.

#### A. Health Check & Endpoint Publik

| Method | Endpoint | Akses | Fungsi / Deskripsi | HTTP Status |
|---|---|---|---|---|
| GET | `/` | Publik | *Health check* API (`SIMKlinik API v1 is ready`, `version: 1.0.0`). | `200` |
| POST | `/register` | Publik | Registrasi akun **pasien** baru; password di-hash Bcrypt; mengembalikan JWT & `profile_completeness`. | `201` / `422` |
| POST | `/doctors/register` | Publik | Pendaftaran akun dokter beserta profil `doctors`. | `201` / `422` |
| POST | `/login` | Publik | Autentikasi email & password; menerbitkan JWT Token (`access_token`, `token_type`, `expires_in`). | `200` / `401` |
| POST | `/refresh` | JWT Header | Memperbarui/merotasi JWT Token selama masih dalam refresh window 7 hari & batas sesi 30 hari. | `200` / `401` |
| GET | `/tickets/{id}` | Publik | Melihat ringkasan tiket antrean berdasarkan ID/token tiket. | `200` / `404` |

#### B. Autentikasi, Staf & Profil Pasien (Wajib JWT)

| Method | Endpoint | Role Diizinkan | Fungsi / Deskripsi | HTTP Status |
|---|---|---|---|---|
| POST | `/logout` | Semua Role | Mencabut token JWT saat ini melalui blacklist. | `200` / `401` |
| POST | `/admin/staff/register` | `admin` | Mendaftarkan akun staf klinis baru (`doctor` atau `pharmacist`). | `201` / `403` / `422` / `500` |
| GET | `/patient/profile` | `patient` | Melihat profil sendiri beserta persentase kelengkapan data. | `200` / `401` / `403` |
| PUT | `/patient/profile` | `patient` | Memperbarui profil biodata, medis dasar, dan kontak darurat pasien. | `200` / `422` |
| GET | `/patients/{id}/profile` | `doctor`, `pharmacist`, `admin` | Staf melihat profil lengkap pasien berdasarkan ID user/pasien. | `200` / `403` / `404` |

#### C. Janji Temu, Antrean & Jadwal Dokter (Wajib JWT)

| Method | Endpoint | Role Diizinkan | Fungsi / Deskripsi | HTTP Status |
|---|---|---|---|---|
| GET | `/appointments` | `patient`, `doctor`, `admin`, `pharmacist` | Daftar antrean (pasien: milik sendiri; dokter/admin: non-draft; apoteker: hanya `completed`). Mendukung filter `status`, `date`, `doctor_id`. | `200` / `401` |
| GET | `/appointments/available-doctors` | `patient` | Mencari dokter & jadwal aktif berdasarkan tanggal dan keluhan. | `200` / `422` |
| POST | `/appointments/recommend` | `patient` | Rekomendasi dokter/poliklinik berbasis keluhan pada draft janji temu. | `200` / `404` |
| POST | `/appointments` | `patient` | Membuat draft janji temu baru. | `201` / `422` |
| PATCH | `/appointments/{id}/draft` | `patient` | Memperbarui data draft janji temu. | `200` / `404` / `422` |
| POST | `/appointments/{id}/confirm` | `patient` | Mengonfirmasi dokter/jadwal dan menerbitkan nomor antrean serta `ticket_token`. | `200` / `400` / `404` |
| PATCH | `/appointments/{id}/status` | `doctor`, `admin` | Memperbarui status alur antrean (`waiting`, `called`, `in_consultation`, `skipped`, `completed`, `cancelled`). | `200` / `403` / `404` |
| GET | `/doctor-schedules/{doctorId}` | Semua Role (JWT) | Melihat jadwal praktik aktif dokter. | `200` / `404` |
| POST | `/doctor-schedules` | `admin`, `doctor` | Menambah jadwal praktik dokter beserta kuota harian. | `201` / `403` / `422` |
| PUT/PATCH | `/doctor-schedules/{doctor_schedule}` | `admin`, `doctor` | Memperbarui jadwal praktik dokter. | `200` / `403` / `404` |
| DELETE | `/doctor-schedules/{doctor_schedule}` | `admin`, `doctor` | Menonaktifkan jadwal (`is_active=false`) untuk menjaga histori. | `200` / `403` / `404` |

#### D. Rekam Medis, Audit Trail, Inventaris Obat & Billing (Wajib JWT)

| Method | Endpoint | Role Diizinkan | Fungsi / Deskripsi | HTTP Status |
|---|---|---|---|---|
| GET | `/medical-records/audit-logs` | `admin` | Melihat audit trail akses rekam medis (filter `patient_id`, `user_id`, `action` + **pagination** `per_page`). | `200` / `403` |
| POST | `/medical-records` | `doctor` | Menyimpan rekam medis SOAP & resep, mencatat audit log, dan menandai antrean `completed`. | `201` / `403` / `404` / `422` |
| GET | `/medical-records/patient/{patientId}` | `patient`, `doctor`, `admin` | Melihat riwayat medis pasien (pasien hanya miliknya; upaya ilegal dicatat ke audit log). | `200` / `403` |
| GET | `/medicines` | `admin`, `pharmacist`, `doctor` | Daftar seluruh inventaris obat beserta array batch. | `200` / `403` |
| GET | `/medicines/{medicine}` | `admin`, `pharmacist`, `doctor` | Detail satu data obat & batch FEFO. | `200` / `404` |
| POST | `/medicines` | `admin`, `pharmacist` | Menambah obat baru beserta batch awal. | `201` / `403` / `422` |
| PUT/PATCH | `/medicines/{medicine}` | `admin`, `pharmacist` | Memperbarui data obat dan/atau batch stok. | `200` / `403` / `404` |
| DELETE | `/medicines/{medicine}` | `admin` | Menghapus data obat dari inventaris. | `200` / `403` / `404` |
| GET | `/billings` | `admin`, `pharmacist`, `patient` | Daftar tagihan (pasien dibatasi ke miliknya sendiri). | `200` / `403` |
| GET | `/billings/{billing}` | `admin`, `pharmacist`, `patient` | Detail satu tagihan pembayaran. | `200` / `404` |
| POST | `/billings` | `admin`, `pharmacist` | Membuat tagihan kasir pasien; untuk BPJS stok FEFO langsung dipotong. | `201` / `400` / `404` / `422` |
| PUT/PATCH | `/billings/{billing}` | `admin`, `pharmacist` | Memperbarui status pembayaran (`paid`, `cancelled`) & memotong stok FEFO saat lunas. | `200` / `400` / `404` |

### 3.4 Perancangan Mockup, UI/UX, dan Implementasi Frontend

Rancangan antarmuka mengacu pada mockup High-Fidelity UTS di Figma ([Figma SIMklinik](https://www.figma.com/design/Anbx8ANgAxhwGIfQHX85pg/Untitled?node-id=0-1&t=a0nmIa039a6PwTLD-1)) dan telah di-deploy pada [https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app).

| Halaman / Layar | Fitur & Perilaku Utama |
|---|---|
| **Login & Register** | Form autentikasi (email, password, toggle visibility), validasi sisi klien, notifikasi gagal/sukses, dan redirect otomatis sesuai `role`. |
| **Dashboard Sesuai Role** | Kartu ringkasan (*stat cards*) dan navigasi kontekstual untuk Pasien, Dokter, Apoteker, dan Admin. |
| **Manajemen Data (CRUD)** | Tabel antrean & jadwal dengan filter, modal/form pengisian SOAP, pengelolaan batch obat FEFO, serta daftar billing. |
| **Audit Log (Admin)** | Tabel ringkas riwayat akses rekam medis (`user`, `patient`, `action`, waktu akses) dengan pagination. |
| **Responsivitas & UX** | Desktop menggunakan *sidebar* dan tabel penuh; Mobile menggunakan navigasi ringkas (*bottom navigation*) dan tampilan *cards*. Wajib menampilkan *loading indicator/skeleton*, *empty state*, dan pesan error/toast yang informatif. |
| **Keamanan Sisi Klien** | Penyimpanan & pengiriman token JWT pada header `Authorization: Bearer <token>`, *Protected Route* (mencegah akses halaman privat tanpa login), dan tombol Logout. |

---

## 4. Pengujian Perangkat Lunak (Testing) & Evaluasi Kualitas

### 4.1 Unit dan Integration Testing (PHPUnit)

Pengujian otomatis dijalankan menggunakan PHPUnit pada repository backend dengan data uji terisolasi:

```text
vendor/bin/phpunit --testdox --display-all-issues --no-coverage
```

| Ringkasan Eksekusi (24 Desember 2026) | Hasil |
|---|---|
| Total Test | **38** (1 Unit + 37 Feature/Integration) |
| Total Assertion | **278** |
| Durasi Eksekusi | **46,390 detik** |
| Status | **38 lulus tanpa isu**, **0 risky**, **0 failure**, **0 error** |
| File Test Suite | `ComprehensiveEndpointsTest`, `DoctorScheduleTest`, `JwtAuthenticationTest`, `MedicalRecordAuditTrailTest`, `SimKlinikFlowImprovementTest`, `ExampleTest` |

**Cakupan skenario yang telah diuji (melampaui syarat minimal ≥ 5 skenario UAS):**
- **Auth & JWT:** Registrasi pasien, login valid/invalid, hashing password, refresh token rotasi, batas sesi, logout & blokir token blacklist (`401`).
- **RBAC & Keamanan UU PDP:** Penolakan akses lintas role (`403`), larangan pasien mengakses rekam medis pasien lain, dan pencatatan `unauthorized_attempt` ke audit log.
- **CRUD & Alur Klinik:** CRUD obat & batch FEFO, CRUD/penonaktifan jadwal dokter, draft → konfirmasi antrean, filter antrean, rekam medis SOAP, billing & pemotongan stok FEFO.

![Bukti visual hasil eksekusi PHPUnit untuk suite Unit dan Feature](./test-results-unit-integration-uas.png)

> **Catatan:** Hasil di atas membuktikan kualitas backend pada environment lokal setelah perbaikan `ComprehensiveEndpointsTest::test_doctor_can_return_patient_to_waiting_and_recall_after_next_patient` (20 assertion tambahan untuk alur panggil ulang antrean). Penguatan Unit test domain murni tetap dapat ditambahkan bila diperlukan. Tangkap layar lama (`./test-results-unit-integration-uas.png`) sebaiknya diperbarui agar menampilkan hasil `OK (38 tests, 278 assertions)`.

### 4.2 Evaluasi Keamanan JWT

- Secret token disimpan pada environment variable `JWT_SECRET` (dibuat via `php artisan jwt:secret`), tidak di-commit ke Git.
- Algoritma tanda tangan `HS256`, `JWT_TTL=60` menit, `JWT_REFRESH_TTL=10080` menit (7 hari bergulir), dan `JWT_SESSION_MAX_LIFETIME=43200` menit (30 hari absolut).
- Blacklist aktif (`blacklist_enabled = true`) sehingga token lama langsung dicabut saat `logout` maupun `refresh`.
- Password menggunakan hashing **Bcrypt** (`hashing.driver = bcrypt`) dan tidak pernah disertakan dalam payload JWT maupun respons JSON.

### 4.3 Pengujian Performa API (Target NFR < 500 ms)

Pengujian performa live dilakukan pada 25 Desember 2026 ke **`https://simklinik-backend.onrender.com`** menggunakan token JWT aktif (`POST /api/login` → `200`, `n = 15` request berurutan per endpoint, lalu `POST /api/logout` → `200`):

| Endpoint | Method | Status | n | Min | Avg | Max | Target NFR |
|---|---|---|---|---|---|---|---|
| `/api` | GET | `200 OK` | 15 | 109.2 ms | **120.3 ms** | 168.0 ms | **PASS** |
| `/api/medicines` | GET | `200 OK` | 15 | 120.0 ms | **152.4 ms** | 208.2 ms | **PASS** |
| `/api/medical-records/audit-logs` | GET | `200 OK` | 15 | 125.4 ms | **153.0 ms** | 208.1 ms | **PASS** |
| `/api/billings` | GET | `200 OK` | 15 | 282.2 ms | **393.5 ms** | 821.3 ms | **PASS** |
| `/api/appointments` | GET | `200 OK` | 15 | 881.1 ms | **1074.3 ms** | 1339.1 ms | **> 500 ms** *(non-paginated + eager load)* |

![Bukti benchmark performa API Render](./bukti-performa-api-render-2026-12-25.png)

> **Catatan teknis:** Format respons array datar pada `/api/appointments`, `/api/medicines`, dan `/api/billings` sengaja tidak diubah ke objek paginator agar tetap kompatibel dengan frontend live di `https://klinik-pwebj.vercel.app`.

#### Contoh Pengujian Endpoint Live (`200 OK`)

Pengujian sampel endpoint publik (`GET /api`) dan terproteksi JWT (`POST /api/login` → `GET /api/medicines` → `POST /api/logout`) dilakukan langsung pada `https://simklinik-backend.onrender.com`:

![Bukti pengujian sampel endpoint live API SIMklinik](./bukti-uji-endpoint-api-2026-12-25.png)

> Untuk pengujian lengkap seluruh **34 endpoint API** beserta contoh request dan response JSON, silakan akses tautan koleksi **Postman** pada **Lampiran / Bagian 7 (Tautan Repositori, Deployment & Tools Kolaborasi)** di bawah.

### 4.4 Checklist Kesesuaian Luaran Wajib UAS

| No. | Luaran Wajib UAS (Soal Hal. 2) | Bukti / Lokasi Saat Ini | Status |
|---|---|---|---|
| 1 | **Repositori Source Code** (GitHub/GitLab + commit tiap anggota + feature branch & merge) | Backend: [Diwa-code/SIMklinik-Backend](https://github.com/Diwa-code/SIMklinik-Backend) · Frontend: [amgydala/klinik-pwebj](https://github.com/amgydala/klinik-pwebj). | **Sebagian** — repo backend lokal baru memiliki branch `main`; perlu dipastikan branch `development`/`feature/...` dan bukti commit merata ketiga anggota. |
| 2 | **Dokumentasi API Aktif** (Postman Workspace / Swagger UI) | Lokal: [ENDPOINT_API.md](./ENDPOINT_API.md). Undangan Postman tim tercantum pada PDF UTS (hal. 18). | **Perlu verifikasi** — siapkan tautan Postman Workspace publik / Swagger UI yang tidak memerlukan kode undangan privat. |
| 3 | **Laporan Akhir Proyek & Pengujian** (SRS/SDS Final + Test Report Unit/Integrasi & Performa) | Dokumen ini (`UAS_SRS_SDS_SIMKLINIK.md`) + hasil PHPUnit (**38 test lulus, 278 assertion, 0 risky**). | **Sebagian** — tambah bukti indexing `explain()`, dan lampirkan laporan performa `< 500 ms`. |
| 4 | **Project Board** (Trello/Notion/GitLab Board status **Done**) | [Notion Project Board](https://app.notion.com/p/40516b0ae3ca8035919fe23bd3e92f48?v=40516b0ae3ca80a78393000c9cf7d0f2&source=copy_link) (dari PDF UTS). | **Perlu verifikasi** — pastikan seluruh kartu tugas minggu W1–W16 berstatus **Done**. |
| 5 | **Aplikasi Web Full-Stack** (Siap live demo) | Live Frontend: [https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app) terhubung ke RESTful API Laravel + MongoDB. | **Tersedia untuk demo** — uji koneksi end-to-end (CORS, HTTPS, API URL produksi) sebelum sesi presentasi. |

---

## 5. Perbedaan Sanctum dan JWT pada Sistem

| Aspek | Laravel Sanctum (Sebelumnya) | JWT (Digunakan Saat Ini) |
|---|---|---|
| Bentuk token | Personal access token opaque tersimpan di DB. | Token stateless berisi header, payload, dan signature (`HS256`). |
| Validasi & Guard | Lookup token di penyimpanan Sanctum. | Verifikasi signature, expiry (`60` menit), batas sesi (`30` hari), dan blacklist cache via guard `auth:api`. |
| Pencabutan | Hapus token dari tabel token. | Blacklist aktif saat `logout` dan rotasi `refresh`. |
| Kesesuaian Proyek | Tidak lagi dipakai pada route API. | **Aktif** pada seluruh route terproteksi di [routes/api.php](../routes/api.php). |

---

## 6. Timeline Pengerjaan W1–W16 & Pembagian Kerja Tim

### 6.1 Timeline W1–W16

| Minggu | Fase | Kegiatan Utama | Deliverable |
|---|---|---|---|
| W1–W2 | Analisis & Perancangan | Identifikasi masalah klinik, aktor, ruang lingkup, SRS awal. | Draft SRS & backlog awal. |
| W3–W4 | Desain UI/UX & API Spec | Wireframe/mockup Figma, skema MongoDB, kontrak REST API. | Prototype Figma & API Spec. |
| W5–W7 | Persiapan & UTS | Setup repo & board, rancangan arsitektur & testing plan, presentasi UTS. | Dokumen UTS SRS/SDS, mockup, board. |
| W8–W10 | Pengembangan Backend | Laravel REST API, MongoDB ODM, JWT + Bcrypt, RBAC, FEFO, SOAP, PHPUnit. | Backend API & automated tests. |
| W11–W13 | Pengembangan Frontend | React.js sesuai Figma, state management, integrasi API, Protected Route, responsivitas. | Frontend SPA terintegrasi. |
| W14–W15 | Pengujian & Deployment | Uji end-to-end, perbaikan bug, deployment ke Vercel, uji performa. | Aplikasi live & kandidat rilis. |
| W16 | Evaluasi / UAS | Finalisasi SRS/SDS, Test Report, Project Board Done, dan Live Demo UAS. | Paket lengkap luaran UAS. |

### 6.2 Pembagian Kerja Tim (Kelompok 3 Orang)

| No. | Peran (Sesuai Soal UAS) | NIM | Nama Mahasiswa | Tanggung Jawab Utama |
|---|---|---|---|---|
| 1 | **Project Lead & Integration Engineer** *(merangkap Backend Lead pada UTS)* | `2401020056` | I Wayan Diwangga Santa Dinata | Integrasi end-to-end, Git Flow, arsitektur NoSQL MongoDB, RESTful API Laravel, logika FEFO & SOAP, Test Report, dan kesesuaian SRS/SDS. |
| 2 | **Frontend Engineer & QA Engineer** | `2401020068` | I Nyoman Agung Suryanjaya | Antarmuka React.js sesuai mockup Figma UTS, state management, konsumsi API, responsivitas Desktop/Mobile, dan pengujian sistem. |
| 3 | **Backend & API / Security Engineer** | *(Perlu dilengkapi)* | *(Nama Anggota Ketiga)* | Autentikasi JWT, hashing Bcrypt, RBAC, indexing & query NoSQL, serta automated testing. |

> **Catatan:** Dokumen UTS mencatat 2 nama anggota, sedangkan soal UAS mewajibkan 3 anggota tim. Lengkapi NIM dan nama anggota ketiga sebelum pengumpulan resmi.

---

## 7. Tautan Repositori, Deployment & Tools Kolaborasi

| Tool / Luaran | Tautan | Keterangan |
|---|---|---|
| **Live Web App (Frontend)** | [https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app) | Deployment aktif aplikasi web SIMklinik. |
| **GitHub Backend** | [https://github.com/Diwa-code/SIMklinik-Backend](https://github.com/Diwa-code/SIMklinik-Backend) | Source code Laravel REST API, MongoDB ODM, JWT, dan PHPUnit. |
| **GitHub Frontend** | [https://github.com/amgydala/klinik-pwebj](https://github.com/amgydala/klinik-pwebj) | Source code React.js frontend. |
| **Project Board (Notion)** | [Board Notion SIMklinik](https://app.notion.com/p/40516b0ae3ca8035919fe23bd3e92f48?v=40516b0ae3ca80a78393000c9cf7d0f2&source=copy_link) | Papan manajemen tugas Agile (*To Do*, *Doing*, *Done*) hingga minggu ke-16. |
| **Mockup Desain (Figma)** | [Figma SIMklinik](https://www.figma.com/design/Anbx8ANgAxhwGIfQHX85pg/Untitled?node-id=0-1&t=a0nmIa039a6PwTLD-1) | Wireframe dan mockup High-Fidelity UTS (Desktop & Mobile). |
| **Dokumentasi API (Postman)** | Lokal: [ENDPOINT_API.md](./ENDPOINT_API.md) | Tautan undangan tim Postman tercantum pada [UTS_SRS SDS_SIMKlinik_PWEB Lanjutan.pdf](./UTS_SRS%20SDS_SIMKlinik_PWEB%20Lanjutan.pdf) hal. 18 *(tidak disalin mentah ke sini karena memuat `invite_code` privat — ganti dengan tautan workspace publik saat pengumpulan)*. |
| **Dokumen Pendukung Lokal** | [UAS_SRS_SDS_SIMKLINIK.md](./UAS_SRS_SDS_SIMKLINIK.md), [DEMO_ALUR_SIMKLINIK.md](./DEMO_ALUR_SIMKLINIK.md), [ERD.md](./ERD.md), [DFD.md](./DFD.md), [FLOWCHART.md](./FLOWCHART.md), [USE_CASE.md](./USE_CASE.md) | Artefak perancangan dan panduan demonstrasi sistem. |

---

## 8. Rencana Live Demo, Pengujian Langsung & Tanya Jawab (15–20 Menit)

Sesuai ketentuan **Soal UAS Bagian 4 (Bobot 20%)**:

1. **Simulasi Alur Pengguna — End-to-End Demo (7–8 menit):**
   - Registrasi dan login pasien melalui [https://klinik-pwebj.vercel.app](https://klinik-pwebj.vercel.app).
   - Lengkapi profil → buat draft janji temu → lihat dokter tersedia/rekomendasi → konfirmasi nomor antrean & tiket.
   - Login sebagai **Dokter**: pantau antrean, ubah status, isi rekam medis SOAP & resep.
   - Login sebagai **Apoteker**: cek inventaris obat/batch FEFO, buat & selesaikan pembayaran billing (tunjukkan stok berkurang otomatis dari `exp_date` terdekat).
   - Login sebagai **Admin**: buka daftar Audit Log rekam medis & ringkasan dashboard.
2. **Uji Ketahanan & Keamanan — Live Testing (4–5 menit):**
   - Akses endpoint privat tanpa token JWT atau token tercabut → harus menghasilkan `401 Unauthorized`.
   - Akses endpoint khusus dokter/admin menggunakan akun pasien (atau akses rekam medis pasien lain) → harus menghasilkan `403 Forbidden` dan tercatat di audit log.
   - Kirim input form/API tidak valid → harus menampilkan validasi klien / HTTP `422`.
   - Simulasikan tampilan **Mobile** (responsive check tanpa *overflow* atau elemen rusak).
3. **Bedah Kode & Kontribusi Individu (4–7 menit):**
   - Masing-masing anggota menjelaskan modul tanggung jawabnya (arsitektur backend/JWT/FEFO, komponen frontend/state management, dan pengujian/integrasi) serta menjawab pertanyaan teknis dosen pengampu.
