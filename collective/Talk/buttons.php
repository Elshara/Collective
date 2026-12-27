<?php
namespace Collective;

/**
 * Returns the four buttons beside the field: address, title, icon, what it does.
 *
 *     array_column(Talk::buttons(), 1)  →  ['View', 'Add', 'Manage', 'Customize']
 */
return function (string $of = ''): array {
    $more = $of === '' ? '' : '?of=' . rawurlencode($of);
    return [["/view$more", t('View'), 'eye', t('Choose what is shown, and how')], ["/add$more", t('Add'), 'plus', t('Write or drop anything, and save it as what you like')], ['/mine', t('Manage'), 'layers', t('What you have saved')], ['/customize', t('Customize'), 'sliders', t('Say what things are, by filling in blanks')]];
};
