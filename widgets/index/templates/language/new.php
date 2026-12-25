<?php xg_header('manage', xg_text('ADD_A_LANGUAGE')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('language', xg_text('ADD_A_LANGUAGE'), xg_html('ADD_A_LANGUAGE_ABOUT')) ?>
    <?= Index_ManageHelper::error($this->error) ?>
    <form id="xg_language_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('language', 'new')) ?>">
        <section class="xg_section">
            <?= Index_ManageHelper::field('name', xg_text('LANGUAGE_NAME'), '<input type="text" class="textfield" id="name" name="name" value="' . xnhtmlentities($this->values['name']) . '" maxlength="'
                    . Index_LanguageHelper::MAX_LANGUAGE_NAME_LENGTH . '" required>', xg_html('EXAMPLES_SWEDISH_FINLAND')) ?>
            <?= Index_ManageHelper::field('code', xg_text('LANGUAGE_CODE'), '<input type="text" class="textfield" id="code" name="code" value="' . xnhtmlentities($this->values['code'])
                    . '" maxlength="20" size="10" autocapitalize="off" spellcheck="false" required>', xg_html('LANGUAGE_CODE_ABOUT')) ?>
            <?= Index_ManageHelper::field('baseLocale', xg_text('BASED_ON'), '<select id="baseLocale" name="baseLocale">'
                    . Index_ManageHelper::options(XG_LanguageHelper::nonCustomLocalesAndNames(), $this->values['baseLocale']) . '</select>') ?>
        </section>
        <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('ADD_A_LANGUAGE') ?></button>
            <a class="button" href="<?= xnhtmlentities($this->_buildUrl('language', 'edit')) ?>"><?= xg_html('CANCEL') ?></a></p>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
