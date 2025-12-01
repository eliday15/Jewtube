<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TestUploadController extends Controller
{
    public function testLimits()
    {
        return response()->json([
            'php_limits' => [
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'max_execution_time' => ini_get('max_execution_time'),
                'max_input_time' => ini_get('max_input_time'),
                'memory_limit' => ini_get('memory_limit'),
            ],
            'laravel_max_file_size' => [
                'validation_rule' => 'max:2097152',
                'bytes' => 2097152 * 1024,
                'readable' => '2GB'
            ],
            'server_info' => [
                'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            ]
        ]);
    }
    
    public function testUpload(Request $request)
    {
        try {
            // Log the actual file size received
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $size = $file->getSize();
                
                \Log::info('File upload attempt', [
                    'size_bytes' => $size,
                    'size_mb' => round($size / 1024 / 1024, 2),
                    'size_gb' => round($size / 1024 / 1024 / 1024, 2),
                ]);
            }
            
            $validated = $request->validate([
                'file' => 'required|file|max:2097152' // 2GB in KB
            ]);
            
            return response()->json([
                'success' => true,
                'file_size' => $request->file('file')->getSize(),
                'file_size_mb' => round($request->file('file')->getSize() / 1024 / 1024, 2),
                'file_name' => $request->file('file')->getClientOriginalName()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'file_size' => $request->hasFile('file') ? $request->file('file')->getSize() : null,
            ], 400);
        }
    }
}