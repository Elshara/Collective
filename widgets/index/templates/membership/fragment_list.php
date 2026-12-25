<?php
/**
 * A page of the member administration: tabs, search, buttons and the table.
 *
 * @param $tab string  text of the current tab
 * @param $action string  the action that processes the form
 * @param $buttons array  HTML of the buttons
 * @param $note string  HTML of an explanation below the buttons, or null
 * @param $users array  the people, see Index_MembershipController::action_table()
 * @param $dateTitle string  title of the column with the date
 * @param $total integer  number of people on all pages
 * @param $extraColumns array  see Index_MembershipController::action_table()
 * @param $message string  HTML of a message about what was done, or null
 * @param $isSearchable boolean  whether to show the search form
 * @param $footer string  HTML to show below the table, or null
 */
?>
<?php xg_header('manage', xg_text('MEMBERS')) ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <?= xg_headline(xg_text('MEMBERS')) ?>
            <?php if (empty($message)) { $this->renderPartial('fragment_success', 'admin'); } ?>
            <div class="xg_module">
                <div class="xg_module_body pad">
                    <?php if (! empty($message)) { ?>
                        <div class="success xg_module_body pad"><p class="last-child"><?= $message ?></p></div>
                    <?php } ?>
                    <?php $this->_widget->dispatch('membership', 'tabs', array($tab, $this->tabs)); ?>
                    <?php if ($isSearchable ?? true) { $this->renderPartial('fragment_search_members'); } ?>
                    <form method="post" id="xg_member_form" action="<?= xnhtmlentities($this->_buildUrl('membership', $action)) ?>">
                        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                        <input type="hidden" name="page" value="<?= (int) $this->page ?>">
                        <?php if (isset($this->q)) { ?><input type="hidden" name="q" value="<?= xnhtmlentities($this->q) ?>"><?php } ?>
                        <?php if (array_filter($buttons)) { ?><p class="buttongroup"><?= implode(' ', $buttons) ?></p><?php } ?>
                        <?php if (! empty($note)) { ?><p><small><?= $note ?></small></p><?php } ?>
                        <?php $this->_widget->dispatch('membership', 'table', array($dateTitle, $users, $extraColumns ?? array())); ?>
                    </form>
                    <?php XG_PaginationHelper::outputPagination($total, $this->pageSize); ?>
                    <?= $footer ?? '' ?>
                </div>
            </div>
        </div>
        <div class="xg_1col last-child">
            <?php xg_sidebar($this) ?>
        </div>
    </div>
</div>
<?php xg_footer() ?>
