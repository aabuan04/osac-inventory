<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class XlsxWriter
{
    public static function make(
        $sheetName,
        array $rows,
        array $widths,
        $path
    ) {
        $spreadsheet = new Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet();

        $safeName = str_replace(
            ['\\', '/', '?', '*', '[', ']', ':'],
            '-',
            (string) $sheetName
        );

        $sheet->setTitle(
            mb_substr($safeName ?: 'Report', 0, 31)
        );

        $spreadsheet->getDefaultStyle()
            ->getFont()
            ->setName('Arial')
            ->setSize(11);

        foreach ($widths as $index => $width) {

            $column = Coordinate::stringFromColumnIndex(
                $index + 1
            );

            $sheet->getColumnDimension($column)
                ->setWidth($width);
        }

        $headerFound = false;

        foreach ($rows as $rowIndex => $row) {

            $rowNumber = $rowIndex + 1;

            $isHeader = !$headerFound
                && count($row) > 1;

            foreach ($row as $cell) {

                if (
                    !is_array($cell)
                    || ($cell['style'] ?? '') !== 'bold'
                ) {
                    $isHeader = false;
                    break;
                }
            }

            foreach ($row as $columnIndex => $cell) {

                $style = 'plain';

                if (is_array($cell)) {
                    $style = $cell['style'] ?? 'plain';
                    $cell = $cell['v'] ?? null;
                }

                $column = Coordinate::stringFromColumnIndex(
                    $columnIndex + 1
                );

                $address = $column . $rowNumber;

                if ($cell !== null && $cell !== '') {

                    if (is_int($cell) || is_float($cell)) {

                        $sheet->setCellValueExplicit(
                            $address,
                            $cell,
                            DataType::TYPE_NUMERIC
                        );

                        $sheet->getStyle($address)
                            ->getAlignment()
                            ->setHorizontal(
                                Alignment::HORIZONTAL_RIGHT
                            );

                    } else {

                        $sheet->setCellValueExplicit(
                            $address,
                            (string) $cell,
                            DataType::TYPE_STRING
                        );
                    }
                }

                $cellStyle = $sheet->getStyle($address);

                if (
                    in_array(
                        $style,
                        ['bold', 'moneybold', 'title'],
                        true
                    )
                ) {
                    $cellStyle->getFont()->setBold(true);
                }

                if ($style === 'title') {
                    $cellStyle->getFont()->setSize(14);
                }

                if (
                    in_array(
                        $style,
                        ['money', 'moneybold'],
                        true
                    )
                ) {
                    $cellStyle->getNumberFormat()
                        ->setFormatCode('#,##0.00');
                }

                $cellStyle->getAlignment()
                    ->setVertical(
                        Alignment::VERTICAL_CENTER
                    )
                    ->setWrapText(true);
            }

            if ($isHeader) {

                $lastColumn = Coordinate::stringFromColumnIndex(
                    count($row)
                );

                $range = 'A' . $rowNumber
                    . ':' . $lastColumn . $rowNumber;

                $sheet->getStyle($range)
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('FFFFFF00');

                $sheet->getStyle($range)
                    ->getFont()
                    ->setBold(true)
                    ->getColor()
                    ->setARGB('FF000000');

                $sheet->getStyle($range)
                    ->getAlignment()
                    ->setHorizontal(
                        Alignment::HORIZONTAL_CENTER
                    );

                $sheet->getRowDimension($rowNumber)
                    ->setRowHeight(30);

                $sheet->freezePane(
                    'A' . ($rowNumber + 1)
                );

                $headerFound = true;
            }

            if ($headerFound && count($row) > 1) {

                $lastColumn = Coordinate::stringFromColumnIndex(
                    count($row)
                );

                $range = 'A' . $rowNumber
                    . ':' . $lastColumn . $rowNumber;

                $sheet->getStyle($range)
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()
                    ->setARGB('FF000000');
            }
        }

        $sheet->getPageSetup()
            ->setOrientation(
                \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
            )
            ->setPaperSize(
                \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4
            )
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        try {

            $writer = new Xlsx($spreadsheet);

            $writer->setPreCalculateFormulas(false);

            $writer->save($path);

        } finally {

            $spreadsheet->disconnectWorksheets();
        }
    }
}
