<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reservations\CheckInGuestAction;
use App\Enums\ReservationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Reservation;
use App\Models\User;
use App\Support\MediaUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CheckInController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly CheckInGuestAction $checkInGuestAction) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Reservation::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $checkIns = CheckIn::query()
            ->with(['reservation', 'guest', 'room', 'actor'])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereHas('reservation', fn (Builder $query): Builder => $query->where('reservation_number', 'like', '%'.$search.'%'))
                        ->orWhereHas('guest', fn (Builder $query): Builder => $query->where('full_name', 'like', '%'.$search.'%'))
                        ->orWhereHas('room', fn (Builder $query): Builder => $query->where('room_number', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('checked_in_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('checked_in_at', '<=', $date))
            ->latest('checked_in_at')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => CheckIn::count(),
            'today' => CheckIn::whereDate('checked_in_at', today())->count(),
            'guests' => CheckIn::distinct('hotel_guest_id')->count('hotel_guest_id'),
        ];

        return view('admin.check-ins.index', [
            'checkIns' => $checkIns,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function create(Reservation $reservation): View|RedirectResponse
    {
        $this->authorize('checkIn', $reservation);

        if (! in_array($reservation->status, [ReservationStatus::Pending, ReservationStatus::Confirmed], true) || $reservation->checkIn()->exists()) {
            return redirect()->route('admin.reservations.show', $reservation)->with('error', 'Reservasi ini tidak dapat di-check-in.');
        }

        $reservation->load(['guest', 'room.type']);

        return view('admin.check-ins.create', ['reservation' => $reservation]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $reservation = Reservation::findOrFail($data['reservation_id']);
        $this->authorize('checkIn', $reservation);

        try {
            $proofPath = MediaUpload::store($request->file('proof'), 'private/check-ins/proofs');

            $checkIn = $this->checkInGuestAction->handle(
                $reservation,
                $this->actor(),
                ['notes' => $data['notes'] ?? null],
            );

            if ($proofPath !== null) {
                $checkIn->forceFill(['proof_path' => $proofPath])->save();
            }
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.check-ins.show', $checkIn)->with('success', 'Check-in tamu berhasil dicatat.');
    }

    public function show(CheckIn $checkIn): View
    {
        $this->authorize('view', $checkIn->reservation);

        $checkIn->load(['reservation', 'guest', 'room', 'actor']);

        return view('admin.check-ins.show', ['checkIn' => $checkIn]);
    }

    private function actor(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
