<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with('children.children')
            ->whereNull('parent_id')
            ->orderBy('order', 'asc')
            ->get();

        return view('admin.menus.index', compact('menus'));
    }

    public function create()
    {
        return view('admin.menus.create', [
            'parentMenus' => $this->getParentMenus()
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateMenu($request);
        Menu::create($data);
        return redirect()->route('admin.menus.index')->with('success', 'สร้างเมนูสำเร็จ');
    }

    public function edit(Menu $menu)
    {
        return view('admin.menus.edit', [
            'menu' => $menu,
            'parentMenus' => $this->getParentMenus($menu->id)
        ]);
    }

    public function update(Request $request, Menu $menu)
    {
        $data = $this->validateMenu($request, $menu->id);
        $menu->update($data);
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

    private function validateMenu(Request $request, int $ignoreId = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'required|string|max:255',
            'order' => 'required|integer',
            'parent_id' => array_filter([
                'nullable',
                'integer',
                Rule::in($this->getParentMenus($ignoreId)->pluck('id'))
            ]),
        ]);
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
