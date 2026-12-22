<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::navigationTree();

        return view('admin.menus.index', compact('menus'));
    }

    public function create()
    {
        return $this->form(new Menu());
    }

    private function form(Menu $menu)
    {
        $path = old('url', $menu->url ?? '');
        $selected = is_string($path) && preg_match('~^/post/([0-9]+)$~', $path, $matches)
            ? Post::whereKey($matches[1])->value('title')
            : null;

        return view('admin.menus.form', [
            'menu' => $menu,
            'parentMenus' => $this->getParentMenus($menu->id),
            'positions' => Menu::orderBy('order')->orderBy('id')->get(['id', 'name', 'parent_id']),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'selectedTitle' => $selected,
        ]);
    }

    public function postOptions(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:255', 'cursor' => 'nullable|string|max:512']);
        $term = trim($request->string('q')->toString());
        $posts = Post::query()
            ->when($term !== '', fn ($query) => $query->where('title', 'like', "%{$term}%"))
            ->orderByDesc('id')->cursorPaginate(20, ['id', 'title']);

        return response()->json([
            'items' => $posts->items(),
            'next' => $posts->nextCursor()?->encode(),
            'previous' => $posts->previousCursor()?->encode(),
        ]);
    }

    public function preview(Request $request)
    {
        $items = Menu::orderBy('order')->orderBy('id')->get(['id', 'name', 'url', 'parent_id']);
        $editing = $items->firstWhere('id', $request->integer('editing'));
        $parent = $request->integer('parent') ?: null;
        $draft = new Menu(['name' => 'ชื่อเมนูใหม่', 'url' => $request->boolean('group') ? '#' : '/']);
        $draft->id = -1;
        $draft->parent_id = $parent;
        $position = $request->input('position');
        $list = $items->toBase()->reject(fn ($item) => $item === $editing)->values();
        $index = $list->count();
        if ($position === 'first') {
            $index = 0;
        } elseif ($position === 'keep' && $editing && $editing->parent_id === $parent) {
            $index = $items->search($editing);
        } elseif (is_numeric($position)) {
            $after = $list->search(fn ($item) => $item->id === (int) $position);
            if ($after !== false) {
                $index = $after + 1;
            }
        }
        $list->splice($index, 0, [$draft]);
        foreach ($list as $item) {
            if ($editing && $item->parent_id === $editing->id) {
                $item->parent_id = -1;
            }
        }
        $groups = $list->groupBy('parent_id');
        foreach ($list as $item) {
            $item->setRelation('children', $groups->get($item->id, collect()));
        }
        if ($draft->url === '#' && $draft->children->isEmpty()) {
            $example = new Menu(['name' => 'ตัวอย่างรายการด้านใน', 'url' => '#']);
            $example->setRelation('children', collect());
            $draft->setRelation('children', collect([$example]));
        }

        return view('admin.menus.preview', ['public_menus' => $groups->get('', collect())]);
    }

    public function store(Request $request)
    {
        $menu = new Menu();
        $this->saveMenu($request, $menu);
        if ($menu->url === '#') {
            return redirect()->route('admin.menus.create', ['parent_id' => $menu->id])
                ->with('success', 'สร้างปุ่ม “'.$menu->name.'” แล้ว เลือกหน้าแรกที่ต้องการใส่ไว้ข้างใน');
        }
        return redirect()->route('admin.menus.index')->with('success', 'สร้างเมนูสำเร็จ');
    }

    public function edit(Menu $menu)
    {
        return $this->form($menu);
    }

    public function update(Request $request, Menu $menu)
    {
        $this->saveMenu($request, $menu);
        return redirect()->route('admin.menus.index')->with('success', 'อัปเดตเมนูสำเร็จ');
    }

    public function destroy(Menu $menu)
    {
        if ($menu->children()->exists()) {
            return back()->with('error', 'ย้ายเมนูย่อยก่อนลบเมนูหลัก');
        }
        $menu->delete();
        return redirect()->route('admin.menus.index')->with('success', 'ลบเมนูสำเร็จ');
    }

    private function saveMenu(Request $request, Menu $menu): void
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'url' => ['required', 'string', 'max:255', 'not_regex:~^(?!https?://)[a-z][a-z0-9+.\\-]*:~i'],
            'parent_id' => ['nullable', 'integer', Rule::in($this->getParentMenus($menu->id)->pluck('id'))],
            'position' => ['nullable', 'string', 'regex:/^(keep|first|last|[0-9]+)$/'],
        ], [
            'name.required' => 'กรุณาใส่ชื่อเมนู',
            'url.required' => 'กรุณาเลือกหน้าปลายทางหรือใส่ลิงก์',
            'url.not_regex' => 'กรุณาใช้ลิงก์ที่ขึ้นต้นด้วย https:// หรือ /',
            'parent_id.in' => 'กรุณาเลือกเมนูหลักใหม่',
        ]);
        $parent = $data['parent_id'] ?? null;
        if ($data['url'] === '#' && $parent && Menu::whereKey($parent)->whereNotNull('parent_id')->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'เมนูระดับสุดท้ายต้องมีหน้าปลายทาง']);
        }
        $position = $data['position'] ?? 'keep';
        unset($data['position']);

        DB::transaction(function () use ($menu, $data, $parent, $position) {
            $sameGroup = $menu->exists && (string) $menu->parent_id === (string) $parent;
            $menu->fill($data);
            $menu->parent_id = $parent;
            if ($position === 'keep' && $sameGroup) {
                $menu->save();
                return;
            }

            $siblings = Menu::where('parent_id', $parent)
                ->when($menu->exists, fn ($query) => $query->whereKeyNot($menu->id))
                ->orderBy('order')->orderBy('id')->lockForUpdate()->get();
            $index = $position === 'first' ? 0 : $siblings->count();
            if (is_numeric($position)) {
                $after = $siblings->search(fn ($item) => $item->id === (int) $position);
                if ($after === false) {
                    throw ValidationException::withMessages(['position' => 'เลือกตำแหน่งอีกครั้ง เมนูนี้ถูกย้ายหรือลบแล้ว']);
                }
                $index = $after + 1;
            }
            $siblings->splice($index, 0, [$menu]);
            foreach ($siblings as $i => $item) {
                $item->order = $i + 1;
                if ($item->isDirty()) {
                    $item->save();
                }
            }
        });
    }

    private function getParentMenus(int $excludeId = null)
    {
        $menus = Menu::orderBy('name')->get(['id', 'parent_id', 'name']);
        $groups = $menus->groupBy('parent_id');
        $children = $groups->get($excludeId, collect());
        $hasChildren = $excludeId && $children->isNotEmpty();
        $hasGrandchildren = $hasChildren && $children->contains(fn ($child) => $groups->has($child->id));

        $options = collect();
        foreach ($groups->get('', collect()) as $root) {
            if ($root->id === $excludeId || $hasGrandchildren) {
                continue;
            }
            $options->push($root);
            if (!$hasChildren) {
                foreach ($groups->get($root->id, collect()) as $child) {
                    if ($child->id !== $excludeId) {
                        $child->name = $root->name.' › '.$child->name;
                        $options->push($child);
                    }
                }
            }
        }

        return $options;
    }

}
