<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Http\Events\RequestHandled;
use App\Models\Category;
use App\Models\DirectorMessage;
use App\Models\Menu;
use App\Models\Post;
use App\Support\PublicCache;
use App\Support\Thumbnail;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.public', function ($view) {
            $view->with('public_menus', PublicCache::menu());
        });

        foreach ([Category::class, Post::class, DirectorMessage::class] as $model) {
            $model::saved(fn () => PublicCache::forgetContent());
            $model::deleted(fn () => PublicCache::forgetContent());
        }
        Menu::saved(fn () => PublicCache::forgetMenu());
        Menu::deleted(fn () => PublicCache::forgetMenu());
        Post::updated(function (Post $post) {
            if ($post->wasChanged('image_path')) Thumbnail::forget($post->id);
        });
        Post::deleted(fn (Post $post) => Thumbnail::forget($post->id));

        // A query-builder bulk delete skips Eloquent model events.
        Event::listen(RequestHandled::class, function (RequestHandled $event) {
            if ($event->request->routeIs('admin.posts.bulkDestroy') && $event->response->isRedirection()
                && $event->request->user() && $event->request->hasSession()
                && $event->request->session()->has('success') && !$event->request->session()->has('errors')) {
                PublicCache::forgetContent();
                foreach (array_slice((array) $event->request->input('ids', []), 0, 50) as $id) {
                    if (is_numeric($id)) Thumbnail::forget((int) $id);
                }
            }
        });
    }
}
