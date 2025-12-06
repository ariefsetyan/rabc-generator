<?php

namespace Arpro\RabcGenerator\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Cache;
use Arpro\RabcGenerator\Models\Menu;

class RabcGeneratorServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Merge config
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/rabc-generator.php',
            'rabc-generator'
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/../../config/rabc-generator.php' => config_path('rabc-generator.php'),
        ], 'rabc-generator-config');

        // Publish migrations
        $this->publishes([
            __DIR__ . '/../../database/migrations' => database_path('migrations'),
        ], 'rabc-generator-migrations');

        // Publish views
        $this->publishes([
            __DIR__ . '/../../resources/views' => resource_path('views/vendor/rabc-generator'),
        ], 'rabc-generator-views');

        // Load views
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'rabc-generator');

        // Load routes
        $this->loadRoutes();

        // Register Gate untuk mem-bypass permission check untuk administrator
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('administrator')) {
                return true; // Administrator memiliki akses penuh
            }
        });

        // Gate untuk memblokir update untuk admin
        Gate::define('update', function ($user) {
            // Administrator bisa update
            if ($user->hasRole('administrator')) {
                return true;
            }
            // Admin tidak bisa update
            if ($user->hasRole('admin')) {
                return false;
            }
            // Role lain bisa update jika memiliki permission
            return $user->can('update');
        });

        // View composer untuk menu
        View::composer('rabc-generator::app.menu', function ($view) {
            $user = Auth::user();
            
            if (!$user) {
                $view->with('menus', collect([]));
                return;
            }
            
            // Cache key berdasarkan user ID dan roles (untuk invalidate saat role berubah)
            $userRoles = $user->roles->pluck('name')->sort()->implode(',');
            $cacheKey = 'menus_user_' . $user->id . '_' . md5($userRoles);
            $cacheTime = now()->addHours(1); // Cache selama 1 jam
            
            // Coba ambil dari cache, jika tidak ada jalankan query
            $menus = Cache::remember($cacheKey, $cacheTime, function () use ($user) {
                // Administrator memiliki akses penuh ke semua menu
                $isAdministrator = $user->hasRole('administrator');

                // Select hanya kolom yang diperlukan untuk optimasi
                $menus = Menu::whereNull('parent_id')
                    ->select('id', 'title', 'route', 'icon', 'permission_name', 'parent_id', 'order')
                    ->with(['children' => function($query) {
                        $query->select('id', 'title', 'route', 'icon', 'permission_name', 'parent_id', 'order')
                              ->orderBy('order');
                    }])
                    ->orderBy('order')
                    ->get()
                    ->map(function ($menu) use ($user, $isAdministrator) {
                        // Filter children berdasarkan permission
                        $menu->children = $menu->children->filter(function ($child) use ($user, $isAdministrator) {
                            // Administrator memiliki akses penuh
                            if ($isAdministrator) {
                                return true;
                            }
                            // Jika child tidak punya permission_name, tampilkan
                            if (!$child->permission_name) {
                                return true;
                            }
                            // Cek apakah user memiliki permission
                            return $user->can($child->permission_name);
                        });
                        return $menu;
                    })
                    ->filter(function ($menu) use ($user, $isAdministrator) {
                        // Administrator memiliki akses penuh
                        if ($isAdministrator) {
                            return true;
                        }
                        // Jika menu tidak punya permission_name, hanya tampilkan untuk administrator
                        // Atau jika menu punya route dan tidak ada permission yang diperlukan
                        if (!$menu->permission_name) {
                            // Hanya tampilkan jika menu punya route (menu publik)
                            // atau jika menu punya children yang bisa ditampilkan
                            if ($menu->route) {
                                return true;
                            }
                            // Jika menu punya children yang bisa ditampilkan, tampilkan
                            return $menu->children->count() > 0;
                        }
                        // Cek apakah user memiliki permission
                        if (!$user->can($menu->permission_name)) {
                            return false;
                        }
                        // Jika menu punya children, pastikan ada children yang bisa ditampilkan
                        if ($menu->children->count() > 0) {
                            return true;
                        }
                        // Jika menu punya route, tampilkan
                        return $menu->route !== null;
                    });

                return $menus;
            });

            $view->with('menus', $menus);
        });
    }

    /**
     * Load routes
     */
    protected function loadRoutes(): void
    {
        // Load RACB routes
        Route::middleware(['web'])
            ->prefix(config('rabc-generator.route_prefix', 'racb'))
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');
            });

        // Load auth routes
        Route::middleware(['web'])
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../../routes/auth.php');
            });

        // Load builder routes
        Route::middleware(['web', 'auth'])
            ->prefix(config('rabc-generator.builder_prefix', 'builder'))
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../../routes/builder.php');
            });
    }
}

