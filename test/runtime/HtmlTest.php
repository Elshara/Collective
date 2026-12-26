<?php
/** What members write must never run as a program or disguise itself as a part of the page. */

test('harmless HTML stays as it is', function () {
    foreach (array('Hello', '<p>Hello <strong>world</strong></p>', '<ul><li>one</li><li>two</li></ul>', 'a<br/>b<hr/>', '<table><tbody><tr><td colspan="2">x</td></tr></tbody></table>',
            '<a href="/profile/jo">Jo</a>', '<a href="mailto:jo@example.com">mail</a>', '<span style="color:#ff0000;font-size:12px">x</span>', '<h2>Title</h2><p>Text</p>',
            '<img src="/files/a.jpg" alt="A cat" loading="lazy"/>', '<details><summary>More</summary>Text</details>', "two\nlines", '1 &lt; 2 &amp; 3 &gt; 2', 'Käse 日本 🎉') as $html) {
        same($html, Collective_Html::clean($html));
    }
});

test('programs are removed', function () {
    $cases = array(
            '<script>alert(1)</script>x' => 'x', '<SCRIPT src=//evil.example/x.js></SCRIPT >x' => 'x', '<script' => '&lt;script', '<scr<script>ipt>alert(1)</script>' => 'ipt&gt;alert(1)',
            '<img src=x onerror=alert(1)>' => '<img src="x" alt="" loading="lazy"/>', '<img src=x onerror=alert(1)//' => '&lt;img src=x onerror=alert(1)//',
            '<svg onload=alert(1)>' => '', '<svg><script>alert(1)</script></svg>x' => 'x', '<math><mtext></form><form><mglyph><style></math><img src onerror=alert(1)>' => '',
            '<p onclick="x()">y</p>' => '<p>y</p>', '<p/onclick=x()>y' => '<p>y</p>', "<p\x0bonclick=x()>y" => '<p>y</p>', '<a href="javascript:alert(1)">x</a>' => '<a>x</a>',
            '<a href="java&#10;script:alert(1)">x</a>' => '<a>x</a>', '<a href=" &#14; javascript:alert(1)">x</a>' => '<a href="&amp;#14;%20javascript:alert(1)">x</a>', '<a href="JaVaScRiPt&colon;alert(1)">x</a>' => '<a>x</a>',
            '<a href="data:text/html,<script>alert(1)</script>">x</a>' => '<a>x</a>', '<a href="vbscript:x">x</a>' => '<a>x</a>', '<img src="javascript:alert(1)">' => '',
            '<iframe src="https://evil.example/"></iframe>x' => 'x', '<iframe srcdoc="<script>alert(1)</script>"></iframe>' => '', '<object data="evil.swf"></object>x' => 'x', '<embed src="evil.swf">x' => 'x',
            '<form action="https://evil.example"><input name="password"><button>Sign in</button></form>' => 'Sign in', '<base href="https://evil.example/">x' => 'x', '<meta http-equiv="refresh" content="0;url=//evil.example">x' => 'x',
            '<link rel="stylesheet" href="//evil.example/x.css">x' => 'x', '<style>body{display:none}</style>x' => 'x', '<noscript><p title="</noscript><img src=x onerror=alert(1)>">' => '<img src="x" alt="" loading="lazy"/>"&gt;',
            '<!--[if IE]><script>alert(1)</script><![endif]-->x' => 'x', '<!--><img src=x onerror=alert(1)>-->' => '<img src="x" alt="" loading="lazy"/>--&gt;', '<![CDATA[<script>alert(1)</script>]]>x' => 'alert(1)]]&gt;x', '<?php echo 1 ?>x' => 'x',
            '<textarea><img src=x onerror=alert(1)></textarea>x' => 'x', '<title><a href="</title><img src=x onerror=alert(1)>">' => '<img src="x" alt="" loading="lazy"/>"&gt;', '<plaintext>x' => 'x',
            '<a href="x"onmouseover="alert(1)">x</a>' => '<a href="x">x</a>', "<img src='x' title='\" onerror=\"alert(1)'>" => '<img src="x" title="&quot; onerror=&quot;alert(1)" alt="" loading="lazy"/>');
    foreach ($cases as $html => $expected) { same($expected, Collective_Html::clean($html), $html); }
});

test('escaped text stays text', function () {
    same('&lt;script&gt;alert(1)&lt;/script&gt;', Collective_Html::clean('&lt;script&gt;alert(1)&lt;/script&gt;'));
    same('&lt;b', Collective_Html::clean('<b'));
    same('&amp;lt;b&amp;gt;', Collective_Html::clean('&amp;lt;b&amp;gt;'));
    same('I &lt;3 you', Collective_Html::clean('I <3 you'));
});

test('every element is closed, and none can close the page around it', function () {
    same('<b><i>x</i></b>y', Collective_Html::clean('<b><i>x</b>y'));
    same('x', Collective_Html::clean('</div></div></body>x'));
    same('<ul><li>one</li><li>two</li></ul>', Collective_Html::clean('<ul><li>one<li>two</ul>'));
    same('<p>one</p><p>two</p>', Collective_Html::clean('<p>one<p>two'));
    same('<table><tr><td>a</td><td>b</td></tr><tr><td>c</td></tr></table>', Collective_Html::clean('<table><tr><td>a<td>b<tr><td>c</table>'));
    same('cell', Collective_Html::clean('<td>cell</td></tr></table>'));
    ok(substr_count(Collective_Html::clean(str_repeat('<div>', 5000) . 'x'), '<div>') <= Collective_Html::DEEPEST_NESTING);
});

test('styles can change the look of a text but not cover the page', function () {
    $cases = array('position:fixed;top:0;color:red' => 'color:red', 'background:url(//evil.example/x)' => '', 'background-color:rgb(1, 2, 3)' => 'background-color:rgb(1, 2, 3)', 'width:expression(alert(1))' => '', 'color:red;behavior:url(x)' => 'color:red',
            'margin:-500px' => '', 'color:r\65 d' => '', 'color:/**/red' => '', 'z-index:9999' => '', "font-family:'Comic Sans MS', cursive" => "font-family:'Comic Sans MS', cursive");
    foreach ($cases as $style => $expected) { same($expected === '' ? '<p>x</p>' : '<p style="' . $expected . '">x</p>', Collective_Html::clean('<p style="' . $style . '">x</p>'), $style); }
    same('<p class="left">x</p>', Collective_Html::clean('<p id="xg_body" class="left xg_floating_module">x</p>'));
});

test('links of members are marked for search engines', function () {
    Collective_Config::override(array('url' => 'https://network.example'));
    same('<a href="https://other.example/" rel="nofollow ugc">x</a>', Collective_Html::clean('<a href="https://other.example/" rel="me">x</a>'));
    same('<a href="//other.example/" target="_blank" rel="nofollow ugc noopener">x</a>', Collective_Html::clean('<a href="//other.example/" target="_blank">x</a>'));
    same('<a href="https://network.example/x">x</a>', Collective_Html::clean('<a href="https://network.example/x">x</a>'));
    same('<a href="https://other.example/">x</a>', Collective_Html::clean('<a href="https://other.example/">x</a>', true));
});

test('cleaning twice changes nothing', function () {
    foreach (array('<p>a & b <b>c</p>', '<img src="a b.jpg" alt="&quot;">', "&nbsp;x&eacute;", '<iframe width="640" height="360" src="https://www.youtube.com/embed/dQw4w9WgXcQ?si=x" allowfullscreen></iframe>', '<a href="https://x.example/?a=1&amp;b=2" target=_blank>x</a>', '<video src="x.mp4" autoplay></video>') as $html) {
        $once = Collective_Html::clean($html);
        same($once, Collective_Html::clean($once), $html);
        ok($once !== '', $html);
    }
});

test('broken text does not break anything', function () {
    ok(preg_match('//u', Collective_Html::clean("a\xc3(\xff<b>\x80</b>")));
    same('ab', Collective_Html::clean("a\0b"));
    mt_srand(5);
    $pieces = array('<', '>', '"', "'", '=', '/', ' ', 'a', 'b', 'img', 'script', 'src', 'onerror', '&lt;', '&#60;', '<!--', '-->', 'style', 'svg', "\n", 'href', 'javascript:', 'x', '<p', '<a ', '</', 'iframe', 'table', 'td');
    for ($i = 0; $i < 4000; $i++) {
        $html = '';
        for ($j = mt_rand(1, 14); $j > 0; $j--) { $html .= $pieces[mt_rand(0, count($pieces) - 1)]; }
        $clean = Collective_Html::clean($html);
        // Every tag in the result is one that this class writes
        $rest = preg_replace('@</?[a-z][a-z0-9]*(?: [a-z-]+="[^"<>]*")*/?>@', '', $clean);
        if (strpbrk($rest, '<>') !== false || preg_match('/<[^>]*\s(?:on\w+|srcdoc)=|<(?:script|svg|style|form|input)/i', $clean) || Collective_Html::clean($clean) !== $clean) { same('harmless', $clean, $html); break; }
    }
});

test('known players are recognised, made anew, and recognised again', function () {
    Collective_Config::override(array('url' => 'https://network.example'));
    $addresses = array(
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'https://youtu.be/dQw4w9WgXcQ' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            'http://www.youtube.com/v/dQw4w9WgXcQ&hl=en' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'https://youtube.com/shorts/dQw4w9WgXcQ' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            'https://www.youtube.com/playlist?list=PLabcdefghijklmnop' => 'https://www.youtube-nocookie.com/embed/videoseries?list=PLabcdefghijklmnop',
            'https://vimeo.com/76979871' => 'https://player.vimeo.com/video/76979871?dnt=1', 'http://vimeo.com/moogaloop.swf?clip_id=76979871&server=vimeo.com' => 'https://player.vimeo.com/video/76979871?dnt=1',
            'https://www.dailymotion.com/video/x8abcde' => 'https://www.dailymotion.com/embed/video/x8abcde', 'https://www.ted.com/talks/ken_robinson_x' => 'https://embed.ted.com/talks/ken_robinson_x',
            'https://www.twitch.tv/videos/123456789' => 'https://player.twitch.tv/?video=123456789&parent=network.example&autoplay=false', 'https://clips.twitch.tv/BraveClip-abc' => 'https://clips.twitch.tv/embed?clip=BraveClip-abc&parent=network.example',
            'https://www.loom.com/share/0123456789abcdef0123456789abcdef' => 'https://www.loom.com/embed/0123456789abcdef0123456789abcdef', 'https://streamable.com/abc12' => 'https://streamable.com/e/abc12',
            'https://archive.org/details/night_of_the_living_dead' => 'https://archive.org/embed/night_of_the_living_dead', 'https://www.tiktok.com/@jo/video/7123456789012345678' => 'https://www.tiktok.com/player/v1/7123456789012345678',
            'https://www.instagram.com/p/Cabc123/' => 'https://www.instagram.com/p/Cabc123/embed', 'https://soundcloud.com/artist/song-name' => 'https://w.soundcloud.com/player/?url=https%3A%2F%2Fsoundcloud.com%2Fartist/song-name',
            'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/12345&color=ff' => 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/12345',
            'https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC?si=x' => 'https://open.spotify.com/embed/track/4uLU6hMCjMI75M1A2tKUQC', 'https://podcasts.apple.com/us/podcast/some-show/id123456789?i=1000' => 'https://embed.podcasts.apple.com/us/podcast/some-show/id123456789?i=1000',
            'https://music.apple.com/us/album/some-album/123456' => 'https://embed.music.apple.com/us/album/some-album/123456', 'https://bandcamp.com/EmbeddedPlayer/album=123/size=large/' => 'https://bandcamp.com/EmbeddedPlayer/album=123/size=large/',
            'https://www.mixcloud.com/widget/iframe/?hide_cover=1&feed=%2Fjo%2Fmix%2F' => 'https://player-widget.mixcloud.com/widget/iframe/?feed=%2Fjo%2Fmix%2F',
            'https://www.google.com/maps/embed?pb=!1m18!1m12' => 'https://www.google.com/maps/embed?pb=!1m18!1m12', 'https://www.openstreetmap.org/export/embed.html?bbox=1.2%2C3&amp;layer=mapnik' => 'https://www.openstreetmap.org/export/embed.html?bbox=1.2%2C3&layer=mapnik',
            'https://docs.google.com/forms/d/e/1FAIpQLSabcdefghijklmnopqrst/viewform?embedded=true' => 'https://docs.google.com/forms/d/e/1FAIpQLSabcdefghijklmnopqrst/viewform?embedded=true',
            'https://calendar.google.com/calendar/embed?src=x%40group.calendar.google.com' => 'https://calendar.google.com/calendar/embed?src=x%40group.calendar.google.com', 'https://codepen.io/jo/pen/abcDEF' => 'https://codepen.io/jo/embed/abcDEF?default-tab=result',
            'https://commons.wikimedia.org/wiki/File:Bee.webm' => 'https://commons.wikimedia.org/wiki/File:Bee.webm?embedplayer=yes');
    $providers = array();
    foreach ($addresses as $url => $source) {
        $embed = Collective_Embed::fromUrl($url);
        same($source, $embed ? $embed->source : null, $url);
        if (! $embed) { continue; }
        $providers[$embed->provider] = true;
        $again = Collective_Embed::fromUrl($embed->source);
        same($source, $again ? $again->source : null, "$embed->provider, second time");
        same($embed->html(), Collective_Html::clean($embed->html()), "$embed->provider in a text");
    }
    $names = array_unique(array_map(static fn ($name) => preg_replace('/ (page|playlist|video|clip)$/', '', $name), array_keys(Collective_Embed::PROVIDERS)));
    same(array(), array_values(array_diff($names, array_keys($providers))), 'providers without a test');
});

test('other addresses are not embedded', function () {
    foreach (array('https://evil.example/https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com.evil.example/watch?v=dQw4w9WgXcQ', 'https://evilyoutube.com/watch?v=dQw4w9WgXcQ', 'javascript:alert(1)', 'https://youtube.com/watch?v=short', 'https://vimeo.com/about', '') as $url) {
        same(null, Collective_Embed::fromUrl($url), $url);
    }
    same('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', Collective_Embed::fromCode('<object width="425" height="344"><param name="movie" value="http://www.youtube.com/v/dQw4w9WgXcQ&hl=en&fs=1"></param><embed src="http://www.youtube.com/v/dQw4w9WgXcQ&hl=en&fs=1" type="application/x-shockwave-flash" width="425" height="344"></embed></object>')->source);
    $embed = Collective_Embed::fromCode('<iframe width="640" height="360" src="//www.youtube.com/embed/dQw4w9WgXcQ"></iframe>');
    same(array(640, 360), array($embed->width, $embed->height));
});

test('visitors behind a proxy of the same server are told apart, and nobody can pretend to be somebody else', function () {
    $before = $_SERVER;
    $address = static function (string $from, string $passed = ''): string {
        $_SERVER['REMOTE_ADDR'] = $from;
        $_SERVER['HTTP_X_FORWARDED_FOR'] = $passed;
        return Collective_Request::address();
    };
    same('9.9.9.9', $address('9.9.9.9'), 'without a proxy');
    same('9.9.9.9', $address('9.9.9.9', '8.8.8.8'), 'whoever comes directly cannot choose an address');
    same('9.9.9.9', $address('172.18.0.3', '9.9.9.9'), 'a proxy in the next container');
    same('9.9.9.9', $address('127.0.0.1', '8.8.8.8, 9.9.9.9'), 'the proxy adds the true address at the end');
    same('9.9.9.9', $address('10.0.0.2', '9.9.9.9, 10.0.0.7'), 'several proxies in a row');
    same('192.168.1.20', $address('192.168.1.20'), 'somebody in the same house');
    same('192.168.1.20', $address('192.168.1.20', 'nonsense'), 'what is no address does not count');
    same('2606:4700:1:2::/64', $address('::1', '2606:4700:1:2:3:4:5:6'), 'a household has a whole range of addresses');
    Collective_Config::override(array('client_address_header' => 'CF-Connecting-IP'));
    $_SERVER['HTTP_CF_CONNECTING_IP'] = '9.9.9.9';
    same('9.9.9.9', $address('1.1.1.1', '8.8.8.8'), 'a proxy elsewhere has to be named');
    Collective_Config::override(array('client_address_header' => null));
    $_SERVER = $before;
});

test('the program knows its own files: what is missing, still old, changed, left over', function () {
    $root = sys_get_temp_dir() . '/collective-files-' . getmypid();
    $put = static function (string $name, string $text) use ($root): void { if (! is_dir(dirname("$root/$name"))) { mkdir(dirname("$root/$name"), 0755, true); } file_put_contents("$root/$name", $text); touch("$root/$name", 1000000000); };
    $sums = static fn (array $texts): array => array_map(static fn ($text) => hash('sha256', $text), $texts);
    $old = $sums(array('collective/a.php' => 'a', 'collective/b.php' => 'b', 'collective/Old/c.php' => 'c', 'collective/Old/d.php' => 'd', 'README.md' => 'r'));
    $new = $sums(array('collective/a.php' => 'a', 'collective/b.php' => 'b2', 'collective/New/e.php' => 'e'));
    foreach (array('collective/a.php' => 'a', 'collective/b.php' => 'b', 'collective/Old/c.php' => 'c', 'collective/Old/d.php' => 'my own', 'README.md' => 'r') as $name => $text) { $put($name, $text); }
    same(array('collective/b.php', 'collective/New/e.php'), Collective_Package::waiting($new, $old, $root), 'one is still old, one is missing');
    $put('collective/New/e.php', 'e');
    $put('collective/b.php', 'changed by the owner');
    same(array(), Collective_Package::waiting($new, $old, $root), 'nobody has to wait for what the owner has changed');
    touch("$root/collective/b.php");
    same(array('collective/b.php'), Collective_Package::waiting($new, $old, $root), 'what was written a moment ago may not be complete');
    same(array('missing' => array(), 'changed' => array('collective/b.php'), 'extra' => array('collective/Old/c.php', 'collective/Old/d.php')), Collective_Package::compare($new, $root));
    same(array('collective/Old/c.php'), Collective_Package::tidy($new, $old, $root), 'only what nobody has changed is removed, and only in the folders of the program');
    same(array(false, true, true), array(is_file("$root/collective/Old/c.php"), is_file("$root/collective/Old/d.php"), is_file("$root/README.md")));
    $put('list.txt', "# Collective 5\n" . str_repeat('a', 64) . "  collective/a.php\n" . str_repeat('b', 64) . "  ../secret.php\n" . str_repeat('b', 64) . "  collective/../../x.php\n" . str_repeat('b', 64) . "  /etc/passwd\nnonsense\n" . str_repeat('c', 64) . "  runtime/b.php\r\n");
    same(array('collective/a.php', 'runtime/b.php'), array_keys(Collective_Package::files("$root/list.txt")), 'no name leads out of the program');
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $path) { $path->isDir() ? rmdir($path) : unlink($path); }
    rmdir($root);
});
