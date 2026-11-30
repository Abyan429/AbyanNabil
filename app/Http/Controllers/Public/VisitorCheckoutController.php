<?php

namespace App\Http\Controllers\Public;

use App\Actions\Visitors\CheckOutVisitorAction;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Visitor\CheckOutVisitorRequest;
use App\Models\Visitor;
use App\Models\VisitorPass;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class VisitorCheckoutController extends Controller
{
    public function __construct(private readonly CheckOutVisitorAction $checkOutVisitor) {}

    public function create(): View
    {
        return view('public.visitors.checkout');
    }

    public function store(CheckOutVisitorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $token = trim((string) ($data['token'] ?? ''));
        $visitNumber = trim((string) ($data['visit_number'] ?? ''));

        $pass = null;
        $visitor = null;

        if ($token !== '' && $visitNumber !== '') {
            $pass = VisitorPass::query()
                ->with('visitor')
                ->where('token_hash', hash('sha256', $token))
                ->first();
            $visitor = Visitor::query()->where('visit_number', $visitNumber)->first();

            if ($pass === null || $visitor === null || (int) $pass->visitor_id !== (int) $visitor->id) {
                return $this->invalidSubmission();
            }

            $visitor = $pass->visitor;
        } elseif ($token !== '') {
            $pass = VisitorPass::query()
                ->with('visitor')
                ->where('token_hash', hash('sha256', $token))
                ->first();

            if ($pass === null) {
                return $this->invalidSubmission();
            }

            $visitor = $pass->visitor;
        } else {
            $visitor = Visitor::query()
                ->with('pass')
                ->where('visit_number', $visitNumber)
                ->first();

            if ($visitor === null) {
                return $this->invalidSubmission();
            }

            $pass = $visitor->pass;
        }

        try {
            $this->checkOutVisitor->handle($visitor, Auth::user(), $pass);
        } catch (BusinessRuleException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        if ($pass !== null) {
            return redirect()->route('visitors.pass', $pass->token)
                ->with('success', 'Check-out berhasil. Terima kasih atas kunjungannya.');
        }

        return redirect()->route('visitors.checkout')
            ->with('success', 'Check-out berhasil. Terima kasih atas kunjungannya.');
    }

    private function invalidSubmission(): RedirectResponse
    {
        return redirect()->back()->withInput()
            ->with('error', 'Token kartu dan nomor kunjungan tidak ditemukan atau tidak cocok.');
    }
}
