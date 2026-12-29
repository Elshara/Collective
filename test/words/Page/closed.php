<?php /* A network that is only for members shows nothing to anybody else, at none of its addresses and in no form. */

require_once NF_APP_BASE . '/test/world.php';
require_once NF_APP_BASE . '/test/visit.php';
extract(world());
Setting::set('privacy', 'members');
$paths = ['/', '/feed', '/sitemap.xml', '/robots.txt', '/llms.txt', '/opensearch.xml', '/discover', '/people', '/spaces', '/tags', '/connect', '/export', '/search?words=roses', '/embed-picture?of=x', '/oembed?url=' . rawurlencode($post->url(true)), "/history?idea=$post->id", "/share?about=$post->id", "/reactions/$post->id", "/same?about=$post->id", "/do/reply?about=$post->id", "/do/fill_in?about=$sentence->id", "/do?about=$post->id", "/menu/local?about=$post->id", "/menu/local/known?about=$post->id", "/details?about=$post->id", '/details?of=/posts', "/function?what=idea:$post->id", '/function?what=page:search', "/function?what=deed:like&about=$post->id", '/menu', '/menu?as=bar', '/menu/view', '/menu/people'];
foreach (Pages::all() as $page) { if (str_starts_with($page->name, 'part_')) { $paths[] = '/' . strtr($page->name, '_', '/') . '?words=ro'; } }
foreach (Find::kind([...array_keys(Kind::used()), 'page', 'text', 'view', 'action'], ['answers' => true], olivia())->ideas(200) as $idea) { $address = strtok($idea->url(), '#'); array_push($paths, $address, "$address.json", "$address.md", "$address/embed", "$address/feed"); }
$open = [];
foreach (array_unique($paths) as $path) { [$status, $text, $goes] = visit($path, Person::guest()); if ($status === 200 && $goes === '') { $open[strtok($path, '?')] = str_contains($text, 'only for its members') ? 'says so' : mb_substr(strip_tags($text), 0, 80); } }
$open  →  ['/robots.txt' => 'says so']
count(array_unique($paths)) > 100  →  true
