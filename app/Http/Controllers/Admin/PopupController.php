<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\HomePopup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PopupController extends Controller
{
    public function edit()
    {
        $popup = HomePopup::read();
        return view('admin.popup.edit', ['popup' => $popup, 'status' => HomePopup::status($popup)]);
    }

    public function update(Request $request)
    {
        $values = $request->validate([
            'enabled' => 'required|boolean',
            'grayscale' => 'required|boolean',
            'remove' => 'required|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,webp,gif|max:5120',
            'alt' => 'nullable|string|max:255',
            'headline' => 'nullable|string|max:200',
            'message' => 'nullable|string|max:3000',
            'footer' => 'nullable|string|max:255',
            'button' => 'required|string|max:60',
            'link' => 'nullable|url:http,https|max:2048',
            'starts' => 'nullable|date_format:Y-m-d',
            'ends' => ['nullable', 'date_format:Y-m-d', ...($request->filled('starts') ? ['after_or_equal:starts'] : [])],
        ], [
            'ends.after_or_equal' => 'วันสิ้นสุดต้องไม่อยู่ก่อนวันเริ่มแสดง',
            'link.url' => 'ใส่ลิงก์เต็มที่ขึ้นต้นด้วย https:// หรือ http://',
            'image.max' => 'กรุณาเลือกรูปขนาดไม่เกิน 5 MB',
            'image.*' => 'กรุณาเลือกไฟล์ JPG, PNG, WebP หรือ GIF',
            'button.required' => 'กรุณาใส่ข้อความบนปุ่ม',
        ]);

        $old = HomePopup::read();
        $image = $request->boolean('remove') ? '' : $old['image'];
        if (!$image && !$request->hasFile('image') && !$values['headline'] && !$values['message'] && $request->boolean('enabled')) {
            return back()->withInput()->withErrors(['headline' => 'ใส่รูป หัวข้อ หรือข้อความก่อนเปิดแสดงป๊อปอัป']);
        }

        unset($values['image'], $values['remove']);
        $data = array_map(fn ($value) => $value ?? '', $values);
        $data['enabled'] = $request->boolean('enabled');
        $data['grayscale'] = $request->boolean('grayscale');
        $uploaded = null;
        try {
            if ($request->hasFile('image')) {
                $uploaded = $request->file('image')->store('popups', 'public');
                if (!$uploaded) {
                    throw new \RuntimeException('Popup image write failed');
                }
                $image = '/storage/'.$uploaded;
            }
            $data['image'] = $image;
            HomePopup::save($data);
        } catch (\Throwable $error) {
            report($error);
            if ($uploaded) {
                Storage::disk('public')->delete($uploaded);
            }
            return back()->withInput()->withErrors(['image' => 'บันทึกไม่ได้ โปรดตรวจสิทธิ์เขียนใน storage แล้วเลือกภาพอีกครั้ง']);
        }

        return redirect()->route('admin.popup.edit')->with('success', 'บันทึกป๊อปอัปแล้ว · '.HomePopup::status($data));
    }
}
