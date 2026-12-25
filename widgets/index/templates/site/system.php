<?php
$field = array('Index_ManageHelper', 'field');
$url = xnhtmlentities($this->_buildUrl('site', 'system'));
$text = function ($name, $value, $more = '') { return '<input type="text" class="textfield" id="' . $name . '" name="' . $name . '" value="' . xnhtmlentities((string) $value) . '" ' . $more . '>'; };
$start = function ($section, $title) use ($url) {
    return '<section class="xg_section" id="' . $section . '"><h2>' . xg_html($title) . '</h2><form id="xg_system_' . $section . '" method="post" action="' . $url . '"><input type="hidden" name="section" value="' . $section . '">' . Index_ManageHelper::error($this->errors[$section] ?? '');
};
$copy = function ($id, $value) {
    return '<div class="xg_copy"><input type="text" class="textfield code" id="' . $id . '" value="' . xnhtmlentities($value) . '" readonly><button type="button" class="button" data-copy="' . $id . '" data-copied="' . xg_html('COPIED') . '" hidden data-needs-script>' . xg_html('COPY') . '</button></div>';
};
xg_header('manage', xg_text('SYSTEM_AND_EMAIL')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('system', xg_text('SYSTEM_AND_EMAIL')) ?>
    <?= $start('mail', 'EMAIL') ?>
        <?php if ($this->mailError) { ?>
            <p class="errordesc" role="alert"><?= xg_html('LAST_EMAIL_FAILED', xnhtmlentities($this->mailError)) ?></p>
        <?php } ?>
        <p><?= xg_html('EMAIL_SETTINGS_ABOUT') ?></p>
        <?= $field('transport', xg_text('SEND_EMAIL_WITH'), '<select id="transport" name="transport" data-shows="smtp_fields" data-shows-for="smtp">'
                . Index_ManageHelper::options(array('mail' => xg_text('PROGRAM_OF_WEB_SERVER'), 'smtp' => xg_text('AN_EMAIL_ACCOUNT')), $this->mail['transport'] === 'smtp' ? 'smtp' : 'mail') . '</select>') ?>
        <fieldset id="smtp_fields">
            <legend><?= xg_html('AN_EMAIL_ACCOUNT') ?></legend>
            <div class="xg_fields">
                <?= $field('host', xg_text('MAIL_SERVER'), $text('host', $this->mail['host'], 'placeholder="mail.example.com" autocomplete="off" spellcheck="false"')) ?>
                <?= $field('secure', xg_text('ENCRYPTION'), '<select id="secure" name="secure">' . Index_ManageHelper::options(array('tls' => 'STARTTLS (587)', 'ssl' => 'SSL/TLS (465)', 'none' => xg_text('NONE')), $this->mail['secure']) . '</select>') ?>
                <?= $field('port', xg_text('PORT'), '<input type="number" class="textfield" id="port" name="port" min="1" max="65535" value="' . (int) $this->mail['port'] . '">') ?>
                <?= $field('user', xg_text('USER_NAME'), $text('user', $this->mail['user'], 'autocomplete="off" spellcheck="false"')) ?>
                <?= $field('password', xg_text('PASSWORD'), '<input type="password" class="textfield" id="password" name="password" autocomplete="new-password"' . ($this->hasPassword ? ' placeholder="••••••••"' : '') . '>', $this->hasPassword ? xg_html('LEAVE_EMPTY_TO_KEEP') : '') ?>
            </div>
        </fieldset>
        <div class="xg_fields">
            <?= $field('from', xg_text('SENDER_ADDRESS'), '<input type="email" class="textfield" id="from" name="from" value="' . xnhtmlentities($this->mail['from']) . '" placeholder="' . xnhtmlentities($this->sender) . '">', xg_html('SENDER_ADDRESS_ABOUT')) ?>
            <?= $field('per_hour', xg_text('EMAILS_PER_HOUR'), '<input type="number" class="textfield" id="per_hour" name="per_hour" min="1" max="100000" value="' . (int) $this->mail['per_hour'] . '">', xg_html('EMAILS_PER_HOUR_ABOUT')) ?>
        </div>
        <?= $field('footer', xg_text('LAST_LINE_OF_EMAILS'), '<textarea id="footer" name="footer" rows="2" maxlength="500">' . xnhtmlentities($this->mailFooter) . '</textarea>', xg_html('LAST_LINE_OF_EMAILS_ABOUT')) ?>
        <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('SAVE') ?></button>
            <button type="submit" class="button" name="test" value="1"><?= xg_html('SAVE_AND_SEND_TEST') ?></button></p>
        <p><?= xg_html('EMAILS_WAITING_X', xg_number($this->mailsWaiting)) ?> <a href="/admin/index/testMessages"><?= xg_html('LOOK_AT_ALL_EMAILS') ?></a></p>
    </form></section>

    <?= $start('work', 'BACKGROUND_WORK') ?>
        <p><?= xg_html('BACKGROUND_WORK_' . strtoupper($this->backgroundWork)) ?>
            <?= $this->lastRun ? xg_html('LAST_DONE_X', xg_elapsed_time(date('c', $this->lastRun))) : '' ?>
            <?= xg_html('TASKS_WAITING_X', xg_number($this->jobsWaiting)) ?></p>
        <?php if ($this->backgroundWork !== 'cron') { ?>
            <p><?= xg_html('CRON_JOB_ABOUT') ?></p>
        <?php } ?>
        <details<?= $this->backgroundWork === 'cron' ? '' : ' open' ?>>
            <summary><?= xg_html('SET_UP_CRON_JOB') ?></summary>
            <ol>
                <li><?= xg_html('CRON_JOB_STEP_1') ?></li>
                <li><?= xg_html('CRON_JOB_STEP_2') ?> <code>*/5 * * * *</code></li>
                <li><label for="cron_command"><?= xg_html('CRON_JOB_STEP_3') ?></label><?= $copy('cron_command', Index_SystemHelper::cronCommand()) ?></li>
            </ol>
            <label for="cron_url"><?= xg_html('CRON_JOB_ADDRESS') ?></label><?= $copy('cron_url', Index_SystemHelper::cronUrl()) ?>
        </details>
        <p class="buttongroup"><button type="submit" class="button"><?= xg_html('DO_WAITING_WORK_NOW') ?></button></p>
    </form></section>

    <?= $start('signup', 'PROTECTION_AGAINST_PROGRAMS') ?>
        <p><?= xg_html('PROTECTION_AGAINST_PROGRAMS_ABOUT') ?></p>
        <?= $field('service', xg_text('SERVICE'), '<select id="service" name="service" data-shows="captcha_fields" data-shows-for="' . implode(' ', array_keys(Index_SystemHelper::CAPTCHA_SERVICES)) . '">'
                . Index_ManageHelper::options(array('' => xg_text('BUILT_IN_CHECK')) + Index_SystemHelper::CAPTCHA_SERVICES, $this->captcha['service']) . '</select>') ?>
        <div id="captcha_fields" class="xg_fields">
            <?= $field('site_key', xg_text('SITE_KEY'), $text('site_key', $this->captcha['site_key'], 'autocomplete="off" spellcheck="false"')) ?>
            <?= $field('secret', xg_text('SECRET_KEY'), '<input type="password" class="textfield" id="secret" name="secret" autocomplete="new-password"' . ($this->hasCaptchaSecret ? ' placeholder="••••••••"' : '') . '>', $this->hasCaptchaSecret ? xg_html('LEAVE_EMPTY_TO_KEEP') : '') ?>
        </div>
        <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('SAVE') ?></button></p>
    </form></section>

    <?= $start('uploads', 'UPLOADS') ?>
        <?= $field('max_upload_mb', xg_text('LARGEST_FILE_IN_MB'), '<input type="number" class="textfield" id="max_upload_mb" name="max_upload_mb" min="1" max="20000" value="' . $this->largestUpload . '">', xg_html('LARGEST_FILE_ABOUT')) ?>
        <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('SAVE') ?></button></p>
    </form></section>

    <?= $start('cache', 'THIS_INSTALLATION') ?>
        <table class="xg_facts">
            <?php foreach ($this->facts as $title => $value) { ?>
                <tr><th scope="row"><?= xnhtmlentities($title) ?></th><td><?= xnhtmlentities($value) ?></td></tr>
            <?php } ?>
        </table>
        <p class="buttongroup"><button type="submit" class="button"><?= xg_html('EMPTY_CACHE') ?></button></p>
    </form></section>

    <?= $start('log', 'ERROR_LOG') ?>
        <?php if ($this->log === '') { ?>
            <p><?= xg_html('ERROR_LOG_IS_EMPTY') ?></p>
        <?php } else { ?>
            <p><?= xg_html('ERROR_LOG_ABOUT') ?></p>
            <pre class="xg_log" tabindex="0"><?= xnhtmlentities($this->log) ?></pre>
            <p class="buttongroup"><button type="submit" class="button" data-confirm="<?= xg_html('ARE_YOU_SURE_EMPTY_LOG') ?>"><?= xg_html('EMPTY_ERROR_LOG') ?></button></p>
        <?php } ?>
    </form></section>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
