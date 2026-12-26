<?php
namespace Collective;

/**
 * Shows several files: pictures and videos side by side, sound with a player, and others as a list to download.
 *
 *     $file = ['url' => '/files/a/b/plan.pdf', 'name' => 'plan.pdf', 'type' => 'application/pdf', 'size' => 2048];
 *     (string) File::gallery([])  →  ''
 *     str_contains(File::gallery([$file]), 'download')  →  true
 */
return function (array $files): Html {
    $seen = $heard = $others = [];
    foreach ($files as $n => $file) {
        $type = (string) ($file['type'] ?? '');
        if (str_starts_with($type, 'image/')) { $seen[] = Html::a(['href' => $file['url'], 'data-does' => 'look', 'data-large' => $file['url'], 'class' => 'gallery-item'], File::picture($file, count($files) > 1 ? 500 : 1000)); }
        elseif (str_starts_with($type, 'video/')) { $seen[] = Html::video(['src' => $file['url'], 'controls' => true, 'preload' => empty($file['poster']) ? 'metadata' : 'none', 'playsinline' => true, 'aria-label' => $file['alt'] ?? $file['name'] ?? null, 'class' => 'gallery-item', 'poster' => isset($file['poster']) ? File::resized($file['poster'], 1000) : null, 'width' => $file['width'] ?? null, 'height' => $file['height'] ?? null]); }
        elseif (str_starts_with($type, 'audio/')) { $heard[] = Html::audio(['src' => $file['url'], 'controls' => true, 'preload' => 'none', 'aria-label' => $file['alt'] ?? $file['name'] ?? null]); }
        else { $others[] = Html::li(Html::a(['href' => $file['url'], 'download' => $file['name'] ?? true, 'class' => 'file'], Icon::show(File::icon($type)), Html::span($file['name'] ?? t('File'), ['class' => 'file-name']), Html::small(File::size((int) ($file['size'] ?? 0)), ['class' => 'muted']))); }
    }
    return Html::join([$seen ? Html::div(['class' => 'gallery gallery-' . min(4, count($seen))], $seen) : null, $heard, $others ? Html::ul(['class' => 'files'], $others) : null]);
};
