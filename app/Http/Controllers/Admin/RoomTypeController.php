<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Room\StoreRoomTypeRequest;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomTypeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $roomTypes = RoomType::query()
            ->withCount('rooms')
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('slug', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when(isset($filters['is_active']), fn (Builder $query): Builder => $query->where(
                'is_active',
                filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN),
            ))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => RoomType::count(),
            'active' => RoomType::where('is_active', true)->count(),
            'rooms' => RoomType::withCount('rooms')->get()->sum('rooms_count'),
        ];

        return view('admin.room-types.index', [
            'roomTypes' => $roomTypes,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        return view('admin.room-types.create', ['roomType' => new RoomType(['is_active' => true])]);
    }

    public function store(StoreRoomTypeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $roomType = RoomType::create([
            'name' => $data['name'],
            'slug' => $this->resolveSlug($data['name'], $data['slug'] ?? null),
            'description' => $data['description'] ?? null,
            'base_price' => $data['base_price'],
            'max_capacity' => $data['max_capacity'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.room-types.index')->with('success', 'Tipe kamar berhasil ditambahkan.');
    }

    public function edit(RoomType $roomType): View
    {
        return view('admin.room-types.edit', ['roomType' => $roomType]);
    }

    public function update(Request $request, RoomType $roomType): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('room_types', 'slug')->ignore($roomType)],
            'description' => ['nullable', 'string', 'max:1000'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'max_capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $roomType->fill([
            'name' => $data['name'],
            'slug' => $this->resolveSlug($data['name'], $data['slug'] ?? null, $roomType->id),
            'description' => $data['description'] ?? null,
            'base_price' => $data['base_price'],
            'max_capacity' => $data['max_capacity'],
            'is_active' => $request->boolean('is_active'),
        ])->save();

        return redirect()->route('admin.room-types.index')->with('success', 'Tipe kamar berhasil diperbarui.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        if ($roomType->rooms()->exists()) {
            return redirect()->back()->with('error', 'Tipe kamar masih digunakan oleh kamar dan tidak dapat dihapus.');
        }

        $roomType->delete();

        return redirect()->route('admin.room-types.index')->with('success', 'Tipe kamar berhasil dihapus.');
    }

    private function resolveSlug(string $name, ?string $slug, ?int $ignoreId = null): string
    {
        $base = Str::slug($slug ?: $name);

        if ($base === '') {
            $base = 'tipe-kamar';
        }

        $candidate = $base;
        $counter = 2;

        while ($this->slugExists($candidate, $ignoreId)) {
            $candidate = $base.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    private function slugExists(string $slug, ?int $ignoreId): bool
    {
        $query = RoomType::withTrashed()->where('slug', $slug);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
