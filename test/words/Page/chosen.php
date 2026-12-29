<?php /* Where each thing says for itself who can see it, visitors find nothing at any address and in no form, until somebody opens it: and then exactly that. */

require_once NF_APP_BASE . '/test/world.php';
require_once NF_APP_BASE . '/test/visit.php';
Setting::set('privacy', 'chosen');
foreach ([olivia(), cora(), ada(), ben()] as $one) { $one->set(['audience' => 'members'])->save(); }
extract(world());
$paths = ['/', '/feed', '/sitemap.xml', '/robots.txt', '/llms.txt', '/opensearch.xml', '/discover', '/people', '/spaces', '/tags', '/connect', '/export', '/sitemap', '/view', '/menu', '/menu?part=1', '/menu?as=bar', '/menu/view', '/menu?words=roses', '/add', '/manage', '/say', '/search?words=roses', '/embed-picture?of=x', '/no-such-page', '/@nobody', '/tag/nothing', '/posts/99999'];
foreach ([$post, $article, $sentence, $secret] as $one) { array_push($paths, '/oembed?url=' . rawurlencode($one->url(true)), "/history?idea=$one->id", "/share?about=$one->id", "/reactions?of=$one->id", "/same?about=$one->id", "/do/reply?about=$one->id", "/do/fill_in?about=$one->id", "/do?about=$one->id", "/menu/local?about=$one->id", "/menu/local/known?about=$one->id", "/details?about=$one->id", '/details?of=' . rawurlencode($one->url()), "/function?what=idea:$one->id", "/function?what=deed:like&about=$one->id", '/menu/view?of=' . rawurlencode($one->url()), '/menu/local?of=' . rawurlencode($one->url())); }
foreach (Pages::all() as $page) { if (str_starts_with($page->name, 'part_')) { $paths[] = '/' . strtr($page->name, '_', '/') . '?words=ro'; } }
foreach (Kind::used() as $kind) { array_push($paths, "/$kind->address", "/$kind->address/feed"); }
foreach (Find::kind([...array_keys(Kind::used()), 'person', 'tag'], ['answers' => true], olivia())->ideas(200) as $idea) { $address = strtok($idea->url(), '#'); array_push($paths, $address, "$address.json", "$address.md", "$address/embed", "$address/feed"); }
$paths = array_unique($paths);
$see = static function (?Person $person = null) use ($paths): array { $open = []; foreach ($paths as $path) { [$status, $text, $goes] = visit($path, $person ?? Person::guest()); if ($status === 200 && $goes === '') { $open[$path] = $text; } } return $open; };
$open = $see();
[count($paths) > 200, array_keys($open)]  →  [true, ['/', '/sitemap.xml', '/robots.txt', '/llms.txt', '/part/texts?words=ro']]
$told = implode(' ', array_map('strip_tags', $open));
array_values(array_filter(['roses', 'Ada', '@ben', 'garden', 'Summer', 'Pots'], static fn ($word) => stripos($told, $word) !== false))  →  ['garden']

/* What does not exist sounds like what somebody may not see. */

$say = static fn (string $path) => [visit($path, Person::guest())[0], trim(strip_tags(preg_match('~<main\b.*?</main>~s', visit($path, Person::guest())[1], $found) ? preg_replace('~<(script|style)\b.*?</\1>~s', '', $found[0]) : ''))];
[$say('/posts/99999') === $say('/no-such-page'), $say('/posts/99999')[0], $say('/no-such-page')[1] === str_replace($post->url(), '/no-such-page', $say($post->url())[1])]  →  [true, 401, true]

/* One article is opened: it can be read, its list and its tags have it, and nothing else. */

Person::current(ada());
Action::run('edit', Idea::get($article->id), ['audience' => 'everyone'], ada())->message  →  'Changed.'
Person::current(null); Idea::forget();
$now = array_diff_key($see(), $open);
$is = static fn (string $path) => (bool) preg_match('~^(/articles(/feed)?|/tags|/menu(/view)?(\?.*)?|/view|/tag/(roses|how to)([./].*)?|' . preg_quote($article->url(), '~') . '([./].*)?|/(oembed|reactions|share)\?.*)$~', $path);
array_values(array_filter(array_keys($now), static fn ($path) => ! $is($path)))  →  []
[isset($now[$article->url()]), isset($now['/articles']), isset($now['/tag/roses'])]  →  [true, true, true]

/* No page leads to one that asks visitors who they are, except where somebody has written such a link into a text, or for doing something. */

$ways = []; foreach ($now as $path => $text) { if (is_page($text)) { foreach (ways($text) as $way) { if (! str_starts_with($way, '/do/') && visit($way, Person::guest())[0] >= 400) { $ways[] = $way; } } } }
array_values(array_diff($ways, ways($article->text)))  →  []
