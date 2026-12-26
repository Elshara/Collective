<?php
namespace Collective;

/**
 * Makes the addresses in a piece of HTML complete, for feeds, e-mails and other places outside of the network.
 *
 *     Text::absolute('<a href="/photos">A</a> <img src="/files/a.png" srcset="/files/a.png?width=500 500w, https://x.example/b.png 2x">')  →  '<a href="https://network.example/photos">A</a> <img src="https://network.example/files/a.png" srcset="https://network.example/files/a.png?width=500 500w, https://x.example/b.png 2x">'
 *     Text::absolute('<p style="background:url(/files/a.png)"><a href="//x.example/y">B</a></p>')  →  '<p style="background:url(https://network.example/files/a.png)"><a href="//x.example/y">B</a></p>'
 */
return function (string $html): string {
    $origin = Request::origin();
    if (! str_contains($html, '/')) { return $html; }
    $html = preg_replace('@(<[a-z][^>]*?\s(?:href|src|poster|cite|action|data)=")/(?!/)@i', "$1$origin/", $html);
    $html = preg_replace_callback('@(\ssrcset=")([^"]*)"@i', static fn ($match) => $match[1] . preg_replace('@(^|,)(\s*)/(?!/)@', "$1$2$origin/", $match[2]) . '"', $html);
    return preg_replace('@(url\((?:&quot;|["\'])?)/(?!/)@i', "$1$origin/", $html);
};
