<?php
namespace Collective;

/**
 * Returns the groups in which the editor shows its tools.
 *
 *     array_diff(array_unique(array_map(fn ($tool) => $tool->group, Tools::all())), array_keys(Tool::groups()))  →  []
 */
return fn (): array => ['text' => t('Text'), 'paragraph' => t('Paragraph'), 'list' => t('Lists'), 'insert' => t('Insert'), 'media' => t('Pictures, sound and film'), 'table' => t('Table'), 'edit' => t('Change'), 'look' => t('Look and check'), 'more' => t('More')];
