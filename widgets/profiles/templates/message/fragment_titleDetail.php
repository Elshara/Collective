<?php
/**
 * Who has written a message, to whom, and when.
 *
 * @param $message XN_Message  the message
 * @param $profiles array  screen name => XN_Profile, for the sender and the recipients
 */
list($sender, $recipients) = Profiles_MessageHelper::loadFormattedMessageUsers($message, $profiles);
$styled = static function($recipients) use ($sender) {
    $last = array_pop($recipients);
    return xg_html('FROM_SENDER_TO_RECIPIENT_STYLED', count($recipients) + 1, 'class="xg_lightfont"', $sender, 'class="xg_lightfont"', 'class="xg_lightfont"', implode(xg_html('RECIPIENT_SEPARATOR'), $recipients), $last);
}; ?>
<div class="xg_message_head">
    <?php xg_avatar($profiles[$message->sender], 48) ?>
    <div>
        <h2><?= xnhtmlentities(Profiles_MessageHelper::formatSubjectForDisplay($message->subject)) ?></h2>
        <?php if (count($recipients) > Profiles_MessageHelper::MAX_RECIPIENTS_TO_DISPLAY + 1) { ?>
            <details><summary><?= $styled(array_merge(array_slice($recipients, 0, Profiles_MessageHelper::MAX_RECIPIENTS_TO_DISPLAY), array(xg_html('N_MORE', count($recipients) - Profiles_MessageHelper::MAX_RECIPIENTS_TO_DISPLAY)))) ?></summary>
            <?= implode(xg_html('RECIPIENT_SEPARATOR'), array_slice($recipients, Profiles_MessageHelper::MAX_RECIPIENTS_TO_DISPLAY)) ?></details>
        <?php } else {
            echo $styled($recipients);
        } ?>
        <small class="xg_lightfont"><?= xg_html('SENT_T', xg_elapsed_time($message->createdDate)) ?></small>
    </div>
</div>
