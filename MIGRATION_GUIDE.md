# Panduan Migrasi Views ke Package

## Langkah-langkah Memindahkan Views

### 1. Copy Views dari Project ke Package

Jalankan perintah berikut untuk menyalin views:

```bash
# Copy views auth
cp -r resources/views/auth/* packages/arpro/rabc-generator/resources/views/auth/

# Copy views users
cp -r resources/views/users/* packages/arpro/rabc-generator/resources/views/users/

# Copy views roles
cp -r resources/views/roles/* packages/arpro/rabc-generator/resources/views/roles/

# Copy views permissions
cp -r resources/views/permissions/* packages/arpro/rabc-generator/resources/views/permissions/

# Copy views menus
cp -r resources/views/menus/* packages/arpro/rabc-generator/resources/views/menus/

# Copy views aksesRole
cp -r resources/views/aksesRole/* packages/arpro/rabc-generator/resources/views/aksesRole/

# Copy views builder
cp -r resources/views/builder/* packages/arpro/rabc-generator/resources/views/builder/

# Copy layouts dan components
cp -r resources/views/app/* packages/arpro/rabc-generator/resources/views/app/
cp -r resources/views/layouts/* packages/arpro/rabc-generator/resources/views/layouts/
cp -r resources/views/components/* packages/arpro/rabc-generator/resources/views/components/
```

### 2. Update View Paths di Views

Setelah views di-copy, update semua path di views untuk menggunakan namespace package:

**Sebelum:**
```blade
@extends('layouts.app')
@include('app.menu')
```

**Sesudah:**
```blade
@extends('rabc-generator::layouts.app')
@include('rabc-generator::app.menu')
```

### 3. Update Routes di Views

Update semua route references di views:

**Sebelum:**
```blade
route('users.index')
```

**Sesudah:**
```blade
route('racb.users.index')  // Jika menggunakan prefix
// atau tetap route('users.index') jika tidak menggunakan prefix
```

### 4. Copy Migrations

```bash
# Copy migrations yang relevan
cp database/migrations/*_create_menus_table.php packages/arpro/rabc-generator/database/migrations/
cp database/migrations/*_create_menu_permissions_table.php packages/arpro/rabc-generator/database/migrations/
```

### 5. Update Migration Namespace (Optional)

Jika ingin migration menggunakan namespace package, update class name di migration files.

## Catatan Penting

1. **Assets (CSS/JS)**: Pastikan assets (CSS, JS, images) tetap di `public/assets` atau sesuaikan path di views.

2. **Layout Custom**: Jika menggunakan layout custom, pastikan kompatibel dengan package views.

3. **Components**: Update semua component references ke namespace package.

4. **Form Helpers**: Helper functions sudah tersedia di package, tidak perlu di-copy lagi.

## Testing

Setelah migrasi, test semua views:

1. Login page
2. User management
3. Role management
4. Permission management
5. Menu management
6. Builder/Generator

