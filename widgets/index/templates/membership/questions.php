<?php
$row = function ($i, $question) {
    $name = "questions[$i]";
    $isNew = ! $question;
    $check = function ($key, $text) use ($name, $question) {
        return '<label class="xg_check"><input type="checkbox" name="' . $name . '[' . $key . ']" value="1"' . (empty($question[$key]) ? '' : ' checked') . '><span>' . xg_html($text) . '</span></label>';
    }; ?>
    <li>
        <input type="hidden" name="<?= $name ?>[questionCounter]" value="<?= xnhtmlentities((string) $question['questionCounter']) ?>">
        <span class="xg_handle" aria-hidden="true"><?= xg_icon($isNew ? 'plus' : 'grip') ?></span>
        <label class="is-wide"><span><?= xg_html('QUESTION_TITLE') ?></span><input type="text" class="textfield" name="<?= $name ?>[question_title]" value="<?= xnhtmlentities((string) $question['question_title']) ?>" maxlength="200"<?= $isNew ? '' : ' required' ?>></label>
        <label><span><?= xg_html('ANSWER_TYPE') ?></span><select name="<?= $name ?>[answer_type]" data-shows="xg_choices_<?= $i ?>" data-shows-for="select"><?= Index_ManageHelper::options(Profiles_ProfileQuestionHelper::types(), $question['answer_type']) ?></select></label>
        <?= $isNew ? '' : Index_ManageHelper::rowButtons($i) ?>
        <div class="xg_row_more" id="xg_choices_<?= $i ?>">
            <label><span><?= xg_html('CHOICES') ?></span><input type="text" class="textfield" name="<?= $name ?>[answer_choices]" value="<?= xnhtmlentities(implode(', ', array_filter(array_map('trim', explode(',', (string) $question['answer_choices'])), 'strlen'))) ?>"></label>
            <small><?= xg_html('SEPARATE_EACH_CHOICE') ?></small>
            <?= $check('answer_multiple', 'CAN_PICK_MORE') ?>
        </div>
        <div class="xg_checks"><?= $check('required', 'REQUIRED') . $check('private', 'ONLY_ADMINISTRATORS_SEE_ANSWER') ?></div>
    </li>
<?php };
xg_header('manage', xg_text('PROFILE_QUESTIONS')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('questions', xg_text('PROFILE_QUESTIONS'), xg_html('WHAT_QUESTIONS_WOULD_YOU_LIKE')) ?>
    <?= Index_ManageHelper::error($this->error) ?>
    <form id="xg_questions_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('membership', 'questions')) ?>">
        <button type="submit" class="xg_default_button" tabindex="-1" aria-hidden="true"></button>
        <section class="xg_section">
            <h2><?= xg_html('DEFAULT_QUESTIONS') ?></h2>
            <?php foreach ($this->standardQuestions as $name => list($label, $isShown)) { echo Index_ManageHelper::check($name, $isShown, $label); } ?>
        </section>
        <h2><?= xg_html('CUSTOM_QUESTIONS') ?></h2>
        <?php if ($this->questions) { ?>
            <ul class="xg_rows xg_questions" data-sortable="questions">
                <?php foreach (array_values($this->questions) as $i => $question) { $row($i, $question); } ?>
            </ul>
        <?php } ?>
        <h2><?= xg_html('ADD_A_QUESTION') ?></h2>
        <ul class="xg_rows xg_questions"><?php $row(count($this->questions), array()); ?></ul>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
