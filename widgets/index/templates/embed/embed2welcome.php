<?php
/** The box that welcomes new members, and the owner after the start of the network, until they close it. */
$isAdmin = XG_SecurityHelper::userIsAdmin();
$links = XG_CreateHelper::links();
$first = array_intersect_key($links, array('invite' => 1));
$links = $first + array_slice(array_diff_key($links, $first), 0, 4, true);
$links[] = $isAdmin ? array('icon' => 'settings', 'text' => xg_text('MAKE_IT_UNIQUE'), 'url' => $this->_buildUrl('admin', 'manage'))
        : array('icon' => 'palette', 'text' => xg_text('EDIT_PROFILE'), 'url' => W_Cache::getWidget('profiles')->buildUrl('settings', 'editProfileInfo'));
?>
<div class="xg_module create-success" data-part="welcome">
    <div class="xg_module_head">
        <h2><?= $isAdmin ? xg_html('WELCOME_TO_YOUR_NETWORK_USERNAME', xnhtmlentities(xg_username($this->_user)))
                : xg_html('WELCOME_TO_NETWORK_USERNAME', xnhtmlentities(XN_Application::load()->name), xnhtmlentities(xg_username($this->_user))) ?></h2>
        <?= XG_ActionHelper::button($this->_buildUrl('embed', 'welcomeSetValues', $this->locator ? array('id' => $this->locator) : array()), xg_icon('close'),
                array('class' => 'close', 'label' => xg_text('CLOSE'), 'back' => true, 'part' => 'welcome')) ?>
    </div>
    <div class="xg_module_body">
        <p><?= xg_html('HERE_ARE_A_FEW') ?></p>
        <?= XG_CreateHelper::html($links, ' class="xg_starts"') ?>
    </div>
</div>
