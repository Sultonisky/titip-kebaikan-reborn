<?php

namespace App\Exports\Donation;

use App\Models\Donation;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DonationExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        protected Donation $donation,
    ) {}

    /**
     * @return Collection<int, Donation>
     */
    public function collection(): Collection
    {
        return collect([$this->donation->load(['campaign.category', 'donor', 'paymentDetail'])]);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Order ID',
            'No. Referensi',
            'Nama Donatur',
            'Email',
            'Telepon',
            'Kampanye',
            'Kategori',
            'Jumlah',
            'Tipe',
            'Status',
            'Anonim',
            'Pesan',
            'Metode Pembayaran',
            'Status Pembayaran',
            'Tanggal Dibuat',
            'Tanggal Diperbarui',
        ];
    }

    /**
     * @param  Donation  $donation
     * @return array<int, mixed>
     */
    public function map($donation): array
    {
        return [
            $donation->order_id,
            $donation->no_ref,
            $donation->is_anonymous ? 'Anonim' : $donation->donor?->name,
            $donation->is_anonymous ? '' : $donation->donor?->email,
            $donation->is_anonymous ? '' : $donation->donor?->phone,
            $donation->campaign?->title,
            $donation->campaign?->category?->name,
            'Rp '.number_format($donation->amount, 0, ',', '.'),
            $donation->type->value,
            $donation->status->value,
            $donation->is_anonymous ? 'Ya' : 'Tidak',
            $donation->message ?? '',
            $donation->paymentDetail?->payment_type ?? '',
            $donation->paymentDetail?->transaction_status ?? '',
            $donation->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            $donation->updated_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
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
