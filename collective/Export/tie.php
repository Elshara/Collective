<?php
namespace Collective;

/**
 * Writes the connections between the ideas that are taken along (who has liked what, who is a member where), for the formats
 * that can keep them, and then the end of the file.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     Action::run('like', $post, [], ada());
 *     Action::run('like', $post, [], ben());
 *     $export = Export::begin(ada(), ['what' => 'mine'], 'json')->work(5);
 *     $links = array_filter(json_decode(file_get_contents($export->written()), true)['ideas'], fn ($one) => $one['kind'] === 'link');
 *     array_map(fn ($link) => [$link['source'], $link['relation'], $link['target']], array_values($links)) === [[ada()->id, 'likes', $post->id]]  →  true
 */
return function (Export $export, float $end): bool {
    $format = Formats::get((string) $export->format);
    $about = $export->about();
    if ($format->can('tie')) {
        $isForAll = ($export->choice['what'] ?? '') === 'network';
        $relations = $isForAll ? Export::LINKS : array_diff(Export::LINKS, Export::PRIVATE_LINKS);
        // What the buttons have remembered that come along
        foreach (Idea::words('action') as $own) { if (($own['does'] ?? '') === 'keep' && isset($export->chosen[$own['idea']])) { $relations[] = "n$own[idea]"; } }
        $ids = array_keys($export->chosen);
        $export->at ??= 0;
        while ($part = array_slice($ids, (int) $export->at, 500)) {
            foreach (Db::all('SELECT source, relation, target, value, number, data, created FROM {link} WHERE source IN (' . Db::marks($part) . ') AND relation IN (' . Db::marks($relations) . ') ORDER BY created, source, target', [...$part, ...array_values($relations)]) as $link) {
                if (! isset($export->chosen[(int) $link['target']])) { continue; }
                $format->tie($export, array_filter(['kind' => 'link', 'source' => (int) $link['source'], 'relation' => $link['relation'], 'target' => (int) $link['target'], 'value' => (string) $link['value'], 'number' => $link['number'] === null ? null : $link['number'] + 0, 'data' => json_decode((string) $link['data'], true), 'created' => $link['created'] ? Time::iso((int) $link['created']) : null], static fn ($value) => $value !== null && $value !== ''));
            }
            $export->at += count($part);
            if (microtime(true) > $end && $export->at < count($ids)) { return false; }
        }
    }
    if (! $format->can('each')) { $export->add('', $format->end(['n' => array_sum((array) $export->counts)] + $about)); }
    elseif ($format->can('close')) { $format->close($export, $about); }
    return true;
};
