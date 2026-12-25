<?php
/**
 * The results of the search.
 *
 * @param $words string  what somebody has searched for
 * @param $kinds array  what one can search for, key => plain text
 * @param $kind string  the chosen one, or an empty text
 * @param $results array  see Index_SearchHelper::describe()
 * @param $numResults integer  number of all results
 * @param $hasMore boolean  whether there may be more results than are shown
 * @param $friendStatuses array  screen name => relationship to the current user
 */
$url = $this->_buildUrl('search', 'search', array('q' => $this->words));
?>
<?php xg_header('main', xg_text('SEARCH_RESULTS') . ($this->words === '' ? '' : ' – ' . $this->words)) ?>
<div id="xg_body">
    <div class="xg_column xg_span-16 first-child">
        <?= xg_headline(xg_text('SEARCH_RESULTS'), $this->hasMore ? array() : array('count' => $this->numResults)) ?>
        <form class="xg_search" role="search" method="get" action="<?= xnhtmlentities($this->_buildUrl('search', 'search')) ?>">
            <input type="search" name="q" value="<?= xnhtmlentities($this->words) ?>" aria-label="<?= xg_html('SEARCH') ?>" maxlength="200" required<?= $this->words === '' ? ' autofocus' : '' ?>>
            <?php if ($this->kind) { ?><input type="hidden" name="type" value="<?= xnhtmlentities($this->kind) ?>"><?php } ?>
            <button type="submit" class="button"><?= xg_html('SEARCH') ?></button>
        </form>
        <?php if ($this->words !== '') { ?>
            <ul class="page_tabs">
                <?php foreach (array('' => xg_text('ALL')) + $this->kinds as $key => $text) { ?>
                    <li<?= $key === $this->kind ? ' class="this"' : '' ?>><a href="<?= xnhtmlentities(XG_HttpHelper::addParameter($url, 'type', $key === '' ? null : $key)) ?>"<?= $key === $this->kind ? ' aria-current="page"' : '' ?> rel="nofollow"><?= xnhtmlentities($text) ?></a></li>
                <?php } ?>
            </ul>
            <?php if (! $this->results) { ?>
                <p><?= xg_html('WE_COULD_NOT_FIND_ANYTHING', xnhtmlentities($this->words)) ?></p>
            <?php } ?>
            <ul class="xg_results">
                <?php foreach ($this->results as $result) {
                    $isMember = $result['type'] === '';
                    $facts = $isMember ? array_filter(array(xg_age_and_location($result['profile']))) : array(xnhtmlentities($result['type']), $result['profile'] ? xg_userlink($result['profile']) : '', xg_elapsed_time($result['date']));
                    if ($result['group']) { $facts[] = '<a href="' . xnhtmlentities(XG_GroupHelper::buildUrl('groups', 'group', 'show', array('id' => $result['group']->id), $result['group']->my->url)) . '">' . xnhtmlentities($result['group']->title) . '</a>'; }
                    ?>
                    <li>
                        <a class="xg_result_picture<?= $isMember ? ' is-round' : '' ?>" href="<?= xnhtmlentities($result['url']) ?>" tabindex="-1" aria-hidden="true"><?= $result['picture']
                                ? '<img src="' . xnhtmlentities($result['picture']) . '" width="48" height="48" alt="" loading="lazy">' : xg_icon($result['icon']) ?></a>
                        <div>
                            <h3><a href="<?= xnhtmlentities($result['url']) ?>"><?= xnhtmlentities($result['title']) ?></a></h3>
                            <?php if ($result['excerpt'] !== '') { ?><p><?= $result['excerpt'] ?></p><?php } ?>
                            <?php if ($facts) { ?><p class="xg_lightfont"><small><?= implode(' · ', array_filter($facts)) ?></small></p><?php } ?>
                        </div>
                        <?= $isMember && $this->_user->isLoggedIn() ? xg_add_as_friend_link($result['profile']->screenName, $this->friendStatuses[$result['profile']->screenName] ?? null) : '' ?>
                    </li>
                <?php } ?>
            </ul>
            <?php XG_PaginationHelper::outputPagination($this->numResults, $this->pageSize) ?>
        <?php } ?>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
