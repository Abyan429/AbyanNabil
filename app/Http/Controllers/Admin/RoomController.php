<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoomStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Room\StoreRoomRequest;
use App\Http\Requests\Room\UpdateRoomRequest;
use App\Models\Room;
use App\Models\RoomFacility;
use App\Models\RoomImage;
use App\Models\RoomType;
use App\Support\MediaUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;

class RoomController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Room::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'room_type_id' => ['nullable', 'integer', 'exists:room_types,id'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_column(RoomStatus::cases(), 'value'))],
            'floor' => ['nullable', 'integer'],
        ]);

        $rooms = Room::query()
            ->with(['type', 'facilities', 'images'])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('room_number', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhereHas('type', fn (Builder $query): Builder => $query->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['room_type_id'] ?? null, fn (Builder $query, string $roomTypeId): Builder => $query->where('room_type_id', $roomTypeId))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['floor'] ?? null, fn (Builder $query, string $floor): Builder => $query->where('floor', $floor))
            ->orderBy('room_number')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Room::count(),
            'available' => Room::where('status', RoomStatus::Available->value)->count(),
            'occupied' => Room::where('status', RoomStatus::Occupied->value)->count(),
            'maintenance' => Room::whereIn('status', [RoomStatus::Maintenance->value, RoomStatus::Cleaning->value])->count(),
        ];

        return view('admin.rooms.index', array_merge(
            [
                'rooms' => $rooms,
                'filters' => $filters,
                'stats' => $stats,
            ],
            $this->formOptions(),
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Room::class);

        $room = new Room(['status' => RoomStatus::Available, 'capacity' => 2]);

        return view('admin.rooms.create', array_merge(
            ['room' => $room],
            $this->formOptions(),
        ));
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $this->authorize('create', Room::class);

        $data = $request->validated();

        try {
            $imagePath = MediaUpload::store($request->file('image'), 'private/rooms');

            $room = Room::create([
                'room_number' => $data['room_number'],
                'room_type_id' => $data['room_type_id'],
                'floor' => $data['floor'] ?? null,
                'capacity' => $data['capacity'],
                'price_per_night' => $data['price_per_night'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'],
            ]);

            $room->facilities()->sync($data['facilities'] ?? []);

            if ($imagePath !== null) {
                RoomImage::create([
                    'room_id' => $room->id,
                    'path' => $imagePath,
                    'is_primary' => true,
                ]);
            }
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.rooms.show', $room)->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function show(Room $room): View
    {
        $this->authorize('view', $room);

        $room->load(['type', 'facilities', 'images']);

        $reservations = $room->reservations()
            ->with('guest')
            ->latest('check_in_date')
            ->limit(10)
            ->get();

        return view('admin.rooms.show', [
            'room' => $room,
            'reservations' => $reservations,
        ]);
    }

    public function edit(Room $room): View
    {
        $this->authorize('update', $room);

        $room->load('facilities');

        return view('admin.rooms.edit', array_merge(
            ['room' => $room],
            $this->formOptions(),
        ));
    }

    public function update(UpdateRoomRequest $request, Room $room): RedirectResponse
    {
        $this->authorize('update', $room);

        $data = $request->validated();

        try {
            $imagePath = MediaUpload::store($request->file('image'), 'private/rooms');
            $primaryImage = $room->images()->where('is_primary', true)->first();

            $room->fill([
                'room_number' => $data['room_number'],
                'room_type_id' => $data['room_type_id'],
                'floor' => $data['floor'] ?? null,
                'capacity' => $data['capacity'],
                'price_per_night' => $data['price_per_night'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'],
            ])->save();

            $room->facilities()->sync($data['facilities'] ?? []);

            if ($imagePath !== null) {
                if ($primaryImage !== null) {
                    Storage::disk('local')->delete($primaryImage->path);
                    $primaryImage->delete();
                }

                RoomImage::create([
                    'room_id' => $room->id,
                    'path' => $imagePath,
                    'is_primary' => true,
                ]);
            }
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.rooms.show', $room)->with('success', 'Data kamar berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $this->authorize('delete', $room);

        foreach ($room->images as $image) {
            Storage::disk('local')->delete($image->path);
        }

        $room->facilities()->detach();
        $room->delete();

        return redirect()->route('admin.rooms.index')->with('success', 'Kamar berhasil dihapus.');
    }

    private function formOptions(): array
    {
        return [
            'roomTypes' => RoomType::query()->orderBy('name')->get(['id', 'name', 'base_price', 'max_capacity']),
            'facilities' => RoomFacility::query()->orderBy('name')->get(['id', 'name', 'icon']),
            'statuses' => collect(RoomStatus::cases())
                ->map(fn (RoomStatus $status): array => ['value' => $status->value, 'label' => $status->label()])
                ->all(),
            'floors' => Room::query()->whereNotNull('floor')->distinct()->orderBy('floor')->pluck('floor')->all(),
        ];
    }
}
