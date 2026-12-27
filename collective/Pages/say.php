<?php
namespace Collective;

/**
 * The conversation at an address of its own. It only answers and never changes anything: what is to be changed goes to the
 * action "build". words = what somebody has written, draft = what is being built, ask = the question that is asked,
 * look = the address of a list.
 */
return ['title' => 'Conversation', 'about' => 'Write, and see what can be made of it', 'icon' => 'message-circle', 'who' => ['member'], 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->hasHeading = false;
    $isPart = ! empty($page->query['part']);
    if ($isPart) { $page->frame = 'bare'; }
    $of = static fn (string $name) => is_string($page->query[$name] ?? null) ? $page->query[$name] : '';
    $person = Person::current();
    $draft = Idea::get((int) $of('draft'));
    if ($draft && (! $person->may('edit', $draft) || $draft->state === 'deleted')) { $draft = null; }
    $ask = '';
    if ($draft && $draft->state === 'draft') { $missing = Talk::missing($draft); $ask = $of('ask') !== '' ? $of('ask') : (string) array_key_first($missing); $said = Talk::step($draft, $of('ask')); }
    elseif ($draft) { $said = Talk::said(Html::join([Html::ul(['class' => 'lines'], $draft->line()), Talk::ways([['title' => t('Undo'), 'icon' => 'undo', 'sends' => ['words' => '/undo']], ['title' => t('Share it'), 'icon' => 'share', 'address' => "/share?about=$draft->id", 'asks' => true], ['title' => t('Change something'), 'icon' => 'pencil', 'address' => "/do/edit?about=$draft->id", 'asks' => true], ['title' => t('Keep it as a template'), 'icon' => 'layout-template', 'address' => "/do/keep_template?about=$draft->id", 'asks' => true]], t('What comes next'))])); }
    elseif ($of('look') !== '') { $said = Talk::shown($of('look')); }
    else { $said = Talk::reply($of('words')); }
    if ($isPart) { return Html::join([$said, Html::div(['data-beside' => true], $draft && $draft->state === 'draft' ? Talk::built($draft) : null)]); }
    return Talk::show(Html::join([$of('words') !== '' ? Talk::said(Html::p(Html::raw(nl2br(htmlspecialchars($of('words'), ENT_QUOTES, 'UTF-8')))), true) : null, $said]), $draft && $draft->state === 'draft' ? $draft : null, $ask);
}];
