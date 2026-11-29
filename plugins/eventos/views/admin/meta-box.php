<div class="card space-y-5 p-6">
    <input type="hidden" name="evento_present" value="1">
    <div>
        <h3 class="card-title">Datos del evento</h3>
        <p class="mt-1 text-xs text-gray-400">Cuando la fecha pasa, el evento deja de aparecer en “Próximos eventos” y se muestra como evento anterior.</p>
    </div>
    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label class="label" for="ev-fecha">Fecha</label>
            <input id="ev-fecha" type="date" name="fecha" value="<?= $this->e($meta['fecha'] ?? '') ?>" class="input" required>
        </div>
        <div>
            <label class="label" for="ev-ini">Hora de inicio</label>
            <input id="ev-ini" type="time" name="hora_inicio" value="<?= $this->e($meta['hora_inicio'] ?? '') ?>" class="input">
        </div>
        <div>
            <label class="label" for="ev-fin">Hora de fin <span class="font-normal text-gray-400">(opcional)</span></label>
            <input id="ev-fin" type="time" name="hora_fin" value="<?= $this->e($meta['hora_fin'] ?? '') ?>" class="input">
        </div>
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="label" for="ev-lugar">Lugar</label>
            <input id="ev-lugar" type="text" name="lugar" value="<?= $this->e($meta['lugar'] ?? '') ?>" placeholder="<?= $this->e(option('address', 'Templo principal')) ?>" class="input">
            <p class="hint">Si se deja vacío, se usa la dirección de la iglesia.</p>
        </div>
        <div>
            <label class="label" for="ev-mapa">Enlace de Google Maps <span class="font-normal text-gray-400">(opcional)</span></label>
            <input id="ev-mapa" type="url" name="mapa_url" value="<?= $this->e($meta['mapa_url'] ?? '') ?>" placeholder="https://maps.google.com/…" class="input">
        </div>
    </div>
</div>
