<?php
namespace Collective;

/**
 * Lets the links of a text lead to the ideas in the package instead of the network. The function says where an idea is.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     $export = make('export', [], ada()); $export->chosen = [$post->id => 0];
 *     $export->links('<a href="' . $post->url(true) . '">x</a> <a href="https://network.example/posts/99999-y">y</a>', fn ($idea) => "posts.html#idea-$idea->id")  →  '<a href="posts.html#idea-' . $post->id . '">x</a> <a href="https://network.example/posts/99999-y">y</a>'
 */
return function (Export $export, string $text, \Closure $where): string {
    $origin = Request::origin();
    return preg_replace_callback('~(?<=["(<])' . preg_quote($origin, '~') . '/[\w-]+/(\d+)(?:-[^"\'\s<>()\\\\#?]*)?(?:#[\w-]*)?(?=[">)])~u', static function ($match) use ($export, $where) {
        $idea = isset($export->chosen[(int) $match[1]]) ? Idea::get((int) $match[1]) : null;
        return $idea && Export::may($export->author(), $idea, ($export->choice['what'] ?? '') === 'network') ? $where($idea) : $match[0];
    }, $text);
};
