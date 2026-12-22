<?php

namespace App\Support;

final class PublicLink
{
    public static function resolve(?string $href): string
    {
        $href = trim($href ?? '');
        // Absolute links in the old menu may point to the live copy of this same page.
        if (preg_match('~^https?://(?:www\.)?maesod\.ac\.th(/(?:(?:post|category)/[0-9]+|posts)?/?)([?#].*)?$~i', $href, $match)) {
            return url($match[1]).($match[2] ?? '');
        }

        return url($href);
    }
}
