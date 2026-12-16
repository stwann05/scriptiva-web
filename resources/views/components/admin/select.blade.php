@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null])

@php($selected = (string) old($name, $value))

<div {{ $attributes->only('class') }}>
    <label for="f-{{ $name }}" class="form-label">{{ $label }}</label>
    <select id="f-{{ $name }}" name="{{ $name }}" {{ $attributes->except('class')->merge(['class' => 'form-input']) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected($selected === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name) <p class="form-error">{{ $message }}</p> @enderror
</div>
