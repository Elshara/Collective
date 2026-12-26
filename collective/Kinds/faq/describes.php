<?php
namespace Collective;

/**
 * Describes the question and its answer.
 *
 *     Idea::described(make('faq', ['title' => 'Is it free?', 'text' => '<p>Yes</p>']))['mainEntity'][0]['acceptedAnswer']['text']  →  '<p>Yes</p>'
 */
return fn (Idea $faq, \Closure $full): array => ['mainEntity' => [['@type' => 'Question', 'name' => $faq->title, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->text]]]];
