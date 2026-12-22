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
        $menus = Menu::with('children')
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
                Rule::exists('menus', 'id')->whereNull('parent_id'),
                Rule::prohibitedIf($ignoreId && Menu::where('parent_id', $ignoreId)->exists()),
                $ignoreId ? Rule::notIn([$ignoreId]) : null
            ]),
        ]);
    }

    private function getParentMenus(int $excludeId = null)
    {
        $query = Menu::whereNull('parent_id')->orderBy('name', 'asc')->select('id', 'name');
        if ($excludeId) $query->where('id', '!=', $excludeId);
        return $query->get();
    }

}
