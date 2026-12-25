<?php
$this->_widget->includeFileOnce('/lib/helpers/Groups_HtmlHelper.php');
$menu = Groups_HtmlHelper::subMenu($this->_widget,'none');
?>
<ul class="navigation">
	<?php foreach ($menu as $k=>$v) {
		echo '<li><a href="'.qh($v['url']).'">'.$v['name'].'</a></li>';
	} ?>
    <li class="right">
<?php if (Groups_SecurityHelper::currentUserCanSeeJoinLinks($this->group) && ! Group::userIsInvited($this->group)) { ?>
        <?= XG_JoinPromptHelper::joinGroupButton($this->group, xg_html('JOIN_GROUP', xnhtmlentities($this->group->title)), array('class' => 'desc add')) ?>
<?php } elseif (Groups_SecurityHelper::currentUserCanSendInvites($this->group)) { ?>
	<a href="<?= xnhtmlentities($this->_buildUrl('invitation','new', array('groupId' => $this->group->id))) ?>" class="desc add"><?= xg_html('INVITE_MORE_PEOPLE') ?></a>
<?php }?>
    </li>
<?php if (! Group::isPrivate($this->group) && Groups_SecurityHelper::currentUserCanSeeShareLinks($this->group)) { ?>
    <li class="right"><?= XG_ShareHelper::menu($this->_buildUrl('group', 'show', array('id' => $this->group->id)), $this->group->title, array('id' => $this->group->id, 'image' => Group::iconUrl($this->group, 1200))) ?></li>
<?php } ?>
</ul>
<?php
    $contributor = XG_Cache::profiles($this->group->contributorName);
?>
<?= xg_headline($this->group->title, array(
				'avatarUser' => $contributor,
				'byline1Html' => xg_html('CREATED_BY_USER', xg_userlink($contributor)),
				'byline2Html' => xg_message_and_friend_links($this->group->contributorName, $this->_buildUrl('group', 'listForContributor', array('user' => $contributor->screenName)), xg_text('VIEW_GROUPS')))) ?>
