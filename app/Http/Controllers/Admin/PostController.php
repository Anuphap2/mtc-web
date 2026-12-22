<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache; // 1. เพิ่ม Cache
use Illuminate\Support\Str; // 2. เพิ่ม Str
use Intervention\Image\Laravel\Facades\Image; // 3. เพิ่ม Image

class PostController extends Controller
{
    /* =========================================================
     * 🧭 หน้า Index
     * ========================================================= */
    public function index(Request $request)
    {
        [$sort, $direction, $size] = AdminTable::options($request, ['created_at', 'title', 'is_featured'], 'desc');
        $categories = Category::orderBy('name')->pluck('name', 'id');
        $term = trim($request->string('q')->toString());
        $posts = Post::select('id', 'title', 'category_id', 'image_path', 'pdf_path', 'is_featured', 'created_at')
            ->when($term !== '', fn ($query) => $query->where('title', 'like', "%{$term}%"))
            ->when($request->integer('category'), fn ($query, $id) => $query->where('category_id', $id))
            ->when($request->filled('featured'), fn ($query) => $query->where('is_featured', $request->boolean('featured')))
            ->orderBy($sort, $direction)->orderByDesc('id')->paginate($size)->withQueryString();
        return view('admin.posts.index', compact('posts', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get(['id', 'name']);
        return view('admin.posts.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validatePost($request);

        // Upload files (ใช้ handleFile ที่แก้ไขแล้ว)
        $data['image_path'] = $this->handleFile($request, null, 'image', 'posts/images');
        $data['pdf_path'] = $this->handleFile($request, null, 'pdf', 'posts/pdfs');
        $data['is_featured'] = $request->boolean('is_featured');

        Post::create($data);

        $this->clearCache(); // ล้าง Cache

        return redirect()->route('admin.posts.index')->with('success', 'สร้างข่าวสำเร็จ');
    }

    /* =========================================================
     * ✏️ Edit & Update
     * ========================================================= */
    public function edit(Post $post)
    {
        $categories = Category::orderBy('name')->get(['id', 'name']);
        return view('admin.posts.edit', compact('post', 'categories'));
    }

    public function update(Request $request, Post $post)
    {
        $data = $this->validatePost($request);
        $data['is_featured'] = $request->boolean('is_featured');

        // [!! แก้ไข Bug !!]
        // อัปเดตไฟล์และกำหนดค่าลงใน $data ก่อนที่จะ update
        $data['image_path'] = $this->handleFile($request, $post, 'image', 'posts/images');
        $data['pdf_path'] = $this->handleFile($request, $post, 'pdf', 'posts/pdfs', $request->boolean('remove_pdf'));

        $oldFiles = [$post->image_path, $post->pdf_path];
        $post->update($data);
        $this->cleanUnusedFiles(array_diff($oldFiles, [$post->image_path, $post->pdf_path]));

        $this->clearCache(); // ล้าง Cache

        return redirect()->route('admin.posts.index')->with('success', 'อัปเดตข่าวสำเร็จ');
    }

    /* =========================================================
     * 🗑️ Delete & Bulk Delete
     * ========================================================= */
    public function destroy(Post $post)
    {
        try {
            $post->delete();
            $this->cleanUnusedFiles([$post->image_path, $post->pdf_path]);

            $this->clearCache(); // ล้าง Cache

            return redirect()->route('admin.posts.index')->with('success', 'ลบข่าวสำเร็จ');
        } catch (\Exception $e) {
            Log::error('Delete post error: ' . $e->getMessage());
            return redirect()->route('admin.posts.index')->with('error', 'เกิดข้อผิดพลาดในการลบ');
        }
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|max:50|exists:posts,id',
            'ids.*' => 'integer|distinct',
        ]);

        $posts = Post::whereIn('id', $request->ids)->get(['image_path', 'pdf_path']);
        $deletedCount = Post::whereIn('id', $request->ids)->delete();
        $this->cleanUnusedFiles($posts->flatMap(fn ($post) => [$post->image_path, $post->pdf_path])->all());
        $this->clearCache(); // ล้าง Cache

        return redirect()->route('admin.posts.index')
            ->with('success', "ลบ {$deletedCount} รายการสำเร็จ");
    }

    /* =========================================================
     * 🧩 Private Helpers
     * ========================================================= */
    private function validatePost(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'embed_link' => 'nullable|url|max:1000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240', // 10MB (เพิ่ม webp)
            'pdf' => 'nullable|file|mimes:pdf|max:10240', // รองรับ PDF 10MB
            'remove_pdf' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
        ]);
    }

    private function handleFile(Request $request, ?Post $post, string $field, string $folder, bool $remove = false): ?string
    {
        $key = $field . '_path';
        $destinationPath = public_path("storage/{$folder}");

        // 1. ถ้ามีไฟล์ใหม่อัปโหลด
        if ($request->hasFile($field)) {

            $file = $request->file($field);

            // 1.2 ถ้าเป็นรูปภาพ (image) ให้บีบอัด
            if ($field === 'image') {
                $filename = Str::uuid() . '.webp';
                $path = "{$folder}/{$filename}";

                // สร้าง Directory ถ้ายังไม่มี
                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }

                // บีบอัด, Resize และแปลงเป็น WebP
                $image = Image::read($file->getRealPath());
                $image->scaleDown(width: 1200); // Resize ให้ความกว้างไม่เกิน 1200px
                $image->toWebp(75)->save($destinationPath . '/' . $filename); // แปลงเป็น WebP 75%

                return $path;
            }

            // 1.3 ถ้าเป็นไฟล์อื่น (เช่น pdf) ให้ย้ายไฟล์ปกติ
            $fileName = Str::uuid() . '.pdf';
            $file->move($destinationPath, $fileName);
            return "{$folder}/{$fileName}";
        }

        // 2. ถ้าสั่งลบไฟล์ (เช่น ติ๊ก 'ลบ PDF')
        if ($remove) {
            return null;
        }

        // 3. ไม่มีการเปลี่ยนแปลง (ใช้ไฟล์เดิม)
        return $post?->{$key} ?? null;
    }

    private function cleanUnusedFiles(array $paths): void
    {
        $paths = array_unique(array_filter($paths));
        if (!$paths) {
            return;
        }
        $used = Post::whereIn('pdf_path', $paths)->orWhereIn('image_path', $paths)
            ->get(['pdf_path', 'image_path'])
            ->flatMap(fn ($post) => [$post->pdf_path, $post->image_path])->all();

        foreach (array_diff($paths, $used) as $path) {
            if (!str_contains($path, chr(92)) && preg_match('~^posts/(images|pdfs)/[^/]+$~u', $path)) {
                $this->deleteFile($path);
            }
        }
    }

    private function deleteFile(?string $filePath): void
    {
        if ($filePath && file_exists(public_path("storage/{$filePath}"))) {
            try {
                unlink(public_path("storage/{$filePath}"));
            } catch (\Exception $e) {
                Log::error("Could not delete file: {$filePath}. Error: " . $e->getMessage());
            }
        }
    }

    // [!! เพิ่มใหม่ !!] ฟังก์ชันสำหรับล้าง Cache
    private function clearCache(): void
    {
        Cache::forget('featured_posts');
        Cache::forget('categories_with_posts');
        Cache::forget('director_message');
        Cache::forget('main_menus');
        // เพิ่ม key cache อื่นๆ ที่เกี่ยวข้องกับ Post/Category ที่นี่
    }
}