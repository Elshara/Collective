<?php xg_header(null, $title = xg_text('BADGES_AND_WIDGETS')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <?= xg_headline($title) ?>
            <div class="xg_module">
                <div class="xg_module_body pad">
                    <?php
                    if (XG_SecurityHelper::userIsAdmin()) { ?>
                        <ul class="page_tabs">
                            <li class="this"><a href="<?= xnhtmlentities($this->_buildUrl('embeddable', 'list')) ?>"><?= xg_html('GALLERY') ?></a></li>
                            <li><a href="<?= xnhtmlentities($this->_buildUrl('embeddable', 'edit')) ?>"><?= xg_html('CUSTOMIZATION') ?></a></li>
                        </ul>
                    <?php
                    }
                    foreach (array('BADGES' => $this->badges, 'WIDGETS' => $this->players) as $heading => $cards) {
                        if (! $cards) { continue; } ?>
                        <h3><?= xg_html($heading) ?></h3>
                        <div class="xg_embed_cards">
                            <?php foreach ($cards as $card) { $this->renderPartial('fragment_card', 'embeddable', array('card' => $card)); } ?>
                        </div>
                    <?php
                    } ?>
                </div>
            </div>
        </div>
        <div class="xg_1col last-child">
            <?php xg_sidebar($this); ?>
        </div>
    </div>
</div>
<?php XG_HtmlLayoutHelper::addScript($this->_widget->buildResourceUrl('js/embeddable/list.js')); ?>
<?php xg_footer(); ?>
