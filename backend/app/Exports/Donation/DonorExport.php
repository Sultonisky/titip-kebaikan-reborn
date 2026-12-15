<?php

namespace App\Exports\Donation;

use App\Models\Donor;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DonorExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        protected Donor $donor,
    ) {}

    /**
     * @return Collection<int, Donor>
     */
    public function collection(): Collection
    {
        return collect([
            $this->donor->loadCount('donations')
                ->loadSum('donations as total_donated', 'amount'),
        ]);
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
