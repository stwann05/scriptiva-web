<x-admin.layout title="Log Aktivitas">
<style>
.svlog{min-width:0;max-width:100%;color:#233657;font-size:14px}
.svlog .stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;max-width:780px}
.svlog article,.svlog .sheet{background:white;border:1px solid #dce5f2;border-radius:18px;box-shadow:0 4px 14px #23365706}
.svlog article{padding:22px;position:relative}
.svlog article span{color:#506486;font-weight:500}
.svlog article strong{display:block;font-size:32px;line-height:1.2;margin-top:14px;font-variant-numeric:tabular-nums}
.svlog article svg{position:absolute;top:22px;right:22px;color:#012fa7}
.svlog form{display:flex;align-items:end;flex-wrap:wrap;gap:12px;margin:24px 0 18px}
.svlog label{min-width:0;flex:1 1 145px;font-size:13px;font-weight:600}
.svlog label:first-child{flex:2 1 240px}
.svlog :is(input,select){display:block;width:100%;min-width:0;font:inherit;font-size:14px;font-weight:400;margin-top:6px;background:white;color:#233657;border:1px solid #c6d4e7;border-radius:10px;padding:0 10px;height:44px}
.svlog .actions{display:flex;gap:8px}
.svlog .actions>*{display:grid;place-items:center;height:44px;padding:0 19px;border-radius:10px;background:#e4ecfa;color:#233657;font-weight:600;cursor:pointer}
.svlog .actions button{background:#012fa7;color:white}
.svlog .actions>*:hover{filter:brightness(.93)}
.svlog .sheet{overflow:auto}
.svlog table{width:100%;min-width:765px;border-collapse:collapse;text-align:left}
.svlog th,.svlog td{padding:16px 14px;border-bottom:1px solid #e6ecf4}
.svlog th{background:#f7f9fd;font-size:13px;font-weight:600}
.svlog tr:last-child td{border:0}
.svlog tr:hover td{background:#f8fbff}
.svlog time{font-variant-numeric:tabular-nums;white-space:nowrap}
.svlog td:nth-child(3){overflow-wrap:anywhere;max-width:190px;font-weight:500}
.svlog .badge{display:inline-block;padding:4px 9px;font-size:11px;font-weight:600;border-radius:7px;background:#eaf1ff;color:#17419c}
.svlog .badge[data-code=LOGIN]{background:#e5f7ef;color:#096541}
.svlog .badge[data-code=LOGOUT]{background:#eef1f6;color:#495877}
.svlog .badge[data-code^=DELETE],.svlog .badge[data-code=ACCESS_DENIED]{background:#ffebed;color:#a3192a}
.svlog .pages{margin-top:16px}
@media(max-width:650px){.svlog .stats{gap:8px}.svlog article{padding:14px 10px}.svlog article span{font-size:12px}.svlog article svg{display:none}.svlog article strong{font-size:26px}.svlog label{flex-basis:44%}.svlog label:first-child,.svlog .actions{flex-basis:100%}.svlog .actions>*{flex:1}}
</style>
<div class="svlog">
    <div class="stats">
        <article><span>Total Aktivitas</span><strong>{{ number_format($logs->total(),0,',','.') }}</strong>
            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none"><path d="M2 12h5l3-8 4 16 3-8h5"/></svg>
        </article>
        <article><span>Pengguna Terlibat</span><strong>{{ number_format($people,0,',','.') }}</strong>
            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 6 0 0 1 14 0v2M16 4a4 4 0 0 1 0 8m2 2q4 1 4 7"/></svg>
        </article>
    </div>
    <form method="GET" action="{{ route('admin.activities.index') }}">
        <label>Pencarian<input name="q" type="search" maxlength="100" value="{{ request('q') }}" placeholder="Cari username atau keterangan"></label>
        <label>Pengguna<select name="actor"><option value="">Semua pengguna</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected(request()->integer('actor') === $user->id)>{{ $user->username ?? $user->name }}</option>
            @endforeach
        </select></label>
        <label>Aktivitas<select name="type"><option value="">Semua aktivitas</option>
            @foreach ($types as $code => $unused)
                <option value="{{ $code }}" @selected(request('type') === $code)>{{ $code }}</option>
            @endforeach
        </select></label>
        <label>Dari tanggal<input type="date" name="from" value="{{ request('from') }}"></label>
        <label>Sampai tanggal<input type="date" name="to" value="{{ request('to') }}"></label>
        <div class="actions"><button type="submit">Filter</button><a href="{{ route('admin.activities.index') }}">Reset</a></div>
    </form>
    <div class="sheet" role="region" aria-label="Riwayat aktivitas" tabindex="0">
        <table>
            <thead><tr><th>No.</th><th>Waktu (WIB)</th><th>Username</th><th>Aktivitas</th><th>Keterangan</th></tr></thead>
            <tbody>
            @forelse ($logs as $entry)
                <tr>
                    <td>{{ $logs->firstItem() + $loop->index }}</td>
                    <td><time>{{ $entry->time }}</time></td>
                    <td>{{ $entry->who }}</td>
                    <td><span class="badge" data-code="{{ $entry->code }}">{{ $entry->code }}</span></td>
                    <td>{{ $entry->description }}@if ($entry->target) (ID objek {{ $entry->target }})@endif.</td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada aktivitas yang sesuai dengan filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pages">{{ $logs->links() }}</div>
</div>
</x-admin.layout>