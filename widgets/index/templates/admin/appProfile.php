<?php
$field = array('Index_ManageHelper', 'field');
$text = function ($name, $more) { return '<input type="text" class="textfield" id="' . $name . '" name="' . $name . '" value="' . xnhtmlentities((string) $this->values[$name]) . '" ' . $more . '>'; };
xg_header('manage', xg_text('NETWORK_INFORMATION')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('appProfile', xg_text($this->isSetup ? 'DESCRIBE_NETWORK' : 'NETWORK_INFORMATION'), $this->isSetup ? xg_html('GIVE_EVERYONE_REASON') : '') ?>
    <form id="profile_form" class="xg_section" method="post" enctype="multipart/form-data" action="<?= xnhtmlentities($this->_buildUrl('admin', 'appProfile')) ?>">
        <?= Index_ManageHelper::error($this->error) ?>
        <?= $field('name', xg_text('NETWORK_NAME'), $text('name', 'required maxlength="64"')) ?>
        <?= $field('tagline', xg_text('TAGLINE'), $text('tagline', 'maxlength="80"'), xg_html('APPEARS_IN_HEADER')) ?>
        <?= $field('description', xg_text('DESCRIPTION'), '<textarea id="description" name="description" rows="3" maxlength="300">' . xnhtmlentities((string) $this->values['description']) . '</textarea>', xg_html('DESCRIPTION_OF_NETWORK_HELP')) ?>
        <?= $field('tags', xg_text('KEYWORDS'), $text('tags', 'maxlength="300"'), xg_html('SEPARATE_EACH_KEYWORD')) ?>
        <?php if ($this->isSetup) { ?>
            <fieldset>
                <legend><?= xg_html('PRIVACY') ?></legend>
                <ul class="xg_choice">
                    <?php foreach (array('public' => 'PUBLIC_ANYBODY_CAN_JOIN', 'private' => 'PRIVATE_ONLY_INVITED') as $value => $label) { ?>
                        <li><label><input type="radio" name="appPrivacy" value="<?= $value ?>"<?= $this->values['appPrivacy'] === $value ? ' checked' : '' ?>><span><?= xg_html($label) ?></span></label></li>
                    <?php } ?>
                </ul>
            </fieldset>
        <?php } ?>
        <div class="xg_fields">
            <?= $field('locale', xg_text('LANGUAGE'), '<select id="locale" name="locale">' . Index_ManageHelper::options($this->languages, $this->values['locale']) . '</select>') ?>
            <?= $field('timezone', xg_text('TIME_ZONE'), '<select id="timezone" name="timezone">' . Index_ManageHelper::options($this->timezones, $this->values['timezone']) . '</select>') ?>
        </div>
        <?= $field('icon', xg_text('SET_NETWORK_ICON'), XG_FileHelper::pictureField('icon', $this->iconUrl), xg_html('NETWORK_ICON_HELP')) ?>
        <?php if (! $this->isSetup) { ?>
            <?= $field('profile_icon', xg_text('SET_DEFAULT_AVATAR'), XG_FileHelper::pictureField('profile_icon', $this->avatarUrl, (bool) $this->_widget->config['defaultAvatarUrl']), xg_html('APPEARS_FOR_MEMBERS_PROFILE_PHOTO')) ?>
        <?php } ?>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(null, array('displayFooter' => ! $this->isSetup)) ?>
