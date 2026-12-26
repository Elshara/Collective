<?php
namespace Collective;

/**
 * Returns the names of all tools with their titles.
 *
 *     (new Field('off', ['type' => 'tools']))->options()['bold']  →  'Bold'
 */
return fn (Field $field): array => array_map(static fn ($tool) => t($tool->title), Tools::all());
