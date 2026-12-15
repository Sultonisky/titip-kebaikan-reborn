<?php

namespace App\Exports\Donation;

use App\Models\Donation;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DonationsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        protected array $filters = [],
    ) {}

    public function query(): Builder
    {
        return Donation::query()
            ->with(['campaign.category', 'donor', 'paymentDetail'])
            ->when(
                isset($this->filters['campaign_id']),
                fn (Builder $q) => $q->where('campaign_id', $this->filters['campaign_id']),
            )
            ->when(
                isset($this->filters['donor_id']),
                fn (Builder $q) => $q->where('donor_id', $this->filters['donor_id']),
            )
            ->when(
                isset($this->filters['status']),
                fn (Builder $q) => $q->where('status', $this->filters['status']),
            )
            ->when(
                isset($this->filters['type']),
                fn (Builder $q) => $q->where('type', $this->filters['type']),
            )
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
                        $inner->whereLike('order_id', $pattern)
                            ->orWhereLike('no_ref', $pattern)
                            ->orWhereHas('donor', fn (Builder $d) => $d->whereLike('name', $pattern));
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
