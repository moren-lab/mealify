# Mealify 🥗

Mealify adalah aplikasi web untuk rekomendasi resep makanan sehat, analisis nutrisi, dan pengingat pola makan (meal reminder) berbasis PHP & MySQL dengan integrasi API Edamam, Google OAuth, dan PHPMailer.

## 🚀 Fitur Utama
- **Pencarian & Rekomendasi Resep Sehat** (Integrasi Edamam Recipe API v2)
- **Analisis Nutrisi Makanan** (Edamam Nutrition API)
- **Google OAuth Login**
- **Pengingat Jadwal Makan (Meal Reminder)** otomatis via Email (PHPMailer & Windows Task/Batch)
- **Manajemen Pola Makan & Kalori Harian**

## 🛠️ Persyaratan Sistem
- PHP >= 8.0
- Composer
- Web Server (Apache / Laragon / XAMPP)
- MySQL / MariaDB

## 📦 Instalasi & Setup

1. **Clone repository:**
   ```bash
   git clone https://github.com/moren-lab/mealify.git
   cd mealify
   ```

2. **Install Dependensi Composer:**
   ```bash
   composer install
   ```

3. **Konfigurasi Environment:**
   Salin file `.env.example` menjadi `.env`:
   ```bash
   cp .env.example .env
   ```
   Lalu sesuaikan konfigurasi database, Google Client ID, SMTP Email, dan Edamam API Key pada file `.env`.

4. **Jalankan Aplikasi:**
   Buka Laragon / Apache dan akses:
   `http://localhost/mealify/public`
