<?php

namespace App\Services\Api;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    protected $cachePrefix = 'setting_';

    /**
     * Obtener una configuración específica con caché
     */
    public function getSetting($key, $default = null)
    {
        return Cache::rememberForever($this->cachePrefix . $key, function () use ($key, $default) {
            return Setting::where('key', $key)->value('value') ?? $default;
        });
    }

    /**
     * Crear o actualizar una configuración y actualizar la caché
     */
    public function setSetting($key, $value)
    {
        $setting = Setting::updateOrCreate(['key' => $key], ['value' => $value]);

        // Actualizar caché
        Cache::put($this->cachePrefix . $key, $value);

        return $setting;
    }

    /**
     * Verificar si una configuración existe
     */
    public function exists($key)
    {
        return Setting::where('key', $key)->exists();
    }

    /**
     * Eliminar una configuración y limpiar caché
     */
    public function deleteSetting($key)
    {
        Setting::where('key', $key)->delete();
        Cache::forget($this->cachePrefix . $key);
    }

    /**
     * Obtener todas las configuraciones en un array asociativo
     */
    public function getAllSettings()
    {
        return Cache::rememberForever($this->cachePrefix . 'all', function () {
            return Setting::pluck('value', 'key')->toArray();
        });
    }

    /**
     * Resetear todas las configuraciones y limpiar la caché
     */
    public function resetSettings()
    {
        Setting::truncate();
        Cache::flush();
    }
}
