<?php
/*  $Id: $
 *
 *  _
 *
 *  Parameters:
 *		$isMyEvent
 *		$isAdmin
 *		$event
 *
 */
?>
<div class="xg_module adminbox">
    <div class="xg_module_head">
        <h2><?=xg_html('ADMIN_OPTIONS')?></h2>
    </div>
    <div class="xg_module_body">
        <ul class="nobullets last-child">
            <?php if ($isAdmin) { ?>
                <li data-part="feature"><?php
                    $isFeatured = XG_PromotionHelper::isPromoted($event);
                    echo XG_ActionHelper::button($this->_buildUrl('event', 'setFeatured', array('id' => $event->id, 'set' => $isFeatured ? 0 : 1)), xg_html($isFeatured ? 'REMOVE_FROM_HOME' : 'FEATURE_ON_HOME'),
                            array('class' => $isFeatured ? 'desc feature-remove' : 'desc feature-add', 'part' => 'feature')); ?></li>
            <?php } ?>
            <?php if (Events_SecurityHelper::currentUserCanEditLocationEventType($event)) { ?>
                <li>
                    <?= XG_ActionHelper::popupForm($this->_buildUrl('event', 'updateLocationOrType', array('id' => $event->id, 'field' => 'type')), xg_html('EDIT_EVENT_TYPE'),
                            '<p><label for="xg_event_types">' . xg_html('EVENT_TYPE') . '</label><br><input type="text" class="textfield" id="xg_event_types" name="tags" required maxlength="' . Event::MAX_EVENT_TYPE_LENGTH . '" value="' . xnhtmlentities($event->my->eventTypeOrig) . '"></p>',
                            array('class' => 'desc edit', 'back' => true)) ?>
                </li>
            <?php }?>
            <?php if (Events_SecurityHelper::currentUserCanEditEvent($event)) { ?>
                <li><a href="<?=qh($this->_buildUrl('event','edit',array('id'=>$event->id)))?>" class="desc edit"><?=xg_html('EDIT_EVENT')?></a></li>
            <?php }?>
            <?php if (Events_SecurityHelper::currentUserCanBroadcastMessage($event)) { ?>
                <?php
                $guests = '';
                foreach (array('attending' => 'ARE_ATTENDING', 'might_attend' => 'MIGHT_ATTEND', 'not_rsvped' => 'HAVE_NOT_YET_RSVPED', 'not_attending' => 'ARE_NOT_ATTENDING') as $name => $key) {
                    $guests .= '<li><label><input type="checkbox" name="' . $name . '" value="1"' . (in_array($name, array('attending', 'might_attend')) ? ' checked' : '') . '> ' . xg_html($key) . '</label></li>';
                }
                echo '<li>', XG_ActionHelper::broadcastForm($this->_buildUrl('event', 'broadcast', array('id' => $event->id)), xg_html('SEND_MSG_TO_GUESTS'), xg_text('YOUR_MESSAGE_WAS_SENT'),
                        '<fieldset class="options"><legend>' . xg_html('SEND_MESSAGE_TO_GUESTS_WHO') . '</legend><ul class="nobullets">' . $guests . '</ul></fieldset>'
                        . '<p><label for="event_message">' . xg_html('MESSAGE') . '</label><br><textarea class="textfield" id="event_message" name="message" rows="4" cols="30" maxlength="200" required></textarea></p>'), '</li>'; ?>
            <?php } ?>
            <?php if (Events_SecurityHelper::currentUserCanDeleteEvent($event)) { ?>
                <li><?= XG_ActionHelper::button($this->_buildUrl('event', 'delete', array('id' => $event->id)), xg_html('DELETE_EVENT'), array('class' => 'desc delete', 'confirm' => xg_text('ARE_YOU_SURE_DELETE_EVENT'))) ?></li>
            <?php }?>
        </ul>
    </div>
</div>
