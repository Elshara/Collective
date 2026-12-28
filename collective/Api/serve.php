<?php
namespace Collective;

/**
 * Answers a program. Only the key in the header says who it is: a cookie does not count here, so that no other website can use
 * somebody's browser for it. Without a key, a program can read what everybody can read.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     $ask = function (string $path, string $key = '', string $method = 'GET', string $body = '') { $_SERVER = ['HTTP_AUTHORIZATION' => "Bearer $key", 'REQUEST_METHOD' => $method, 'CONTENT_TYPE' => 'application/json'] + $_SERVER; ob_start(); $status = Api::serve($path, $body); return [$status, json_decode(ob_get_clean(), true)]; };
 *     [$status, $answer] = $ask('/posts');
 *     [$status, $answer['count'], $answer['ideas'][0]['title']]  →  [200, 1, 'Roses']
 *     [$ask('/posts', 'collective_wrong')[0], $ask('/nothing/here')[0], $ask('/do/like', '', 'POST', '{}')[0], $ask('/posts', '', 'DELETE')[0]]  →  [401, 404, 401, 405]
 *     $key = Pass::make(ben(), 'Phone', ['can' => 'some', 'actions' => ['like']]);
 *     [$status, $answer] = $ask('/do/like', $key, 'POST', "{\"about\": $post->id}");
 *     [$status, $answer['ok'], $answer['message']]  →  [200, true, 'Liked.']
 *     $ask('/do/reply', $key, 'POST', "{\"about\": $post->id, \"text\": \"Nice\"}")  →  [403, ['ok' => false, 'message' => 'This key may not do this: Comment.', 'problems' => []]]
 *     [Pass::current(), Person::current()->id]  →  [null, 0]
 */
return function (string $path, ?string $body = null): int {
    $page = new Page(Pages::get('api'), "/api$path");
    $page->isIndexed = false;
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $key = Request::key();
    // Programs in the browser may come from another website if they have a key. Browsers ask before they send it
    if ($key !== '' || $method === 'OPTIONS') { $page->headers += ['Access-Control-Allow-Origin' => '*', 'Access-Control-Expose-Headers' => 'RateLimit-Limit, RateLimit-Remaining, Retry-After']; }
    if ($method === 'OPTIONS') {
        $page->status = 204;
        $page->headers += ['Access-Control-Allow-Methods' => 'GET, POST', 'Access-Control-Allow-Headers' => 'Authorization, X-API-Key, Content-Type, Accept', 'Access-Control-Max-Age' => '86400'];
        return $page->send('');
    }
    $_COOKIE = [];
    Session::impersonate(null);
    Person::current(Person::guest());
    try {
        $pass = $key === '' ? null : Pass::opened($key);
        if ($pass) {
            $page->headers += ['RateLimit-Limit' => (string) Pass::MOST, 'RateLimit-Remaining' => (string) $pass->use()];
            Person::current(Idea::get($pass->person));
            Pass::current($pass);
        }
        // A closed network tells nothing to somebody without a key, not even what there is
        elseif (Network::isClosed()) { throw new Problem(t('Only members can see this network.') . ' ' . t('Members make a key here: {address}', ['address' => Request::origin() . '/settings/keys']), '', 401); }
        Page::begin();
        $isToOpen = ! $pass && Setting::get('privacy') === 'chosen'; // visitors hear only of what has been opened for them
        $parts = array_values(array_filter(explode('/', $path), static fn ($part) => $part !== ''));
        $isDoing = in_array($parts[0] ?? '', ['do', 'files'], true);
        if (! in_array($method, $isDoing ? ['GET', 'HEAD', 'POST'] : ['GET', 'HEAD'], true)) {
            $page->headers['Allow'] = $isDoing ? 'GET, POST' : 'GET';
            throw new Problem(t('Reading goes with GET, doing with POST to {address}.', ['address' => Request::origin() . '/api/do/…']), '', 405);
        }
        if (! $pass && ($method === 'POST' || $isDoing && $isToOpen)) { $page->headers['WWW-Authenticate'] = 'Bearer'; throw new Problem(t('Doing something needs a key. Members make one here: {address}', ['address' => Request::origin() . '/settings/keys']), '', 401); }
        $content = match (true) {
            ! $parts => Api::describe($page),
            $method === 'POST' && $parts[0] === 'files' => Api::keep($page, $body),
            $method === 'POST' => Api::act($page, (string) ($parts[1] ?? ''), Api::sent($body)),
            $isDoing => Api::explain((string) ($parts[1] ?? '')),
            default => Api::look($page, '/' . implode('/', $parts), $_GET),
        };
    } catch (Problem $problem) {
        $page->status = $problem->getCode() ?: 422;
        if ($page->status === 401 && $key !== '') { $page->headers['WWW-Authenticate'] = 'Bearer error="invalid_token"'; }
        if ($page->status === 429) { $page->headers['Retry-After'] = '60'; }
        $page->type = '';
        $content = ['ok' => false, 'message' => $problem->getMessage(), 'problems' => (object) ($problem->field === '' ? [] : [$problem->field => $problem->getMessage()])];
    } finally {
        Pass::current(false);
        Person::current(Person::guest());
    }
    return $page->send($content);
};
