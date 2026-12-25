<?php
xg_header('manage', xg_text('XS_PAGE', xg_username($this->profile)));
?>
<div id="xg_body">
    <div class="xg_column xg_span-20">
      <?=xg_headline(xg_username($this->profile), array('byline1Html' => '<a href="' . qh($this->listPendingUrl) . '">' . xg_html('LARR_BACK_TO_PENDING_MEMBERS') . '</a>'))?>
        <div class="xg_column xg_span-16">
          <div class="xg_module">
            <div class="xg_module_body notification">
                <p><?= xg_html('X_IS_AWAITING_APPROVAL_TO_BECOME_MEMBER_OF_Y', xnhtmlentities(xg_username($this->profile)), xnhtmlentities(XN_Application::load()->name)) ?></p>
                <form method="post" action="<?= xnhtmlentities(W_Cache::getWidget('main')->buildUrl('membership', 'savePending')) ?>">
                    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                    <input type="hidden" name="page" value="<?= (int) $this->page ?>">
                    <input type="hidden" name="user_<?= xnhtmlentities($this->profile->screenName) ?>" value="1">
                    <p class="buttongroup">
                        <button type="submit" name="operation" value="accept" class="button button-primary"><?= xg_html('ACCEPT') ?></button>
                        <button type="submit" name="operation" value="decline" class="button"><?= xg_html('DECLINE') ?></button>
                        <?= XG_ActionHelper::button(W_Cache::getWidget('main')->buildUrl('bulk', 'removeByUser', array('user' => $this->profile->screenName)), xg_html('BAN_FROM_NETWORK'), array('class' => 'button', 'confirm' => xg_text('ARE_YOU_SURE_BAN_MEMBERS'), 'back' => $this->listPendingUrl)) ?>
                    </p>
                </form>
            </div>
          </div>
          <div class="xg_column xg_span-4">
            <div class="xg_module">
              <div class="xg_module_body">
                <fieldset class="nolegend">
                  <img class="photo left" style="margin-right:7px" src="<?= XG_UserHelper::getThumbnailUrl($this->profile,64,64) ?>" alt="<?= xnhtmlentities(xg_username($this->profile)) ?>" />
                  <p class="last-child clear">
                    <strong><?= xnhtmlentities(xg_username($this->profile)) ?></strong><br />
                    <?php
$additionalInfo = '';
$line = array();
if (XG_UserHelper::getAge($this->profile)) {
    $line[] = XG_UserHelper::getAge($this->profile);
}
$gender = XG_UserHelper::getGender($this->profile);
if ($gender) {
    $line[] = ($gender == 'f') ? xg_html('FEMALE') : xg_html('MALE');
}
if (xg_count($line)) {
    $additionalInfo .= implode(', ', (array) $line) . '<br />';
}
$location = XG_UserHelper::getLocation($this->profile);
if ($location) {
    $additionalInfo .= xnhtmlentities($location) . '<br />';
}
$country = XG_UserHelper::getCountry($this->profile);
if ($country) {
    $additionalInfo .= (($country == 'US') ? xg_html('UNITED_STATES') : xnhtmlentities($country)) . '<br />';
}
                    ?>
                    <?= $additionalInfo ?>
                    <?= xg_send_message_link($this->profile->screenName, null) ?>
                  </p>
                </fieldset>
              </div>
            </div>
          </div>
          <div class="xg_column xg_span-12 xg_last">
            <div class="xg_module">
              <div class="xg_module_body">
                <h3><?= xg_html('ABOUT_X', xnhtmlentities(xg_username($this->profile))) ?></h3>
                <dl>
                <?php foreach ($this->questionsAndAnswers as $question => $answer) { ?>
                    <dt><?= $question . ($answer['private'] ? '<small class="private">'.xg_html('PRIVATE').'</small>' : '') ?></dt>
                    <dd><?= xg_nl2br(xg_resize_embeds(xg_shorten_linkText($answer['answer']), 530)) ?></dd>
                <?php } ?>
                </dl>
              </div>
            </div>
          </div>
        </div>
        <div class="xg_column xg_span-4 xg_last">
          <?php xg_sidebar($this); ?>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
