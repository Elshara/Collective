<?php
namespace Collective;

/** A picture of a video from another website. Our server fetches it once, so that the other website does not see who looks at it. */
return ['title' => 'Picture of a video', 'inner' => true, 'isData' => true, 'starts' => false, 'keep' => 604800, 'show' => static function (Page $page): mixed {
    $embed = Embed::fromUrl((string) ($page->query['of'] ?? ''));
    if (! $embed || ! $embed->picture) { throw new Problem(t('This page does not exist.'), '', 404); }
    $name = 'embed/' . substr(hash('sha256', $embed->picture), 0, 32);
    foreach (['jpg', 'webp', 'png'] as $ending) { if (is_file(Files::path("$name.$ending"))) { return $page->go(Files::url("$name.$ending"), 301); } }
    if (! Session::tooMany('embed picture', $_SERVER['REMOTE_ADDR'] ?? '', 60, 600)) {
        Session::recordAttempt('embed picture', $_SERVER['REMOTE_ADDR'] ?? '');
        try { $data = (string) Http::fetch($embed->picture, ['timeout' => 6, 'most' => 3000000])->body; } catch (\Throwable) { $data = ''; }
        $ending = ["\xff\xd8\xff" => 'jpg', "\x89PN" => 'png', 'RIF' => 'webp'][substr($data, 0, 3)] ?? null;
        if ($ending && @getimagesizefromstring($data)) { Files::storeData($data, "$name.$ending"); return $page->go(Files::url("$name.$ending"), 301); }
    }
    throw new Problem(t('This page does not exist.'), '', 404);
}];
