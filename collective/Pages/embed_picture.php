<?php
namespace Collective;

/** A picture of a video from another website. Our server fetches it once, so that the other website does not see who looks at it. */
return ['title' => 'Picture of a video', 'isData' => true, 'starts' => false, 'keep' => 604800, 'show' => static function (Page $page): string {
    $embed = Embed::fromUrl((string) (is_string($page->query['of'] ?? null) ? $page->query['of'] : ''));
    if (! $embed || ! $embed->picture) { throw new Problem(t('This page does not exist.'), '', 404); }
    $picture = Cache::of('video-' . substr(hash('sha256', $embed->picture), 0, 32), 30 * 86400, static function () use ($embed): string {
        if (Session::tooMany('embed picture', $_SERVER['REMOTE_ADDR'] ?? '', 60, 600)) { return ''; }
        Session::recordAttempt('embed picture', $_SERVER['REMOTE_ADDR'] ?? '');
        try { $data = (string) Http::fetch($embed->picture, ['timeout' => 6, 'most' => 3000000])->body; } catch (\Throwable) { return ''; }
        return @getimagesizefromstring($data) ? $data : '';
    });
    $type = ["\xff\xd8\xff" => 'image/jpeg', "\x89PN" => 'image/png', 'RIF' => 'image/webp'][substr($picture, 0, 3)] ?? null;
    if (! $type) { throw new Problem(t('This page does not exist.'), '', 404); }
    $page->type = $type;
    return $picture;
}];
