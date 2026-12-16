@props(['action', 'confirm' => 'Yakin ingin menghapus data ini?', 'label' => 'Hapus'])

<form method="POST" action="{{ $action }}" onsubmit="return confirm(@js($confirm))" {{ $attributes->only('class') }}>
    @csrf
    @method('DELETE')
    <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-800">{{ $label }}</button>
</form>
