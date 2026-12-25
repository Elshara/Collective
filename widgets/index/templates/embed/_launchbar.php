<nav class="xg_setup" aria-label="<?= xg_html('STEPS_TO_LAUNCH') ?>">
    <ol>
        <?php foreach ($this->prelaunchSteps as $number => $step) {
            $isCurrent = $this->requestedStep === $number; ?>
            <li class="<?= $isCurrent ? 'current' : $step['state'] ?>"><a href="<?= xnhtmlentities($this->_widget->buildUrl($step['controller'], $step['action'])) ?>"<?= $isCurrent ? ' aria-current="step"' : '' ?>><?= xnhtmlentities($step['displayName']) ?></a></li>
        <?php } ?>
    </ol>
</nav>
