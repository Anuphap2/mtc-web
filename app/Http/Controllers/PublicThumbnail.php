<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\Thumbnail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PublicThumbnail extends Controller
{
    public function __invoke(Post $post, int $width, string $version)
    {
        abort_unless(in_array($width, [360, 720], true) && $post->image_path, 404);
        $path = Storage::disk('public')->path($post->image_path);
        $original = fn () => redirect(Storage::url($post->image_path));
        if (!function_exists('imagewebp') || !is_file($path)) return $original();
        abort_unless($version === Thumbnail::version($post), 404);

        // The URL matches the file on disk. After the first request IIS/Apache can serve it directly.
        $dir = Thumbnail::directory($post->id);
        $target = "$dir/$width-$version.webp";
        $headers = ['Content-Type' => 'image/webp', 'Cache-Control' => 'public, max-age=86400'];
        if (is_file($target)) return response()->file($target, $headers);

        $store = Cache::store(app()->runningUnitTests() ? 'array' : 'file');
        $key = "thumb-fallback-$width-$version";
        $bytes = $store->get($key);
        if ($bytes === null) {
            $bytes = Thumbnail::render($path, $width);
            if (!$bytes) return $original();
            try {
                File::ensureDirectoryExists($dir, 0755);
                File::replace($target, $bytes, 0644);
            } catch (\ErrorException $e) {
                // Some hosts only allow PHP to write inside storage.
                $store->put($key, $bytes, now()->addDay());
            }
        }
        return response($bytes, 200, $headers);
    }
}
