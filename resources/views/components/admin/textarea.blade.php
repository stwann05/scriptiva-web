@props(['name', 'label', 'value' => null, 'rows' => 4, 'help' => null, 'useOld' => true])

<div {{ $attributes->only('class') }}>
    <label for="f-{{ $name }}" class="form-label">{{ $label }}</label>
    <textarea id="f-{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
              {{ $attributes->except('class')->merge(['class' => 'form-input']) }}>{{ $useOld ? old($name, $value) : $value }}</textarea>
    @if ($help)
        <p class="mt-1 text-xs text-navy/50">{{ $help }}</p>
    @endif
    @error($name) <p class="form-error">{{ $message }}</p> @enderror
</div>
