<?php

namespace App\Http\Controllers\Public;

use App\Actions\Visitors\RegisterVisitorAction;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Visitor\StoreVisitorRequest;
use App\Models\User;
use App\Models\VisitorPurpose;
use App\Support\MediaUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class VisitorRegistrationController extends Controller
{
    public function __construct(private readonly RegisterVisitorAction $registerVisitor) {}

    public function create(): View
    {
        $purposes = Schema::hasTable('visitor_purposes')
            ? VisitorPurpose::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $hosts = Schema::hasTable('users')
            ? User::query()
                ->whereIn('role', UserRole::staffValues())
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(50)
                ->get(['id', 'name', 'email'])
            : collect();

        return view('public.visitors.create', ['purposes' => $purposes, 'hosts' => $hosts]);
    }

    public function store(StoreVisitorRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $photoPath = MediaUpload::store($data['photo'] ?? null, 'private/visitors/photos')
                ?? MediaUpload::store($data['photo_data'] ?? null, 'private/visitors/photos');

            $signaturePath = MediaUpload::store($data['signature'] ?? null, 'private/visitors/signatures')
                ?? MediaUpload::store($data['signature_data'] ?? null, 'private/visitors/signatures');

            $result = $this->registerVisitor->handle([
                'full_name' => $data['full_name'],
                'company' => $data['company'] ?? null,
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'purpose_id' => $data['purpose_id'],
                'host_name' => $data['host_name'],
                'host_user_id' => $data['host_user_id'] ?? null,
                'host_email' => $data['host_email'] ?? null,
                'host_phone' => $data['host_phone'] ?? null,
                'photo_path' => $photoPath,
                'signature_path' => $signaturePath,
                'notes' => $data['notes'] ?? null,
            ], Auth::user());
        } catch (InvalidArgumentException $exception) {
            return redirect()->back()
                ->withInput($request->except(['photo', 'photo_data', 'signature', 'signature_data']))
                ->with('error', 'Foto atau tanda tangan tidak valid. '.$exception->getMessage());
        } catch (BusinessRuleException $exception) {
            return redirect()->back()
                ->withInput($request->except(['photo', 'photo_data', 'signature', 'signature_data']))
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('visitors.pass', $result['token'])
            ->with('success', 'Pendaftaran berhasil. Simpan kartu kunjungan Anda.');
    }
}
