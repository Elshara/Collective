<?php
namespace Collective;

/**
 * Writes the sign that Picture::mark() draws as SVG, which is sharp in every size.
 *
 *     Picture::sign('Library', '#1d6b52')  →  '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" rx="22" fill="#1d6b52"/><path transform="translate(18 18) scale(.64)" d="M30 15L30 85L74 85" fill="none" stroke="#fff" stroke-width="14" stroke-linecap="round" stroke-linejoin="round"/></svg>'
 *     substr_count(Picture::sign('花', '#fff'), '<circle')  →  6
 */
return function (string $name, string $colour): string {
    $ink = Look::contrast($colour, '#ffffff') >= 3 ? '#fff' : '#111';
    $path = Picture::letter($name);
    $inside = $path !== null ? "<path transform=\"translate(18 18) scale(.64)\" d=\"$path\" fill=\"none\" stroke=\"$ink\" stroke-width=\"14\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/>" : '';
    if ($path === null) { for ($n = 0; $n < 6; $n++) { $angle = $n * M_PI / 3; $inside .= '<circle cx="' . round(50 + 13.4 * sin($angle), 1) . '" cy="' . round(50 - 13.4 * cos($angle), 1) . "\" r=\"14\" fill=\"$ink\" fill-opacity=\".5\"/>"; } }
    return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 100 100\"><rect width=\"100\" height=\"100\" rx=\"22\" fill=\"$colour\"/>$inside</svg>";
};
