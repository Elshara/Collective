<?php
/**
 * The answer of the current user to the invitation to an event, with buttons for changing it.
 *
 * @param $event XN_Content|W_Content  the Event
 * @param $rsvp integer  the present answer, e.g., EventAttendee::ATTENDING
 */
$buttons = '';
foreach (array(EventAttendee::ATTENDING => 'ATTENDING', EventAttendee::MIGHT_ATTEND => 'MIGHT_ATTEND', EventAttendee::NOT_ATTENDING => 'NOT_ATTENDING') as $status => $text) {
    $buttons .= '<button type="submit" class="button' . ($status == EventAttendee::ATTENDING && $rsvp <= EventAttendee::NOT_RSVP ? ' button-primary' : '') . '" name="rsvp" value="' . Events_EventHelper::rsvpToStr($status) . '"'
            . ($status == $rsvp ? ' disabled' : '') . '>' . xg_html($text) . '</button> ';
} ?>
<div class="xg_module" id="rsvp">
    <div class="xg_module_head"><h2><?= xg_html('YOUR_RSVP') ?></h2></div>
    <div class="xg_module_body">
        <form id="rsvpForm" method="post" action="<?= xnhtmlentities($this->_buildUrl('event', 'rsvp')) ?>">
            <input type="hidden" name="id" value="<?= xnhtmlentities($event->id) ?>">
            <p><?= Events_TemplateHelper::rsvp($event, array($event->id => $rsvp)) ?></p>
            <?php if ($rsvp > EventAttendee::NOT_RSVP) { ?>
                <details class="xg_fold"><summary><?= xg_html('CHANGE_RSVP') ?></summary><p class="xg_actions"><?= $buttons ?></p></details>
            <?php } else { ?>
                <p class="xg_actions"><?= $buttons ?></p>
            <?php } ?>
        </form>
    </div>
</div>
