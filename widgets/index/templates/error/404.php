<?php xg_header('main', xg_text('PAGE_NOT_FOUND')); ?>
<div id="xg_body">
    <div class="xg_module account_card">
        <div class="xg_module_body pad">
            <h1><?= xg_html('THIS_PAGE_WAS_NOT_FOUND') ?></h1>
            <form method="get" action="<?= xnhtmlentities($this->_widget->buildUrl('search', 'search')) ?>" class="xg_search">
                <p><label for="search"><?= xg_html('ALTERNATIVELY_YOU_CAN_SEARCH') ?></label>
                    <input id="search" name="q" type="search" class="textfield">
                    <input type="submit" class="button" value="<?= xg_html('SEARCH') ?>"></p>
            </form>
            <p><?= xg_html('FOLLOW_THESE_LINKS_TO') ?></p>
            <ul class="nobullets xg_links">
                <?php foreach ($this->links as $label => $href) { ?><li><a href="<?= xnhtmlentities($href) ?>"><?= $label ?></a></li><?php } ?>
            </ul>
            <p class="small"><?= xg_html('IF_YOU_GET_THIS_MESSAGE', 'href="' . xnhtmlentities($this->_widget->buildUrl('index', 'feedback')) . '"') ?></p>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
