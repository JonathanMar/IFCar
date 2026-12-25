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

/**
 * Lista curta de opções: no telefone, é mais rápida que digitar ou abrir um calendário.
 *
 * @param array<int|string, string> $options
 */
$escolha = static function (string $name, string $label, array $options, string $current, array $errors = []): void { ?>
    <div class="field">
        <label for="<?= e($name) ?>"><?= e($label) ?></label>
        <select id="<?= e($name) ?>" name="<?= e($name) ?>"<?= isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . e($name) . '-erro"' : '' ?>>
            <?php foreach ($options as $value => $text): ?><option value="<?= e($value) ?>"<?= (string) $value === $current ? ' selected' : '' ?>><?= e($text) ?></option><?php endforeach ?>
        </select>
        <?php if (isset($errors[$name])): ?><p class="error" id="<?= e($name) ?>-erro"><?= e($errors[$name]) ?></p><?php endif ?>
    </div>
<?php };

/** Lista de pontos do campus e da cidade. */
$lugar = static function (string $name, string $label, string $current, array $errors = [], string $empty = 'Escolha o ponto', bool $required = false): void { ?>
    <div class="field">
        <label for="<?= e($name) ?>"><?= e($label) ?></label>
        <select id="<?= e($name) ?>" name="<?= e($name) ?>"<?= $required ? ' required' : '' ?><?= isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . e($name) . '-erro"' : '' ?>>
            <option value=""><?= e($empty) ?></option>
            <?php foreach (IFCar\Domain\Places::groups() as $group => $places): ?>
            <optgroup label="<?= e($group) ?>">
                <?php foreach ($places as $place): ?><option<?= $place === $current ? ' selected' : '' ?>><?= e($place) ?></option><?php endforeach ?>
            </optgroup>
            <?php endforeach ?>
        </select>
        <?php if (isset($errors[$name])): ?><p class="error" id="<?= e($name) ?>-erro"><?= e($errors[$name]) ?></p><?php endif ?>
    </div>
<?php };
