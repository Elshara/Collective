<?php
namespace Collective;

/**
 * Says what it is about: taking formats from the shelf, or putting them away.
 *
 *     Actions::get('switch_kind')->says([], [])  →  'Take ready-made formats'
 *     Actions::get('switch_kind')->says([], ['state' => 'off'])  →  'Put formats away'
 */
return static fn (mixed $nothing, array $values): string => ($values['state'] ?? '') === 'off' ? t('Put formats away') : t('Take ready-made formats');
