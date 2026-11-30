<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Reservations\CheckInGuestAction;
use App\Actions\Reservations\CheckOutGuestAction;
use App\Enums\ReservationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\HotelGuest;
use App\Models\Reservation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function __construct(
        private readonly CheckInGuestAction $checkInGuest,
        private readonly CheckOutGuestAction $checkOutGuest,
    ) {}

    public function index(): View
    {
        $guest = HotelGuest::where('user_id', auth()->id())->first();
        $query = $this->guestReservations();

        $stats = [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->active()->count(),
            'checkedIn' => (clone $query)->where('status', ReservationStatus::CheckedIn->value)->count(),
            'completed' => (clone $query)->where('status', ReservationStatus::CheckedOut->value)->count(),
        ];

        $activeReservations = (clone $query)
            ->active()
            ->with(['room', 'guest'])
            ->latest('check_in_date')
            ->limit(5)
            ->get();

        return view('portal.index', [
            'guest' => $guest,
            'stats' => $stats,
            'activeReservations' => $activeReservations,
            'activeReservation' => $activeReservations->first(),
        ]);
    }

    public function reservations(Request $request): View
    {
        $statusFilter = ReservationStatus::tryFrom($request->string('status')->toString());
        $search = trim($request->string('q')->toString());

        $query = $this->guestReservations()->with(['room', 'guest'])->latest('check_in_date');

        if ($statusFilter !== null) {
            $query->where('status', $statusFilter->value);
        }

        if ($search !== '') {
            $query->where('reservation_number', 'like', '%'.addcslashes($search, '%_\\').'%');
        }

        return view('portal.reservations.index', [
            'reservations' => $query->paginate(10)->withQueryString(),
            'statuses' => $this->statusOptions(),
            'statusFilter' => $statusFilter?->value,
            'search' => $search,
        ]);
    }

    public function showReservation(Reservation $reservation): View
    {
        return view('portal.reservations.show', [
            'reservation' => $this->ownedReservation($reservation),
        ]);
    }

    public function checkIn(Request $request, Reservation $reservation): RedirectResponse
    {
        $reservation = $this->ownedReservation($reservation);
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->checkInGuest->handle($reservation, auth()->user(), $validated);
        } catch (BusinessRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Check-in berhasil.');
    }

    public function checkOut(Request $request, Reservation $reservation): RedirectResponse
    {
        $reservation = $this->ownedReservation($reservation);
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->checkOutGuest->handle($reservation, auth()->user(), $validated);
        } catch (BusinessRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Check-out berhasil.');
    }

    private function guestReservations(): Builder
    {
        return Reservation::whereIn('hotel_guest_id', $this->guestIds());
    }

    private function guestIds(): array
    {
        $userId = auth()->id();

        if ($userId === null) {
            return [];
        }

        return HotelGuest::where('user_id', $userId)->pluck('id')->all();
    }

    private function ownedReservation(Reservation $reservation): Reservation
    {
        if (! in_array($reservation->hotel_guest_id, $this->guestIds(), true)) {
            abort(403);
        }

        return $reservation->loadMissing(['guest', 'room.type', 'checkIn', 'checkOut', 'payments']);
    }

    private function statusOptions(): array
    {
        $options = [];

        foreach (ReservationStatus::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }
}
