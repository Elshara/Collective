<?php
if (! $this->_user->isLoggedIn()) { ?>
    <div class="xg_module" id="xg_module_account">
		<div class="xg_module_body xg_signup xg_lightborder">
			<p><?=xg_html('WELCOME_TO_BR_X', qh(XN_Application::load()->name))?>
			<p class="last-child">
				<big><strong><a href="<?= xnhtmlentities(XG_AuthorizationHelper::signUpUrl()) ?>"><?= xg_html('SIGN_UP') ?></a></strong></big><br>
            	<?= xg_html('OR_SIGN_IN', 'href="' . xnhtmlentities(XG_AuthorizationHelper::signInUrl()) . '" style="white-space:nowrap"') ?>
			</p>
        </div>
    </div>
<?php
} elseif (!User::isMember($this->_user)) { ?>
    <div class="xg_module">
        <div class="xg_module_body">
            <?php
            if (User::isPending($this->_user)) { ?>
                <p class="xg_signout"><?= XG_ActionHelper::button(XG_AuthorizationHelper::signOutUrl(), xg_html('SIGN_OUT_TITLE')) ?></p>
                <h3><?= xg_html('HELLO') ?> <?= xnhtmlentities(xg_username($this->_user)) ?></h3>
                <p><?= xg_html('YOUR_MEMBERSHIP_TO_X_IS_PENDING_APPROVAL', ucfirst(XN_Application::load()->name)) ?></p>
            <?php
            } else { ?>
                <p style="margin-bottom:.5em">
                    <span style="font-size:1.1em"><?= xg_html('HELLO') ?> <?= xnhtmlentities(xg_username($this->_user)) ?></span>
                    <small class="nobr">(<?= XG_ActionHelper::button(XG_AuthorizationHelper::signOutUrl(), xg_html('SIGN_OUT')) ?>)</small>
                </p>
                <p class="clear" style="font-size:1.7em; font-weight:bold; margin: 0.2em 0;"><a id="xg_module_account_join3" href="<?= xnhtmlentities(XG_AuthorizationHelper::signUpUrl()) ?>" style=""><?= xg_html('JOIN_X_NOW', ucfirst(XN_Application::load()->name)) ?></a></p>
            <?php
            } /* pending or not? */ ?>
        </div>
    </div>
<?php
} else {
    $profiles = W_Cache::getWidget('profiles');
    $links = array(
        array('mail', xg_text('INBOX'), $profiles->buildUrl('message', 'listInbox'), $this->numUnreadMsgs),
        array('people', xg_text('MY_FRIENDS'), $this->numFriendRequests > 0 ? $profiles->buildUrl('friendrequest', 'listReceived') : User::quickFriendsUrl($this->_user->screenName), $this->numFriendRequests),
        array('settings', xg_text('MY_SETTINGS'), $profiles->buildUrl('settings', 'editProfileInfo'), 0)); ?>
    <div class="xg_module" id="xg_module_account">
        <div class="xg_module_body account-links">
            <p class="xg_member"><?= xg_avatar($this->_user, 48) ?><a href="<?= xnhtmlentities(User::quickProfileUrl($this->_user->screenName)) ?>"><strong><?= xnhtmlentities(xg_username($this->_user)) ?></strong></a></p>
            <ul>
                <?php foreach ($links as list($icon, $text, $url, $count)) { ?>
                    <li><a href="<?= xnhtmlentities($url) ?>"><?= xg_icon($icon) ?> <?= xnhtmlentities($text) ?><?= $count > 0 ? ' <span class="xg_count">' . (int) $count . '</span>' : '' ?></a></li>
                <?php } ?>
            </ul>
        </div>
        <?php if ($this->approvalLinks) { ?>
            <div class="xg_module_body notification">
                <h3><?= xg_html('CONTENT_AWAITING_APPROVAL') ?></h3>
                <ul>
                    <?php foreach ($this->approvalLinks as $approvalLink) { echo '<li>' . $approvalLink . '</li>'; } ?>
                </ul>
            </div>
        <?php } ?>
    </div>
<?php
}
