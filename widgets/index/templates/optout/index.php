<?php
/**
 * What the recipient of an e-mail can do. See OptoutController::action_index().
 */
$settingsUrl = W_Cache::getWidget('profiles')->buildUrl('profile', 'emailSettings');
$appName = XN_Application::load()->name;
$url = function ($action) { return xnhtmlentities($this->_buildUrl('optout', $action, array('code' => $this->code))); };
xg_header(null, $title = xg_text('CHANGE_EMAIL_SETTINGS'), null, array('hideNavigation' => true)); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_2col first-child xg_center">
            <?= xg_headline($title) ?>
            <div class="xg_module">
                <div class="xg_module_body pad">
                    <p><strong><?= xg_html('CHANGE_YOUR_X_EMAIL', qh($appName), qh($this->recipientName)) ?></strong></p>
                    <?php
                    if (isset($this->info['kind']) && $this->recipientProfile) { ?>
                        <form class="xg_choice" method="post" action="<?= $url('blockKind') ?>">
                            <p><?= xg_html('STOP_RECEIVING_E_MAILS_LIKE_THIS_ONE') ?></p>
                            <button type="submit" class="button"><?= xg_html('UNSUBSCRIBE') ?></button>
                        </form>
                    <?php
                    }
                    if ($this->recipientUser) { ?>
                        <div class="xg_choice">
                            <p><?= xg_html('CHOOSE_WHAT_EMAILS_YOU_RECEIVE') ?></p>
                            <a class="button" href="<?= xnhtmlentities($this->_user->isLoggedIn() ? $settingsUrl : XG_AuthorizationHelper::signInUrl($settingsUrl)) ?>"><?= xg_html('CHANGE_EMAIL_SETTINGS') ?></a>
                        </div>
                    <?php
                    }
                    if ($this->senderProfile && $this->senderProfile->screenName !== ($this->recipientProfile->screenName ?? null)) { ?>
                        <form class="xg_choice" method="post" action="<?= $url('blockSender') ?>">
                            <p><?= xg_html('BLOCK_ALL_EMAILS_FROM_X', qh($this->senderName)) ?></p>
                            <button type="submit" class="button" data-confirm="<?= xg_html('ARE_YOU_SURE_YOU_WANT_TO_BLOCK_Q', qh($this->senderName)) ?>"><?= xg_html('BLOCK_SENDER2') ?></button>
                        </form>
                    <?php
                    } ?>
                    <form class="xg_choice" method="post" action="<?= $url('blockAll') ?>">
                        <p><?= xg_html('STOP_RECEIVING_ALL_EMAILS') ?></p>
                        <button type="submit" class="button" data-confirm="<?= xg_html('ARE_YOU_SURE_YOU_WANT_TO_UNSUBSCRIBE_Q', qh($appName)) ?>"><?= xg_html('UNSUBSCRIBE') ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php xg_footer() ?>
