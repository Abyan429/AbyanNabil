<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFacilityRequest;
use App\Models\Room;
use App\Models\RoomFacility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
        ]);

        $facilities = RoomFacility::query()
            ->withCount('rooms')
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhere('icon', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => RoomFacility::count(),
            'rooms' => Room::count(),
            'assigned' => RoomFacility::has('rooms')->count(),
        ];

        return view('admin.facilities.index', [
            'facilities' => $facilities,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        return view('admin.facilities.create', ['facility' => new RoomFacility]);
    }

    public function store(StoreFacilityRequest $request): RedirectResponse
    {
        $data = $request->validated();

        RoomFacility::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
        ]);

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function edit(RoomFacility $facility): View
    {
        return view('admin.facilities.edit', ['facility' => $facility]);
    }

    public function update(Request $request, RoomFacility $facility): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('room_facilities', 'name')->ignore($facility)],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:100'],
        ]);

        $facility->fill([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
        ])->save();

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas berhasil diperbarui.');
    }

    public function destroy(RoomFacility $facility): RedirectResponse
    {
        $facility->rooms()->detach();
        $facility->delete();

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas berhasil dihapus.');
    }
}
