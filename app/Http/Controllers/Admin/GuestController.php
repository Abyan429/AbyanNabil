<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guest\StoreGuestRequest;
use App\Http\Requests\Guest\UpdateGuestRequest;
use App\Models\HotelGuest;
use App\Models\Reservation;
use App\Support\MediaUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;

class GuestController extends Controller
{
    private const IDENTITY_TYPES = ['KTP', 'Paspor', 'SIM', 'KITAS', 'Lainnya'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'identity_type' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $guests = HotelGuest::query()
            ->with('creator')
            ->withCount('reservations')
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('address', 'like', '%'.$search.'%')
                        ->orWhere('nationality', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['identity_type'] ?? null, fn (Builder $query, string $identityType): Builder => $query->where('identity_type', $identityType))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => HotelGuest::count(),
            'new_this_month' => HotelGuest::where('created_at', '>=', now()->startOfMonth())->count(),
            'reservations' => Reservation::count(),
        ];

        return view('admin.guests.index', [
            'guests' => $guests,
            'filters' => $filters,
            'identityTypes' => self::IDENTITY_TYPES,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        $guest = new HotelGuest(['guest_count' => 1, 'nationality' => 'Indonesia']);

        return view('admin.guests.create', [
            'guest' => $guest,
            'identityTypes' => self::IDENTITY_TYPES,
        ]);
    }

    public function store(StoreGuestRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $documentPath = MediaUpload::store($request->file('id_document'), 'private/guests/documents');

            $guest = HotelGuest::create([
                'full_name' => $data['full_name'],
                'identity_type' => $data['identity_type'],
                'identity_number' => $data['identity_number'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'nationality' => $data['nationality'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'],
                'emergency_contact_phone' => $data['emergency_contact_phone'],
                'guest_count' => $data['guest_count'],
                'notes' => $data['notes'] ?? null,
                'id_document_path' => $documentPath,
                'created_by' => $request->user()?->id,
            ]);
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.guests.show', $guest)->with('success', 'Data tamu berhasil ditambahkan.');
    }

    public function show(HotelGuest $guest): View
    {
        $guest->load('creator');

        $reservations = $guest->reservations()
            ->with('room')
            ->latest('check_in_date')
            ->limit(10)
            ->get();

        return view('admin.guests.show', [
            'guest' => $guest,
            'reservations' => $reservations,
        ]);
    }

    public function edit(HotelGuest $guest): View
    {
        return view('admin.guests.edit', [
            'guest' => $guest,
            'identityTypes' => self::IDENTITY_TYPES,
        ]);
    }

    public function update(UpdateGuestRequest $request, HotelGuest $guest): RedirectResponse
    {
        $data = $request->validated();

        try {
            $documentPath = MediaUpload::store($request->file('id_document'), 'private/guests/documents');

            if ($documentPath !== null && $guest->id_document_path !== null) {
                Storage::disk('local')->delete($guest->id_document_path);
            }

            $guest->fill([
                'full_name' => $data['full_name'] ?? $guest->full_name,
                'identity_type' => $data['identity_type'] ?? $guest->identity_type,
                'identity_number' => $data['identity_number'] ?? $guest->identity_number,
                'phone' => $data['phone'] ?? $guest->phone,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? $guest->address,
                'nationality' => $data['nationality'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? $guest->emergency_contact_name,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? $guest->emergency_contact_phone,
                'guest_count' => $data['guest_count'] ?? $guest->guest_count,
                'notes' => $data['notes'] ?? null,
                'id_document_path' => $documentPath ?? $guest->id_document_path,
            ])->save();
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.guests.show', $guest)->with('success', 'Data tamu berhasil diperbarui.');
    }

    public function destroy(HotelGuest $guest): RedirectResponse
    {
        if ($guest->id_document_path !== null) {
            Storage::disk('local')->delete($guest->id_document_path);
        }

        $guest->delete();

        return redirect()->route('admin.guests.index')->with('success', 'Data tamu berhasil dihapus.');
    }
}
