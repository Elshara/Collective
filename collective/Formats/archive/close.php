<?php
namespace Collective;

/**
 * Adds the first page, the looks, and what belongs to the person: whom they follow, where they are a member, what they have
 * saved, and their settings.
 */
return function (Export $export, array $about): void {
    $html = Formats::get('html');
    $kinds = array_count_values(array_filter(explode("\n", $export->part('.kinds'))));
    arsort($kinds);
    $export->add('collective.json', $export->grows && isset($export->grows['collective.json']) ? Formats::get('json')->end($about) : Formats::get('json')->begin($about) . Formats::get('json')->end($about));
    foreach (array_keys($kinds) as $kind) { $export->add(Export::page(Kinds::get($kind)) . '.html', $html->end($about)); }
    $lists = [];
    if ($about['person']) { foreach (Export::belongings($about['person']) as $name => [$title, $text]) { $export->put($name, $text); $lists[$name] = $title; } }
    $export->put('style.css', $html->style());
    $export->put('index.html', $html->begin(['style' => 'style.css', 'about' => $about['network'] . ' · ' . $about['address'] . ' · ' . $about['about']] + $about)
        . Html::ul(['class' => 'kinds'], array_map(static fn ($kind, $count) => Html::li(Html::a(['href' => Export::page(Kinds::get($kind)) . '.html'], t((string) Kinds::get($kind)->plural), ' ', Html::small(Text::number($count)))), array_keys($kinds), $kinds))
        . Html::h2(t('For programs')) . Html::ul(Html::li(Html::a('collective.json', ['href' => 'collective.json']), ' – ', t('the complete data; another network of this kind takes it over')), array_map(static fn ($kind) => Html::li(Html::a($name = 'tables/' . Export::page(Kinds::get($kind)) . '.csv', ['href' => $name]), ' – ', t('table for spreadsheet programs')), array_keys($kinds)),
            array_map(static fn ($name, $title) => Html::li(Html::a($name, ['href' => $name]), ' – ', $title), array_keys($lists), $lists)) . $html->end($about));
};
