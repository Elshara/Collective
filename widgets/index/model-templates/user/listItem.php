<?php
$href = xnhtmlentities(User::quickProfileUrl($user->title));
$details = xg_age_and_location($user->title);
XG_App::includeFileOnce('/lib/XG_PresenceHelper.php');
$online = XG_PresenceHelper::canShowPresenceIndicator(XG_Cache::profiles($user->title));
?>
<div class="bd">
	<div class="ib">
		<a href="<?= $href ?>">
			<img width="96" height="96" alt="<?= xnhtmlentities(xg_username($user->title)) ?>" src="<?= xnhtmlentities(XG_UserHelper::getThumbnailUrl($user,96,96)) ?>" class="xg_lightborder" />
		</a>
	</div>
	<div class="tb">
		<h3><a href="<?= $href ?>"><?= xnhtmlentities(xg_username($user->title)) ?></a></h3>
		<?php if($details || $online || $myFriends || XG_SecurityHelper::userIsAdmin()) { ?>
		<p>
			<?php
			if ($details) {
				echo '<span class="memberinfo">' . $details . '</span>';
			}
			if ($online) {
				echo '<span class="online">'.xg_html('ONLINE').'</span>';
			}
			if (XG_SecurityHelper::userIsAdmin()) {
				W_Cache::getWidget('main')->dispatch('promotion','link',array($user, null, null, true));
			}
			if ($myFriends) { ?>
				<span><?= XG_ActionHelper::button(XG_HttpHelper::addParameter($deleteUrl, 'user', $user->title), xg_html('DELETE'), array('class' => 'smalldelete', 'confirm' => xg_text('ARE_YOU_SURE_YOU_WANT_TO_REMOVE_X', xg_username($user->title)), 'back' => true)) ?></span>
			<?php } ?>
		</p>
		<?php } ?>
	</div>
</div>
