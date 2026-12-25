<?php
/**
 * The fields of an event, for the pages on which events are added and changed.
 *
 * @param $form XG_Form  the present values
 * @param $edit boolean  whether the event exists already
 */
$hasEnd = $form->get('endDate') || $form->get('endTime');
?>
<input type="hidden" name="cancelTarget" value="<?= xnhtmlentities($this->cancelTarget) ?>">
<div class="xg_module">
    <div class="xg_module_body">
        <?php if (! $edit) { ?>
            <ol class="steps">
                <li class="current"><?= xg_html('EVENT_CREATE_STEP1') ?></li>
                <li><?= xg_html('EVENT_CREATE_STEP2') ?></li>
            </ol>
        <?php } ?>
        <?= XG_FormHelper::errors($this->errors) ?>
        <div class="xg_form_columns">
            <div>
                <?= $form->field('EVENT_NAME', 'title', $form->text('title', 1, 'maxlength="' . Event::MAX_TITLE_LENGTH . '"' . ($edit ? '' : ' autofocus'))) ?>
                <?= $form->field('EVENT_IMAGE', 'photo', $form->image('photo'), xg_html('EVENT_IMAGE_HINT')) ?>
                <?= $form->field('DESCRIPTION', 'description', $form->editor('description', 1)) ?>
                <?= $form->field('EVENT_TYPE', 'type', $form->text('type', 1, 'maxlength="' . Event::MAX_EVENT_TYPE_LENGTH . '"'), xg_html('DEFINE_EVENT_TYPE')) ?>
                <?= $form->field('START_TIME', 'start', '<span class="xg_line">' . $form->date('start', 'required') . $form->time('start', 'required') . '</span>') ?>
                <?php // Without scripts the fields for the end are always there; events whose fields are empty have none ?>
                <p data-needs-script hidden><?= XG_FormHelper::box('<input type="checkbox" data-shows="event_end"' . ($hasEnd ? ' checked' : '') . '>', xg_html('ADD_END_TIME')) ?></p>
                <fieldset id="event_end">
                    <?= $form->field('END_TIME', 'end', '<span class="xg_line">' . $form->date('end', 'data-follows="start"') . $form->time('end') . '</span>') ?>
                </fieldset>
                <?= $form->field('LOCATION', 'location', $form->text('location', 1, 'maxlength="' . Event::MAX_LOCATION_LENGTH . '"'), xg_html('PROVIDE_THE_LOCATION')) ?>
                <?= $form->field('STREET', 'street', $form->text('street', 0, 'maxlength="' . Event::MAX_STREET_LENGTH . '"')) ?>
                <?= $form->field('CITY_TOWN', 'city', $form->text('city', 0, 'maxlength="' . Event::MAX_CITY_LENGTH . '"')) ?>
                <?= $form->field('WEBSITE_OR_MAP', 'website', $form->text('website', 0, 'inputmode="url" placeholder="https://" maxlength="' . Event::MAX_WEBSITE_LENGTH . '"'),
                        xg_html('ADD_WEB_ADDRESS', 'href="https://maps.google.com" target="_blank" rel="noopener"')) ?>
                <?= $form->field('PHONE', 'contact', $form->text('contact', 0, 'maxlength="' . Event::MAX_CONTACT_INFO_LENGTH . '"')) ?>
                <?= $form->field('ORGANIZED_BY', 'organizedBy', $form->text('organizedBy', 0, 'maxlength="' . Event::MAX_ORGANIZED_BY_LENGTH . '"'), xg_html('IF_YOU_HOST')) ?>
            </div>
            <div>
                <fieldset>
                    <legend><?= xg_html('PRIVACY') ?></legend>
                    <?= XG_FormHelper::box($form->radio('privacy', 'anyone'), xg_html('ANYONE_CAN_SEE')) ?>
                    <?= XG_FormHelper::box($form->radio('privacy', 'invited'), xg_html('ONLY_INVITED_EVENT')) ?>
                </fieldset>
                <fieldset>
                    <legend><?= xg_html('RSVP') ?></legend>
                    <?= XG_FormHelper::box($form->checkbox('disableRsvp', 'data-shows="event_rsvp" data-shows-for=""'), xg_html('DISABLE_RSVP')) ?>
                    <div id="event_rsvp">
                        <?= XG_FormHelper::box($form->checkbox('hideGuests'), xg_html('HIDE_GUEST_LIST')) ?>
                        <?= $edit ? XG_FormHelper::box($form->checkbox('isClosed'), xg_html('CLOSE_EVENT')) : '' ?>
                    </div>
                </fieldset>
            </div>
        </div>
        <p class="buttongroup">
            <input class="button button-primary" type="submit" value="<?= xg_html($edit ? 'SAVE' : 'ADD_EVENT') ?>">
            <a href="<?= xnhtmlentities($this->cancelTarget) ?>" class="button"><?= xg_html('CANCEL') ?></a>
        </p>
    </div>
</div>
