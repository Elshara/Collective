<?php
/**
 * The tabs that the owner has arranged. Sub-tabs open when the mouse or the keyboard gets to a tab.
 *
 * @param $tabs array
 */
XG_App::includeFileOnce('/lib/XG_TabLayout.php');
$this->_widget->includeFileOnce('/lib/helpers/Index_TablayoutHelper.php');
foreach ($tabs as $tab) {
    $isCurrent = $tab['tabKey'] == $this->navHighlight; ?>
    <li id="xg_tab_<?= $tab['tabKey'] ?>" class="xg_subtab<?= $isCurrent ? ' this' : '' ?>"><?= Index_TablayoutHelper::formatTabAnchor($tab, $isCurrent) ?>
        <?php if (xg_count($tab['subTabs']) > 0) { ?>
            <div class="xg_subtab"><ul class="xg_subtab">
                <?php foreach ($tab['subTabs'] as $subTab) { ?>
                    <li><?= Index_TablayoutHelper::formatTabAnchor($subTab) ?></li>
                <?php } ?>
            </ul></div>
        <?php } ?>
    </li>
<?php } ?>
