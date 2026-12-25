<?php
$visibilities = array('all' => xg_text('TAB_VISIBILITY_ALL'), 'member' => xg_text('TAB_VISIBILITY_MEMBER'), 'admin' => xg_text('TAB_VISIBILITY_ADMIN'));
$row = function ($i, $tab) use ($visibilities) {
    $isNew = $tab->tabKey === '';
    $isFixed = Index_TablayoutHelper::isFixed($tab->tabKey);
    $name = "tabs[$i]"; ?>
    <li<?= $tab->isSubTab ? ' class="is-below"' : '' ?>>
        <input type="hidden" name="<?= $name ?>[tabKey]" value="<?= xnhtmlentities($tab->tabKey) ?>"><input type="hidden" name="<?= $name ?>[tabPageId]" value="<?= xnhtmlentities((string) $tab->pageId) ?>">
        <span class="xg_handle" aria-hidden="true"><?= xg_icon($isFixed ? 'lock' : 'grip') ?></span>
        <label><span><?= xg_html('TAB_NAME') ?></span><input type="text" class="textfield" name="<?= $name ?>[label]" value="<?= xnhtmlentities($tab->label) ?>" maxlength="<?= Index_TablayoutHelper::MAX_TABNAME_LENGTH ?>"<?= $isNew ? '' : ' required' ?>></label>
        <?php if ($isFixed) { ?>
            <p><?= xg_html('FIXED_TAB') ?></p>
        <?php } else { ?>
            <label><span><?= xg_html('ADDRESS') ?></span><input type="text" class="textfield" name="<?= $name ?>[url]" value="<?= xnhtmlentities((string) $tab->url) ?>" placeholder="/groups"></label>
            <label><span><?= xg_html('MAKE_TAB_VISIBLE_TO') ?></span><select name="<?= $name ?>[visibility]"><?= Index_ManageHelper::options($visibilities, $tab->visibility) ?></select></label>
            <div class="xg_checks">
                <?php if ($isNew) { ?>
                    <label class="xg_check"><input type="checkbox" name="<?= $name ?>[createPage]" value="1"><span><?= xg_html('CREATE_PAGE_FOR_TAB') ?></span></label>
                <?php } ?>
                <label class="xg_check"><input type="checkbox" name="<?= $name ?>[isSubTab]" value="1"<?= $tab->isSubTab ? ' checked' : '' ?>><span><?= xg_html('MAKE_THIS_A_SUBTAB') ?></span></label>
                <label class="xg_check"><input type="checkbox" name="<?= $name ?>[windowTarget]" value="_blank"<?= $tab->windowTarget ? ' checked' : '' ?>><span><?= xg_html('OPEN_IN_NEW_WINDOW') ?></span></label>
            </div>
            <?php if (! $isNew) { ?>
                <span class="xg_row_buttons">
                    <button type="submit" name="move" value="<?= $i ?>:-1" data-move="-1" title="<?= xg_html('MOVE_UP') ?>" aria-label="<?= xg_html('MOVE_UP') ?>"><?= xg_icon('up') ?></button>
                    <button type="submit" name="move" value="<?= $i ?>:1" data-move="1" title="<?= xg_html('MOVE_DOWN') ?>" aria-label="<?= xg_html('MOVE_DOWN') ?>"><?= xg_icon('down') ?></button>
                    <button type="submit" name="remove" value="<?= $i ?>" title="<?= xg_html('REMOVE') ?>" aria-label="<?= xg_html('REMOVE') ?>"><?= xg_icon('close') ?></button>
                </span>
            <?php }
        } ?>
    </li>
<?php };
$tabs = array_values($this->tabs);
xg_header('manage', xg_text('TAB_MANAGER')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('tabs', xg_text('TAB_MANAGER'), xg_html('TAB_MANAGER_ABOUT', Index_TablayoutHelper::MAX_TABS, Index_TablayoutHelper::MAX_SUBTABS_PER_TAB)) ?>
    <form id="xg_tabs_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('tablayout', 'edit')) ?>">
        <button type="submit" hidden></button>
        <ul class="xg_rows" data-sortable="tabs">
            <?php foreach ($tabs as $i => $tab) { $row($i, $tab); } ?>
        </ul>
        <h2><?= xg_html('ADD_NEW_TAB') ?></h2>
        <ul class="xg_rows"><?php $row(count($tabs), new XG_Tab('', '', '')); ?></ul>
        <p class="small"><?= xg_html('TAB_VISIBILITY_DOES_NOT_AFFECT_PRIVACY') ?></p>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <p><?= XG_ActionHelper::button($this->_buildUrl('tablayout', 'reset'), xg_html('RESET_TO_DEFAULTS'), array('confirm' => xg_text('ARE_YOU_SURE_RESET_TABS'))) ?></p>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
