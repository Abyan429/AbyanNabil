<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\VisitorPurpose;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class LandingController extends Controller
{
    public function index(): View
    {
        $purposes = Schema::hasTable('visitor_purposes')
            ? VisitorPurpose::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(6)
                ->get(['id', 'name', 'description'])
            : collect();

        return view('public.home', ['purposes' => $purposes]);
    }
}
