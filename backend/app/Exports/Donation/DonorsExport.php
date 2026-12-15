<?php

namespace App\Exports\Donation;

use App\Models\Donor;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DonorsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        protected array $filters = [],
    ) {}

    public function query(): Builder
    {
        return Donor::query()
            ->withCount('donations')
            ->withSum('donations as total_donated', 'amount')
            ->when(
                isset($this->filters['date_from']),
                fn (Builder $q) => $q->whereDate('created_at', '>=', $this->filters['date_from']),
            )
            ->when(
                isset($this->filters['date_to']),
                fn (Builder $q) => $q->whereDate('created_at', '<=', $this->filters['date_to']),
            )
            ->when(
                isset($this->filters['search']) && $this->filters['search'] !== '',
                function (Builder $q): void {
                    $pattern = '%'.trim($this->filters['search']).'%';
                    $q->where(function (Builder $inner) use ($pattern): void {
                        $inner->whereLike('name', $pattern)
                            ->orWhereLike('email', $pattern)
                            ->orWhereLike('phone', $pattern);
                    });
                },
            )
            ->orderByDesc('created_at');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Nama',
            'Email',
            'Telepon',
            'Jumlah Donasi',
            'Total Donasi',
            'Tanggal Terdaftar',
            'Terakhir Diperbarui',
        ];
    }

    /**
     * @param  Donor  $donor
     * @return array<int, mixed>
     */
    public function map($donor): array
    {
        return [
            $donor->name,
            $donor->email,
            $donor->phone,
            $donor->donations_count ?? 0,
            'Rp '.number_format($donor->total_donated ?? 0, 0, ',', '.'),
            $donor->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            $donor->updated_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ];
    }
}
