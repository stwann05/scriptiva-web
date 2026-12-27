<x-admin.layout title="Proyek">
    <x-slot:actions>
        @if (\App\Models\Project::manages(auth()->user()))
            <a class="btn-primary !py-2" href="{{ route('admin.projects.create') }}">Buat proyek</a>
        @endif
    </x-slot:actions>
    <div class="grid gap-3 sm:grid-cols-4">
        @foreach (['total'=>'Total proyek','active'=>'Berjalan / revisi','overdue'=>'Lewat tenggat','completed'=>'Selesai'] as $key=>$label)
            <div class="card !p-4"><p class="text-sm text-navy/60">{{ $label }}</p><p class="mt-2 text-3xl font-bold">{{ $stats[$key] }}</p></div>
        @endforeach
    </div>
    <form class="mt-6 flex flex-wrap items-end gap-3" method="GET">
        <x-admin.input name="q" label="Cari proyek" :value="request('q')" placeholder="Kode atau judul" />
        <x-admin.select name="status" label="Status" :value="request('status')" :options="\App\Models\Project::STATUSES" placeholder="Semua" />
        <button class="btn-outline">Filter</button>
    </form>
    <div class="card mt-6 !p-0 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-mist-50"><tr>@foreach (['Proyek','Klien','Penanggung jawab','Deadline','Status','Progres'] as $label)<th class="p-4">{{ $label }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-mist/40">
                @forelse ($projects as $p)
                    <tr>
                        <td class="p-4"><a class="font-semibold text-royal" href="{{ route('admin.projects.show',$p) }}">{{ $p->title }}</a><p class="text-xs text-navy/60">{{ $p->code }}</p></td>
                        <td class="p-4">{{ $p->consultation->name }}</td>
                        <td class="p-4">{{ $p->owner?->name ?? 'Belum ditugaskan' }}</td>
                        <td class="p-4">{{ $p->due_date?->format('d/m/Y') ?? '—' }}</td>
                        <td class="p-4">{{ \App\Models\Project::STATUSES[$p->status] }}</td>
                        <td class="p-4"><progress class="w-20 accent-royal" max="100" value="{{ $p->progress() }}"></progress> {{ $p->progress() }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-8 text-center text-navy/60">Belum ada proyek.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $projects->links() }}</div>
</x-admin.layout>
