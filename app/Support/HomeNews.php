<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

final class HomeNews
{
    private const FILE = 'home-news.json';
    private const FIELDS = ['id', 'title', 'category_id', 'image_path', 'pdf_path', 'created_at'];

    public static function catalog(): array
    {
        static $catalog;
        return $catalog ??= require resource_path('departments.php');
    }

    public static function defaults(): array
    {
        return [
            'welcome' => 'วิทยาลัยเทคนิคแม่สอด',
            'departments' => array_map(fn ($row, $key) => [
                'name' => $row['name'], 'description' => $row['description'],
                'url' => $row['url'] ?? null, 'icon' => $key,
            ], self::catalog(), array_keys(self::catalog())),
            'hero' => 'featured', 'limit' => 1, 'picks' => [], 'social' => 1,
            'heroPanel' => 'director', 'heroPanelMove' => true,
            'sectionOrder' => ['shortcuts','news','courses','director','social','film','lessons'],
            'hiddenSections' => [],
            'externalLinksEnabled' => true,
            'externalLinks' => [
                ['name' => 'สำนักงานคณะกรรมการการอาชีวศึกษา', 'url' => 'https://vec.go.th/', 'image' => 'images/agencies/vec.png'],
                ['name' => 'กองบริหารงานบุคคล (HR-VEC)', 'url' => 'https://hr.vec.go.th/', 'image' => 'images/agencies/hr-vec.png'],
                ['name' => 'สถาบันการอาชีวศึกษา (IPA)', 'url' => 'https://ipa.vec.go.th/', 'image' => 'images/agencies/vec.png'],
                ['name' => 'ศูนย์ความปลอดภัย (V-COP)', 'url' => 'https://v-cop.go.th/', 'image' => 'images/agencies/v-cop.png'],
            ],
            'sections' => [
                ['category' => 5, 'area' => 'main', 'count' => 3],
                ['category' => 1, 'area' => 'main', 'count' => 3],
                ['category' => 4, 'area' => 'side', 'count' => 3],
            ],
        ];
    }

    public static function read(): array
    {
        $disk = Storage::disk('local');
        if (!$disk->exists(self::FILE)) {
            return self::defaults();
        }

        try {
            $stored = json_decode($disk->get(self::FILE), true, 512, JSON_THROW_ON_ERROR);
            $settings = $stored + self::defaults();
            // Older admin saves could persist an empty list before visibility was configurable.
            if (!array_key_exists('externalLinksEnabled', $stored) && empty($stored['externalLinks'])) {
                $settings['externalLinks'] = self::defaults()['externalLinks'];
            }

            return $settings;
        } catch (\Throwable $error) {
            report($error);
            return self::defaults();
        }
    }

    public static function save(array $settings): void
    {
        $path = Storage::disk('local')->path(self::FILE);
        File::ensureDirectoryExists(dirname($path));
        File::replace($path, json_encode($settings, JSON_THROW_ON_ERROR), 0600);
    }

    private static function slides(array $settings)
    {
        if ($settings['hero'] === 'off') {
            return collect();
        }
        $query = Post::select('id', 'image_path');
        if ($settings['hero'] === 'manual') {
            $posts = $query->whereKey($settings['picks'])->get()->keyBy('id');
            return collect($settings['picks'])->map(fn ($id) => $posts->get($id))->filter()->values();
        }

        return $query->whereNotNull('image_path')->where('image_path', '!=', '')->when($settings['hero'] === 'featured', fn ($q) => $q->where('is_featured', true))
            ->latest()->orderByDesc('id')->limit($settings['limit'])->get();
    }

    public static function content(array $settings): array
    {
        $sections = collect($settings['sections']);
        $ids = $sections->pluck('category')->push($settings['social'])->filter()->unique();
        $limit = max($settings['social'] ? 3 : 1, $sections->max('count') ?? 0);
        $categories = Category::select('id', 'name')->whereIn('id', $ids)
            ->with(['posts' => fn ($q) => $q->select(self::FIELDS)->latest()->orderByDesc('id')->take($limit)])
            ->get()->keyBy('id');

        $activities = $categories->get($settings['social'])?->posts->take(3) ?? collect();
        $areas = ['main' => collect(), 'side' => collect()];
        foreach ($sections as $section) {
            $category = $categories->get($section['category']);
            if ($category && $category->posts->isNotEmpty()) {
                $category->setRelation('posts', $category->posts->take($section['count']));
                $areas[$section['area']]->push($category);
            }
        }

        $director = \App\Models\DirectorMessage::first();
        $heroStory = $areas['main']->first()?->posts->first() ?? $areas['side']->first()?->posts->first();

        return [
            'sectionOrder' => $settings['sectionOrder'],
            'hiddenSections' => $settings['hiddenSections'],
            'externalLinks' => $settings['externalLinksEnabled'] ? $settings['externalLinks'] : [],
            'welcome' => $settings['welcome'],
            'departments' => $settings['departments'],
            'featuredPosts' => self::slides($settings),
            'mainCategories' => $areas['main'],
            'sidebarCategories' => $areas['side'],
            'activities' => $activities,
            'director' => $director,
            'heroStory' => $heroStory,
            'heroPanel' => $settings['heroPanel'],
            'heroPanelMove' => $settings['heroPanelMove'],
        ];
    }
}
