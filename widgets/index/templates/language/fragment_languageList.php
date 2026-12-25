<?php
/**
 * An unordered list of locales.
 *
 * @param $localesAndNames array  mapping of locale codes to their names, e.g., en_US => English (U.S.)
 */ ?>
<ul class="languages">
    <?php
    foreach ($localesAndNames as $locale => $name) { ?>
        <li class="clear">
            <span><?= $name ?></span>
            <a href="<?= xnhtmlentities($this->_widget->buildUrl('language', 'edit', array('locale' => $locale))) ?>" class="desc edit"><?= xg_html('EDIT') ?></a>
            <?php
            if ($locale != XG_LOCALE && XG_LanguageHelper::isCustomLocale($locale)) {
                echo XG_ActionHelper::button($this->_widget->buildUrl('language', 'delete', array('locale' => $locale, 'removeFromLocaleList' => 1, 'target' => $this->_widget->buildUrl('language', 'list'))), xg_html('DELETE'),
                        array('class' => 'desc delete', 'confirm' => xg_text('ARE_YOU_SURE_DELETE_LANGUAGE'), 'label' => xg_text('DELETE_LANGUAGE')));
            } ?>
        </li>
    <?php
    } ?>
</ul>
