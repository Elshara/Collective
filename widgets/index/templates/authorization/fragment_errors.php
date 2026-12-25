<?php
/**
 * Says what is wrong with the fields of a form.
 *
 * @param $heading string  HTML
 * @param $errors array  HTML error messages
 */
if ($errors) { ?>
    <div class="errordesc" role="alert">
        <h4><?= $heading ?></h4>
        <ul class="last-child">
            <?php
            foreach ($errors as $error) { ?>
                <li><?= $error ?></li>
            <?php
            } ?>
        </ul>
    </div>
<?php
} ?>
