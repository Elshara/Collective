<?php $galleryUrl = W_Cache::getWidget('main')->buildUrl('embeddable', 'list'); ?>
<div class="xg_module module_badge">
    <div class="xg_module_head">
    <h2><?= xg_html('GET_NETWORK_BADGE', xnhtmlentities(XN_Application::load()->name)) ?></h2>
    </div>
    <div class="xg_module_body">
        <?php
        XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
        echo XG_EmbeddableHelper::card(User::isMember(XN_Profile::current()) ? XG_EmbeddableHelper::memberBadge(XN_Profile::current()->screenName) : XG_EmbeddableHelper::networkBadge(false)); ?>
    </div>
    <div class="xg_module_foot">
        <p class="right"><a href="<?= xnhtmlentities($galleryUrl) ?>"><?= xg_html('GET_MORE_BADGES') ?></a></p>
    </div>
</div>
