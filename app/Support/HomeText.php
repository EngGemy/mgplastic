<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Tiny markup for admin-editable home page strings.
 *
 *  [[110]]       -> <span class="ltr">110</span>
 *  [[*258]]      -> <b style="color:#fff" class="ltr">258</b>
 *  [[hl:words]]  -> <span class="hl">words</span>
 */
final class HomeText
{
    public static function html(?string $text): HtmlString
    {
        $safe = e((string) $text);

        $safe = preg_replace('/\[\[hl:(.+?)\]\]/su', '<span class="hl">$1</span>', $safe);
        $safe = preg_replace('/\[\[\*(.+?)\]\]/su', '<b style="color:#fff" class="ltr">$1</b>', $safe);
        $safe = preg_replace('/\[\[(.+?)\]\]/su', '<span class="ltr">$1</span>', $safe);

        return new HtmlString($safe);
    }

    /** Text with markers removed (attributes, WhatsApp messages, JSON). */
    public static function plain(?string $text): string
    {
        return (string) preg_replace('/\[\[(?:hl:|\*)?(.+?)\]\]/su', '$1', (string) $text);
    }
}
