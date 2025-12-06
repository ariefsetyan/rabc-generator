# Panduan Instalasi Bulder ARBC Generator Package

## Langkah-langkah Instalasi

### 1. Setup Package di Project Laravel

#### Opsi A: Install sebagai Local Package (Development)

Tambahkan repository ke `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "./packages/arpro/rabc-generator"
        }
    ],
    "require": {
        "arpro/rabc-generator": "*"
    }
}
```

Kemudian jalankan:

```bash
composer require arpro/rabc-generator
```

#### Opsi B: Install dari Repository Git

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/yourusername/rabc-generator.git"
        }
    ],
    "require": {
        "arpro/rabc-generator": "dev-main"
    }
}
```

### 2. Publish Assets

```bash
# Publish config
php artisan vendor:publish --tag=rabc-generator-config

# Publish migrations
php artisan vendor:publish --tag=rabc-generator-migrations

# Publish views (optional - untuk override)
php artisan vendor:publish --tag=rabc-generator-views
```

### 3. Setup Database

Pastikan package `spatie/laravel-permission` sudah diinstall dan dikonfigurasi:

```bash
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

### 4. Konfigurasi User Model

Pastikan User model menggunakan trait `HasRoles`:

```php
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;
    // ...
}
```

### 5. Setup Routes

Routes akan otomatis terdaftar melalui Service Provider. Pastikan tidak ada konflik dengan routes yang sudah ada.

### 6. Setup Middleware

Tambahkan middleware auth ke routes yang memerlukan autentikasi:

```php
Route::middleware(['auth'])->group(function () {
    // Routes RACB akan otomatis terdaftar
});
```

### 7. Setup Seeder (Optional)

Buat seeder untuk data awal:

```php
php artisan make:seeder RacbSeeder
```

Contoh seeder:

```php
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

public function run()
{
    // Create roles
    $adminRole = Role::create(['name' => 'administrator']);
    $userRole = Role::create(['name' => 'user']);

    // Create permissions
    $permissions = [
        'create menu',
        'update menu',
        'delete menu',
        'create user',
        'update user',
        'delete user',
        // ... tambahkan permission lainnya
    ];

    foreach ($permissions as $permission) {
        Permission::create(['name' => $permission]);
    }

    // Assign permissions to roles
    $adminRole->givePermissionTo(Permission::all());

    // Create admin user
    $admin = User::create([
        'name' => 'Administrator',
        'email' => 'admin@example.com',
        'password' => bcrypt('password'),
    ]);
    $admin->assignRole('administrator');
}
```

### 8. Setup Views

Jika ingin menggunakan views dari package, pastikan layout utama menggunakan:

```blade
@include('rabc-generator::app.menu')
```

### 9. Testing

Test package dengan mengakses:

- `/login` - Halaman login
- `/racb/users` - Manajemen user (setelah login)
- `/racb/roles` - Manajemen role
- `/racb/permissions` - Manajemen permission
- `/racb/menus` - Manajemen menu
- `/builder` - Generator CRUD

## Troubleshooting

### Error: Class not found

Pastikan autoload sudah di-update:

```bash
composer dump-autoload
```

### Error: Route not found

Pastikan Service Provider sudah terdaftar di `config/app.php` atau menggunakan auto-discovery.

### Error: View not found

Pastikan views sudah di-publish atau package views tersedia di `resources/views/vendor/rabc-generator`.

### Error: Permission denied

Pastikan user sudah memiliki role dan permission yang sesuai.

## Next Steps

Setelah instalasi berhasil:

1. Buat user administrator pertama
2. Setup menu sesuai kebutuhan
3. Buat role dan permission
4. Assign permission ke role
5. Test semua fitur

