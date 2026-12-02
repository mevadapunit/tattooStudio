<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ArtistReportExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithEvents
{
    protected $artists;

    public function __construct($artists)
    {
        $this->artists = $artists;
    }

    public function collection()
    {
        return $this->artists;
    }

    public function headings(): array
    {
        return [
            'Artist ID',
            'Artist Zip Name',
            'Artist Name',
            'Email',
            'Phone',
            'Sign Up Date',
            'Sales Rep',
            'Plan Name',
            'City',
            'State',
            'CC Charge',
        ];
    }

    public function map($artist): array
    {
        $formattedPhone = $this->formatPhone($artist->phone);

        $tierLevel = '0';
        if ($artist->subscription && $artist->subscription->is_plan_active == 1) {
            $sub = $artist->subscription;

            if ($sub->tier_state === 'tier_l') {
                $tierLevel = 'Limited Access';
            } elseif ($sub->tier_state === 'tier_t') {
                $tierLevel = 'Trial Expired';
            } else {
                $tierLevel = $sub->plan_name ?? 'Tier ' . $sub->subscription_plan;
            }
        }

        return [
            $artist->id,
            $artist->id . '_' . str_replace(' ', '_', $artist->name),
            $artist->name,
            $artist->email,
            $formattedPhone,
            $artist->created_at ? $artist->created_at->format('m/d/Y') : 'N/A',
            $artist->createdBy ? ($artist->createdBy->name ?? $artist->createdBy->email) : 'Admin',
            $tierLevel,
            $artist->city ?? 'N/A',
            $artist->state ?? 'N/A',
            number_format($artist->artistData->cc_fees_percentage ?? 0, 2),
        ];
    }

    private function formatPhone($phone)
    {
        if (empty($phone)) {
            return 'N/A';
        }

        $cleaned = preg_replace('/\D/', '', $phone);
        if (strlen($cleaned) >= 10) {
            return '(' . substr($cleaned, 0, 3) . ') ' . substr($cleaned, 3, 3) . '-' . substr($cleaned, 6, 4);
        }

        return $phone;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // ============================================================
                // ROW 1: HEADER - "TattooMe Artist Report"
                // ============================================================
                $sheet->mergeCells('A1:K1');
                $sheet->setCellValue('A1', 'TattooMe Artist Report');

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 16,
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER
                    ]
                ]);
                $sheet->getRowDimension(1)->setRowHeight(30);

                // ============================================================
                // ROW 2: HEADINGS (Column Names)
                // ============================================================
                $headings = [
                    'A2' => 'Artist ID',
                    'B2' => 'Artist Zip Name',
                    'C2' => 'Artist Name',
                    'D2' => 'Email',
                    'E2' => 'Phone',
                    'F2' => 'Sign Up Date',
                    'G2' => 'Sales Rep',
                    'H2' => 'Plan Name',
                    'I2' => 'City',
                    'J2' => 'State',
                    'K2' => 'CC Charge'
                ];

                foreach ($headings as $cell => $value) {
                    $sheet->setCellValue($cell, $value);
                }

                $sheet->getStyle('A2:K2')->applyFromArray([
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
                $sheet->getRowDimension(2)->setRowHeight(22);

                // ============================================================
                // COLUMN WIDTHS
                // ============================================================
                $sheet->getColumnDimension('A')->setWidth(15);
                $sheet->getColumnDimension('B')->setWidth(25);
                $sheet->getColumnDimension('C')->setWidth(20);
                $sheet->getColumnDimension('D')->setWidth(25);
                $sheet->getColumnDimension('E')->setWidth(18);
                $sheet->getColumnDimension('F')->setWidth(15);
                $sheet->getColumnDimension('G')->setWidth(20);
                $sheet->getColumnDimension('H')->setWidth(20);
                $sheet->getColumnDimension('I')->setWidth(15);
                $sheet->getColumnDimension('J')->setWidth(15);
                $sheet->getColumnDimension('K')->setWidth(12);

                // ============================================================
                // DATA ROWS
                // ============================================================
                if ($this->artists->count() > 0) {
                    $row = 3;
                    foreach ($this->artists as $artist) {
                        $formattedPhone = $this->formatPhone($artist->phone);

                        $tierLevel = '0';
                        if ($artist->subscription && $artist->subscription->is_plan_active == 1) {
                            $sub = $artist->subscription;
                            if ($sub->tier_state === 'tier_l') {
                                $tierLevel = 'Limited Access';
                            } elseif ($sub->tier_state === 'tier_t') {
                                $tierLevel = 'Trial Expired';
                            } else {
                                $tierLevel = $sub->plan_name ?? 'Tier ' . $sub->subscription_plan;
                            }
                        }

                        $sheet->setCellValue('A' . $row, $artist->id);
                        $sheet->setCellValue('B' . $row, $artist->id . '_' . str_replace(' ', '_', $artist->name));
                        $sheet->setCellValue('C' . $row, $artist->name);
                        $sheet->setCellValue('D' . $row, $artist->email);
                        $sheet->setCellValue('E' . $row, $formattedPhone);
                        $sheet->setCellValue('F' . $row, $artist->created_at ? $artist->created_at->format('m/d/Y') : 'N/A');
                        $sheet->setCellValue('G' . $row, $artist->createdBy ? ($artist->createdBy->name ?? $artist->createdBy->email) : 'Admin');
                        $sheet->setCellValue('H' . $row, $tierLevel);
                        $sheet->setCellValue('I' . $row, $artist->city ?? 'N/A');
                        $sheet->setCellValue('J' . $row, $artist->state ?? 'N/A');
                        $sheet->setCellValue('K' . $row, number_format($artist->artistData->cc_fees_percentage ?? 0, 2));
                        $row++;
                    }

                    $lastDataRow = $row - 1;
                    $sheet->getStyle('A3:K' . $lastDataRow)->applyFromArray([
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_LEFT,
                            'vertical' => Alignment::VERTICAL_CENTER
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                            ]
                        ]
                    ]);
                }
            },
        ];
    }
}