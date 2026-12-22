<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;

/** Public fragments only. Never store a page layout, session, or admin preview. */
final class PublicCache
{
    private const HOME = 'college.home.v1';
    private const FILTERS = 'college.filters.v1';
    private const MENU = 'college.menu.v1';

    private static function store()
    {
        return Cache::store(app()->runningUnitTests() ? 'array' : 'file');
    }

    public static function home(): array
    {
        $settings = HomeNews::read();
        $signature = hash('sha256', serialize([$settings, url('/'), config('app.asset_url'), app()->getLocale()]));
        $cache = self::store();
        $hit = $cache->get(self::HOME);
        if (($hit['signature'] ?? null) === $signature) {
            return $hit['data'];
        }

        $data = HomeNews::content($settings);
        $data['publicBody'] = view('partials.home-body', $data)->render();
        $cache->put(self::HOME, compact('signature', 'data'), 120);
        return $data;
    }

    public static function filters(): array
    {
        return self::store()->remember(self::FILTERS, 600, fn () => [
            Category::orderBy('name')->pluck('name', 'id'),
            Post::min('created_at'),
        ]);
    }

    public static function menu()
    {
        return self::store()->remember(self::MENU, 300, fn () => Menu::navigationTree());
    }

    public static function forgetContent(): void
    {
        self::store()->forget(self::HOME);
        self::store()->forget(self::FILTERS);
    }

    public static function forgetMenu(): void
    {
        self::store()->forget(self::MENU);
    }
}
