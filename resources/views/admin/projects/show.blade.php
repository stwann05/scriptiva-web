<x-admin.layout :title="$project->title">
    <x-slot:actions><a href="{{ route('admin.projects.index') }}" class="btn-outline !py-2">Kembali</a></x-slot:actions>
    @php($manager = \App\Models\Project::manages(auth()->user()))
    @php($lead = $project->canLead(auth()->user()))
    <div class="grid gap-5 lg:grid-cols-3">
        <section class="card lg:col-span-2 space-y-3">
            <p class="text-sm text-ocean font-semibold">{{ $project->code }} · {{ \App\Models\Project::STATUSES[$project->status] }}</p>
            <h2 class="text-xl">{{ $project->title }}</h2>
            <p>Klien: {{ $project->consultation->name }} @if ($project->consultation->trashed()) (diarsipkan) @endif</p>
            <p>Penanggung jawab: {{ $project->owner?->name ?? 'Belum ditugaskan' }} · Deadline: {{ $project->due_date?->format('d/m/Y') ?? '—' }}</p>
            <p class="whitespace-pre-wrap text-sm">{{ $project->description }}</p>
            <label class="text-sm font-semibold">Progres tugas {{ $project->done_tasks_count }}/{{ $project->tasks_count }} ({{ $project->progress() }}%)</label>
            <progress class="block w-full accent-royal" max="100" value="{{ $project->progress() }}"></progress>
            @if ($manager)
                <details class="pt-3"><summary class="cursor-pointer text-ocean font-semibold">Edit detail proyek</summary>
                    <form method="POST" action="{{ route('admin.projects.update',$project) }}" class="space-y-3 mt-3">@csrf @method('PATCH')
                        <x-admin.input name="title" label="Judul" :value="$project->title" required />
                        <x-admin.textarea name="description" label="Ruang lingkup" :value="$project->description" />
                        <x-admin.select name="owner_id" label="Penanggung jawab" :value="$project->owner_id" :options="$staff->pluck('name','id')->all()" required />
                        <x-admin.input name="due_date" label="Deadline" type="date" :value="$project->due_date?->format('Y-m-d')" />
                        <button class="btn-outline">Simpan</button>
                    </form>
                </details>
            @endif
        </section>
        @if ($lead)
            <section class="card space-y-3">
                <h2>Status proyek</h2>
                @php($targets = match($project->status){'planned'=>['running'],'running'=>['completed'],'revision'=>['running','completed'],default=>[]})
                @if ($targets)
                    <form method="POST" action="{{ route('admin.projects.status',$project) }}" class="space-y-3">@csrf @method('PATCH')
                        <x-admin.select name="status" label="Tahap berikutnya" :options="array_intersect_key(\App\Models\Project::STATUSES,array_flip($targets))" />
                        <button class="btn-primary">Ubah status</button>
                    </form>
                @else <p class="text-sm text-navy/60">Proyek selesai. Manajemen dapat membuka revisi baru.</p>@endif
            </section>
        @endif
    </div>
    <section class="card mt-6">
        <h2 class="text-lg mb-4">Tugas proyek</h2>
        <div class="divide-y divide-mist/40">
            @forelse ($project->tasks as $task)
                <div class="py-4 space-y-2">
                    <div class="flex flex-wrap justify-between gap-2"><p class="font-semibold">{{ $task->title }}</p><span class="text-sm">{{ \App\Models\ProjectTask::STATUSES[$task->status] }}</span></div>
                    <p class="text-sm text-navy/60">{{ $task->assignee?->name ?? 'Belum ditugaskan' }} · {{ $task->due_date?->format('d/m/Y') ?? 'Tanpa deadline' }}</p>
                    <p class="whitespace-pre-wrap text-sm">{{ $task->description }}</p>
                    @if (in_array($project->status,['running','revision']) && ($manager || (int)$task->assignee_id===(int)auth()->id()))
                        <form method="POST" action="{{ route('admin.projects.tasks.status',[$project,$task]) }}" class="flex gap-2 items-end">@csrf @method('PATCH')
                            <label class="text-sm">Status<select name="status" class="form-input">@foreach (\App\Models\ProjectTask::STATUSES as $key=>$label)<option value="{{ $key }}" @selected($task->status===$key)>{{ $label }}</option>@endforeach</select></label>
                            <button class="btn-outline">Simpan</button>
                        </form>
                    @endif
                    @if ($manager && $project->status!=='completed')
                        <details><summary class="cursor-pointer text-ocean text-sm">Edit tugas / penugasan</summary>
                            <form method="POST" action="{{ route('admin.projects.tasks.update',[$project,$task]) }}" class="mt-2 grid gap-2 sm:grid-cols-2">@csrf @method('PATCH')
                                <x-admin.input :name="'title'" label="Judul" :value="$task->title" :use-old="false" required />
                                <x-admin.input name="due_date" label="Deadline" type="date" :value="$task->due_date?->format('Y-m-d')" :use-old="false" />
                                <x-admin.select name="assignee_id" label="Petugas" :options="$staff->pluck('name','id')->all()" :value="$task->assignee_id" required />
                                <x-admin.textarea name="description" label="Rincian" :value="$task->description" :use-old="false" rows="2" />
                                <button class="btn-outline">Simpan tugas</button>
                            </form>
                        </details>
                    @endif
                </div>
            @empty <p class="py-4 text-sm text-navy/60">Belum ada tugas.</p>@endforelse
        </div>
        @if ($manager && $project->status!=='completed')
            <form method="POST" action="{{ route('admin.projects.tasks.store',$project) }}" class="mt-5 border-t border-mist pt-4 grid gap-3 sm:grid-cols-2">@csrf
                <x-admin.input name="title" label="Tugas baru" required />
                <x-admin.select name="assignee_id" label="Petugas" :options="$staff->pluck('name','id')->all()" placeholder="Pilih" required />
                <x-admin.input name="due_date" label="Deadline" type="date" />
                <x-admin.textarea name="description" label="Rincian" rows="2" />
                <button class="btn-primary">Tambah tugas</button>
            </form>
        @endif
    </section>
    <section class="card mt-6 space-y-3">
        <h2 class="text-lg">Riwayat revisi</h2>
        @forelse ($project->revisions as $r)
            <div class="border-b border-mist/40 pb-3">
                <p class="text-xs text-navy/60">{{ $r->created_at->format('d/m/Y H:i') }} · {{ $r->status==='open'?'Terbuka':'Selesai' }}</p><p class="whitespace-pre-wrap">{{ $r->description }}</p>
                @if ($lead && $r->status==='open')
                    <form method="POST" action="{{ route('admin.projects.revisions.resolve',[$project,$r]) }}" class="mt-2">@csrf @method('PATCH')<button class="btn-outline">Selesaikan revisi</button></form>
                @endif
            </div>
        @empty <p class="text-sm text-navy/60">Belum ada revisi.</p>@endforelse
        @if ($lead && $project->status!=='planned' && ($project->status!=='completed'||$manager))
            <form method="POST" action="{{ route('admin.projects.revisions.store',$project) }}" class="space-y-3">@csrf
                <x-admin.textarea name="description" label="Revisi baru" required :use-old="false" />
                <button class="btn-primary">Catat revisi</button>
            </form>
        @endif
    </section>
    <section class="card mt-6">
        <h2 class="text-lg">Aktivitas proyek</h2>
        @foreach ($history as $event)<div class="border-b border-mist/40 py-3"><p class="font-semibold">{{ $event->event }}</p><p class="text-xs text-navy/60">{{ $event->actor_name }} · {{ $event->created_at->format('d/m/Y H:i') }}</p><p class="text-sm">{{ $event->detail }}</p></div>@endforeach
        {{ $history->links() }}
    </section>
</x-admin.layout>
