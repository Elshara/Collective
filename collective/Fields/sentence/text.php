<?php
namespace Collective;

/**
 * Returns the whole sentence with what has been put into it.
 *
 *     (new Field('said', ['type' => 'sentence', 'says' => '<p>I like {{flower}} and ___</p>']))->text(['flower' => 'roses'])  →  'I like roses and ___'
 */
return fn (Field $field, mixed $value): string => Text::plain(Sentence::fill((string) $field->says, is_array($value) ? $value : []));
