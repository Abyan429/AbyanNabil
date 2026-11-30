<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Visitors\CheckInVisitorAction;
use App\Actions\Visitors\CheckOutVisitorAction;
use App\Enums\VisitorStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorPass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class SecurityController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CheckInVisitorAction $checkInVisitorAction,
        private readonly CheckOutVisitorAction $checkOutVisitorAction,
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', Visitor::class);

        return view('admin.security.index');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['nullable', 'string', 'max:255'],
            'visit_number' => ['nullable', 'string', 'max:50'],
            'action' => ['required', 'string', 'in:check_in,check_out'],
        ]);

        $token = $data['token'] ?? null;
        $visitNumber = $data['visit_number'] ?? null;

        if (blank($token) && blank($visitNumber)) {
            return redirect()->back()->withInput()->with('error', 'Masukkan token kartu atau nomor kunjungan.');
        }

        try {
            $pass = null;

            if (filled($token)) {
                $pass = VisitorPass::query()
                    ->where('token_hash', hash('sha256', $token))
                    ->firstOrFail();

                $visitor = $this->eligibleVisitors()->findOrFail($pass->visitor_id);
            } else {
                $visitor = $this->eligibleVisitors()
                    ->where('visit_number', Str::upper($visitNumber))
                    ->firstOrFail();
            }

            if ($data['action'] === 'check_in') {
                $this->authorize('checkIn', $visitor);
                $visitor = $this->checkInVisitorAction->handle($visitor, $this->actor());
                $message = 'Check-in berhasil: '.$visitor->full_name.' ('.$visitor->visit_number.').';
            } else {
                $this->authorize('checkOut', $visitor);
                $visitor = $this->checkOutVisitorAction->handle($visitor, $this->actor(), $pass ?? $visitor->pass);
                $message = 'Check-out berhasil: '.$visitor->full_name.' ('.$visitor->visit_number.').';
            }
        } catch (BusinessRuleException|ModelNotFoundException|InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->back()->with('success', $message)->with('verification_result', [
            'visit_number' => $visitor->visit_number,
            'full_name' => $visitor->full_name,
            'company' => $visitor->company,
            'purpose' => $visitor->purpose?->name,
            'host_name' => $visitor->host_name,
            'action' => $data['action'],
            'status' => $visitor->status->label(),
            'checked_in_at' => $visitor->checked_in_at?->format('d M Y H:i'),
            'checked_out_at' => $visitor->checked_out_at?->format('d M Y H:i'),
        ]);
    }

    private function eligibleVisitors(): Builder
    {
        return Visitor::query()->where(function (Builder $query): void {
            $query->whereDate('scheduled_at', today())
                ->orWhere('status', VisitorStatus::CheckedIn->value);
        });
    }

    private function actor(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
