<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

final class Thumbnail
{
    public static function version(Post $post): string
    {
        $path = Storage::disk('public')->path($post->image_path);
        return substr(hash('sha256', $post->image_path.'|'.@filemtime($path).'|'.@filesize($path)), 0, 16);
    }

    public static function directory(int $id): string
    {
        return app()->runningUnitTests()
            ? Storage::disk('public')->path("thumb/$id")
            : public_path("thumb/$id");
    }

    public static function forget(int $id): void
    {
        foreach (glob(self::directory($id).'/*.webp') ?: [] as $file) {
            if (preg_match('/^(360|720)-[a-f0-9]{16}\.webp$/', basename($file))) {
                File::delete($file);
            }
        }
    }

    public static function render(string $path, int $width): ?string
    {
        $info = @getimagesize($path);
        if (!$info || $info[0] <= $width || $info[0] * $info[1] > 10000000 || filesize($path) > 12000000) {
            return null;
        }
        $source = @imagecreatefromstring(file_get_contents($path));
        if (!$source) return null;
        $scaled = imagescale($source, $width);
        if (!$scaled) return null;
        ob_start();
        try {
            return imagewebp($scaled, null, 82) ? ob_get_contents() : null;
        } finally {
            ob_end_clean();
        }
    }
}
