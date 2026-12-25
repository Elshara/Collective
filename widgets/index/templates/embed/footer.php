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
<?= XG_ActionHelper::form() ?>
<?= XG_HtmlLayoutHelper::footerScripts() ?>
<?= $this->extraHtml ?>
<?php $this->_widget->includePlugin('pageEnd'); ?>
<div id="xg_overlay" style="display:none"></div>
</body>
</html>
