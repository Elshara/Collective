<?php
/** The questions of the network. This is part of two pages: Create Your Profile, and My Settings. */
foreach ($this->questions as $question) {
    $name = Profiles_ProfileQuestionFormHelper::fieldName($question);
    $label = $question['question_title'] . (empty($question['required']) ? '' : ' *');
    $help = empty($question['private']) ? '' : '<span class="private">' . xg_html('PRIVATE') . '</span>';
    $attributes = 'id="' . $name . '" class="textfield"' . (empty($question['required']) ? '' : ' required')
            . (isset(Profiles_ProfileQuestionFormHelper::MAX_LENGTH[$question['answer_type']]) ? ' maxlength="' . Profiles_ProfileQuestionFormHelper::MAX_LENGTH[$question['answer_type']] . '"' : '');
    $choices = Profiles_ProfileQuestionFormHelper::choices($question);
    if ($question['answer_type'] == 'select' && ! empty($question['answer_multiple'])) { ?>
        <fieldset class="xg_field<?= isset($this->errors[$name]) ? ' error' : '' ?>">
            <legend><?= xnhtmlentities($label) ?></legend>
            <?php foreach ($choices as $choice) { echo XG_FormHelper::box($this->form->checkbox($name . '[]', $choice), xnhtmlentities($choice)); } ?>
            <?= $help ? "<small>$help</small>" : '' ?>
        </fieldset>
    <?php
        continue;
    }
    switch ($question['answer_type']) {
        case 'select': $field = $this->form->select($name, array('' => xg_html('SELECT')) + array_combine($choices, array_map('xnhtmlentities', $choices)), false, $attributes); break;
        case 'textarea': $field = $this->form->textarea($name, "rows=\"5\" $attributes"); break;
        case 'date': $field = $this->form->text($name, "type=\"date\" $attributes"); break;
        case 'url': $field = $this->form->text($name, "inputmode=\"url\" autocapitalize=\"none\" spellcheck=\"false\" placeholder=\"https://\" $attributes"); break;
        default: $field = $this->form->text($name, $attributes);
    }
    echo XG_FormHelper::field($name, $label, $field, $help, isset($this->errors[$name]));
} ?>
