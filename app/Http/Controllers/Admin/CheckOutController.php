<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reservations\CheckOutGuestAction;
use App\Enums\ReservationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\CheckOut;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CheckOutController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly CheckOutGuestAction $checkOutGuestAction) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Reservation::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $checkOuts = CheckOut::query()
            ->with(['reservation', 'guest', 'room', 'actor'])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereHas('reservation', fn (Builder $query): Builder => $query->where('reservation_number', 'like', '%'.$search.'%'))
                        ->orWhereHas('guest', fn (Builder $query): Builder => $query->where('full_name', 'like', '%'.$search.'%'))
                        ->orWhereHas('room', fn (Builder $query): Builder => $query->where('room_number', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('checked_out_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('checked_out_at', '<=', $date))
            ->latest('checked_out_at')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => CheckOut::count(),
            'today' => CheckOut::whereDate('checked_out_at', today())->count(),
            'amount' => (float) CheckOut::sum('total_amount'),
        ];

        return view('admin.check-outs.index', [
            'checkOuts' => $checkOuts,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function create(Reservation $reservation): View|RedirectResponse
    {
        $this->authorize('checkOut', $reservation);

        if ($reservation->status !== ReservationStatus::CheckedIn || $reservation->checkOut()->exists()) {
            return redirect()->route('admin.reservations.show', $reservation)->with('error', 'Reservasi ini tidak dapat di-check-out.');
        }

        $reservation->load(['guest', 'room.type', 'payments']);

        return view('admin.check-outs.create', ['reservation' => $reservation]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $reservation = Reservation::findOrFail($data['reservation_id']);
        $this->authorize('checkOut', $reservation);

        try {
            $checkOut = $this->checkOutGuestAction->handle(
                $reservation,
                $this->actor(),
                ['notes' => $data['notes'] ?? null],
            );
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.check-outs.show', $checkOut)->with('success', 'Check-out tamu berhasil dicatat.');
    }

    public function show(CheckOut $checkOut): View
    {
        $this->authorize('view', $checkOut->reservation);

        $checkOut->load(['reservation', 'guest', 'room', 'actor']);

        return view('admin.check-outs.show', [
            'checkOut' => $checkOut,
            'payments' => $checkOut->reservation->payments()->latest()->get(),
        ]);
    }

    private function actor(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
