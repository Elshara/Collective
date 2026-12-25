<?php
/**
 * The tabs of a network whose owner has not arranged them.
 *
 * @param $tabs array  arrays of name, URL and key
 */
foreach ($tabs as $entry) {
    list($name, $link, $id) = $entry;
    $isCurrent = $id == $this->navHighlight; ?>
    <li id="xg_tab_<?= xnhtmlentities($id) ?>"<?= $isCurrent ? ' class="this"' : '' ?>><a href="<?= xnhtmlentities($link) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>><?= xnhtmlentities($name) ?></a></li>
<?php } ?>
