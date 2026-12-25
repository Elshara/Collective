<?php xg_header('invite', $title = xg_text('INVITE'));
$title = xg_text('INVITE_TO_APPNAME', XN_Application::load()->name); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_2col first-child xg_center">
			<?= xg_headline($title)?>
            <?php
            if ($this->showNoAddressesFoundMessage) { ?>
                <div class="xg_module">
                    <div class="xg_module_body pad errordesc">
                        <h3><?= xg_html('NO_ADDRESSES_FOUND') ?></h3>
                        <p class="last-child"><?= xg_html('WE_DID_NOT_FIND_ADDRESSES') ?></p>
                    </div>
                </div>
            <?php
            } else if ($this->showInvitationsSentMessage) { ?>
                <div class="xg_module">
                    <div class="xg_module_body pad success">
                        <h3><?= xg_html('YOUR_INVITATIONS_HAVE_BEEN_SENT') ?></h3>
                        <p class="last-child"><?= xg_html('WANT_TO_INVITE_MORE_FRIENDS') ?></p>
                    </div>
                </div>
            <?php
            } ?>
            <div class="xg_module module_invite">
                <?php W_Cache::getWidget('main')->dispatch('invitation', 'chooseInvitationMethod', array($this->invitationArgs)); ?>
            </div>
            <?php
            if ($this->canShareAddress) {
                $address = XG_HttpHelper::signUpUrl(xg_absolute_url('/')); ?>
                <div class="xg_module">
                    <div class="xg_module_body pad">
                        <p><label for="sign_up_address"><?= xg_html('ANYONE_CAN_JOIN_WITH_LINK') ?></label>
                        <input type="url" class="textfield" id="sign_up_address" readonly value="<?= xnhtmlentities($address) ?>" />
                        <button type="button" class="button" data-copy="sign_up_address" data-copied="<?= xg_html('COPIED') ?>" hidden data-needs-script><?= xg_html('COPY_LINK') ?></button></p>
                    </div>
                </div>
            <?php
            } ?>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
