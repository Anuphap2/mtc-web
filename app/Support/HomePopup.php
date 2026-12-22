<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

final class HomePopup
{
    private const FILE = 'home-popup.json';

    public static function read(): array
    {
        $disk = Storage::disk('local');
        if (!$disk->exists(self::FILE)) {
            return [
                'enabled' => true,
                'grayscale' => true,
                'image' => 'https://hilight.kapook.com/img_cms2/user/natthida_p/2019/2019_10/Thairoyalfamily1.jpg',
                'alt' => 'สมเด็จพระเจ้าลูกเธอ เจ้าฟ้าพัชรกิติยาภา นเรนทิราเทพยวดี กรมหลวงราชสาริณีสิริพัชร มหาวัชรราชธิดา',
                'headline' => 'น้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้',
                'message' => "ข้าพระพุทธเจ้า คณะผู้บริหาร ครู บุคลากร และนักเรียน นักศึกษา\nวิทยาลัยเทคนิคแม่สอด\nขอน้อมเกล้าน้อมกระหม่อมรำลึกในพระมหากรุณาธิคุณ\nสมเด็จพระเจ้าลูกเธอ เจ้าฟ้ากรมหลวงราชสาริณีสิริพัชรฯ",
                'footer' => 'สถิตในดวงใจตราบนิจนิรันดร์',
                'button' => 'เข้าสู่เว็บไซต์',
                'link' => '',
                'starts' => '',
                'ends' => '',
            ];
        }

        return json_decode($disk->get(self::FILE), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function save(array $data): void
    {
        $path = Storage::disk('local')->path(self::FILE);
        File::ensureDirectoryExists(dirname($path));
        File::replace($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 0600);
    }

    public static function status(array $data): string
    {
        $today = now('Asia/Bangkok')->toDateString();
        return match (true) {
            !$data['enabled'] => 'ปิดอยู่',
            $data['starts'] && $data['starts'] > $today => 'รอวันเริ่มแสดง',
            $data['ends'] && $data['ends'] < $today => 'หมดเวลาแสดง',
            default => 'กำลังแสดง',
        };
    }

    public static function src(string $image): string
    {
        return str_starts_with($image, '/storage/') ? asset(ltrim($image, '/')) : $image;
    }

    public static function visible(): ?array
    {
        try {
            $data = self::read();
            if (self::status($data) !== 'กำลังแสดง') {
                return null;
            }
            $data['image'] = self::src($data['image']);
            return $data;
        } catch (\Throwable $error) {
            report($error);
            return null;
        }
    }
}
