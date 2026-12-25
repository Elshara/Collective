<?php
$myPage = $this->embed->isOwnedByCurrentUser();
if ($myPage && $this->hideLinks) {
    return;
}
W_Cache::getWidget('opensocial')->includeFileOnce('/lib/helpers/OpenSocial_GadgetHelper.php');
?>
<div class="xg_module module_user_summary">
    <?php
    $this->_widget->includeFileOnce('/lib/helpers/Profiles_UserHelper.php');
    $size = Profiles_UserHelper::SMALL_BADGE_AVATAR_SIZE; ?>
    <img class="photo" src="<?= xnhtmlentities(XG_UserHelper::getThumbnailUrl($this->profile,$size,$size))?>" width="<?= $size ?>" height="<?= $size ?>" alt="" />
    <div class="xg_module_body profile vcard">
        <dl class="last-child">
            <dt class="fn">
                <span class="fn"><?= xnhtmlentities(xg_username($this->profile)) ?></span>
                <?php
                    $additionalInfo = xg_age_and_location($this->profile);
                    if (mb_strlen($additionalInfo)) {
                        echo '<span>' . $additionalInfo . '</span>';
                    }
                    XG_App::includeFileOnce('/lib/XG_PresenceHelper.php');
                    if (XG_PresenceHelper::canShowPresenceIndicator($this->profile) && $this->profile->screenName != XN_Profile::current()->screenName) {
                        echo '<span class="desc online">'.xg_html('ONLINE_NOW').'</span>';
                    }

                    if ($myPage) {
                        $key = (XG_App::membersCanCustomizeTheme() ? 'CHANGE_MY_PHOTO_OR_THEME' : 'CHANGE_MY_PHOTO'); ?>
                        <span><?= xg_html($key, 'href="' . xnhtmlentities(W_Cache::getWidget('profiles')->buildUrl('settings', 'editProfileInfo')) . '"',
                                'href="' . xnhtmlentities(W_Cache::getWidget('profiles')->buildUrl('appearance', 'edit')) . '"') ?></span>
                    <?php } ?>
            </dt>
            <?php
            $currUser = User::load(XN_Profile::current());
            if (!$myPage) {
                $link = xg_add_as_friend_link($this->profile->screenName, $this->friendStatus, 'desc addfriend', 'friend-pending desc', '', true);
                if ($link) {
                    echo '<dd id="relationship">' . $link . '</dd>';
                }
                if (($this->friendStatus === XN_Profile::FRIEND) || XG_SecurityHelper::userIsAdmin()) {
                    echo '<dd>' . xg_send_message_link($this->profile->screenName, $this->friendStatus) . '</dd>';
                }
            }
            if (Profiles_PrivacyHelper::canCurrentUserSeeShareLinks()) {
                XG_App::includeFileOnce('/lib/XG_ShareHelper.php');
                echo '<dd>' . XG_ShareHelper::menu(User::quickProfileUrl($this->profile->screenName), xg_text('XS_PAGE', xg_username($this->profile)), array('id' => User::load($this->profile->screenName)->id)) . '</dd>';
            }
            $username = xg_username($this->profile);
            if ($this->friendStatus == XN_Profile::FRIEND) {
                echo '<dd>', XG_ActionHelper::button($this->_buildUrl('profile', 'unfriend', array('user' => $this->profile->screenName)), xg_html('REMOVE_AS_FRIEND'),
                        array('class' => 'desc removefriend', 'confirm' => xg_text('ARE_YOU_SURE_YOU_WANT_TO_REMOVE_X', $username), 'back' => true)), '</dd>';
            }
            if (! $myPage && XN_Profile::current()->isLoggedIn()) {
                $isBlocked = $this->friendStatus === XN_Profile::BLOCKED || $this->isBlocked;
                echo '<dd data-part="block">', XG_ActionHelper::button($this->_buildUrl('profile', $isBlocked ? 'unblockMessage' : 'blockMessage', array('user' => $this->profile->screenName)), xg_html($isBlocked ? 'UNBLOCK_MESSAGES' : 'BLOCK_MESSAGES'),
                        array('class' => $isBlocked ? 'desc msgunblock' : 'desc msgblock', 'confirm' => xg_text($isBlocked ? 'UNBLOCK_MESSAGES_CONFIRM' : 'BLOCK_MESSAGES_CONFIRM'), 'back' => true, 'part' => 'block')), '</dd>';
            } ?>
            <?php
                if ($myPage && XG_App::openSocialEnabled()) { ?>
                        <dd><span><a href="<?= xnhtmlentities(W_Cache::getWidget('opensocial')->buildUrl('application', 'list')) ?>" class="desc add"><?= xg_html('ADD_APPLICATIONS') ?></a></span></dd>
            <?php } ?>
        </dl>
    </div>
    <div class="xg_module_body">
        <ul class="nobullets last-child">
            <?php foreach ($this->profileLinks as $v) {
                if ($v['count']) {
                    echo '<li><a href="'.qh($v['viewUrl']).'">'.qh($v['name']).'</a> ('.$v['count'].')</li>';
                } elseif ($myPage) {
                    echo '<li><a href="'.qh($v['addUrl']).'">'.qh($v['name']).'</a></li>';
                } else {
                    echo '<li class="disabled">'.qh($v['name']).'</li>';
                }
            } ?>
        </ul>
    </div>
</div>
<?php
if (XG_SecurityHelper::userIsAdmin()) { ?>
    <div class="xg_module">
        <div class="xg_module_head">
            <h2><?= xg_html('ADMIN_OPTIONS') ?></h2>
        </div>
        <div class="xg_module_body">
            <ul class="nobullets last-child">
                <li>
                    <?php
                    XG_App::includeFileOnce('/lib/XG_PromotionHelper.php');
                    W_Cache::getWidget('main')->dispatch('promotion','link',array($this->user)); ?>
                </li>
                <?php if ($this->canBan) { ?>
                    <li>
                        <?= XG_ActionHelper::button(W_Cache::getWidget('main')->buildUrl('bulk', 'removeByUser', array('user' => $this->profile->screenName)), xg_html('BAN_MEMBER_FROM_NETWORK'),
                                array('class' => 'desc ban-member', 'confirm' => xg_text('ARE_YOU_SURE_BAN_X_AND_CONTENT', $username), 'back' => '/')) ?>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </div>
<?php } ?>
