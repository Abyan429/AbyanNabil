<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\Visitor;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportExportService
{
    private const TYPES = ['visitors', 'guests', 'reservations', 'rooms'];

    private const FORMATS = ['xlsx', 'csv', 'pdf'];

    public function export(string $type, array $filters, string $format): Response
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('Jenis laporan tidak valid.');
        }

        if (! in_array($format, self::FORMATS, true)) {
            throw new InvalidArgumentException('Format ekspor tidak valid.');
        }

        $headings = $this->headings($type);
        $rows = $this->rows($type, $filters);
        $filename = $this->filename($type, $format);

        if ($format === 'pdf') {
            return Pdf::loadHTML($this->html($headings, $rows, $type))
                ->setPaper('a4', 'landscape')
                ->download($filename);
        }

        $export = new class($rows, $headings, $this->title($type)) implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
        {
            public function __construct(
                private readonly Collection $rows,
                private readonly array $headings,
                private readonly string $title,
            ) {}

            public function collection(): Collection
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return $this->headings;
            }

            public function title(): string
            {
                return $this->title;
            }
        };

        return Excel::download($export, $filename);
    }

    public function filename(string $type, string $format): string
    {
        return sprintf('laporan-%s-%s.%s', $type, now()->format('Y-m-d'), $format);
    }

    public function query(string $type, array $filters): Builder
    {
        $query = match ($type) {
            'visitors' => Visitor::query()->with(['purpose', 'host']),
            'guests', 'reservations' => Reservation::query()->with(['guest', 'room']),
            'rooms' => Room::query()->with('type'),
            default => throw new InvalidArgumentException('Jenis laporan tidak valid.'),
        };

        $query = $this->applyFilters($query, $type, $filters);

        return $query->orderByDesc($this->dateColumn($type));
    }

    private function applyFilters(Builder $query, string $type, array $filters): Builder
    {
        $search = $this->filter($filters, 'q');
        $status = $this->filter($filters, 'status');
        $dateFrom = $this->filter($filters, 'date_from');
        $dateTo = $this->filter($filters, 'date_to');

        if ($search !== null) {
            $query->where(function (Builder $query) use ($search, $type): void {
                if ($type === 'visitors') {
                    $query->where('visit_number', 'like', '%'.$search.'%')
                        ->orWhere('full_name', 'like', '%'.$search.'%')
                        ->orWhere('company', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');

                    return;
                }

                if ($type === 'rooms') {
                    $query->where('room_number', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhereHas('type', fn (Builder $query): Builder => $query->where('name', 'like', '%'.$search.'%'));

                    return;
                }

                $query->where('reservation_number', 'like', '%'.$search.'%')
                    ->orWhereHas('guest', function (Builder $query) use ($search): void {
                        $query->where('full_name', 'like', '%'.$search.'%')
                            ->orWhere('phone', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    })
                    ->orWhereHas('room', fn (Builder $query): Builder => $query->where('room_number', 'like', '%'.$search.'%'));
            });
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($dateFrom !== null) {
            $query->whereDate($this->dateColumn($type), '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->whereDate($this->dateColumn($type), '<=', $dateTo);
        }

        return $query;
    }

    private function filter(array $filters, string $key): ?string
    {
        $value = $filters[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function dateColumn(string $type): string
    {
        return match ($type) {
            'visitors' => 'scheduled_at',
            'rooms' => 'created_at',
            default => 'check_in_date',
        };
    }

    /** @return array<int, string> */
    private function headings(string $type): array
    {
        return match ($type) {
            'visitors' => ['No', 'Nomor Kunjungan', 'Nama', 'Perusahaan', 'Telepon', 'Email', 'Keperluan', 'Host', 'Jadwal', 'Check-in', 'Check-out', 'Status'],
            'guests', 'reservations' => ['No', 'Nomor Reservasi', 'Tamu', 'Telepon', 'Email', 'Kamar', 'Check-in', 'Check-out', 'Malam', 'Jumlah Tamu', 'Total', 'Status', 'Pembayaran'],
            'rooms' => ['No', 'Nomor Kamar', 'Tipe', 'Lantai', 'Kapasitas', 'Harga per Malam', 'Status'],
            default => throw new InvalidArgumentException('Jenis laporan tidak valid.'),
        };
    }

    private function title(string $type): string
    {
        return match ($type) {
            'visitors' => 'Laporan Pengunjung',
            'guests' => 'Laporan Tamu Menginap',
            'reservations' => 'Laporan Reservasi',
            'rooms' => 'Laporan Kamar',
            default => 'Laporan',
        };
    }

    private function rows(string $type, array $filters): Collection
    {
        $records = $this->query($type, $filters)->get()->values();

        return match ($type) {
            'visitors' => $records->map(fn (Visitor $visitor, int $index): array => [
                $index + 1,
                $visitor->visit_number,
                $visitor->full_name,
                $visitor->company ?? '-',
                $visitor->phone,
                $visitor->email ?? '-',
                $visitor->purpose?->name ?? '-',
                $visitor->host_name,
                $visitor->scheduled_at?->format('d/m/Y H:i') ?? '-',
                $visitor->checked_in_at?->format('d/m/Y H:i') ?? '-',
                $visitor->checked_out_at?->format('d/m/Y H:i') ?? '-',
                $visitor->status?->label() ?? (string) $visitor->status,
            ]),
            'guests', 'reservations' => $records->map(fn (Reservation $reservation, int $index): array => [
                $index + 1,
                $reservation->reservation_number,
                $reservation->guest?->full_name ?? '-',
                $reservation->guest?->phone ?? '-',
                $reservation->guest?->email ?? '-',
                $reservation->room?->room_number ?? '-',
                $reservation->check_in_date?->format('d/m/Y') ?? '-',
                $reservation->check_out_date?->format('d/m/Y') ?? '-',
                $reservation->nights,
                $reservation->guest_count,
                'Rp '.number_format((float) $reservation->total_amount, 0, ',', '.'),
                $reservation->status?->label() ?? (string) $reservation->status,
                $reservation->payment_status?->label() ?? (string) $reservation->payment_status,
            ]),
            'rooms' => $records->map(fn (Room $room, int $index): array => [
                $index + 1,
                $room->room_number,
                $room->type?->name ?? '-',
                $room->floor ?? '-',
                $room->capacity,
                'Rp '.number_format((float) $room->price_per_night, 0, ',', '.'),
                $room->status?->label() ?? (string) $room->status,
            ]),
            default => throw new InvalidArgumentException('Jenis laporan tidak valid.'),
        };
    }

    private function html(array $headings, Collection $rows, string $type): string
    {
        $header = collect($headings)
            ->map(fn (string $heading): string => '<th>'.e($heading).'</th>')
            ->implode('');

        $body = $rows
            ->map(function (array $row): string {
                $cells = collect($row)
                    ->map(fn (mixed $cell): string => '<td>'.nl2br(e($this->stringify($cell))).'</td>')
                    ->implode('');

                return '<tr>'.$cells.'</tr>';
            })
            ->implode('');

        return '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>'.e($this->title($type)).'</title>'
            .'<style>body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#1e293b}'
            .'h1{font-size:18px;margin:0 0 4px}p{margin:0 0 12px;color:#64748b}'
            .'table{width:100%;border-collapse:collapse}th,td{border:1px solid #cbd5e1;padding:6px;text-align:left;vertical-align:top}'
            .'th{background:#f1f5f9;font-weight:bold}.meta{margin-bottom:10px;font-size:9px}</style></head><body>'
            .'<h1>'.e($this->title($type)).'</h1>'
            .'<p class="meta">Dicetak pada '.e(now()->format('d/m/Y H:i')).' &bull; Total '.$rows->count().' baris</p>'
            .'<table><thead><tr>'.$header.'</tr></thead><tbody>'.$body.'</tbody></table></body></html>';
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '-';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('d/m/Y H:i');
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        return (string) $value;
    }
}
