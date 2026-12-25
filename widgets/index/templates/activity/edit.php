<?php xg_header('manage', xg_text('LATEST_ACTIVITY')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('activity', xg_text('LATEST_ACTIVITY'), xg_html('PUT_A_CONSTANTLY_UPDATED_STREAM')) ?>
    <?php if (! $this->hasActivityFeature) { ?>
        <p class="notification"><?= xg_html('THESE_OPTIONS_ARE_DISABLED_ACTIVITY') ?> <a href="<?= xnhtmlentities($this->_buildUrl('feature', 'add')) ?>"><?= xg_html('CLICK_HERE_TO_ADD_LATEST_ACTIVITY') ?></a></p>
    <?php } else { ?>
        <form id="activity_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('activity', 'edit')) ?>">
            <section class="xg_section">
                <h2><?= xg_html('WHAT_DISPLAYS_LATEST_ACTIVITY') ?></h2>
                <?php foreach ($this->settings as $name => list($label, $isShown)) { echo Index_ManageHelper::check($name, $isShown, $label); } ?>
                <?= Index_SetupHelper::buttons() ?>
            </section>
        </form>
        <form id="activity_message_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('activity', 'edit')) ?>">
            <section class="xg_section">
                <h2><?= xg_html('ADD_MESSAGE_TO_LATEST_ACTIVITY') ?></h2>
                <?= Index_ManageHelper::field('customMessageBox', xg_text('YOUR_OWN_MESSAGE'), '<textarea id="customMessageBox" name="custommessage" maxlength="' . $this->characterLimit . '" rows="2"></textarea>') ?>
                <p><button type="submit" class="button" name="addMessage" value="custom"><?= xg_html('ADD_MESSAGE') ?></button></p>
                <div class="xg_field">
                    <label for="fact_selector"><?= xg_html('A_FACT_ABOUT_THE_NETWORK') ?></label>
                    <select name="fact" id="fact_selector">
                        <?php foreach (array_filter($this->optiongroups) as $name => $options) { ?>
                            <optgroup label="<?= xnhtmlentities($name) ?>">
                                <?php foreach ($options as $option) { ?><option value="<?= xnhtmlentities($option['type'] . ',' . $option['content']) ?>"><?= xnhtmlentities($option['label']) ?></option><?php } ?>
                            </optgroup>
                        <?php } ?>
                    </select>
                </div>
                <p><button type="submit" class="button" name="addMessage" value="fact"><?= xg_html('ADD_MESSAGE') ?></button></p>
            </section>
        </form>
    <?php } ?>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
