<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reservations\CancelReservationAction;
use App\Actions\Reservations\CreateReservationAction;
use App\Actions\Reservations\UpdateReservationAction;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReservationRequest;
use App\Http\Requests\Admin\UpdateReservationRequest;
use App\Models\HotelGuest;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class ReservationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CreateReservationAction $createReservationAction,
        private readonly UpdateReservationAction $updateReservationAction,
        private readonly CancelReservationAction $cancelReservationAction,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Reservation::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_column(ReservationStatus::cases(), 'value'))],
            'payment_status' => ['nullable', 'string', 'in:'.implode(',', array_column(PaymentStatus::cases(), 'value'))],
            'hotel_guest_id' => ['nullable', 'integer', 'exists:hotel_guests,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $reservations = Reservation::query()
            ->with(['guest', 'room.type'])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reservation_number', 'like', '%'.$search.'%')
                        ->orWhereHas('guest', fn (Builder $query): Builder => $query->where('full_name', 'like', '%'.$search.'%'))
                        ->orWhereHas('room', fn (Builder $query): Builder => $query->where('room_number', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn (Builder $query, string $paymentStatus): Builder => $query->where('payment_status', $paymentStatus))
            ->when($filters['hotel_guest_id'] ?? null, fn (Builder $query, string $guestId): Builder => $query->where('hotel_guest_id', $guestId))
            ->when($filters['room_id'] ?? null, fn (Builder $query, string $roomId): Builder => $query->where('room_id', $roomId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('check_in_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('check_in_date', '<=', $date))
            ->latest('check_in_date')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Reservation::count(),
            'confirmed' => Reservation::where('status', ReservationStatus::Confirmed->value)->count(),
            'checked_in' => Reservation::where('status', ReservationStatus::CheckedIn->value)->count(),
            'revenue' => (float) Reservation::whereNotIn('status', [ReservationStatus::Cancelled->value])->sum('total_amount'),
        ];

        return view('admin.reservations.index', array_merge(
            [
                'reservations' => $reservations,
                'filters' => $filters,
                'stats' => $stats,
            ],
            $this->formOptions(),
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Reservation::class);

        $reservation = new Reservation([
            'check_in_date' => today(),
            'check_out_date' => today()->addDay(),
            'guest_count' => 1,
        ]);

        return view('admin.reservations.create', array_merge(
            ['reservation' => $reservation],
            $this->formOptions(),
        ));
    }

    public function store(StoreReservationRequest $request): RedirectResponse
    {
        $this->authorize('create', Reservation::class);

        try {
            $reservation = $this->createReservationAction->handle($request->validated(), $this->actor());
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.reservations.show', $reservation)->with('success', 'Reservasi berhasil dibuat.');
    }

    public function show(Reservation $reservation): View
    {
        $this->authorize('view', $reservation);

        $reservation->load([
            'guest',
            'room.type',
            'creator',
            'checkIn.actor',
            'checkOut.actor',
            'payments',
            'additionalGuests.guest',
        ]);

        return view('admin.reservations.show', [
            'reservation' => $reservation,
            'statuses' => $this->statusOptions(),
        ]);
    }

    public function edit(Reservation $reservation): View
    {
        $this->authorize('update', $reservation);

        return view('admin.reservations.edit', array_merge(
            ['reservation' => $reservation],
            $this->formOptions(),
        ));
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('update', $reservation);

        try {
            $this->updateReservationAction->handle($reservation, $request->validated(), $this->actor());
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.reservations.show', $reservation)->with('success', 'Reservasi berhasil diperbarui.');
    }

    public function cancel(Reservation $reservation): RedirectResponse
    {
        $this->authorize('cancel', $reservation);

        try {
            $this->cancelReservationAction->handle($reservation, $this->actor());
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.reservations.show', $reservation)->with('success', 'Reservasi berhasil dibatalkan.');
    }

    public function destroy(Reservation $reservation): RedirectResponse
    {
        $this->authorize('update', $reservation);

        if (in_array($reservation->status, [ReservationStatus::CheckedIn, ReservationStatus::CheckedOut], true)) {
            return redirect()->back()->with('error', 'Reservasi yang sudah diproses tidak dapat dihapus.');
        }

        $reservation->delete();

        return redirect()->route('admin.reservations.index')->with('success', 'Reservasi berhasil dihapus.');
    }

    private function actor(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    private function formOptions(): array
    {
        return [
            'guests' => HotelGuest::query()->orderBy('full_name')->get(['id', 'full_name', 'phone']),
            'rooms' => Room::query()->with('type:id,name')->orderBy('room_number')->get(),
            'statuses' => $this->statusOptions(),
            'paymentStatuses' => collect(PaymentStatus::cases())
                ->map(fn (PaymentStatus $status): array => ['value' => $status->value, 'label' => $status->label()])
                ->all(),
        ];
    }

    private function statusOptions(): array
    {
        return collect(ReservationStatus::cases())
            ->map(fn (ReservationStatus $status): array => ['value' => $status->value, 'label' => $status->label()])
            ->all();
    }
}
