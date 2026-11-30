<?php

namespace App\Http\Controllers\Public;

use App\Enums\VisitorStatus;
use App\Http\Controllers\Controller;
use App\Models\VisitorPass;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;

class VisitorPassController extends Controller
{
    public function show(string $token): View|RedirectResponse
    {
        return $this->renderPass($token, false);
    }

    public function print(string $token): View|RedirectResponse
    {
        return $this->renderPass($token, true);
    }

    private function renderPass(string $token, bool $print): View|RedirectResponse
    {
        try {
            $pass = VisitorPass::query()
                ->with(['visitor.purpose', 'visitor.host'])
                ->where('token_hash', hash('sha256', $token))
                ->firstOrFail();
        } catch (ModelNotFoundException) {
            return redirect()->route('home')
                ->with('error', 'Kartu kunjungan tidak ditemukan atau tautan sudah tidak berlaku.');
        }

        $visitor = $pass->visitor;

        $statusTone = match ($visitor->status) {
            VisitorStatus::Pending => 'warning',
            VisitorStatus::CheckedIn => 'success',
            VisitorStatus::CheckedOut => 'neutral',
            VisitorStatus::Cancelled => 'danger',
        };

        return view('public.visitors.pass', [
            'pass' => $pass,
            'visitor' => $visitor,
            'token' => $token,
            'isExpired' => $pass->expires_at?->isPast() ?? false,
            'statusTone' => $statusTone,
            'print' => $print,
        ]);
    }
}
