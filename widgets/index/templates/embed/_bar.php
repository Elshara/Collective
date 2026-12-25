<?php
/** The bar at the top of every page: the menu on phones, the search, and what concerns the person who is signed in. */
$user = $this->_user;
?>
<div id="xn_bar">
    <div class="xg_bar">
        <?php if ($this->displayHeader && ! $this->hideNavigation) { ?>
            <button type="button" class="xg_bar_menu" aria-controls="xg_navigation" aria-expanded="false" aria-label="<?= xg_html('MENU') ?>"><?= xg_icon('menu') ?></button>
        <?php } ?>
        <a class="xg_bar_home" href="/"><img src="<?= xnhtmlentities($this->iconUrl) ?>" width="28" height="28" alt=""><span><?= xnhtmlentities($this->app->name) ?></span></a>
        <?php if ($this->displaySearch) { ?>
            <form class="xg_bar_search" role="search" action="/search" method="get">
                <input type="search" name="q" value="<?= xnhtmlentities($this->searchQuery) ?>" placeholder="<?= xg_html('SEARCH') ?>" aria-label="<?= xg_html('SEARCH') ?>">
                <button type="submit" aria-label="<?= xg_html('SEARCH') ?>"><?= xg_icon('search') ?></button>
            </form>
        <?php } ?>
        <div class="xg_bar_account">
            <?php if (! $user->isLoggedIn()) { ?>
                <a href="<?= xnhtmlentities(XG_AuthorizationHelper::signInUrl()) ?>" rel="nofollow"><?= xg_html('SIGN_IN') ?></a>
                <?php if ($this->canSignUp) { ?><a class="xg_bar_button" href="<?= xnhtmlentities(XG_AuthorizationHelper::signUpUrl()) ?>" rel="nofollow"><?= xg_html('SIGN_UP') ?></a><?php } ?>
            <?php } else {
                if ($this->createLinks) { ?>
                    <details class="xg_menu xg_create">
                        <summary class="xg_bar_icon" aria-label="<?= xg_html('CREATE') ?>" title="<?= xg_html('CREATE') ?>"><?= xg_icon('plus') ?></summary>
                        <?= XG_CreateHelper::html($this->createLinks) ?>
                    </details>
                <?php }
                if ($this->isMember) { ?>
                    <a class="xg_bar_icon" href="<?= xnhtmlentities($this->inboxUrl) ?>" aria-label="<?= xg_html('INBOX') ?>" title="<?= xg_html('INBOX') ?>"><?= xg_icon('mail') ?><span class="xg_bar_count xj_count_unreadmessages xj_count_unreadmessages_n"<?= $this->numUnreadMsgs > 0 ? '' : ' style="display:none"' ?>><span class="xj_count"><?= (int) $this->numUnreadMsgs ?></span></span></a>
                    <a class="xg_bar_icon" href="<?= xnhtmlentities($this->friendsUrl) ?>" aria-label="<?= xg_html('FRIEND_REQUESTS') ?>" title="<?= xg_html('FRIEND_REQUESTS') ?>"><?= xg_icon('people') ?><?php if ($this->numFriendRequests > 0) { ?><span class="xg_bar_count"><?= (int) $this->numFriendRequests ?></span><?php } ?></a>
                <?php } ?>
                <details class="xg_menu">
                    <summary aria-label="<?= xg_html('ACCOUNT') ?>"><img src="<?= xnhtmlentities(XG_UserHelper::getThumbnailUrl($user, 64, 64)) ?>" width="32" height="32" alt="<?= xnhtmlentities(xg_username($user)) ?>"></summary>
                    <ul>
                        <?php if ($this->isMember) { ?>
                            <li><a href="<?= xnhtmlentities(User::quickProfileUrl($user->screenName)) ?>"><strong><?= xnhtmlentities(xg_username($user)) ?></strong><small><?= xg_html('MY_PAGE') ?></small></a></li>
                            <li><a href="<?= xnhtmlentities(User::quickFriendsUrl($user->screenName)) ?>"><?= xg_html('MY_FRIENDS') ?></a></li>
                            <li><a href="<?= xnhtmlentities(W_Cache::getWidget('profiles')->buildUrl('settings', 'editProfileInfo')) ?>"><?= xg_html('MY_SETTINGS') ?></a></li>
                        <?php }
                        if (XG_SecurityHelper::userIsAdmin()) { ?>
                            <li><a href="<?= xnhtmlentities($this->_widget->buildUrl('admin', 'manage')) ?>"><?= xg_html('MANAGE_TAB_TEXT') ?></a></li>
                        <?php } ?>
                        <li><form action="<?= xnhtmlentities(XG_AuthorizationHelper::signOutUrl()) ?>" method="post"><?= XG_SecurityHelper::csrfTokenHiddenInput() ?><button type="submit"><?= xg_html('SIGN_OUT_TITLE') ?></button></form></li>
                    </ul>
                </details>
            <?php } ?>
        </div>
    </div>
</div>
