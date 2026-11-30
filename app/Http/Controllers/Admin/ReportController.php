<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReservationStatus;
use App\Enums\VisitorStatus;
use App\Http\Controllers\Controller;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const TYPES = ['visitors', 'guests', 'reservations', 'rooms'];

    private const FORMATS = ['xlsx', 'csv', 'pdf'];

    public function __construct(private readonly ReportExportService $exportService) {}

    public function visitors(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', Rule::in(array_column(VisitorStatus::cases(), 'value'))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $query = $this->exportService->query('visitors', $filters);

        $visitors = (clone $query)->paginate(15)->withQueryString();

        $metrics = [
            'total' => (clone $query)->count(),
            'checked_in' => (clone $query)->where('status', VisitorStatus::CheckedIn->value)->count(),
            'checked_out' => (clone $query)->where('status', VisitorStatus::CheckedOut->value)->count(),
            'cancelled' => (clone $query)->where('status', VisitorStatus::Cancelled->value)->count(),
        ];

        $statuses = collect(VisitorStatus::cases())
            ->map(fn (VisitorStatus $status): array => ['value' => $status->value, 'label' => $status->label()])
            ->all();

        return view('admin.reports.visitors', compact('visitors', 'filters', 'metrics', 'statuses'));
    }

    public function guests(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', Rule::in(array_column(ReservationStatus::cases(), 'value'))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $query = $this->exportService->query('guests', $filters);

        $reservations = (clone $query)->paginate(15)->withQueryString();

        $metrics = [
            'total' => (clone $query)->count(),
            'checked_in' => (clone $query)->where('status', ReservationStatus::CheckedIn->value)->count(),
            'checked_out' => (clone $query)->where('status', ReservationStatus::CheckedOut->value)->count(),
            'revenue' => (float) ((clone $query)->sum('total_amount') ?? 0),
        ];

        $statuses = collect(ReservationStatus::cases())
            ->map(fn (ReservationStatus $status): array => ['value' => $status->value, 'label' => $status->label()])
            ->all();

        return view('admin.reports.guests', compact('reservations', 'filters', 'metrics', 'statuses'));
    }

    public function export(Request $request): Response
    {
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(self::TYPES)],
            'format' => ['required', 'string', Rule::in(self::FORMATS)],
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'max:80'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $filters = Arr::except($validated, ['type', 'format']);
        $type = $validated['type'];
        $format = $validated['format'];

        $response = $this->exportService->export($type, $filters, $format);
        $filename = $this->exportService->filename($type, $format);

        $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');

        return $response;
    }
}
