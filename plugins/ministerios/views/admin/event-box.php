<div class="card space-y-3 p-6">
    <input type="hidden" name="ministerio_present" value="1">
    <div>
        <h3 class="card-title">Ministerio</h3>
        <p class="mt-1 text-xs text-gray-400">Si eliges un ministerio, el evento también aparece en “Próximos eventos” de la página de ese ministerio.</p>
    </div>
    <select name="ministerio_id" class="input sm:max-w-sm">
        <option value="0">— Ninguno (evento general) —</option>
        <?php foreach ($ministries as $id => $title): ?>
            <option value="<?= (int) $id ?>" <?= $current === (int) $id ? 'selected' : '' ?>><?= $this->e($title) ?></option>
        <?php endforeach; ?>
    </select>
</div>
