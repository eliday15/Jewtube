<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\NormalUser;
use App\Services\Api\S3Service;
use App\Services\Api\SettingService;
use Dotenv\Exception\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{

    protected $settingService;
    protected $s3Service;

    public function __construct(SettingService $bannerService, S3Service $s3Service)
    {
        $this->settingService = $bannerService;
        $this->s3Service = $s3Service;
    }

    public function editMainBanner(Request $request)
    {
        try {
            $data = $request->validate([
                'banner' => 'required|file|mimes:jpg,jpeg,png,gif,webp|max:2048',
            ]);

            // Subir el archivo al bucket de S3
            if ($request->hasFile('banner')) {
                $mainBannerPath = $this->settingService->getSetting('main_banner_path');
                if ($mainBannerPath) {
                    $deleted = $this->s3Service->deleteFile($mainBannerPath);
                }

                $file = $request->file('banner');
                $filePath = 'settings/banners/' . uniqid() . '.' . $file->getClientOriginalExtension();

                // Subir el archivo al bucket S3
                $bannerUploaded = $this->s3Service->uploadFile($filePath, $file);

                // Construir manualmente la URL almacenada
                $data['banner'] = [];
                $data['banner_path'] = $filePath;
            }

            if ($bannerUploaded) {
                $this->settingService->setSetting('main_banner_path', $data['banner_path']);

                return back()->with(['success' => 'Banner subido correctamente']);
            }

            return back()->with(['error' => 'Error al subir el banner']);
        } catch (ValidationException $e) {
            return back()->with(['error' => 'Error al subir el banner']);
        }
    }

    /*
    Fetch main banner
    */
    public function fetchMainBanner()
    {
        try {
            // Validar la solicitud
            $data = request()->validate([
                'email' => ['required', 'email'],
            ]);

            // Buscar o crear el usuario
            $normalUser = NormalUser::firstOrCreate(['email' => $data['email']]);

            // Obtener el banner de la configuración
            $mainBannerPath = $this->settingService->getSetting('main_banner_path');

            // Verificar si hay un banner configurado
            if (!$mainBannerPath) {
                return response()->json(['error' => 'No hay banner disponible'], 404);
            }

            // Verificar caché antes de generar la URL
            $cacheKey = 's3-url-' . $mainBannerPath;
            if (Cache::has($cacheKey)) {
                return response()->json(['url' => Cache::get($cacheKey)]);
            }

            // Generar URL de S3 con tiempo limitado
            $mainBannerUrl = $this->s3Service->generateTemporaryUrl($mainBannerPath, '15 minutes');

            // Guardar en caché (14 minutos)
            Cache::put($cacheKey, $mainBannerUrl, now()->addMinutes(15));

            return response()->json(['url' => $mainBannerUrl]);
        } catch (ValidationException $e) {
            return response()->json(['error' => 'Error de validación'], 400);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error interno', 'message' => $e->getMessage()], 500);
        }
    }
}
