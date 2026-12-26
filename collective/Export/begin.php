<?php
namespace Collective;

/**
 * Begins to write a copy with what the person has chosen; see Export/where.php for the choice.
 *
 *     options   files (take pictures and files along), answers (comments that others have written), mails
 *
 *     make('post', ['title' => 'Roses'], ada());
 *     $export = Export::begin(ada(), ['what' => 'mine'], 'markdown')->work(5);
 *     [$export->stage, $export->counts['things'], $export->called]  →  ['finished', 2, 'collective-ada-' . date('Y-m-d') . '.md']
 */
return static function (Person $person, array $choice, string $format, array $options = [], ?string $every = null): Export {
    $word = Export::formats()[$format] ?? throw new Problem(t('This format does not exist.'), 'format');
    Export::where($person, isset($choice['view']) ? [] : $choice); // whether the person may do so
    $title = Export::title($person, $choice);
    $export = Thing::make('export', ['title' => $title . ' · ' . t((string) $word->title), 'choice' => $choice, 'format' => $format, 'options' => $options + ['files' => true, 'answers' => false], 'every' => $every], $person);
    $export->called = implode('-', array_filter([Text::slug((string) Setting::get('name')) ?: 'network', ($choice['what'] ?? '') === 'mine' ? $person->name : (Text::slug($title) === Text::slug((string) Setting::get('name')) ? '' : mb_substr(Text::slug($title), 0, 40)), Time::date(time(), 'Y-m-d')])) . ".$word->ending";
    return $export->again(0);
};
