<?php
// provides a signout link on the manage pages for admins
if (!XG_App::appIsLaunched()) {
    return;
}
?>
<p class="navigation-solo right">
<?= xg_html('HELLO_USERNAME_SIGN_OUT', xnhtmlentities(xg_username($this->_user)), 'href="' . xnhtmlentities(XG_AuthorizationHelper::signOutUrl()) . '" rel="nofollow"') ?></p>
