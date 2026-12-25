<?php
// TODO: This logic appears in a few places. Extract it to a helper function. [Jon Aquino 2008-02-20]
if ($this->coverPhoto[0] && $this->coverPhoto[0]->my->approved != 'N') {
    Photo_HtmlHelper::fitImageIntoThumb($this->coverPhoto[0], 165, 165, $coverPhotoUrl, $coverPhotoWidth, $coverPhotoHeight, true);
} else {
    $coverPhotoUrl = xg_cdn(W_Cache::getWidget('photo')->buildResourceUrl('gfx/albums/default_cover_120x120.gif'));
}
XG_App::includeFileOnce('/lib/XG_ShareHelper.php');
xg_header(W_Cache::current('W_Widget')->dir, $this->album->title, NULL, array('about' => $this->album, 'metaDescription' => $this->album->description));
XG_App::ningLoaderRequire('xg.photo.album.show');
if (! XG_App::appIsPrivate()) { Photo_HtmlHelper::outputFeedAutoDiscoveryLink($this->_buildUrl('album','show', '?rss=yes&xn_auth=no&id=' . $this->album->id), $this->album->title); }
?><div id="xg_body">
    <div class="xg_column xg_span-16">
		<?php XG_PageHelper::subMenu(Photo_HtmlHelper::subMenu($this->_widget,'album')) ?>
        <?php
        XG_CommentHelper::outputStoppedFollowingNotification(xg_text('NO_LONGER_FOLLOWING_ALBUM'));
        if ($_GET['shareInvitesSent']) { ?>
            <div class="xg_module">
                <div class="xg_module_body success">
                    <p class="last-child"><?= xg_html($_GET['shareInvitesSent'] > 1 ? 'YOUR_MESSAGES_SENT' : 'YOUR_MESSAGE_SENT') ?></p>
                </div>
            </div>
        <?php
        } ?>
        <div class="xg_module xg_module_with_dialog">
			<?php
			$contributor = XG_Cache::profiles($this->album->contributorName);
			$date = xg_date(xg_text('F_J_Y'), $this->album->createdDate);
			$time = xg_date(xg_text('G_IA'), $this->album->createdDate);
			echo xg_headline($this->album->title, array(
					'avatarUser' => $contributor,
					'byline1Html' => xg_html('ADDED_BY_USER_ON_DATE_AT_TIME', xg_userlink($contributor), xnhtmlentities($date), xnhtmlentities($time)),
					'byline2Html' => xg_message_and_friend_links($this->album->contributorName, $this->_buildUrl('album', 'listForOwner', array('screenName' => $contributor->screenName)), xg_text('VIEW_ALBUMS')),
				));
			?>
            <div class="xg_module_body nopad body_albumdetail_main">
                <div class="xg_column xg_span-4">
                    <div class="albuminfo pad5">
                        <div style="background-image:url(<?= xnhtmlentities($coverPhotoUrl) ?>)" class="albumcover">
                            <?= xnhtmlentities($this->album->title) ?>
                        </div>
                        <?php
                        if (mb_strlen($this->album->description)) { ?>
                            <p><?= xg_nl2br(xg_resize_embeds($this->album->description, 171)) ?></p>
                        <?php
                        }
                        $links = array();
                        if (xg_count($this->photos) > 0) {
                            $links[] = '<a class="play desc" href="' . xnhtmlentities(Photo_SlideshowHelper::url('album_' . $this->album->id, null, $_GET['sort'])) . '">' . xg_html('VIEW_SLIDESHOW') . '</a>';
                        }
                        if (Photo_SecurityHelper::passed(Photo_SecurityHelper::checkCurrentUserCanEditAlbum($this->_user, $this->album))) {
                            $links[] = '<a class="desc edit" href="' . xnhtmlentities($this->_buildUrl('album', 'edit') . '?id=' . $this->album->id) . '">' . xg_html('EDIT_ALBUM') . '</a>';
                        }
                        if (Photo_SecurityHelper::passed(Photo_SecurityHelper::checkCurrentUserCanDeleteAlbum($this->_user, $this->album))) {
                            XG_App::ningLoaderRequire('xg.shared.PostLink');
                            $links[] = '<a class="desc delete" href="#" dojoType="PostLink" _confirmTitle="' . xg_html('DELETE_ALBUM') . '" _confirmOkButtonText="' . xg_html('DELETE') . '" _confirmQuestion="' . xg_html('DELETE_THIS_ALBUM') . '" _url="' . xnhtmlentities($this->_buildUrl('album', 'delete', array('id' => $this->album->id, 'target' => $this->_buildUrl('album', 'listForOwner', array('screenName' => $this->album->contributorName))))) . '">' . xg_html('DELETE_ALBUM') . '</a>';
                        }
                        if ($links) {
                            echo '<p class="relative">' . implode('<br />', (array) $links) . '</p>';
                        }
                        ?>
                        <div class="xg_actions">
                            <?php
                            if (Photo_PrivacyHelper::canCurrentUserSeeShareLinks($this->album)) {
                                echo XG_ShareHelper::menu($this->_buildUrl('album', 'show', array('id' => $this->album->id)), $this->album->title, array('id' => $this->album->id, 'image' => $this->coverPhoto[0] ? $coverPhotoUrl : null));
                            }
                            W_Cache::getWidget('main')->dispatch('promotion', 'link', array($this->album, 'album')); ?>
                        </div>
                    </div>
                </div>
                <div class="xg_column xg_span-12 last-child">
                    <ul class="clist">
                        <?php
                        foreach ($this->photos as $photo) {
                            Photo_HtmlHelper::fitImageIntoThumb($photo, 124, 124, $imgUrl, $imgWidth, $imgHeight); ?>
                            <li><a href="<?= xnhtmlentities($this->_buildUrl('photo', 'show', array('id' => $photo->id, 'context' => 'album', 'albumId' => $this->album->id)  )) ?>"><img width="<?= $imgWidth ?>" height="<?= $imgHeight ?>" src="<?= xnhtmlentities($imgUrl) ?>" alt="<?= xnhtmlentities(Photo_HtmlHelper::alternativeText($photo)) ?>" loading="lazy" /></a></li>
                        <?php
                        } ?>
                    </ul>
                    <?php XG_PaginationHelper::outputPagination($this->numPhotos, $this->pageSize, 'easyclear'); ?>
                </div>
            </div>

        </div>
        <?php
        XG_App::includeFileOnce('/lib/XG_CommentHelper.php');
        XG_CommentHelper::outputStandardComments(array(
                'attachedTo' => $this->album,
                'commentController' => 'albumcomment',
                'pageParamName' => 'commentPage')); ?>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this); ?>
    </div>
</div>
<?php
if (! isset($_GET['page'])) {
    /* TODO: Move this inline JavaScript into show.js [Jon Aquino 2008-02-20] */ ?>
    <script type="text/javascript">xg.addOnRequire(function() { incrementViewCount('<?php echo $this->album->id ?>'); });</script>
<?php
}
xg_footer(); ?>
