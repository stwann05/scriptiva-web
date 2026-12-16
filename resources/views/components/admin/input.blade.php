@props(['name', 'label', 'value' => null, 'type' => 'text', 'help' => null, 'useOld' => true])

<div {{ $attributes->only('class') }}>
    <label for="f-{{ $name }}" class="form-label">{{ $label }}</label>
    <input id="f-{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           value="{{ $useOld ? old($name, $value) : $value }}"
           {{ $attributes->except('class')->merge(['class' => 'form-input']) }}>
    @if ($help)
        <p class="mt-1 text-xs text-navy/50">{{ $help }}</p>
    @endif
    @error($name) <p class="form-error">{{ $message }}</p> @enderror
</div>
