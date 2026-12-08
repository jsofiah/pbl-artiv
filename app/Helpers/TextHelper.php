<?php

namespace App\Helpers;

use Illuminate\Support\HtmlString;

class TextHelper
{
    public static function linkify(?string $text): HtmlString
    {
        if ($text === null || $text === '') {
            return new HtmlString('');
        }

        $pattern = '/((?:https?:\/\/|www\.)[^\s<>"\']+)/i';
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return new HtmlString(e($text));
        }

        $output = '';

        foreach ($parts as $index => $part) {
            if ($index % 2 === 1) {
                $url = rtrim($part, '.,;:!?');
                $trailing = substr($part, strlen($url));
                $href = preg_match('/^www\./i', $url) ? 'https://' . $url : $url;

                $output .= '<a href="' . e($href) . '" target="_blank" rel="noopener noreferrer" '
                    . 'class="text-[#6D28D9] underline break-all hover:text-[#5B21B6]">'
                    . e($url) . '</a>' . e($trailing);
            } else {
                $output .= e($part);
            }
        }

        return new HtmlString($output);
    }
}
