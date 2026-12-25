<?php
/**
 * Displays a box containing link for administrative tasks.
 */
$adminOptionListItems = array();
if (! XG_GroupHelper::inGroupContext()) {
    XG_App::includeFileOnce('/lib/XG_PromotionHelper.php');
    ob_start();
    W_Cache::getWidget('main')->dispatch('promotion','link',array($this->topic));
    $featureLink = trim(ob_get_contents());
    ob_end_clean();
    if ($featureLink) { $adminOptionListItems[] = '<li>' . $featureLink . '</li>'; }
}
if (Forum_SecurityHelper::currentUserCanEditTopic($this->topic)) {
    ob_start(); ?>
    <li><a <?= XG_JoinPromptHelper::promptToJoin($this->_buildUrl('topic', 'edit', array('id' => $this->topic->id))) ?> class="desc edit"><?= xg_html('EDIT_DISCUSSION') ?></a></li>
    <?php
    $adminOptionListItems[] = ob_get_contents();
    ob_end_clean();
}
if ($this->selectableCategories) {
    $options = '';
    foreach ($this->selectableCategories as $category) { $options .= '<option value="' . xnhtmlentities($category->id) . '"' . ($category->id == $this->topic->my->categoryId ? ' selected' : '') . '>' . xnhtmlentities($category->title) . '</option>'; }
    $adminOptionListItems[] = '<li>' . XG_ActionHelper::popupForm($this->_buildUrl('topic', 'setCategory', array('id' => $this->topic->id)), xg_html('CHANGE_CATEGORY'),
            '<p><label>' . xg_html('CATEGORY') . ' <select name="categoryId">' . $options . '</select></label></p>', array('class' => 'desc edit')) . '</li>';
}
if (Forum_SecurityHelper::currentUserCanCloseComments($this->topic)) {
    $adminOptionListItems[] = '<li>' . XG_ActionHelper::button($this->_buildUrl('topic', 'closeComments', array('id' => $this->topic->id, 'target' => XG_HttpHelper::currentUrl())),
            xg_html('CLOSE_DISCUSSION'), array('class' => 'desc close-discussion', 'title' => xg_text('CLOSING_DISCUSSION_PREVENTS'))) . '</li>';
}
if (Forum_SecurityHelper::currentUserCanOpenComments($this->topic)) {
    $adminOptionListItems[] = '<li>' . XG_ActionHelper::button($this->_buildUrl('topic', 'openComments', array('id' => $this->topic->id, 'target' => XG_HttpHelper::currentUrl())),
            xg_html('REOPEN_DISCUSSION'), array('class' => 'desc open-discussion')) . '</li>';
}
if (Forum_SecurityHelper::currentUserCanTag($this->topic)) {
    $adminOptionListItems[] = '<li>' . XG_ActionHelper::tagForm($this->_buildUrl('topic', 'tag', array('id' => $this->topic->id)), $this->currentUserTagString) . '</li>';
}
if (Forum_SecurityHelper::currentUserCanDeleteTopic($this->topic)) {
    $adminOptionListItems[] = '<li>' . XG_ActionHelper::button($this->_buildUrl('bulk', 'remove', array('limit' => 20, 'id' => $this->topic->id)), xg_html('DELETE_DISCUSSION'),
            array('class' => 'desc delete', 'confirm' => xg_text('ARE_YOU_SURE_DELETE_THIS_DISCUSSION'), 'back' => $this->_buildUrl('index', 'index'))) . '</li>';
}
if ($adminOptionListItems) { ?>
    <div class="adminbox xg_module xg_span-4 adminbox-right">
        <div class="xg_module_head">
            <h2><?= xg_html('ADMIN_OPTIONS') ?></h2>
        </div>
        <div class="xg_module_body">
            <ul class="nobullets last-child">
                <?php foreach ($adminOptionListItems as $li) { echo $li; } ?>
            </ul>
        </div>
    </div>
<?php
} ?>
