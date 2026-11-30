<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSettingRequest;
use App\Models\HotelSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = HotelSetting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get();

        $groups = $settings->groupBy('group');
        $types = ['string' => 'Teks', 'number' => 'Angka', 'boolean' => 'Benar/Salah', 'json' => 'JSON'];

        return view('admin.settings.index', compact('settings', 'groups', 'types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = (new StoreSettingRequest)->rules();
        $rules['key'] = ['required', 'string', 'max:100'];

        $data = $request->validate($rules);

        HotelSetting::query()->updateOrCreate(
            ['key' => $data['key']],
            [
                'value' => $data['value'] ?? null,
                'group' => $data['group'],
                'type' => $data['type'],
            ],
        );

        return redirect()->route('admin.settings.index')->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function destroy(HotelSetting $setting): RedirectResponse
    {
        $setting->delete();

        return redirect()->route('admin.settings.index')->with('success', 'Pengaturan berhasil dihapus.');
    }
}
