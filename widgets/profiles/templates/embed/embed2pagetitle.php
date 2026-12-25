<?php
$isOwn = $this->embed->isOwnedByCurrentUser();
if (mb_strlen($this->pageTitle)) { ?>
    <h1><?= xnhtmlentities($this->pageTitle) ?></h1>
<?php
}
if ($isOwn) {
    echo XG_ActionHelper::popupForm($this->_buildUrl('profile', 'setPageTitle'), xg_html('EDIT_TITLE_OF_PAGE'),
            '<p><input type="text" class="textfield wide" name="value" maxlength="200" value="' . xnhtmlentities($this->ownTitle) . '" aria-label="' . xg_html('EDIT_TITLE_OF_PAGE') . '"></p>',
            array('back' => true, 'submit' => xg_html('SAVE')));
}
