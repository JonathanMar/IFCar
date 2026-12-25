<?php
/** Campo com rótulo, dica e erro ligados por aria-describedby. */
$campo = static function (string $name, string $label, array $old, array $errors, array $attrs = [], string $hint = ''): void {
    $attrs += ['type' => 'text'];
    $describedBy = trim(($hint !== '' ? "$name-dica " : '') . (isset($errors[$name]) ? "$name-erro" : ''));
    ?>
    <div class="field">
        <label for="<?= e($name) ?>"><?= e($label) ?></label>
        <?php if ($hint !== ''): ?><p class="hint" id="<?= e($name) ?>-dica"><?= e($hint) ?></p><?php endif ?>
        <input id="<?= e($name) ?>" name="<?= e($name) ?>"<?php if ($attrs['type'] !== 'password'): ?> value="<?= e($old[$name] ?? '') ?>"<?php endif ?>
            <?php foreach ($attrs as $key => $value): ?> <?= e($key) ?><?= $value === true ? '' : '="' . e($value) . '"' ?><?php endforeach ?>
            <?= $describedBy !== '' ? 'aria-describedby="' . e($describedBy) . '"' : '' ?><?= isset($errors[$name]) ? ' aria-invalid="true"' : '' ?>>
        <?php if (isset($errors[$name])): ?><p class="error" id="<?= e($name) ?>-erro"><?= e($errors[$name]) ?></p><?php endif ?>
    </div>
    <?php
};
