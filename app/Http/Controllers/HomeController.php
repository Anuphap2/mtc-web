<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use App\Support\HomeNews;
use App\Support\PublicLink;
use App\Support\PublicCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', PublicCache::home());
    }

    private function ranked(string $term)
    {
        $literal = strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);
        return Post::query()->when($term !== '', fn ($query) => $query
            ->whereRaw("(title LIKE ? ESCAPE '!' OR content LIKE ? ESCAPE '!')", ["%$literal%", "%$literal%"])
            ->orderByRaw("CASE WHEN title = ? THEN 0 WHEN title LIKE ? ESCAPE '!' THEN 1 WHEN title LIKE ? ESCAPE '!' THEN 2 ELSE 3 END",
                [$term, "$literal%", "%$literal%"]))
            ->latest()->orderByDesc('id');
    }

    public function allPosts(Request $request, ?Category $category = null)
    {
        $term = Str::substr(trim($request->string('q')->toString()), 0, 100);
        $month = $request->integer('month');
        $year = $request->integer('year');
        $categoryId = $category?->id ?? $request->integer('category');
        [$categories, $first] = PublicCache::filters();
        $years = range(now()->year, min(now()->year, (int) substr($first ?? now()->year, 0, 4) ?: now()->year));
        $posts = $this->ranked($term)
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when(in_array($year, $years), fn ($q) => $q->whereBetween('created_at', ["$year-01-01 00:00:00", "$year-12-31 23:59:59"]))
            ->when($month >= 1 && $month <= 12, fn ($q) => $q->whereMonth('created_at', $month))
            ->paginate(12, ['id', 'title', 'image_path', 'pdf_path', 'created_at', 'category_id'])
            ->withQueryString();
        return view('category-show', compact('posts', 'term', 'categories', 'categoryId', 'month', 'year', 'years'));
    }

    public function category(Category $category, Request $request)
    {
        $term = Str::substr(trim($request->string('q')->toString()), 0, 100);
        $month = $request->integer('month');
        $year = $request->integer('year');
        [$categories, $first] = PublicCache::filters();
        $years = range(now()->year, min(now()->year, (int) substr($first ?? now()->year, 0, 4) ?: now()->year));
        $posts = $this->ranked($term)->where('category_id', $category->id)
            ->when(in_array($year, $years), fn ($q) => $q->whereBetween('created_at', ["$year-01-01 00:00:00", "$year-12-31 23:59:59"]))
            ->when($month >= 1 && $month <= 12, fn ($q) => $q->whereMonth('created_at', $month))
            ->paginate(12, ['id', 'title', 'image_path', 'pdf_path', 'created_at', 'category_id'])
            ->withQueryString();
        $categoryId = $category->id;
        return view('category-show', compact('posts', 'term', 'categories', 'categoryId', 'month', 'year', 'years'));
    }

    public function search(Request $request)
    {
        $term = trim($request->validate(['q' => 'required|string|max:100'])['q']);
        $match = fn ($name) => Str::contains($name, $term, ignoreCase: true);
        $results = [];
        foreach (HomeNews::read()['departments'] as $i => $dept) {
            if ($match($dept['name'])) {
                $results[route('home').'#course-'.$i] = ['สาขาวิชา', $dept['name']];
            }
        }
        $menus = [];
        foreach (Menu::whereNotNull('url')->where('url', '!=', '#')->orderBy('order')->get(['name','url']) as $menu) {
            if ($match($menu->name) && !preg_match('~^(?!https?://)[a-z]+:~i', $menu->url)) {
                $menus[PublicLink::resolve($menu->url)] = ['เมนู', $menu->name];
                if (count($menus) >= 5) break;
            }
        }
        // Some menu labels repeat. Show the linked post title so destinations are distinguishable.
        $links = [];
        foreach (array_keys($menus) as $url) {
            if (preg_match('~/post/([0-9]+)$~', $url, $parts) && $url === route('post.show', $parts[1])) {
                $links[$url] = $parts[1];
            }
        }
        if ($links) {
            $titles = Post::whereKey(array_values($links))->pluck('title', 'id');
            foreach ($links as $url => $id) {
                if ($titles->has($id) && $titles[$id] !== $menus[$url][1]) {
                    $menus[$url][1] .= ' · '.$titles[$id];
                }
            }
        }
        $results += $menus;
        $lookup = fn () => $this->ranked($term)->limit(7)->pluck('title', 'id')->all();
        $titles = $this->cachedTitles($term, $lookup);
        foreach ($titles as $id => $title) {
            $results[route('post.show', $id)] ??= ['ข่าวและเอกสาร', $title];
        }
        return response()->json(collect($results)->map(fn ($item, $url) => [
            'group' => $item[0], 'title' => $item[1], 'url' => $url,
        ])->values());
    }

    private function cachedTitles(string $term, callable $lookup): array
    {
        // Bound the number of cache entries even for arbitrary search input.
        $key = hash('sha256', $term);
        $cache = Cache::store(config('cache.default') === 'array' ? 'array' : 'file');
        $slot = 'site-search-'.substr($key, 0, 2);
        $hit = $cache->get($slot);
        if (($hit['key'] ?? null) !== $key) {
            $hit = ['key' => $key, 'titles' => $lookup()];
            $cache->put($slot, $hit, 45);
        }
        return $hit['titles'];
    }

    public function show(Post $post)
    {
        $post->load('category:id,name');
        $relatedPosts = Post::where('category_id', $post->category_id)->whereKeyNot($post->id)
            ->latest()->limit(3)->get(['id','title','image_path','created_at','pdf_path']);
        $disk = Storage::disk('public');
        $bytes = $post->pdf_path && $disk->exists($post->pdf_path) ? $disk->size($post->pdf_path) : null;
        return view('post-show', compact('post', 'relatedPosts', 'bytes'));
    }

    public function sitemap()
    {
        return response()->stream(function () {
            echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            $emit = fn ($url) => print '<url><loc>'.e($url).'</loc></url>';
            $emit(route('home'));
            $emit(route('posts.index'));
            foreach (Category::select('id')->lazyById() as $cat) $emit(route('category.show', $cat));
            foreach (Post::select('id')->lazyById() as $post) $emit(route('post.show', $post));
            echo '</urlset>';
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
