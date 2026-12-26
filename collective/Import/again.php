<?php
namespace Collective;

/**
 * Looks at the address again and takes over what is new since the last time. Followers hear about new entries, because they
 * really are new.
 *
 *     $feed = fn ($titles) => '<rss version="2.0"><channel><title>X</title>' . implode('', array_map(fn ($title) => "<item><title>$title</title><guid>$title</guid><link>https://x.example/$title</link><description>$title</description></item>", $titles)) . '</channel></rss>';
 *     Http::$instead = fn () => ['headers' => ['content-type' => 'application/rss+xml'], 'body' => $feed(['A'])];
 *     $import = make('import', ['web' => 'https://x.example/feed'], ada());
 *     $import->bring([Import::fetch('https://x.example/feed')])->look()->start(['kinds' => ['article' => 'article']])->work(5);
 *     $import->every = 'day';
 *     Link::add(ben()->id, 'follows', ada()->id);
 *     Http::$instead = fn () => ['headers' => ['content-type' => 'application/rss+xml'], 'body' => $feed(['B', 'A'])];
 *     $import->again();
 *     Http::$instead = null;
 *     [$import->counts, Thing::written('B')->came === $import->id, $import->whole, $import->stage]  →  [['made' => 1, 'same' => 1], true, 2, 'finished']
 */
return function (Import $import, float $seconds = 15): Import {
    $options = (array) $import->options;
    try { $import->bring([Import::fetch((string) $import->web)])->look($seconds); }
    catch (Problem $problem) {
        // The other place may be down for a while; after a month of silence nobody asks any more
        $import->missed = (int) $import->missed + 1;
        [$import->stage, $import->error] = [$import->missed > 30 ? 'failed' : 'finished', $problem->getMessage()];
        $import->next = time() + max(3600, Import::every((string) $import->every));
        return $import->save();
    }
    $import->missed = $import->error = null;
    $before = time();
    $import->start(['again' => 'skip'] + $options)->work($seconds);
    if ($import->stage === 'running') { return $import; }
    foreach (Db::column('SELECT t.id FROM {thing} t JOIN {thing_value} v ON v.thing = t.id AND v.field = \'came\' AND v.number = ? WHERE t.changed >= ? AND t.parent = 0 AND t.state = \'public\' ORDER BY t.id LIMIT 20', [$import->id, $before]) as $id) {
        $thing = Thing::get((int) $id);
        if ($thing->revision === 1) { Happening::tell(Actions::get('publish'), $thing, $thing->author(), [], 'import'); }
    }
    return $import;
};
