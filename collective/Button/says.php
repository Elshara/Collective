<?php
namespace Collective;

/**
 * Says in a few words what happens when somebody presses a button.
 *
 *     $rules = make('page', ['title' => 'Our rules'], olivia()); Person::current(olivia());
 *     $says = static fn (array $values) => Button::says(Idea::make('action', ['title' => 'Go'] + $values, olivia()));
 *     [$says(['does' => 'open', 'opens' => "idea:$rules->id"]), $says(['does' => 'open', 'opens' => 'elsewhere', 'to' => 'https://example.org/roses'])]  →  ['opens “Our rules”', 'opens example.org']
 *     [$says(['does' => 'add', 'adds' => 'event']), $says(['does' => 'act', 'deed' => 'save']), $says(['does' => 'keep'])]  →  ['adds: Event', 'does: Save', 'remembers who has pressed it']
 *     $says([])  →  ''
 */
return function (Idea $button): string {
    $name = static fn (string $title) => t('opens “{title}”', ['title' => $title]);
    switch ($button->does) {
        case 'open':
            if ($button->opens === 'elsewhere') { return t('opens {place}', ['place' => (string) preg_replace('~^www\.~', '', (string) parse_url((string) $button->to, PHP_URL_HOST))]); }
            $door = array_column(Button::doors(), 'title', 'key')[(string) $button->opens] ?? null;
            return $door === null ? t('opens something that does not exist any more') : $name($door);
        case 'add': return t('adds: {what}', ['what' => (string) Kinds::find((string) $button->adds)?->called('One')]);
        case 'act': return t('does: {what}', ['what' => (string) Actions::find((string) $button->deed)?->called('Do')]) . ($button->with && ($about = Idea::get((int) $button->with)) ? ' (' . $about->headline(40) . ')' : '');
        case 'keep': return t('remembers who has pressed it');
        case 'set': return t('changes “{what}”', ['what' => t((string) (Button::changes((array) $button->kinds)[(string) $button->sets] ?? null)?->title)]);
    }
    return '';
};
