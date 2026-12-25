<?php
/** The basic facts about a member. This is part of two pages: Create Your Profile, and My Settings. */
$form = $this->form; ?>
<input type="hidden" name="aboutQuestionsShown" value="Y">
<?= XG_FormHelper::field('fullname', xg_text('NAME') . ($this->indicateRequiredFields ? ' *' : ''), $form->text('fullName', 'id="fullname" class="textfield" required autocomplete="name" maxlength="' . User::MAX_FULL_NAME_LENGTH . '"'
        . ($this->isJoining ? ' autofocus' : '')), '', isset($this->errors['fullName'])) ?>
<?= XG_FormHelper::field('photo', xg_text('PROFILE_PHOTO'), XG_FileHelper::pictureField('photo', XG_UserHelper::getThumbnailUrl($this->_user, 128, 128), $this->_user->hasPicture()), '', isset($this->errors['photo'])) ?>
<?php
if ($this->showBirthdateFields) {
    echo XG_FormHelper::field('dob-month', xg_text('BIRTHDAY'), '<span class="datefields">' . $form->select('birthdateMonth', $this->monthOptions, false, 'id="dob-month" autocomplete="bday-month"')
            . $form->select('birthdateDay', $this->dayOptions, false, 'aria-label="' . xg_html('DAY') . '" autocomplete="bday-day"')
            . $form->select('birthdateYear', $this->yearOptions, false, 'aria-label="' . xg_html('YEAR') . '" autocomplete="bday-year"') . '</span>',
            $this->showDisplayAgeCheckbox ? XG_FormHelper::box($form->checkbox('doNotDisplayAge', 1), xg_html('DO_NOT_DISPLAY_AGE')) : '', isset($this->errors['birthdateMonth']));
} else {
    echo $form->hidden('birthdateMonth'), $form->hidden('birthdateDay'), $form->hidden('birthdateYear');
}
if (! $this->showBirthdateFields || ! $this->showDisplayAgeCheckbox) { echo $form->hidden('doNotDisplayAge'); }
if ($this->showGenderField) {
    echo XG_FormHelper::field('gender', xg_text('GENDER'), $form->select('gender', array('' => xg_html('SELECT'), 'f' => xg_html('FEMALE'), 'm' => xg_html('MALE'), 'x' => xg_html('NON_BINARY')), false, 'id="gender" autocomplete="sex"'),
            XG_FormHelper::box($form->checkbox('doNotDisplayGender', 1), xg_html('DO_NOT_DISPLAY')));
} else {
    echo $form->hidden('gender'), $form->hidden('doNotDisplayGender');
}
echo $this->showLocationField ? XG_FormHelper::field('city', xg_text('CITY_STATE'), $form->text('location', 'id="city" class="textfield" autocomplete="address-level2" maxlength="' . User::MAX_LOCATION_LENGTH . '"'), '', isset($this->errors['location'])) : $form->hidden('location');
echo $this->showCountryField ? XG_FormHelper::field('country', xg_text('COUNTRY'), $form->select('country', $this->countryOptions, false, 'id="country" autocomplete="country"')) : $form->hidden('country');
