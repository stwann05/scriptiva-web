@props(['name', 'label', 'checked' => false, 'help' => null, 'useOld' => true])

@php($isChecked = $useOld && session()->hasOldInput() ? (bool) old($name) : (bool) $checked)

<label {{ $attributes->merge(['class' => 'flex items-start gap-3 text-sm']) }}>
    <input type="checkbox" name="{{ $name }}" value="1" @checked($isChecked) class="mt-0.5 size-4 rounded border-mist text-royal">
    <span>
        <span class="font-medium">{{ $label }}</span>
        @if ($help)
            <span class="block text-xs text-navy/50">{{ $help }}</span>
        @endif
    </span>
</label>
