<?php
$field = array('Index_ManageHelper', 'field');
$check = array('Index_ManageHelper', 'check');
$text = function ($name, $more = '') { return '<input type="text" class="textfield" id="' . $name . '" name="' . $name . '" value="' . xnhtmlentities($this->values[$name]) . '" ' . $more . '>'; };
$origin = Collective_Request::origin();
$link = function ($path) use ($origin) { return '<a href="' . $path . '">' . xnhtmlentities($origin . $path) . '</a>'; };
xg_header('manage', xg_text('SEARCH_ENGINES')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('seo', xg_text('SEARCH_ENGINES'), xg_html('SEO_INTRO')) ?>
    <?= Index_ManageHelper::error($this->error) ?>
    <section class="xg_section">
        <h2><?= xg_html('PREVIEW_OF_SEARCH_RESULT') ?></h2>
        <div class="xg_result">
            <?= xnhtmlentities($this->appName) ?><br>
            <small><?= xnhtmlentities($origin) ?></small>
            <b><?= xnhtmlentities($this->appName . ($this->tagline === '' ? '' : ' - ' . $this->tagline)) ?></b>
            <?= xnhtmlentities($this->description) ?>
        </div>
        <p><a class="desc edit" href="<?= xnhtmlentities($this->_buildUrl('admin', 'appProfile')) ?>"><?= xg_html('CHANGE_NAME_AND_DESCRIPTION') ?></a></p>
    </section>
    <section class="xg_section">
        <h2><?= xg_html('CHECKLIST') ?></h2>
        <ul class="xg_checklist">
            <?php foreach ($this->checks as list($isGood, $title, $url)) { ?>
                <li class="<?= $isGood ? 'is-good' : 'is-open' ?>"><?= xg_icon($isGood ? 'check' : 'warning') ?><span><span class="xg_unseen"><?= xg_html($isGood ? 'DONE_COLON' : 'NOT_YET_COLON') ?></span>
                    <?= xnhtmlentities($title) ?><?= $url ? ' <a href="' . xnhtmlentities($url) . '">' . xg_html('CHANGE') . '</a>' : '' ?></span></li>
            <?php } ?>
        </ul>
    </section>
    <form id="xg_seo_form" method="post" enctype="multipart/form-data" action="<?= xnhtmlentities($this->_buildUrl('site', 'seo')) ?>">
        <section class="xg_section">
            <h2><?= xg_html('WHO_MAY_READ_PAGES') ?></h2>
            <?= $check('visible', $this->isVisible, xg_text('LIST_NETWORK_IN_SEARCH_ENGINES'), xg_html('LIST_NETWORK_IN_SEARCH_ENGINES_ABOUT')) ?>
            <?= $check('indexnow', $this->usesIndexNow, xg_text('TELL_SEARCH_ENGINES_AT_ONCE'), xg_html('TELL_SEARCH_ENGINES_AT_ONCE_ABOUT')) ?>
            <?= $check('ai_training', $this->allowsTraining, xg_text('LET_AI_COMPANIES_LEARN'), xg_html('LET_AI_COMPANIES_LEARN_ABOUT')) ?>
        </section>
        <section class="xg_section" id="picture">
            <h2><?= xg_html('PREVIEWS_IN_SOCIAL_NETWORKS') ?></h2>
            <?= $field('picture', xg_text('PICTURE_FOR_PREVIEWS'), XG_FileHelper::pictureField('picture', $this->picture, (bool) $this->picture), xg_html('PICTURE_FOR_PREVIEWS_ABOUT', Index_SeoHelper::PICTURE_WIDTH, Index_SeoHelper::PICTURE_HEIGHT)) ?>
            <?= $field('same_as', xg_text('YOUR_PAGES_ELSEWHERE'), '<textarea id="same_as" name="same_as" rows="3" spellcheck="false" placeholder="https://www.instagram.com/…">' . xnhtmlentities($this->values['same_as']) . '</textarea>', xg_html('YOUR_PAGES_ELSEWHERE_ABOUT')) ?>
            <?= $field('twitter', xg_text('ACCOUNT_ON_X'), $text('twitter', 'placeholder="@name" maxlength="60" spellcheck="false"')) ?>
        </section>
        <section class="xg_section" id="tools">
            <h2><?= xg_html('WEBMASTER_TOOLS') ?></h2>
            <p><?= xg_html('WEBMASTER_TOOLS_ABOUT', $link('/sitemap.xml')) ?></p>
            <div class="xg_fields">
                <?php foreach (array('google' => array('Google Search Console', 'https://search.google.com/search-console'), 'bing' => array('Bing Webmaster Tools', 'https://www.bing.com/webmasters'),
                        'yandex' => array('Yandex Webmaster', 'https://webmaster.yandex.com/'), 'pinterest' => array('Pinterest', 'https://www.pinterest.com/settings/claim'),
                        'facebook' => array('Facebook', 'https://business.facebook.com/settings/owned-domains')) as $name => list($label, $url)) {
                    echo $field($name, $label, $text($name, 'spellcheck="false" autocomplete="off"'), '<a href="' . $url . '" target="_blank" rel="noopener">' . xg_html('GET_CODE') . '</a>');
                } ?>
            </div>
        </section>
        <section class="xg_section" id="moved">
            <h2><?= xg_html('MOVED_PAGES') ?></h2>
            <?= $field('redirects', xg_text('OLD_AND_NEW_ADDRESSES'), '<textarea id="redirects" name="redirects" rows="5" class="code" spellcheck="false" placeholder="/old-page.html /profile/Jo">' . xnhtmlentities($this->redirects) . '</textarea>', xg_html('OLD_AND_NEW_ADDRESSES_ABOUT')) ?>
        </section>
        <section class="xg_section">
            <h2><?= xg_html('FILES_FOR_ROBOTS') ?></h2>
            <p><?= $link('/sitemap.xml') ?><br><?= $link('/robots.txt') ?><br><?= $link('/llms.txt') ?></p>
            <?= $field('robots', xg_text('EXTRA_LINES_FOR_ROBOTS'), '<textarea id="robots" name="robots" rows="4" class="code" spellcheck="false">' . xnhtmlentities($this->values['robots']) . '</textarea>', xg_html('EXTRA_LINES_FOR_ROBOTS_ABOUT')) ?>
        </section>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
