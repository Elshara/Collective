<?php
$address = function ($action, $args = array()) { return $this->_buildUrl('language', $action, array('locale' => $this->locale) + $args); };
$base = XG_LanguageHelper::isCustomLocale($this->locale) ? XG_LanguageHelper::baseLocale($this->locale) : 'en_US';
$here = array_filter(array('q' => $this->search, 'filter' => $this->filter === 'all' ? '' : $this->filter, 'page' => (string) ($_GET['page'] ?? '')));
xg_header('manage', xg_text('LANGUAGE_EDITOR')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('language', xg_text('LANGUAGE_EDITOR'), xg_html('LANGUAGE_EDITOR_ABOUT')) ?>
    <section class="xg_section">
        <form class="xg_line" action="<?= xnhtmlentities($this->_buildUrl('language', 'edit')) ?>">
            <label for="xg_locale"><?= xg_html('LANGUAGE') ?></label>
            <select id="xg_locale" name="locale" class="is-wide"><?= Index_ManageHelper::options(XG_LanguageHelper::localesAndNames(), $this->locale) ?></select>
            <button type="submit" class="button"><?= xg_html('SHOW') ?></button>
            <a class="desc add" href="<?= xnhtmlentities($this->_buildUrl('language', 'new')) ?>"><?= xg_html('ADD_A_LANGUAGE') ?></a>
        </form>
        <p>
            <?php if ($this->locale === XG_LOCALE) { ?><?= xg_html('LANGUAGE_OF_NETWORK', xnhtmlentities($this->localeName)) ?><?php }
            else { ?><?= XG_ActionHelper::button($address('use'), xg_html('USE_X_IN_NETWORK', xnhtmlentities($this->localeName)), array('class' => 'button')) ?><?php } ?>
        </p>
        <?php if ($this->locale !== 'en_US') { ?><p><?php if ($this->missingCount) { ?><?= xg_html('TEXTS_WITHOUT_TRANSLATION', xg_number($this->missingCount), $this->percentComplete) ?>
            <a href="<?= xnhtmlentities($address('edit', array('filter' => 'missing'))) ?>"><?= xg_html('SHOW_MISSING_TEXT') ?></a><?php } else { ?><?= xg_html('ALL_TEXTS_TRANSLATED') ?><?php } ?></p><?php } ?>
    </section>
    <section class="xg_section">
        <h2><?= xg_html('TEXTS') ?></h2>
        <form class="xg_line" role="search" action="<?= xnhtmlentities($this->_buildUrl('language', 'edit')) ?>">
            <input type="hidden" name="locale" value="<?= xnhtmlentities($this->locale) ?>">
            <input type="search" class="textfield is-wide" name="q" value="<?= xnhtmlentities($this->search) ?>" aria-label="<?= xg_html('SEARCH') ?>" placeholder="<?= xg_html('SEARCH') ?>" maxlength="100">
            <select name="filter" aria-label="<?= xg_html('SHOW') ?>"><?= Index_ManageHelper::options(array_map('xg_text', Index_LanguageHelper::FILTERS), $this->filter) ?></select>
            <button type="submit" class="button"><?= xg_html('SEARCH') ?></button>
        </form>
        <?php if ($this->errors) { ?><?= Index_ManageHelper::error(xg_text('SOME_TEXTS_NOT_SAVED')) ?><?php } ?>
        <?php if ($this->entries) { ?>
            <form id="xg_texts_form" method="post" action="<?= xnhtmlentities($address('edit', $here)) ?>">
                <button type="submit" class="xg_default_button" tabindex="-1" aria-hidden="true"></button>
                <div class="xg_texts_head"><span><?= xg_html('ORIGINAL_TEXT_X', xnhtmlentities(XG_LanguageHelper::name($base))) ?></span><span><?= xnhtmlentities($this->localeName) ?></span></div>
                <ul class="xg_texts">
                    <?php
                    $i = 0;
                    foreach ($this->entries as $key => $entry) {
                        $text = $this->submitted[$key] ?? (string) $entry['text'];
                        $error = $this->errors[$key] ?? null;
                        $class = $error ? 'has-error' : (Index_LanguageHelper::isMissing($key, $entry) ? 'is-missing' : (Index_LanguageHelper::isChanged($entry) ? 'is-changed' : '')); ?>
                        <li<?= $class ? " class=\"$class\"" : '' ?>>
                            <label for="xg_text_<?= $i ?>"><?= nl2br(xnhtmlentities($entry['source'])) ?> <small><?= xnhtmlentities($key) ?></small></label>
                            <div>
                                <input type="hidden" name="texts[<?= $i ?>][key]" value="<?= xnhtmlentities($key) ?>">
                                <textarea id="xg_text_<?= $i ?>" name="texts[<?= $i ?>][text]" rows="<?= max(1, min(8, (int) ceil(mb_strlen(max($text, $entry['source'])) / 44) + substr_count($entry['source'], "\n"))) ?>"<?= $error ? ' aria-invalid="true"' : '' ?>><?= xnhtmlentities($text) ?></textarea>
                                <?php if ($error) { ?><small class="errordesc"><?= xnhtmlentities($error) ?></small><?php }
                                if ($class === 'is-changed') { ?><small><?= xg_html('ORIGINAL_COLON_X', xnhtmlentities($entry['own'])) ?></small><?php }
                                if (strpos($key, '_TAB_TEXT') !== false) { ?><small><?= xg_html('TEXT_FOR_HEADER_TAB') ?></small><?php } ?>
                            </div>
                        </li>
                        <?php
                        $i++;
                    } ?>
                </ul>
                <?= Index_SetupHelper::buttons() ?>
            </form>
            <?php if (! $this->errors) { XG_PaginationHelper::outputPagination($this->total, Index_LanguageHelper::PAGE_SIZE); }
        } elseif ($this->search !== '') { ?>
            <p><?= xg_html('COULD_NOT_FIND_ITEMS_MATCHING', xnhtmlentities($this->search), 'href="' . xnhtmlentities($address('edit')) . '"') ?></p>
        <?php } else { ?>
            <p><?= xg_html($this->filter === 'missing' ? 'ALL_TEXTS_TRANSLATED' : 'NO_CHANGED_ITEMS') ?> <a href="<?= xnhtmlentities($address('edit')) ?>"><?= xg_html('SHOW_ALL_TEXT') ?></a></p>
        <?php } ?>
    </section>
    <section class="xg_section">
        <h2><?= xg_html('TRANSLATE_IN_SPREADSHEET') ?></h2>
        <p><?= xg_html('TRANSLATE_IN_SPREADSHEET_ABOUT') ?></p>
        <p><a class="button" href="<?= xnhtmlentities($address('export')) ?>"><?= xg_html('DOWNLOAD_TEXTS') ?></a></p>
        <form id="xg_texts_file" class="xg_line" method="post" enctype="multipart/form-data" action="<?= xnhtmlentities($address('import')) ?>">
            <input type="file" name="file" accept=".csv,text/csv,text/plain" aria-label="<?= xg_html('UPLOAD_TEXTS') ?>" required>
            <button type="submit" class="button"><?= xg_html('UPLOAD_TEXTS') ?></button>
        </form>
    </section>
    <?php if ($this->hasChanges || XG_LanguageHelper::isCustomLocale($this->locale)) { ?>
        <p class="xg_line">
            <?php if ($this->hasChanges) { ?><?= XG_ActionHelper::button($address('reset'), xg_html('RESET_TEXT_TO_ORIGINAL_VERSION'),
                    array('class' => 'button', 'confirm' => xg_text('ARE_YOU_SURE_RESET_LANGUAGE', $this->localeName))) ?><?php }
            if (XG_LanguageHelper::isCustomLocale($this->locale)) { ?><?= XG_ActionHelper::button($address('delete'), xg_html('DELETE_LANGUAGE'),
                    array('class' => 'button', 'confirm' => xg_text('ARE_YOU_SURE_DELETE_LANGUAGE'))) ?><?php } ?>
        </p>
    <?php } ?>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
