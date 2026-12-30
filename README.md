# MW Invoice Blog — WordPress Theme

Tema WordPress ringan, bersih, dan SEO-friendly untuk blog resmi **MW Invoice** (`https://mwinvoice.id/blog/`).

## Fitur Utama
- **Tanpa Elementor**: 100% native WordPress + Gutenberg ready, tanpa jQuery di frontend, tanpa CDN eksternal.
- **Identik dengan Website Induk (`mwinvoice.id`)**: Menggunakan palet *Budgeting Blues* (`#0D47A1`, `#1976D2`, `#42A5F5`, `#90CAF9`, `#E1F5FE`), font lokal `Plus Jakarta Sans` & `IBM Plex Mono`, header royal navy, hero ber-radius khas kanan bawah, dan footer konsisten.
- **Struktur SEO-Friendly**:
  - Hierarki heading ketat (tepat 1 `<h1>` per halaman).
  - Connected JSON-LD `@graph` (`Organization`, `WebSite` + `SearchAction`, `BreadcrumbList`, `BlogPosting`) dengan auto-detect anti-duplikat (otomatis nonaktif jika Yoast SEO / Rank Math / AIOSEO aktif).
  - Open Graph & Twitter Card bawaan.
  - Daftar Isi (Table of Contents) otomatis untuk artikel dengan minimal 2 subjudul `<h2>`/`<h3>`.
  - Waktu baca, tanggal pembaruan artikel (`Diperbarui`), breadcrumb visual, dan artikel terkait otomatis.
- **Siap Auto-Update via GitHub Releases**:
  - Terintegrasi langsung di `Appearance → Themes` dan `Appearance → Update GitHub`.
  - Workflow GitHub Actions (`.github/workflows/release.yml`) otomatis membangun & melampirkan `mw-invoice-blog.zip` setiap kali Anda push tag rilis `v1.0.x`.

## Cara Instalasi Awal
1. Unggah `mw-invoice-blog.zip` di **Appearance → Themes → Add New → Upload Theme** pada `https://mwinvoice.id/blog/wp-admin/`.
2. Aktifkan tema **MW Invoice Blog**.
3. Sesuaikan pengaturan opsional di **Appearance → Customize → Pengaturan Blog MW Invoice**.

## Cara Rilis Update via GitHub
1. Push folder `mw-invoice-blog` ke repositori GitHub (mis. `mataramweb/mw-invoice-blog`).
2. Naikkan nomor `Version:` di `style.css` (mis. `1.0.1`), commit & push.
3. Buat dan push tag:
   ```bash
   git tag v1.0.1
   git push origin v1.0.1
   ```
4. GitHub Actions otomatis mempublikasikan rilis `v1.0.1` dengan lampiran `mw-invoice-blog.zip`.
5. Di WordPress Admin, buka **Appearance → Update GitHub → Cek Update dari GitHub Sekarang** lalu klik **Update Now**.
