<?php
namespace Collective;

/** The colours and letters for a choice that has not been kept yet, for the preview. */
return ['title' => 'Preview of a look', 'isData' => true, 'who' => ['member'], 'show' => static function (Page $page): array {
    $about = Input::number('about') ? Thing::get(Input::number('about')) : null;
    $action = Actions::get($about ? 'set_own_look' : 'set_look');
    try { $values = Form::read(Action::fields($action, array_filter([$about])), $_POST); } catch (Problem $problem) { return ['variables' => null, 'error' => $problem->getMessage()]; }
    $theme = Looks::find((string) ($values['theme'] ?? '')) ?? Looks::get('garden');
    $look = array_filter($values, static fn ($value) => $value !== null && $value !== '' && $value !== 'auto');
    foreach (['accent', 'accent_dark', 'hue', 'font', 'head_font', 'round', 'tone'] as $fact) { $look[$fact] ??= $theme->$fact; }
    return ['variables' => Look::variables($look), 'tone' => in_array($look['tone'], ['light', 'dark'], true) ? $look['tone'] : null];
}];
