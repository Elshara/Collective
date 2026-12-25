    </main>
<?php
/* BAZ-1374 -- don't link to the creator's profile if the current user can't see it */
if ($this->displayFooter) {
    $creator = $this->showCreatorLink ? xg_userlink($this->ownerProfile) : xnhtmlentities(xg_username($this->ownerProfile)); ?>
    <footer id="xg_foot">
        <p class="left"><?= xg_html('COPYRIGHT_CREATED_BY', xg_date('Y'), $creator) ?></p>
        <?php if (! $this->hideLinks) { ?>
            <ul class="right">
                <?php foreach ($this->links as $url => $html) { ?>
                    <li><a href="<?= xnhtmlentities($url) ?>"><?= $html ?></a></li>
                <?php } ?>
            </ul>
        <?php } ?>
    </footer>
<?php } ?>
</div>
<?php $this->renderPartial('_noJavascript', 'embed'); ?>
<?= XG_HtmlLayoutHelper::footerScripts() ?>
<?php if (XG_HtmlLayoutHelper::hasScripts()) { ?>
<script>
    ning.loader.version = <?= XG_HtmlLayoutHelper::json($this->scriptVersion) ?>;
    ning.loader.setPrefixPattern(/xg\.([^.]+)/, '/xn_resources/widgets/$1/js');
    djConfig.parseWidgets = false;
    <?php foreach ($this->scriptSettings as $name => $value) { ?>
    xg.<?= $name ?> = <?= XG_HtmlLayoutHelper::json($value) ?>;
    <?php } ?>
    dojo.setModulePrefix('dojo', 'src');
    <?php foreach ($this->modulePrefixes as $prefix => $path) { ?>
    dojo.setModulePrefix('<?= $prefix ?>', '<?= $path ?>');
    <?php } ?>
<?php if (XG_HtmlLayoutHelper::hasDojo()) { ?>
    <?php /* Install the bind handler before calling ning.loader.require (BAZ-7381) [Jon Aquino 2008-05-02] */ ?>
    dojo.event.connect('before', dojo.io, 'bind', function(request) {
        if (! request.content) { request.content = {}; }
        if (request.url && (''+request.url).match(/\/xn\//)) { return; } // BAZ-7688 [Jon Aquino 2008-05-21]
        request.content.xg_token = xg.token;
    });
<?php } ?>
    (function(){
        var cnt = 0, onLoadHandler = function() {
            <?php /* execute the code only after the second call to this function: first call from addOnLoad, second call from ning.loader.require.
                So the code is executed only when both of calls are completed. */?>
            if (cnt++ != 1) return;
            <?php /* xg.addOnRequire() collects functions to run after calling ning.loader.require  [Jon Aquino 2007-01-20] */ ?>
            <?= $this->parseWidgets ? 'xg.shared.util.parseWidgets();' : '' ?>
            var addOnRequireFunctions = xg.addOnRequire.functions;
            xg.addOnRequire = function(f) { f(); };
            if (addOnRequireFunctions) { dojo.lang.forEach(addOnRequireFunctions, function(onRequire) { onRequire.apply(); }); }
        };
        dojo.addOnLoad(onLoadHandler);
        <?php /* Must define a callback; otherwise ning.loader.require will be synchronous [Jon Aquino 2007-04-24]*/ ?>
        ning.loader.require(<?= mb_substr(XG_HtmlLayoutHelper::json(array_values(array_unique((array) XG_App::$ningLoaderRequireArgs))), 1, -1) ?>, onLoadHandler);
    })();
</script>
<?php } ?>
<?= $this->extraHtml ?>
<?php $this->_widget->includePlugin('pageEnd'); ?>
<div id="xg_overlay" style="display:none"></div>
</body>
</html>
