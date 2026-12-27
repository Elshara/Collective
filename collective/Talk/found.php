<?php
namespace Collective;

/**
 * Finds pages and settings that are meant by a few words, such as "change the colours" or "who can join". Returns offers, the
 * best first; see offers.php.
 *
 *     Person::current(olivia());
 *     Talk::found('change the colours')[0]['address']  →  '/manage/look'
 *     Talk::found('who can join the network')[0]['title']  →  'Who can join the network?'
 *     Talk::found('The roses are out again and I am happy')  →  []
 */
return function (string $words): array {
    $cut = static function (string $text): array {
        $skip = array_flip(explode(' ', 'the a an of to and or in on for my me i it is are be with that this how do does can you your our we want would like please change set make see show open what where which when at by from all new'));
        preg_match_all('/[\p{L}\p{N}]{2,}/u', mb_strtolower($text), $match);
        // "colours" and "colour", "joining" and "join" are the same here
        return array_values(array_unique(array_map(static fn ($one) => mb_substr(preg_replace(['/(?:ing|ers?|ed|es|s)$/u', '/our$/u'], ['', 'or'], $one), 0, 9), array_filter($match[0], static fn ($one) => ! isset($skip[$one])))));
    };
    $asked = $cut($words);
    if (! $asked || count(preg_split('/\s+/u', trim($words))) > 8) { return []; }
    $person = Person::current();
    $all = [];
    $rate = static function (string $title, string $more) use ($asked, $cut): float { $in = $cut($title); $also = $cut($more); return array_sum(array_map(static fn ($one) => in_array($one, $in, true) ? 1 : (in_array($one, $also, true) ? .7 : 0), $asked)) / count($asked); };
    foreach (Pages::all() as $page) {
        if (! $page->title || $page->inner || $page->isData || $page->name === 'any' || ! array_intersect((array) $page->who, $person->rank())) { continue; }
        $all[] = ['rate' => $rate(t((string) $page->title), t((string) $page->about) . ' ' . implode(' ', array_map(static fn ($one) => t($one), (array) $page->also))), 'title' => t((string) $page->title), 'says' => t((string) $page->about), 'icon' => $page->icon ?? 'arrow-right', 'address' => '/' . strtr($page->name, '_', '/')];
    }
    if ($person->may('configure')) {
        foreach (Settings::all() as $setting) { if ($setting->page && ! $setting->inner) { $all[] = ['rate' => $rate(t((string) $setting->title), t((string) $setting->help)) + .01, 'title' => t((string) $setting->title), 'says' => t('A setting of the network'), 'icon' => 'settings', 'address' => "/do/configure?only=$setting->name", 'asks' => true]; } }
    }
    $all = array_filter($all, static fn ($one) => $one['rate'] >= .6);
    usort($all, static fn ($a, $b) => $b['rate'] <=> $a['rate']);
    return array_map(static fn ($one) => array_diff_key($one, ['rate' => 0]), array_slice($all, 0, 3));
};
