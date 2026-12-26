<?php
namespace Collective;

/**
 * Lets the links of a text lead to the things in the package instead of the network. The function says where a thing is.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     $export = make('export', [], ada()); $export->chosen = [$post->id => 0];
 *     $export->links('<a href="' . $post->url(true) . '">x</a> <a href="https://network.example/posts/99999-y">y</a>', fn ($thing) => "posts.html#thing-$thing->id")  →  '<a href="posts.html#thing-' . $post->id . '">x</a> <a href="https://network.example/posts/99999-y">y</a>'
 */
return function (Export $export, string $text, \Closure $where): string {
    $origin = Request::origin();
    return preg_replace_callback('~(?<=["(<])' . preg_quote($origin, '~') . '/[\w-]+/(\d+)(?:-[^"\'\s<>()\\\\#?]*)?(?:#[\w-]*)?(?=[">)])~u', static function ($match) use ($export, $where) {
        $thing = isset($export->chosen[(int) $match[1]]) ? Thing::get((int) $match[1]) : null;
        return $thing && Export::may($export->author(), $thing, ($export->choice['what'] ?? '') === 'network') ? $where($thing) : $match[0];
    }, $text);
};
