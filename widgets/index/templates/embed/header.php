<!DOCTYPE html>
<html lang="<?= xnhtmlentities($this->language) ?>"<?= XG_LanguageHelper::direction() === 'rtl' ? ' dir="rtl"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= xnhtmlentities($this->siteTitle) ?></title>
<?= $this->seoHtml ?>
<meta name="theme-color" content="<?= $this->barColor ?>">
<link rel="icon" href="<?= xnhtmlentities($this->iconUrl) ?>">
<link rel="apple-touch-icon" href="<?= xnhtmlentities($this->touchIconUrl) ?>">
<?= XG_App::sectionMarker() ?>
<link rel="stylesheet" href="<?= xnhtmlentities(xg_cdn('/xn_resources/widgets/shared/css/players.css')) ?>">
<link rel="stylesheet" href="<?= xnhtmlentities(xg_cdn('/xn_resources/widgets/index/css/network.css')) ?>">
<?php
// Style sheets that parts of the page ask for (BAZ-8228)
echo XG_App::cssSectionMarker(); ?>
<?php foreach ($this->themeCssUrls as $url) { ?>
<link rel="stylesheet" href="<?= xnhtmlentities($url) ?>">
<?php } ?>
<script src="<?= xnhtmlentities(xg_cdn('/xn_resources/widgets/shared/js/page.js')) ?>" defer></script>
<script src="<?= xnhtmlentities(xg_cdn('/xn_resources/widgets/shared/js/players.js')) ?>" defer></script>
</head>
<body class="<?= $this->_user->isLoggedIn() ? 'xg_signedin' : 'xg_signedout' ?>">
<a class="xg_skip" href="#xg_main"><?= xg_html('SKIP_TO_CONTENT') ?></a>
<?php if ($this->displayBar) { $this->renderPartial('_bar', 'embed'); } ?>
<div id="xg" class="<?= xnhtmlentities($this->cssClasses) ?>">
    <header id="xg_head">
        <?php
        if ($this->displayLaunchBar) { $this->renderPartial('_launchbar', 'embed'); }
        if ($this->displayHeader) { ?>
            <div id="xg_masthead">
                <?php $tag = $this->isMainPage ? 'h1' : 'p'; // the first heading of the main page is the name of the network ?>
                <<?= $tag ?> id="xg_sitename"><a id="application_name_header_link" href="/"><?= $this->logoImage ? '<img src="' . xnhtmlentities($this->logoImage) . '" alt="' . xnhtmlentities($this->app->name) . '">' : xnhtmlentities($this->app->name) ?></a></<?= $tag ?>>
                <?php if ($this->tagline !== '') { ?><p id="xg_sitedesc"><?= xnhtmlentities($this->tagline) ?></p><?php } ?>
            </div>
            <?php if (! $this->hideNavigation) { ?>
                <nav id="xg_navigation" aria-label="<?= xg_html('MENU') ?>">
                    <ul>
                        <?php
                        if ($this->navEntries['method'] == XG_ModuleHelper::TABS_TAB_MANAGER) {
                            $this->renderPartial('fragment_tabsTabManager', 'embed', array('tabs' => $this->navEntries['tabs']));
                        } else {
                            $this->renderPartial('fragment_tabsWidgets', 'embed', array('tabs' => $this->navEntries['tabs']));
                        } ?>
                    </ul>
                </nav>
            <?php }
        } ?>
    </header>
    <main id="xg_main">
    <?= XG_ActionHelper::noticeHtml() ?>
    <?php if ($this->trail) { ?>
        <nav class="xg_trail" aria-label="<?= xg_html('BREADCRUMB') ?>">
            <ol>
                <?php foreach ($this->trail as $step) { ?>
                    <li><a href="<?= xnhtmlentities($step[1]) ?>"><?= xnhtmlentities($step[0]) ?></a></li>
                <?php } ?>
            </ol>
        </nav>
    <?php } ?>
