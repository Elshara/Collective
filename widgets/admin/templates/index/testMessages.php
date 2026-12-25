<?php
/**
 * Shows the e-mails that the network sends.
 *
 * @param $types array  names of the e-mails
 * @param $form XNC_Form  type, sparse and custom_msg
 * @param $message array  subject, headers, text_body and html_body of the chosen e-mail
 * @param $sentTo string  the address to which it was just sent, or null
 */
xg_header('manage', $title = xg_text('EMAIL_EXAMPLES')); ?>
<div id="xg_body">
    <h1><?= xnhtmlentities($title) ?></h1>
    <?php
    if ($this->sentTo) { ?>
        <dl class="success msg"><dt><?= xg_html('SENT') ?></dt><dd><p><?= xg_html('EXAMPLE_SENT_TO_X', xnhtmlentities($this->sentTo)) ?></p></dd></dl>
    <?php
    } ?>
    <div class="xg_module">
        <form class="xg_module_body xg_choice" method="get" action="<?= xnhtmlentities($this->_buildUrl('index', 'testMessages')) ?>">
            <label for="type"><?= xg_html('EMAIL') ?></label>
            <?= $this->form->select('type', array_combine($this->types, $this->types), false, 'id="type"') ?>
            <label><?= $this->form->checkbox('custom_msg', '1', 'class="checkbox"') ?> <?= xg_html('WITH_PERSONAL_MESSAGE') ?></label>
            <label><?= $this->form->checkbox('sparse', '1', 'class="checkbox"') ?> <?= xg_html('AS_ON_NEW_NETWORK') ?></label>
            <button type="submit" class="button"><?= xg_html('SHOW') ?></button>
        </form>
    </div>
    <div class="xg_module">
        <div class="xg_module_body">
            <dl class="xg_facts">
                <?php
                foreach ($this->message['headers'] as $name => $value) { ?>
                    <dt><?= xnhtmlentities($name) ?></dt><dd><?= xnhtmlentities($value) ?></dd>
                <?php
                } ?>
            </dl>
            <form method="post" action="<?= xnhtmlentities($this->_buildUrl('index', 'testMessages')) ?>">
                <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                <?= $this->form->hidden('type') ?>
                <?= $this->form->hidden('custom_msg') ?>
                <?= $this->form->hidden('sparse') ?>
                <p class="buttongroup"><button type="submit" class="button"><?= xg_html('SEND_EXAMPLE_TO_ME') ?></button></p>
            </form>
        </div>
    </div>
    <div class="xg_module">
        <iframe class="xg_mail_preview" title="<?= xnhtmlentities($this->message['subject']) ?>" sandbox="" srcdoc="<?= xnhtmlentities($this->message['html_body']) ?>"></iframe>
    </div>
    <details class="xg_fold xg_module">
        <summary><?= xg_html('PLAIN_TEXT') ?></summary>
        <pre class="xg_code"><?= xnhtmlentities($this->message['text_body']) ?></pre>
    </details>
</div>
<?php xg_footer() ?>
