<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePurposeRequest;
use App\Models\Visitor;
use App\Models\VisitorPurpose;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PurposeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $purposes = VisitorPurpose::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $activeCount = VisitorPurpose::query()->where('is_active', true)->count();
        $inactiveCount = VisitorPurpose::query()->where('is_active', false)->count();

        return view('admin.purposes.index', compact('purposes', 'filters', 'activeCount', 'inactiveCount'));
    }

    public function create(): View
    {
        $purpose = new VisitorPurpose(['is_active' => true]);

        return view('admin.purposes.create', compact('purpose'));
    }

    public function store(StorePurposeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $purpose = VisitorPurpose::create([
            'name' => $data['name'],
            'slug' => $this->resolveSlug($data['slug'] ?? null, $data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return redirect()->route('admin.purposes.index')->with('success', 'Keperluan kunjungan berhasil ditambahkan.');
    }

    public function edit(VisitorPurpose $purpose): View
    {
        return view('admin.purposes.edit', compact('purpose'));
    }

    public function update(StorePurposeRequest $request, VisitorPurpose $purpose): RedirectResponse
    {
        $data = $request->validated();
        $slug = $data['slug'] ?? $purpose->slug;

        if ($slug !== $purpose->slug) {
            $slug = $this->resolveSlug($slug, $data['name'], $purpose->id);
        }

        $purpose->fill([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ])->save();

        return redirect()->route('admin.purposes.index')->with('success', 'Keperluan kunjungan berhasil diperbarui.');
    }

    public function destroy(VisitorPurpose $purpose): RedirectResponse
    {
        if (Visitor::withTrashed()->where('purpose_id', $purpose->id)->exists()) {
            return redirect()->back()->with('error', 'Keperluan masih digunakan oleh data pengunjung.');
        }

        $purpose->delete();

        return redirect()->route('admin.purposes.index')->with('success', 'Keperluan kunjungan berhasil dihapus.');
    }

    private function resolveSlug(?string $slug, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($slug ?? $name);

        if ($base === '') {
            $base = 'keperluan';
        }

        $candidate = $base;
        $suffix = 2;

        while ($this->slugExists($candidate, $ignoreId)) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function slugExists(string $slug, ?int $ignoreId): bool
    {
        $query = VisitorPurpose::query()->where('slug', $slug);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
