<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (!function_exists('saveBase64Image')) {
    function saveBase64Image($base64Image, $folder = 'uploads', $prefix = 'image')
    {
        try {
            // Match and extract extension
            if (preg_match('/^data:image\/(\w+);base64,/', $base64Image, $matches)) {
                $extension = strtolower($matches[1]);
                $allowedExtensions = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
                if (!in_array($extension, $allowedExtensions)) {
                    $extension = 'png';
                }
            } else {
                return null; // Invalid format
            }

            // Remove the base64 prefix
            $base64Data = preg_replace('/^data:image\/\w+;base64,/', '', $base64Image);

            // Prepare filename
            $folder = trim($folder, '/');
            $filename = "{$folder}/" . Str::slug($prefix) . '_' . time() . '.' . $extension;

            // Save to storage/public
            Storage::disk('public')->put($filename, base64_decode($base64Data));

            return $filename;
        } catch (\Exception $e) {
            \Log::error('Base64 image save failed', ['error' => $e->getMessage()]);
            return null;
        }
    }
}

if (!function_exists('setting')) {
    function setting($key, $default = null)
    {
        if (is_null($key)) {
            return new App\Models\Setting();
        }

        if (is_array($key)) {
            return App\Models\Setting::set($key[0], $key[1]);
        }

        $value = App\Models\Setting::get($key);

        return is_null($value) ? value($default) : $value;
    }
}

