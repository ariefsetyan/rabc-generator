<?php

namespace Arpro\RabcGenerator\Helpers;

use Illuminate\Support\Facades\Cache;

class CacheHelper
{
    /**
     * Clear menu cache untuk semua user atau user tertentu
     * 
     * @param int|null $userId ID user tertentu, null untuk clear semua
     */
    public static function clearMenuCache($userId = null)
    {
        if ($userId) {
            // Clear cache untuk user tertentu
            // Karena cache key menggunakan hash roles, kita perlu clear semua pattern
            $pattern = 'menus_user_' . $userId . '_*';
            
            // Jika menggunakan Redis
            if (config('cache.default') === 'redis') {
                $keys = Cache::getRedis()->keys($pattern);
                if (!empty($keys)) {
                    Cache::getRedis()->del($keys);
                }
            } else {
                // Untuk file cache, clear semua menu cache (lebih aman)
                self::clearAllMenuCache();
            }
        } else {
            // Clear semua menu cache
            self::clearAllMenuCache();
        }
    }
    
    /**
     * Clear semua menu cache
     */
    public static function clearAllMenuCache()
    {
        // Clear semua cache yang berhubungan dengan menu
        // Hati-hati: ini akan clear semua cache, gunakan dengan bijak
        // Alternatif: gunakan cache tags jika menggunakan Redis
        if (config('cache.default') === 'redis') {
            // Jika menggunakan Redis dengan tags
            Cache::tags(['menus'])->flush();
        } else {
            // Untuk file cache, flush semua (atau bisa lebih spesifik)
            Cache::flush();
        }
    }
    
    /**
     * Clear menu cache setelah update menu atau permission
     */
    public static function clearMenuCacheAfterUpdate()
    {
        // Clear cache untuk semua user karena menu/permission berubah
        self::clearAllMenuCache();
        
        // Clear permission cache juga
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
}

