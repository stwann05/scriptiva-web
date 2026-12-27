<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Project;
use App\Models\ProjectRevision;
use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    private function visible(Request $request, Project $project): Project
    {
        return Project::visibleTo($request->user())->findOrFail($project->id);
    }

    private function staff()
    {
        return User::where('role', 'operasional')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    private function staffRule()
    {
        return Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'operasional')->where('is_active', true));
    }

    private function management(Request $request): void
    {
        abort_unless(Project::manages($request->user()), 403);
    }

    public function index(Request $request)
    {
        $query = Project::visibleTo($request->user());
        $stats = ['total' => (clone $query)->count(), 'active' => (clone $query)->whereIn('status', ['running', 'revision'])->count(),
            'overdue' => (clone $query)->where('status', '!=', 'completed')->whereDate('due_date', '<', today())->count(),
            'completed' => (clone $query)->where('status', 'completed')->count()];
        $status = $request->string('status')->toString();
        $search = $request->string('q')->trim()->limit(100)->toString();
        $projects = $query->with(['consultation', 'owner'])->withCount(['tasks', 'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done')])
            ->when(isset(Project::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('code', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%")))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.projects.index', compact('projects', 'stats'));
    }

    public function create(Request $request)
    {
        $this->management($request);
        $eligible = Consultation::whereIn('status', Project::ELIGIBLE_CLIENT_STATUSES)->whereNotIn('id', Project::select('consultation_id'))->orderBy('name');
        if ($request->filled('consultation')) {
            $eligible->whereKey($request->integer('consultation'));
        }

        return view('admin.projects.create', ['consultations' => $eligible->limit(200)->get(), 'staff' => $this->staff()]);
    }

    public function store(Request $request)
    {
        $this->management($request);
        $data = $request->validate(['consultation_id' => ['required', 'integer', 'exists:consultations,id'], 'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:4000', 'owner_id' => ['required', 'integer', $this->staffRule()], 'due_date' => 'nullable|date_format:Y-m-d']);
        $project = DB::transaction(function () use ($request, $data) {
            $client = Consultation::lockForUpdate()->findOrFail($data['consultation_id']);
            if (! in_array($client->status, Project::ELIGIBLE_CLIENT_STATUSES, true) || Project::where('consultation_id', $client->id)->exists()) {
                throw ValidationException::withMessages(['consultation_id' => 'Klien harus Sepakat atau Berjalan dan belum memiliki proyek.']);
            }
            $project = Project::create($data + ['code' => 'PRJ-'.now()->format('Ym').'-'.Str::upper(Str::random(10)), 'created_by' => $request->user()->id]);
            $project->record($request->user(), 'Proyek dibuat');

            return $project;
        });

        return redirect()->route('admin.projects.show', $project)->with('status', 'Proyek dibuat.');
    }

    public function show(Request $request, Project $project)
    {
        $project = $this->visible($request, $project)->load(['consultation', 'owner', 'tasks.assignee', 'revisions']);
        $project->loadCount(['tasks', 'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done')]);

        return view('admin.projects.show', ['project' => $project, 'staff' => Project::manages($request->user()) ? $this->staff() : collect(),
            'history' => $project->events()->latest('id')->paginate(15, ['*'], 'history')]);
    }

    public function update(Request $request, Project $project)
    {
        $this->management($request);
        $data = $request->validate(['title' => 'required|string|max:200', 'description' => 'nullable|string|max:4000',
            'owner_id' => ['required', 'integer', $this->staffRule()], 'due_date' => 'nullable|date_format:Y-m-d']);
        DB::transaction(function () use ($request, $project, $data) {
            $p = Project::lockForUpdate()->findOrFail($project->id);
            $p->update($data);
            $p->record($request->user(), 'Detail proyek diperbarui');
        });

        return back()->with('status', 'Detail proyek diperbarui.');
    }

    public function status(Request $request, Project $project)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Project::STATUSES))]]);
        DB::transaction(function () use ($request, $project, $data) {
            $p = Project::visibleTo($request->user())->lockForUpdate()->findOrFail($project->id);
            abort_unless($p->canLead($request->user()), 403);
            $allowed = match ($p->status) {
                'planned' => ['running'],'running' => ['completed'],'revision' => ['running', 'completed'],default => []
            };
            if (! in_array($data['status'], $allowed, true)) {
                throw ValidationException::withMessages(['status' => 'Transisi status tidak diizinkan. Gunakan formulir revisi untuk membuka revisi.']);
            }
            if (in_array($data['status'], ['running', 'completed'], true) && $p->revisions()->where('status', 'open')->exists()) {
                throw ValidationException::withMessages(['status' => 'Selesaikan semua revisi terlebih dahulu.']);
            }
            if ($data['status'] === 'completed' && (! $p->tasks()->exists() || $p->tasks()->where('status', '!=', 'done')->exists())) {
                throw ValidationException::withMessages(['status' => 'Semua tugas harus selesai dan minimal satu tugas diperlukan.']);
            }
            $from = $p->status;
            $p->update($data);
            $p->record($request->user(), 'Status proyek berubah', Project::STATUSES[$from].' → '.Project::STATUSES[$p->status]);
        });

        return back()->with('status', 'Status proyek diperbarui.');
    }

    public function taskStore(Request $request, Project $project)
    {
        $this->management($request);
        $data = $request->validate(['title' => 'required|string|max:200', 'description' => 'nullable|string|max:3000',
            'assignee_id' => ['required', 'integer', $this->staffRule()], 'due_date' => 'nullable|date_format:Y-m-d']);
        DB::transaction(function () use ($request, $project, $data) {
            $p = Project::lockForUpdate()->findOrFail($project->id);
            abort_if($p->status === 'completed', 409, 'Buka revisi sebelum menambah tugas.');
            $t = $p->tasks()->create($data);
            $p->record($request->user(), 'Tugas dibuat', $t->title);
        });

        return back()->with('status', 'Tugas ditambahkan.');
    }

    public function taskUpdate(Request $request, Project $project, ProjectTask $task)
    {
        $this->management($request);
        $data = $request->validate(['title' => 'required|string|max:200', 'description' => 'nullable|string|max:3000',
            'assignee_id' => ['required', 'integer', $this->staffRule()], 'due_date' => 'nullable|date_format:Y-m-d']);
        DB::transaction(function () use ($request, $project, $task, $data) {
            $p = Project::lockForUpdate()->findOrFail($project->id);
            abort_if($p->status === 'completed', 409);
            $t = $p->tasks()->findOrFail($task->id);
            $t->update($data);
            $p->record($request->user(), 'Tugas diperbarui', $t->title);
        });

        return back()->with('status', 'Tugas diperbarui.');
    }

    public function taskStatus(Request $request, Project $project, ProjectTask $task)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(ProjectTask::STATUSES))]]);
        DB::transaction(function () use ($request, $project, $task, $data) {
            $p = Project::visibleTo($request->user())->lockForUpdate()->findOrFail($project->id);
            $t = $p->tasks()->findOrFail($task->id);
            abort_unless(Project::manages($request->user()) || (int) $t->assignee_id === (int) $request->user()->id, 403);
            if (! in_array($p->status, ['running', 'revision'], true)) {
                throw ValidationException::withMessages(['status' => 'Proyek harus berjalan atau dalam revisi.']);
            }
            $from = $t->status;
            $t->update($data);
            if ($from !== $t->status) {
                $p->record($request->user(), 'Status tugas berubah', $t->title.': '.ProjectTask::STATUSES[$from].' → '.ProjectTask::STATUSES[$t->status]);
            }
        });

        return back()->with('status', 'Status tugas diperbarui.');
    }

    public function revisionStore(Request $request, Project $project)
    {
        $data = $request->validate(['description' => 'required|string|max:4000']);
        DB::transaction(function () use ($request, $project, $data) {
            $p = Project::visibleTo($request->user())->lockForUpdate()->findOrFail($project->id);
            abort_unless($p->canLead($request->user()), 403);
            if ($p->status === 'planned') {
                throw ValidationException::withMessages(['description' => 'Proyek belum berjalan.']);
            }
            if ($p->status === 'completed') {
                $this->management($request);
            }
            $p->revisions()->create($data + ['created_by' => $request->user()->id]);
            $p->update(['status' => 'revision']);
            $p->record($request->user(), 'Revisi dibuka');
        });

        return back()->with('status', 'Revisi dicatat.');
    }

    public function revisionResolve(Request $request, Project $project, ProjectRevision $revision)
    {
        DB::transaction(function () use ($request, $project, $revision) {
            $p = Project::visibleTo($request->user())->lockForUpdate()->findOrFail($project->id);
            abort_unless($p->canLead($request->user()), 403);
            $r = $p->revisions()->where('status', 'open')->findOrFail($revision->id);
            $r->update(['status' => 'resolved', 'resolved_at' => now(), 'resolved_by' => $request->user()->id]);
            $p->record($request->user(), 'Revisi diselesaikan', '#'.$r->id);
        });

        return back()->with('status', 'Revisi diselesaikan.');
    }
}
