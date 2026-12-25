<?php
/**
 * Fragment to display search form for searching within currently displayed members and Show All button to clear current search.
 */
?>
<form method="get" class="xg_search_members" role="search">
    <?php foreach (array('groupId', 'sort') as $name) {
        if (is_string($_GET[$name])) { ?><input type="hidden" name="<?= $name ?>" value="<?= xnhtmlentities($_GET[$name]) ?>"><?php }
    } ?>
    <input type="search" class="textfield" name="q" value="<?= xnhtmlentities($_GET['q']) ?>" aria-label="<?= xg_html('SEARCH_MEMBERS') ?>">
    <button type="submit" class="button"><?= xg_html('SEARCH') ?></button>
    <?php if ((string) $_GET['q'] !== '') { ?>
        <a href="<?= xnhtmlentities(XG_HttpHelper::removeParameters(XG_HttpHelper::currentUrl(), array('q', 'page'))) ?>"><?= xg_html('SHOW_ALL') ?></a>
    <?php } ?>
</form>
