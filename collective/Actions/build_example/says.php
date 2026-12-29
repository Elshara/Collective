<?php
namespace Collective;

/**
 * Says which example is built: it stands above the question.
 *
 *     Actions::get('build_example')->says(null, ['example' => 'forum'])  →  'Forum: build all of it'
 */
return static fn (?Idea $nothing, array $values = []): string => ($example = Examples::find((string) ($values['example'] ?? ''))) && $example->name !== 'any' ? t('{example}: build all of it', ['example' => t((string) $example->title)]) : t('Build all of it as suggested');
