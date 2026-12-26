<?php
namespace Collective;

/**
 * Shows a text with its blanks: with controls for whoever may fill them in, else as gaps. What has been filled in leads
 * to those who have said the same.
 *
 *     $sentence = make('sentence', ['text' => '<p>I like {{flower}}</p>'], ada()); Person::current(ben());
 *     str_contains(Sentence::shown($sentence->text, $sentence), "form=\"fill-$sentence->id\"")  →  true
 *     Sentence::shown('<p>I like {{flower}} and ___</p>')  →  '<p>I like <span class="blank">flower</span> and <span class="blank" role="img" aria-label="blank"></span></p>'
 *     $answer = Action::run('fill_in', $sentence, ['said' => ['flower' => 'Roses']], ben())->made;
 *     Sentence::shown($answer->text, $answer) === "<p>I like <a class=\"filled\" href=\"{$sentence->url()}?said=flower%3Droses#answers\">Roses</a></p>"  →  true
 */
return function (string $text, ?Idea $idea = null, array $values = [], array $problems = [], ?string $form = null, string $prefix = 'said'): string {
    $parts = Sentence::parts($text);
    if (count($parts) === 1 && is_string($parts[0])) { return $text; }
    $fill = Actions::get('fill_in');
    $mayFill = $form !== null || $idea && $idea->id && (Action::fits($fill, $idea) || Action::begins($fill, $idea));
    $fields = $mayFill ? Sentence::fields($text, $idea) : [];
    $form ??= $mayFill ? "fill-$idea->id" : null;
    $source = $idea?->fills ? Idea::get((int) ((array) $idea->fills)[0]) : null;
    $html = '';
    foreach ($parts as $part) {
        if (is_string($part)) { $html .= $part; continue; }
        $name = $part['name'];
        if ($part['isFilled']) {
            $said = '?said=' . rawurlencode($name . '=' . mb_strtolower(mb_substr(Text::plain($part['html']), 0, 150))) . '#answers';
            $html .= $source && ! str_contains($part['html'], '<a ') && ! str_contains($part['html'], '@') ? "<a class=\"filled\" href=\"" . htmlspecialchars($source->url() . $said) . "\">$part[html]</a>" : "<span class=\"filled\">$part[html]</span>";
        }
        elseif ($mayFill && ! $part['isAgain']) { $html .= Sentence::control($fields[$name], $values[$name] ?? null, $prefix . "[$name]", $form === '' ? null : $form, $problems[$name] ?? ''); }
        else { $html .= $part['isNamed'] ? Html::span(['class' => 'blank'], $part['title']) : Html::span(['class' => 'blank', 'role' => 'img', 'aria-label' => t('blank')]); }
    }
    return $html;
};
