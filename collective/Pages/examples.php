<?php
namespace Collective;

/** What can be built here, by example: /examples shows all of them below what they are good for, and /examples/forum the steps of one. */
return ['title' => 'Examples', 'about' => 'What can be built here, step by step and with a reason for every answer', 'icon' => 'lightbulb', 'menu' => 'help', 'order' => 20, 'pops' => true, 'who' => ['member'], 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $person = Person::current();
    if (! $person->id) { throw new Problem(t('Please sign in first.'), '', 401); }
    $name = implode('/', $page->rest);
    $head = static fn (string $title, string $about) => $page->frame === 'bare' ? [Html::h2($title), Html::p($about, ['class' => 'muted'])] : null;
    if ($name === '') {
        $groups = Example::grouped($person);
        $line = static function (Word $example) use ($person): Html {
            $steps = Example::steps($example, $person);
            $n = count(array_filter($steps, static fn ($step) => $step['state'] === 'done'));
            return Html::li(['class' => 'line'], Icon::show((string) $example->icon), Html::div(['class' => 'grow'], Html::a(t((string) $example->title), ['href' => "/examples/$example->name", 'data-does' => 'ask']), Html::div(t((string) $example->about), ['class' => 'muted small'])),
                $n ? Html::span($n === count($steps) ? t('done') : t('{n} of {all}', ['n' => $n, 'all' => count($steps)]), ['class' => 'badge']) : null);
        };
        return Html::join([$head(t('Examples'), t((string) $page->word->about)), $groups ? array_map(static fn ($group, $examples) => Html::section(['class' => 'example-group'], Html::h2($group), Html::ul(['class' => 'lines'], array_map($line, array_values($examples)))), array_keys($groups), $groups)
            : Html::p(t('There is no example of something that you are allowed to build here.'))]);
    }
    $example = Example::find($name, $person) ?? throw new Problem(t('There is no such example, or you are not allowed to build all of it.'), '', 404);
    [$page->title, $page->about] = [t((string) $example->title), t((string) $example->about)];
    $page->trail = ['/examples' => t('Examples')];
    $next = Example::next($example, $person);
    $steps = Example::steps($example, $person);
    $isBegun = (bool) array_filter($steps, static fn ($step) => $step['state'] === 'done' || $step['state'] === 'begun');
    return Html::join([$head($page->title, $page->about), Example::lines($example),
        Html::div(['class' => 'buttons'],
            $next ? Html::a($isBegun ? t('Go on with step {n}', ['n' => $next['n']]) : t('Begin with step {n}', ['n' => $next['n']]), ['href' => $next['address'], 'class' => 'button main-button', 'data-does' => 'ask'])
                : Html::a(t('Build another one'), ['href' => "/do/{$steps[array_key_first($steps)]['do']}?" . explode('?', (string) $steps[array_key_first($steps)]['address'], 2)[1], 'class' => 'button', 'data-does' => 'ask']),
            $next ? Html::a($isBegun ? t('Build the rest as suggested') : t('Build all of it as suggested'), ['href' => "/do/build_example?example=$name", 'class' => 'button', 'data-does' => 'ask']) : null,
            Html::a(t('All examples'), ['href' => '/examples', 'class' => 'button plain', 'data-does' => 'ask']))]);
}];
