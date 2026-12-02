<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Carbon\Carbon;

class SuccessLogsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithEvents
{
    protected $logs;
    protected $startDate;
    protected $endDate;

    public function __construct($logs, $startDate = null, $endDate = null)
    {
        $this->logs = $logs;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function collection()
    {
        return $this->logs;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Artist Name',
            'Artist Email',
            'Plan Name',
            'Amount Paid ($)',
            'Stripe Customer ID',
            'Stripe Payment Intent ID',
            'Payment Date',
            'Payment Time',
            'Subscription ID'
        ];
    }

    public function map($log): array
    {
        return [
            $log->id,
            $log->user->name ?? 'N/A',
            $log->user->email ?? 'N/A',
            $log->plan_name ?? 'N/A',
            number_format($log->amount_paid, 2),
            $log->stripe_customer_id ?? 'N/A',
            $log->stripe_payment_intent_id ?? 'N/A',
            $log->paid_at ? Carbon::parse($log->paid_at, 'America/Los_Angeles')->format('m/d/Y') : 'N/A',
            $log->paid_at ? Carbon::parse($log->paid_at, 'America/Los_Angeles')->format('h:i A') : 'N/A',
            $log->subscription_id ?? 'N/A'
        ];
    }

    public function registerEvents(): array
{
    return [
        AfterSheet::class => function(AfterSheet $event) {

            $sheet = $event->sheet->getDelegate();
            $lastRow = $this->logs->count() + 2;

            // ============================================================
            // ROW 1: MAIN TITLE (Chhota)
            // ============================================================
            $sheet->mergeCells('A1:J1');
            $sheet->setCellValue('A1', 'Subscription Report');

            $sheet->getStyle('A1')->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 16,
                    'color' => ['argb' => 'FF000000']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            $sheet->getRowDimension(1)->setRowHeight(30);

            // ============================================================
            // ROW 2: DATE RANGE
            // ============================================================
            $dateRange = 'Report Date Range: ';
            if ($this->startDate && $this->endDate) {
                $dateRange .= Carbon::parse($this->startDate, 'America/Los_Angeles')->format('m/d/Y');
                $dateRange .= ' - ';
                $dateRange .= Carbon::parse($this->endDate, 'America/Los_Angeles')->format('m/d/Y');
            } elseif ($this->startDate) {
                $dateRange .= 'From ' . Carbon::parse($this->startDate, 'America/Los_Angeles')->format('m/d/Y');
            } elseif ($this->endDate) {
                $dateRange .= 'Upto ' . Carbon::parse($this->endDate, 'America/Los_Angeles')->format('m/d/Y');
            } else {
                $dateRange .= 'All Records';
            }

            $sheet->mergeCells('A2:J2');
            $sheet->setCellValue('A2', $dateRange);

            $sheet->getStyle('A2')->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['argb' => 'FF000000']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            $sheet->getRowDimension(2)->setRowHeight(25);

            // ============================================================
            // ROW 3: HEADINGS
            // ============================================================
            $headings = [
                'A3' => 'ID',
                'B3' => 'Artist Name',
                'C3' => 'Artist Email',
                'D3' => 'Plan Name',
                'E3' => 'Amount Paid ($)',
                'F3' => 'Stripe Customer ID',
                'G3' => 'Stripe Payment Intent ID',
                'H3' => 'Payment Date',
                'I3' => 'Payment Time',
                'J3' => 'Subscription ID'
            ];

            foreach ($headings as $cell => $value) {
                $sheet->setCellValue($cell, $value);
            }

            $sheet->getStyle('A3:J3')->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFE9ECEF']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ]
                ]
            ]);
            $sheet->getRowDimension(3)->setRowHeight(22);

            // ============================================================
            // COLUMN WIDTHS
            // ============================================================
            $sheet->getColumnDimension('A')->setWidth(8);
            $sheet->getColumnDimension('B')->setWidth(20);
            $sheet->getColumnDimension('C')->setWidth(25);
            $sheet->getColumnDimension('D')->setWidth(15);
            $sheet->getColumnDimension('E')->setWidth(15);
            $sheet->getColumnDimension('F')->setWidth(25);
            $sheet->getColumnDimension('G')->setWidth(30);
            $sheet->getColumnDimension('H')->setWidth(15);
            $sheet->getColumnDimension('I')->setWidth(12);
            $sheet->getColumnDimension('J')->setWidth(15);

            // ============================================================
            // DATA ROWS
            // ============================================================
            if ($this->logs->count() > 0) {
                $row = 4;
                foreach ($this->logs as $log) {
                    $sheet->setCellValue('A' . $row, $log->id);
                    $sheet->setCellValue('B' . $row, $log->user->name ?? 'N/A');
                    $sheet->setCellValue('C' . $row, $log->user->email ?? 'N/A');
                    $sheet->setCellValue('D' . $row, $log->plan_name ?? 'N/A');
                    $sheet->setCellValue('E' . $row, number_format($log->amount_paid, 2));
                    $sheet->setCellValue('F' . $row, $log->stripe_customer_id ?? 'N/A');
                    $sheet->setCellValue('G' . $row, $log->stripe_payment_intent_id ?? 'N/A');
                    $sheet->setCellValue('H' . $row, $log->paid_at ? Carbon::parse($log->paid_at, 'America/Los_Angeles')->format('m/d/Y') : 'N/A');
                    $sheet->setCellValue('I' . $row, $log->paid_at ? Carbon::parse($log->paid_at, 'America/Los_Angeles')->format('h:i A') : 'N/A');
                    $sheet->setCellValue('J' . $row, $log->subscription_id ?? 'N/A');
                    $row++;
                }

                $lastDataRow = $row - 1;
                $sheet->getStyle('A4:J' . $lastDataRow)->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                        ]
                    ]
                ]);
            }

            // ============================================================
            // FREEZE PANE
            // ============================================================
            $sheet->freezePane('A4');
        },
    ];
}
}