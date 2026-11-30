<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Visitors\CheckInVisitorAction;
use App\Actions\Visitors\CheckOutVisitorAction;
use App\Enums\UserRole;
use App\Enums\VisitorStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Visitor\StoreVisitorRequest;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorPurpose;
use App\Support\MediaUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class VisitorController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CheckInVisitorAction $checkInVisitorAction,
        private readonly CheckOutVisitorAction $checkOutVisitorAction,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Visitor::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'in:pending,checked_in,checked_out,cancelled'],
            'purpose_id' => ['nullable', 'integer', 'exists:visitor_purposes,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $visitors = Visitor::query()
            ->with(['purpose', 'host'])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('visit_number', 'like', '%'.$search.'%')
                        ->orWhere('full_name', 'like', '%'.$search.'%')
                        ->orWhere('company', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['purpose_id'] ?? null, fn (Builder $query, string $purposeId): Builder => $query->where('purpose_id', $purposeId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('scheduled_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('scheduled_at', '<=', $date))
            ->latest('scheduled_at')
            ->paginate(15)
            ->withQueryString();

        $purposes = VisitorPurpose::query()->orderBy('name')->get(['id', 'name']);

        $statuses = collect(VisitorStatus::cases())
            ->map(fn (VisitorStatus $status): array => ['value' => $status->value, 'label' => $status->label()])
            ->all();

        return view('admin.visitors.index', compact('visitors', 'filters', 'purposes', 'statuses'));
    }

    public function create(): View
    {
        $this->authorize('create', Visitor::class);

        $visitor = new Visitor(['scheduled_at' => now(), 'status' => VisitorStatus::Pending]);

        return view('admin.visitors.create', array_merge(
            ['visitor' => $visitor],
            $this->formOptions(),
        ));
    }

    public function store(StoreVisitorRequest $request): RedirectResponse
    {
        $this->authorize('create', Visitor::class);

        try {
            $schedule = $request->validate([
                'scheduled_at' => ['nullable', 'date'],
            ]);

            $data = $request->validated();

            $photoPath = MediaUpload::store($request->file('photo') ?? $request->input('photo_data'), 'private/visitors/photos');
            $signaturePath = MediaUpload::store($request->file('signature') ?? $request->input('signature_data'), 'private/visitors/signatures');

            $visitor = Visitor::create([
                'visit_number' => $this->generateVisitNumber(),
                'full_name' => $data['full_name'],
                'company' => $data['company'] ?? null,
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'purpose_id' => $data['purpose_id'],
                'host_name' => $data['host_name'],
                'host_user_id' => $data['host_user_id'] ?? null,
                'scheduled_at' => $schedule['scheduled_at'] ?? now(),
                'status' => VisitorStatus::Pending,
                'photo_path' => $photoPath,
                'signature_path' => $signaturePath,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()?->id,
            ]);
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.visitors.show', $visitor)->with('success', 'Pengunjung berhasil ditambahkan.');
    }

    public function show(Visitor $visitor): View
    {
        $this->authorize('view', $visitor);

        $visitor->load(['purpose', 'host', 'creator', 'pass', 'logs.actor']);
        $logs = $visitor->logs->sortByDesc('created_at');

        return view('admin.visitors.show', compact('visitor', 'logs'));
    }

    public function edit(Visitor $visitor): View
    {
        $this->authorize('update', $visitor);

        return view('admin.visitors.edit', array_merge(
            ['visitor' => $visitor],
            $this->formOptions(),
        ));
    }

    public function update(Request $request, Visitor $visitor): RedirectResponse
    {
        $this->authorize('update', $visitor);

        try {
            $data = $request->validate([
                'full_name' => ['required', 'string', 'max:150'],
                'company' => ['nullable', 'string', 'max:150'],
                'phone' => ['required', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:150'],
                'purpose_id' => ['required', 'integer', 'exists:visitor_purposes,id'],
                'host_name' => ['required', 'string', 'max:150'],
                'host_user_id' => ['nullable', 'integer', 'exists:users,id'],
                'scheduled_at' => ['nullable', 'date'],
                'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'photo_data' => ['nullable', 'string', 'max:5000000'],
                'signature' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'signature_data' => ['nullable', 'string', 'max:2000000'],
                'notes' => ['nullable', 'string', 'max:1000'],
            ]);

            $photoPath = MediaUpload::store($request->file('photo') ?? $request->input('photo_data'), 'private/visitors/photos');
            $signaturePath = MediaUpload::store($request->file('signature') ?? $request->input('signature_data'), 'private/visitors/signatures');

            if ($photoPath !== null && $visitor->photo_path !== null) {
                Storage::disk('local')->delete($visitor->photo_path);
            }

            if ($signaturePath !== null && $visitor->signature_path !== null) {
                Storage::disk('local')->delete($visitor->signature_path);
            }

            $visitor->fill([
                'full_name' => $data['full_name'],
                'company' => $data['company'] ?? null,
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'purpose_id' => $data['purpose_id'],
                'host_name' => $data['host_name'],
                'host_user_id' => $data['host_user_id'] ?? null,
                'scheduled_at' => $data['scheduled_at'] ?? $visitor->scheduled_at,
                'photo_path' => $photoPath ?? $visitor->photo_path,
                'signature_path' => $signaturePath ?? $visitor->signature_path,
                'notes' => $data['notes'] ?? null,
            ])->save();
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.visitors.show', $visitor)->with('success', 'Data pengunjung berhasil diperbarui.');
    }

    public function destroy(Visitor $visitor): RedirectResponse
    {
        $this->authorize('delete', $visitor);

        $visitor->delete();

        return redirect()->route('admin.visitors.index')->with('success', 'Pengunjung berhasil dihapus.');
    }

    public function checkIn(Visitor $visitor): RedirectResponse
    {
        $this->authorize('checkIn', $visitor);

        try {
            $this->checkInVisitorAction->handle($visitor, $this->actor());
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->back()->with('success', 'Check-in berhasil untuk '.$visitor->full_name.'.');
    }

    public function checkOut(Visitor $visitor): RedirectResponse
    {
        $this->authorize('checkOut', $visitor);

        try {
            $this->checkOutVisitorAction->handle($visitor, $this->actor(), $visitor->pass);
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->back()->with('success', 'Check-out berhasil untuk '.$visitor->full_name.'.');
    }

    private function actor(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    private function formOptions(): array
    {
        return [
            'purposes' => VisitorPurpose::query()->orderBy('name')->get(['id', 'name']),
            'hosts' => User::query()
                ->whereIn('role', UserRole::staffValues())
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }

    private function generateVisitNumber(): string
    {
        do {
            $visitNumber = 'VIS-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Visitor::withTrashed()->where('visit_number', $visitNumber)->exists());

        return $visitNumber;
    }
}
