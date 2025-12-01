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

    /**
     * CloudFront base URL for direct access
     */
    private const CLOUDFRONT_URL = 'https://dpaskz9rj5m2w.cloudfront.net';

    /*
    Fetch main banner - OPTIMIZED with CloudFront (instant)
    */
    public function fetchMainBanner()
    {
        try {
            // Cache banner URL for 1 hour (uses CloudFront - no signing needed)
            $bannerUrl = Cache::remember('main_banner_cloudfront', 3600, function () {
                $mainBannerPath = $this->settingService->getSetting('main_banner_path');

                if (!$mainBannerPath) {
                    return null;
                }

                return self::CLOUDFRONT_URL . '/' . $mainBannerPath;
            });

            if (!$bannerUrl) {
                return response()->json(['url' => '']);
            }

            return response()->json(['url' => $bannerUrl]);
        } catch (\Exception $e) {
            return response()->json(['url' => '']);
        }
    }
}
