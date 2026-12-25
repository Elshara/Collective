<?php
/**
 * The form for writing to the administrators.
 *
 * @param $kind string  report or feedback
 * @param $form XNC_Form  category, message, email
 * @param $categories array  kinds of problems: value => name of the text; empty for feedback
 * @param $errors array  what is wrong with the form: name of the field => HTML
 * @param $page string  address of the page that the report is about; may be empty
 * @param $showsOwner boolean  whether to say who will read it
 * @param $isSent boolean  whether the message has been sent
 * @param $captcha XN_Auth_Captcha  keeps programs out; null for members
 */
$isReport = $this->kind == 'report';
$title = xg_text($isReport ? 'REPORT_AN_ISSUE' : 'SEND_FEEDBACK');
$application = XN_Application::load();
xg_header(null, $title, null, array('hideNavigation' => ! $this->showsOwner)); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_2col first-child xg_center">
            <?= xg_headline($title) ?>
            <?php if ($this->isSent) { ?>
                <div class="xg_module">
                    <div class="xg_module_body success" role="status">
                        <p><?= xg_html('THANK_YOU_YOUR_MESSAGE_HAS_BEEN_SENT') ?></p>
                        <p class="last-child"><a href="/"><?= xnhtmlentities($application->name) ?></a></p>
                    </div>
                </div>
            <?php } else { ?>
                <div class="xg_module">
                    <div class="xg_module_body pad">
                        <form id="xg_contact_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('index', $this->kind)) ?>">
                            <?= XG_FormHelper::errors($this->errors) ?>
                            <?php if ($this->showsOwner) { ?>
                                <p><?= xg_html($isReport ? 'USE_THIS_FORM_TO_REPORT_ISSUE_TO_NC' : 'USE_THIS_FORM_TO_SEND_FEEDBACK_TO_NC',
                                        'href="' . xnhtmlentities(User::quickProfileUrl($application->ownerName)) . '"', xnhtmlentities(XG_FullNameHelper::fullName($application->ownerName)),
                                        'href="/"', xnhtmlentities($application->name)) ?></p>
                            <?php } ?>
                            <input type="hidden" name="referrer" value="<?= xnhtmlentities($this->page) ?>">
                            <?php if ($isReport) { ?>
                                <p><label for="xg_contact_category"><?= xg_html('TYPE_OF_ISSUE') ?></label>
                                    <?= $this->form->select('category', array_map('xg_html', $this->categories), false, 'id="xg_contact_category"') ?></p>
                                <?php if ($this->page) { ?>
                                    <p><small><?= xg_html('REPORT_IS_ABOUT_PAGE', 'href="' . xnhtmlentities($this->page) . '"', xnhtmlentities(Collective_Text::excerpt(xg_relative_url($this->page), 80))) ?></small></p>
                                <?php } ?>
                            <?php } ?>
                            <p<?= isset($this->errors['message']) ? ' class="error"' : '' ?>><label for="xg_contact_message"><?= xg_html($isReport ? 'DESCRIBE_YOUR_ISSUE' : 'GIVE_US_YOUR_FEEDBACK') ?></label>
                                <?= $this->form->textarea('message', 'id="xg_contact_message" rows="8" required maxlength="' . Index_IndexController::LONGEST_MESSAGE . '"') ?></p>
                            <?php if ($this->captcha) { ?>
                                <p<?= isset($this->errors['email']) ? ' class="error"' : '' ?>><label for="xg_contact_email"><?= xg_html('EMAIL_ADDRESS') ?></label>
                                    <?= $this->form->text('email', 'type="email" class="textfield" id="xg_contact_email" autocomplete="email" maxlength="200"') ?>
                                    <small><?= xg_html('ONLY_FOR_AN_ANSWER') ?></small></p>
                                <?= $this->captcha->html() ?>
                            <?php } ?>
                            <p class="buttongroup last-child"><button type="submit" class="button button-primary"><?= xg_html($isReport ? 'SEND_REPORT' : 'SEND_FEEDBACK') ?></button></p>
                        </form>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
<?php xg_footer() ?>
