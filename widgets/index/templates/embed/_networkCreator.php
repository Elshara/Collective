<div class="xg_module module_about">
    <div class="xg_module_head"><h2><?= xg_html('ABOUT_X', $this->app->name) ?></h2></div>
    <div class="xg_module_body">
        <p class="xg_person"><?= xg_avatar($this->owner, 48) ?> <span><?= xg_html('NETWORK_IS_RUN_BY', xg_userlink($this->owner)) ?></span></p>
    </div>
</div>
