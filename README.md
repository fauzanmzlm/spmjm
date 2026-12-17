# SPMJM

Sistem Pengurusan Maklumat Jururawat Malaysia. Aplikasi ini Laravel 13, dijalankan dengan Laravel Sail.

## Keperluan

Docker Desktop. PostgreSQL pada hos di port 5432 tidak digunakan. Bekas Postgres diterbitkan di port 5433.

## Mula

```bash
cp .env.example .env
php artisan key:generate
```

Isi `DB_PASSWORD` dan `ADMIN_PASSWORD` dalam `.env`, kemudian:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate --seed
```

Aplikasi: http://localhost:8088

Port 8080 pada mesin ini sudah digunakan oleh proses lain, jadi aplikasi diterbitkan di 8088. Tukar `APP_PORT` dan `APP_URL` jika port itu juga diambil.

Akaun pentadbir tempatan menggunakan `ADMIN_EMAIL` dan `ADMIN_PASSWORD`.

Imej aplikasi ialah `sail-8.5/app`. Pangkalan data ialah `postgres:17-alpine`, dengan pangkalan `spmjm` dan `spmjm_testing`.

## Perintah

```bash
./vendor/bin/sail artisan test
./vendor/bin/sail down
```

`vendor/bin/pint` boleh dijalankan pada hos untuk gaya kod.
