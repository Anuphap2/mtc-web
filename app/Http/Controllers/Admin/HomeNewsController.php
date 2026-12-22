<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Support\HomeNews;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HomeNewsController extends Controller
{
    public function edit()
    {
        $settings = HomeNews::read();
        $categories = Category::orderBy('name')->pluck('name', 'id');
        $settings['sections'] = collect($settings['sections'])->filter(fn ($row) => $categories->has($row['category']))->values()->all();
        if (!$categories->has($settings['social'])) {
            $settings['social'] = null;
        }
        $ids = old('picks', session()->hasOldInput() ? [] : $settings['picks']);
        $ids = collect(is_array($ids) ? $ids : [])->filter(fn ($id) => is_numeric($id))->take(10)->values()->all();
        $titles = Post::whereKey($ids)->pluck('title', 'id');
        $picks = collect($ids)->filter(fn ($id) => $titles->has($id))
            ->map(fn ($id) => ['id' => (int) $id, 'title' => $titles[$id]])->values();

        return view('admin.home-news', compact('settings', 'categories', 'picks'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:preview,save',
            'welcome' => 'nullable|string|max:80',
            'departments' => 'sometimes|array|max:60',
            'departments.*' => 'array:name,description,url,icon',
            'departments.*.name' => 'required|string|max:100',
            'departments.*.description' => 'nullable|string|max:250',
            'departments.*.url' => 'nullable|url:http,https|max:1000',
            'departments.*.icon' => ['required', 'integer', Rule::in(array_keys(HomeNews::catalog()))],
            'hero' => ['required', Rule::in(['featured', 'latest', 'manual', 'off'])],
            'limit' => 'required|integer|min:1|max:10',
            'picks' => 'required_if:hero,manual|array|max:10|exists:posts,id',
            'picks.*' => 'integer|distinct',
            'social' => 'nullable|integer|exists:categories,id',
            'sections' => 'sometimes|array|max:12',
            'sections.*' => 'array:category,area,count',
            'sections.*.category' => ['required', 'integer', 'distinct', Rule::in(Category::pluck('id'))],
            'sections.*.area' => 'required|in:main,side',
            'sections.*.count' => 'required|integer|min:1|max:9',
        ], [
            'departments.*.name.required' => 'กรุณาใส่ชื่อสาขาวิชา',
            'departments.*.url.url' => 'ลิงก์สาขาต้องขึ้นต้นด้วย https:// หรือ http://',
            'sections.*.count.*' => 'กรุณาใส่จำนวนข่าวตั้งแต่ 1 ถึง 9',
            'picks.required_if' => 'เลือกอย่างน้อยหนึ่งข่าวสำหรับสไลด์',
            'sections.*.category.distinct' => 'เลือกประเภทข่าวซ้ำ กรุณาเลือกเพียงครั้งเดียว',
            'sections.*.category.required' => 'เลือกประเภทข่าวให้ครบทุกแถว',
        ]);
        $settings = [
            'welcome' => $data['welcome'] ?? '',
            'departments' => array_values($data['departments'] ?? []),
            'hero' => $data['hero'],
            'limit' => (int) $data['limit'],
            'picks' => array_map('intval', array_values($data['picks'] ?? [])),
            'social' => (int) ($data['social'] ?? 0) ?: null,
            'sections' => array_values(array_map(fn ($row) => [
                'category' => (int) $row['category'],
                'area' => $row['area'],
                'count' => (int) $row['count'],
            ], $data['sections'] ?? [])),
        ];

        if ($request->input('action') === 'preview') {
            return view('home', HomeNews::content($settings) + ['previewNews' => true]);
        }
        try {
            HomeNews::save($settings);
        } catch (\Throwable $error) {
            report($error);
            return back()->withInput()->withErrors(['settings' => 'บันทึกไม่ได้ กรุณาตรวจสิทธิ์เขียนใน storage/app/private']);
        }

        return redirect()->route('admin.home-news.edit')->with('success', 'บันทึกหน้าแรกแล้ว');
    }
}
