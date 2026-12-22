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
            'sectionOrder' => 'required|array|size:7',
            'sectionOrder.*' => ['required','distinct',Rule::in(['shortcuts','news','courses','director','social','film','lessons'])],
            'hiddenSections' => 'sometimes|array|max:7',
            'hiddenSections.*' => ['required','distinct',Rule::in(['shortcuts','news','courses','director','social','film','lessons'])],
            'externalLinksEnabled' => 'sometimes|boolean',
            'externalLinks' => 'sometimes|array|max:20',
            'externalLinks.*' => 'array:name,url,image,removeImage,logo',
            'externalLinks.*.name' => 'required|string|max:120',
            'externalLinks.*.url' => 'required|url:http,https|max:1000',
            'externalLinks.*.image' => 'nullable|string|max:500',
            'externalLinks.*.removeImage' => 'sometimes|boolean',
            'externalLinks.*.logo' => 'nullable|image|max:2048',
            'hero' => ['required', Rule::in(['featured', 'latest', 'manual', 'off'])],
            'heroPanel' => ['required', Rule::in(['none','director','shortcuts','news','courses','social','film','lessons'])],
            'heroPanelMove' => 'sometimes|boolean',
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
        $externalLinks = [];
        foreach (array_values($data['externalLinks'] ?? []) as $index => $link) {
            $image = $link['image'] ?? '';
            if (!empty($link['removeImage'])) {
                $image = '';
            }
            if ($request->input('action') === 'save' && $request->hasFile("externalLinks.$index.logo")) {
                $image = $request->file("externalLinks.$index.logo")->store('agency-links', 'public');
            }
            $externalLinks[] = ['name' => $link['name'], 'url' => $link['url'], 'image' => $image];
        }
        $settings = [
            'welcome' => $data['welcome'] ?? '',
            'departments' => array_values($data['departments'] ?? []),
            'sectionOrder' => array_values($data['sectionOrder']),
            'hiddenSections' => array_values($data['hiddenSections'] ?? []),
            'externalLinksEnabled' => $request->boolean('externalLinksEnabled'),
            'externalLinks' => $externalLinks,
            'hero' => $data['hero'],
            'heroPanel' => $data['heroPanel'],
            'heroPanelMove' => $request->boolean('heroPanelMove'),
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
            foreach (array_values($data['externalLinks'] ?? []) as $index => $link) {
                if ($request->hasFile("externalLinks.$index.logo")) {
                    $file = $request->file("externalLinks.$index.logo");
                    $settings['externalLinks'][$index]['imageData'] = 'data:'.$file->getMimeType().';base64,'.base64_encode(file_get_contents($file->getRealPath()));
                }
            }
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
