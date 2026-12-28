<?php
namespace Collective;

/** A picture of a video from another website. Our server fetches it once, so that the other website does not see who looks at it. */
return ['title' => 'Picture of a video', 'isData' => true, 'opens' => true, 'starts' => false, 'keep' => 604800, 'show' => static function (Page $page): string {
    $embed = Embed::fromUrl((string) (is_string($page->query['of'] ?? null) ? $page->query['of'] : ''));
    if (! $embed || ! $embed->picture) { throw new Problem(t('This page does not exist.'), '', 404); }
    $picture = Cache::of('video-' . substr(hash('sha256', $embed->picture), 0, 32), 30 * 86400, static function () use ($embed): string {
        if (Session::tooMany('embed picture', Request::address(), 60, 600)) { return ''; }
        Session::recordAttempt('embed picture', Request::address());
        $data = (string) Http::fetch($embed->picture, ['timeout' => 6, 'maxSize' => 3000000])['body'];
        return @getimagesizefromstring($data) ? $data : '';
    }, 3600);
    $type = ["\xff\xd8\xff" => 'image/jpeg', "\x89PN" => 'image/png', 'RIF' => 'image/webp'][substr($picture, 0, 3)] ?? null;
    if (! $type) { throw new Problem(t('This page does not exist.'), '', 404); }
    $page->type = $type;
    return $picture;
}];
