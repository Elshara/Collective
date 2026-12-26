<?php
namespace Collective;

return ['title' => 'Pictures', 'icon' => 'image', 'group' => 'host', 'order' => 5, 'before' => true, 'parts' => ['gd'], 'gives' => 'Pictures get small copies that load fast.', 'without' => 'Pictures are shown as they are, which makes pages slow. Small copies cannot be made yet.', 'do' => static function (Word $word): array {
    if (! Images::available()) { return Checkup::parts($word); }
    return Images::canWrite('webp') ? ['good', t((string) $word->gives)] : ['warn', t('Pictures get small copies, but not in the format that loads fastest (WebP).'), t('Ask your host for a version of “gd” that can write WebP.')];
}];
