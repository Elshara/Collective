<?php
/**
 * The form for writing a post for a blog.
 *
 * @param $form XNC_Form  see Profiles_BlogController::FIELDS
 * @param $formAction string  the address it is sent to
 * @param $errors array  what is wrong with the entries: name of the field => HTML
 * @param $post W_Content  the BlogPost to change, or null for a new one
 * @param $canBeDraft boolean  whether the post can be saved without publishing it
 * @param $commentsAreModerated boolean  whether the author approves comments before others see them
 * @param $pageHeadline string
 * @param $pageTitle string
 * @param $tab string  the current tab of the network
 */
$button = static function ($name, $text, $attributes = '') {
    return '<button type="submit" class="button' . ($name === 'publish' ? ' button-primary' : '') . '" name="post_action_' . $name . '" value="1"' . $attributes . '>' . xg_html($text) . '</button>';
};
$choice = function ($name, $text, $choices) { ?>
    <fieldset>
        <legend><?= xg_html($text) ?></legend>
        <?php foreach ($choices as $value => $label) { echo XG_FormHelper::box($this->form->radio($name, $value), xg_html($label)); } ?>
    </fieldset>
<?php
};
$people = array('all' => 'EVERYONE', 'friends' => 'JUST_MY_FRIENDS', 'me' => 'JUST_ME');
$hasError = function ($name) { return isset($this->errors[$name]); };
xg_header($this->tab, $this->pageTitle); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16 first-child">
        <?php XG_PageHelper::subMenu(Profiles_HtmlHelper::blogSubMenu($this->_widget, $this->post ? 'post' : 'none')) ?>
        <?= xg_headline($this->pageHeadline) ?>
        <div class="xg_module">
            <div class="xg_module_body pad">
                <form id="post_form" class="xg_form" action="<?= xnhtmlentities($this->formAction) ?>" method="post">
                    <?= XG_FormHelper::errors($this->errors) ?>
                    <?= XG_FormHelper::field('post_title', xg_text('POST_TITLE'), $this->form->text('post_title', 'id="post_title" class="textfield" maxlength="' . BlogPost::MAX_TITLE_LENGTH . '"')) ?>
                    <?= XG_FormHelper::field('post_body', xg_text('ENTRY'), $this->form->textarea('post_body', 'id="post_body" rows="20" required'
                            . XG_EditorHelper::attributes(array('isPage' => true, 'withFiles' => true, 'maxLength' => BlogPost::MAX_DESCRIPTION_LENGTH))), '', $hasError('post_body')) ?>
                    <?= XG_FormHelper::field('tags', xg_text('TAGS'), $this->form->text('tags', 'id="tags" class="textfield" maxlength="' . XG_TagHelper::MAX_TAGS_LENGTH . '"'), xg_html('SEPARATE_TAGS_WITH_COMMAS')) ?>
                    <fieldset data-shows="post_time" data-shows-for="later">
                        <legend><?= xg_html('WHAT_DATE_FOR_YOUR_POST') ?></legend>
                        <?= XG_FormHelper::box($this->form->radio('post_when', 'now'), xg_html('NOW')) ?>
                        <?= XG_FormHelper::box($this->form->radio('post_when', 'later', 'id="post_when_later"'), xg_html('CHOOSE_DATE_AND_TIME')) ?>
                        <p id="post_time" class="xg_line<?= $hasError('postDate') ? ' error' : '' ?>">
                            <?= $this->form->text('postDate', 'type="date" placeholder="' . xg_html('YYYY_MM_DD') . '" maxlength="10" aria-label="' . xg_html('DATE') . '" data-checks="post_when_later"') ?>
                            <?= $this->form->text('postTime', 'type="time" placeholder="18:00" maxlength="8" aria-label="' . xg_html('TIME') . '" data-checks="post_when_later"') ?>
                            <small><?= xnhtmlentities(str_replace('_', ' ', xg_timezone()->getName())) ?></small>
                        </p>
                    </fieldset>
                    <?php
                    $choice('post_privacy', 'WHO_CAN_VIEW_POST', $people);
                    $choice('post_add_comment_permission', 'WHO_CAN_COMMENT_ON_POST', $people); ?>
                    <p><small><?= xg_html($this->commentsAreModerated ? 'YOU_ARE_MODERATING_BLOG_COMMENTS' : 'YOU_ARE_NOT_MODERATING_BLOG_COMMENTS') ?>
                        <a href="<?= xnhtmlentities($this->_buildUrl('profile', 'privacySettings')) ?>" target="_blank"><?= xg_html('CHANGE') ?></a></small></p>
                    <p class="buttongroup">
                        <?php
                        echo $button('publish', $this->canBeDraft ? 'PUBLISH_POST' : 'SAVE'), ' ', $button('preview', 'PREVIEW');
                        if ($this->canBeDraft) { echo ' ', $button('draft', 'SAVE_AS_DRAFT', ' formnovalidate'); }
                        if ($this->post) { echo ' ', $button('delete', 'DELETE', ' formnovalidate data-confirm="' . xg_html('ARE_YOU_SURE_DELETE_THIS_BLOG_POST') . '"'); } ?>
                    </p>
                </form>
            </div>
        </div>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
