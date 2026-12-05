# Agent Guidelines — BK Connect Core

- **Commit & Push Otomatis**: Setelah menyelesaikan perubahan kode dan memverifikasi hasilnya (mis. `php -l`), selalu lakukan `git add`, `git commit`, dan `git push` ke remote `origin`.
- **Sinkronisasi Modul Theme**: Setiap perubahan pada file `ppb-admin-*.php` di repository ini harus disinkronkan ke folder `inc/` pada `bk-fip-wordpress` (jika relevan).
- **Standar UI `shadcn/ui` Global** (ref: `https://ui.shadcn.com/docs/skills`): Seluruh antarmuka Admin (dan pengembangan UI selanjutnya) wajib menggunakan token semantik `--shadcn-*` dan komponen `.ppb-sc-*` (`Card`, `Field`, `Input`, `Select`, `Button`, `Badge`, `Switch`, `Alert`) yang terpusat di `ppb-portal-hub.php`.
