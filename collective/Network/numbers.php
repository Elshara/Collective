<?php
namespace Collective;

/**
 * Returns the most important numbers of the network: name => [title, number, how many new ones in seven days, address, icon].
 *
 *     make('post', [], ada()); make('comment', ['parent' => make('photo')->id]);
 *     $numbers = Network::numbers();
 *     [$numbers['people'][1], $numbers['content'][1], $numbers['comments'][1], $numbers['content'][2]]  →  [4, 2, 1, 2]
 */
return function (): array {
    $week = time() - 7 * 86400;
    $count = static function (string $where, array $values = []) use ($week): array {
        $row = Db::row("SELECT COUNT(*) AS number, SUM(CASE WHEN published >= ? THEN 1 ELSE 0 END) AS latest FROM {idea} WHERE state = 'public' AND $where", [$week, ...$values]);
        return [(int) ($row['number'] ?? 0), (int) ($row['latest'] ?? 0)];
    };
    $kinds = array_keys(array_filter(Kinds::all(), static fn ($kind) => in_array($kind->group, ['content', 'moment'], true)));
    return array_filter([
        'people' => [Kinds::get('person')->called('Many'), ...$count("kind = 'person' AND origin = ''"), '/manage/people', 'users'],
        'content' => [t('Posts'), ...$count('kind IN (' . Db::marks($kinds) . ')', $kinds), '/manage/content', 'files'],
        'comments' => [Kinds::get('comment')->called('Many'), ...$count("kind = 'comment'"), '/manage/content?kinds=comment', 'message-circle'],
        'spaces' => Kind::isOn(Kinds::get('space')) ? [Kinds::get('space')->called('Many'), ...$count("kind = 'space'"), '/manage/spaces', 'layout-grid'] : null,
    ]);
};
