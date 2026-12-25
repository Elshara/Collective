<?php
xg_header(W_Cache::current('W_Widget')->dir, $this->title);
$form = $this->form;
$field = function($name, $label, $html, $help = '') { // marks fields with a mistake
    $html = XG_FormHelper::field($name, $label, $html, $help);
    return empty($this->errors[$name]) ? $html : str_replace('class="xg_field"', 'class="xg_field error"', $html);
}; ?>
<div id="xg_body">
    <div class="xg_column xg_span-16 first-child">
        <?php XG_PageHelper::subMenu(Groups_HtmlHelper::subMenu($this->_widget, $this->editingExistingGroup ? 'group' : 'none')) ?>
        <?= xg_headline($this->title)?>
        <form id="add_group_form" action="<?= xnhtmlentities($this->formUrl) ?>" method="post" enctype="multipart/form-data">
            <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
            <div class="xg_module">
                <div class="xg_module_body">
                    <?php if (! $this->hideStepLinks) { ?>
                        <ol class="steps">
                            <li class="current"><?= xg_html('STEP_ONE_GROUP_INFORMATION') ?></li>
                            <li><?= xg_html('STEP_TWO_INVITE_MEMBERS') ?></li>
                        </ol>
                    <?php } ?>
                    <?= XG_FormHelper::errors(array_map('xnhtmlentities', (array) $this->errors)) ?>
                    <div class="xg_form_columns">
                        <fieldset>
                            <legend><?= xg_html('GROUP_INFORMATION') ?></legend>
                            <?= $field('title', xg_text('NAME'), $form->text('title', 'id="title" class="textfield" required maxlength="' . Group::MAX_TITLE_LENGTH . '"' . ($this->editingExistingGroup ? '' : ' data-suggests="url" autofocus'))) ?>
                            <?= $field('icon', xg_text('IMAGE'), XG_FileHelper::pictureField('icon', $this->group ? Group::iconUrl($this->group, 128) : null, $this->group && Group::hasIcon($this->group))) ?>
                            <?= $field('description', xg_text('DESCRIPTION'), $form->textarea('description', 'id="description" rows="3" cols="40" maxlength="' . Group::MAX_DESCRIPTION_LENGTH . '"')) ?>
                            <?php if (! $this->editingExistingGroup) { ?>
                                <?= $field('url', xg_text('GROUP_WEB_ADDRESS'), $form->text('url', 'id="url" class="textfield" autocapitalize="none" spellcheck="false" pattern="[A-Za-z0-9_\-]*" title="' . xg_html('URL_CAN_CONTAIN_ONLY_LETTERS')
                                        . '" maxlength="' . Group::MAX_URL_LENGTH . '"'), xg_html('THIS_SETS_URL_OF_GROUP', xnhtmlentities(xg_origin()) . '/group')) ?>
                            <?php } ?>
                            <?= $field('externalWebsiteUrl', xg_text('WEBSITE'), $form->text('externalWebsiteUrl', 'id="externalWebsiteUrl" class="textfield" inputmode="url" placeholder="https://" maxlength="' . Group::MAX_EXTERNAL_WEBSITE_URL_LENGTH . '"'), xg_html('IF_GROUP_HAS_WEBSITE')) ?>
                            <?= $field('groupLocation', xg_text('LOCATION'), $form->text('groupLocation', 'id="groupLocation" class="textfield" maxlength="' . Group::MAX_LOCATION_LENGTH . '"'), xg_html('IF_GROUP_HAS_LOCATION')) ?>
                        </fieldset>
                        <div>
                            <fieldset>
                                <legend><?= xg_html('FEATURES') ?></legend>
                                <p><?= xg_html('CHOOSE_THE_GROUP_FEATURES') ?></p>
                                <?php foreach (array('groupsActive' => 'COMMENTS', 'forumActive' => 'DISCUSSION_FORUM', 'htmlActive' => 'TEXT_BOX', 'feedActive' => 'RSS_READER') as $name => $label) { ?>
                                    <?= XG_FormHelper::box($form->checkbox($name, 'yes'), xg_html($label)) ?>
                                <?php } ?>
                            </fieldset>
                            <fieldset>
                                <?php if ($this->editingExistingGroup) { ?>
                                    <legend><?= Group::isPublic($this->group) ? xg_html('ANYONE_CAN_JOIN_GROUP') : xg_html('ONLY_INVITED_PEOPLE_CAN_JOIN_GROUP') ?></legend>
                                <?php } else { ?>
                                    <legend><?= xg_html('PRIVACY') ?></legend>
                                    <p><?= xg_html('WHO_CAN_JOIN_GROUP_PRIVACY') ?></p>
                                    <div data-shows="invitation_options" data-shows-for="private">
                                        <?= XG_FormHelper::box($form->radio('groupPrivacy', 'public'), xg_html('ANYONE')) ?>
                                        <?= XG_FormHelper::box($form->radio('groupPrivacy', 'private'), xg_html('ONLY_INVITED_PEOPLE')) ?>
                                    </div>
                                <?php } ?>
                                <?php if (! $this->editingExistingGroup || Group::isPrivate($this->group)) { ?>
                                    <fieldset id="invitation_options">
                                        <?= XG_FormHelper::box($form->checkbox('allowInvitations', 'yes'), xg_html('MEMBERS_CAN_INVITE')) ?>
                                        <?= XG_FormHelper::box($form->checkbox('allowInvitationRequests', 'yes'), xg_html('ALLOW_PEOPLE_TO_REQUEST')) ?>
                                    </fieldset>
                                <?php } ?>
                            </fieldset>
                            <fieldset>
                                <legend><?= xg_html('MESSAGES') ?></legend>
                                <?= XG_FormHelper::box($form->checkbox('allowMemberMessaging', 'yes'), xg_html('ALLOW_MEMBERS_TO_MESSAGE')) ?>
                            </fieldset>
                        </div>
                    </div>
                    <p class="buttongroup">
                        <input type="submit" class="button button-primary" value="<?= xnhtmlentities($this->buttonText) ?>">
                        <a href="<?= xnhtmlentities($this->cancelUrl) ?>" class="button"><?= xg_html('CANCEL') ?></a>
                    </p>
                </div>
            </div>
        </form>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this); ?>
    </div>
</div>
<?php xg_footer(); ?>
