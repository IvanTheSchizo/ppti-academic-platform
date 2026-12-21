<div class="grid max-w-2xl gap-x-8 gap-y-6 md:grid-cols-2">
    <x-form.field name="batch_name" label="PPTI Batch" :required="true">
        <x-form.text-input name="batch_name" :value="old('batch_name')" placeholder="e.g. PPTI 26" maxlength="15" autocomplete="off" autofocus />
    </x-form.field>

    <x-form.field name="binus_batch_code" label="BINUS Batch">
        <x-form.text-input name="binus_batch_code" :value="old('binus_batch_code')" placeholder="e.g. Batch 12A" maxlength="15" autocomplete="off" />
    </x-form.field>
</div>
<p class="mt-2 text-body text-muted">Each batch can have both a PPTI Batch code and its corresponding BINUS Batch code (max 15 characters each).</p>
