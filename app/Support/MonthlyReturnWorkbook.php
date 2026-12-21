<?php

namespace App\Support;

use App\Filament\Pages\Statistik;
use App\Models\StatisticsReturn;
use Illuminate\Support\Carbon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Writes a frozen monthly return as an Excel workbook laid out like the JKN return to KKM: one sheet per AHK form.
 */
class MonthlyReturnWorkbook
{
    private Writer $writer;

    private Options $options;

    private int $sheetIndex = 0;

    private int $rowNumber = 0;

    /**
     * @var array<string, mixed>
     */
    private array $snapshot;

    public function __construct(private StatisticsReturn $return)
    {
        $this->snapshot = $return->snapshot;
    }

    public static function fileName(StatisticsReturn $return): string
    {
        $code = $return->snapshot['state_code'] ?? $return->state?->code ?? $return->state_id;

        return "Reten-AHK-{$code}-{$return->period}.xlsx";
    }

    public function write(string $path): void
    {
        $this->options = new Options;
        $this->writer = new Writer($this->options);
        $this->writer->openToFile($path);

        $this->summarySheet();
        $this->ahk1Sheet();
        $this->gradeSheet('ahk2', 'AHK 2', ReturnColumns::ahk2());
        $this->gradeSheet('ahk3', 'AHK 3', ReturnColumns::ahk3(), 'Fasiliti');
        $this->gradeSheet('ahk4', 'AHK 4', ReturnColumns::ahk4(), 'Fasiliti');
        $this->gradeSheet('ahk5', 'AHK 5', ReturnColumns::ahk5());
        $this->ahk6Sheet();
        $this->gradeSheet('ahk7', 'AHK 7', ReturnColumns::ahk7($this->snapshot['ahk7']['specializations'] ?? []));
        $this->gradeSheet('ahk13', 'AHK 13', ReturnColumns::ahk13());
        $this->gainLostSheet();

        $this->writer->close();
    }

    private function summarySheet(): void
    {
        $this->startSheet('Ringkasan', 'Ringkasan Reten Bulanan AHK');

        $summary = $this->snapshot['summary'];
        $establishment = $this->snapshot['establishment'];

        $this->heading('Anggota kejururawatan aktif');
        $this->pair('Jumlah', $summary['total']);

        foreach (NursingStatistics::CATEGORIES as $key => $label) {
            $this->pair($label, $summary['categories'][$key] ?? 0);
        }

        $this->pair('Perempuan', $summary['female']);
        $this->pair('Lelaki', $summary['male']);
        $this->pair('Berkelayakan pos basik', $summary['post_basic']);
        $this->pair('Berijazah', $summary['degree']);
        $this->blank();

        $this->heading('Perjawatan');
        $this->pair('Jawatan (J)', $establishment['posts']);
        $this->pair('Isi (I)', $establishment['filled']);
        $this->pair('Kosong (K)', $establishment['vacant']);
        $this->pair('Isi melebihi jawatan', $establishment['over']);
        $this->blank();

        $this->heading('Status reten');
        $this->pair('Status', $this->return->statusLabel());
        $this->pair('Dijana pada', $this->return->generated_at?->format('d.m.Y H:i'));
        $this->pair('Disediakan oleh', $this->return->preparer?->name);
        $this->pair('Disahkan & dihantar oleh', $this->return->submitter?->name);
        $this->pair('Dihantar pada', $this->return->submitted_at?->format('d.m.Y H:i'));
        $this->blank();
        $this->note('Kiraan anggota, perjawatan dan kelayakan ialah kedudukan pada tarikh reten dijana. AHK 1 dan Gain & Lost meliputi pergerakan sepanjang bulan reten. No. KP disembunyikan kecuali empat digit terakhir.');

        $this->writer->getCurrentSheet()->setColumnWidth(36, 1);
        $this->writer->getCurrentSheet()->setColumnWidth(24, 2);
    }

    private function ahk1Sheet(): void
    {
        $this->startSheet('AHK 1', Statistik::REPORTS['ahk1']);
        $this->gradeTable($this->snapshot['ahk1'], ReturnColumns::ahk1(), 'Jawatan / Gred');

        $this->blank();
        $this->heading('Senarai nama');
        $this->headerRow(['Bil', 'Nama', 'No. KP', 'Umur', 'Bangsa', 'Jantina', 'Gred', 'Tempat bertugas', 'Pos basik', 'Tarikh', 'Sebab']);

        foreach ($this->snapshot['ahk1_rows'] as $index => $row) {
            $this->writer->addRow(Row::fromValues([
                $index + 1,
                $row['name'],
                $row['ic'],
                $row['age'],
                $row['race'],
                $row['gender'],
                $row['grade'],
                $row['facility'],
                implode('; ', $row['post_basics']),
                $row['date'],
                $row['reason'],
            ]));
            $this->rowNumber++;
        }

        if ($this->snapshot['ahk1_rows'] === []) {
            $this->note('Tiada persaraan, pemisahan atau kematian dalam bulan ini.');
        }

        $this->writer->getCurrentSheet()->setColumnWidth(32, 1);
        $this->writer->getCurrentSheet()->setColumnWidth(30, 8);
    }

    private function ahk6Sheet(): void
    {
        $this->startSheet('AHK 6', Statistik::REPORTS['ahk6']);
        $this->headerRow(['Bil', 'Nama', 'No. KP', 'Gred', 'Fasiliti', 'Pos basik (tarikh tamat)', ...array_values(NursingStatistics::DEGREE_LEVELS)]);

        foreach ($this->snapshot['ahk6']['rows'] as $index => $row) {
            $this->writer->addRow(Row::fromValues([
                $index + 1,
                $row['name'],
                $row['ic'],
                $row['grade'],
                $row['facility'],
                implode('; ', $row['post_basics']),
                ...array_map(fn (string $level): ?string => $row['degrees'][$level] ?? null, array_keys(NursingStatistics::DEGREE_LEVELS)),
            ]));
            $this->rowNumber++;
        }

        if ($this->snapshot['ahk6']['total'] > count($this->snapshot['ahk6']['rows'])) {
            $this->note('Senarai dipendekkan: '.count($this->snapshot['ahk6']['rows']).' daripada '.$this->snapshot['ahk6']['total'].' rekod.');
        }

        $this->writer->getCurrentSheet()->setColumnWidth(32, 1);
        $this->writer->getCurrentSheet()->setColumnWidth(30, 4);
        $this->writer->getCurrentSheet()->setColumnWidth(40, 5);
    }

    private function gainLostSheet(): void
    {
        $result = $this->snapshot['gainlost'];

        $this->startSheet('Gain & Lost', Statistik::REPORTS['gainlost']);
        $this->headerRow(['Pergerakan', 'Bilangan']);

        foreach (WorkforceMovementStatistics::MOVEMENTS as $key => $label) {
            $this->pair($label, $result['counts'][$key] ?? 0);
        }

        $this->pair('Jumlah gain (baru + masuk)', $result['gains'], bold: true);
        $this->pair('Jumlah lost (berhenti + bersara + keluar)', $result['losses'], bold: true);
        $this->note('Naik pangkat disenaraikan tetapi tidak dikira sebagai gain atau lost.');
        $this->blank();

        $this->headerRow(['Bil', 'Nama', 'Gred', 'Pergerakan', 'Tarikh', 'Tempat']);

        foreach ($result['rows'] as $index => $row) {
            $this->writer->addRow(Row::fromValues([$index + 1, $row['name'], $row['grade'], $row['movement'], $row['date'], $row['place']]));
            $this->rowNumber++;
        }

        $this->writer->getCurrentSheet()->setColumnWidth(40, 1);
        $this->writer->getCurrentSheet()->setColumnWidth(30, 6);
    }

    /**
     * @param  list<array{label: string|null, columns: array<string, string>}>  $columnGroups
     */
    private function gradeSheet(string $report, string $sheetName, array $columnGroups, string $rowHeader = 'Jawatan / Gred'): void
    {
        $this->startSheet($sheetName, Statistik::REPORTS[$report]);
        $this->gradeTable($this->snapshot[$report], $columnGroups, $rowHeader);
    }

    /**
     * Two header rows (column group, then column), a heading row per group, its rows, its subtotal, then the grand total.
     *
     * @param  array{groups: list<array{label: string, rows: list<array{label: string, indent?: bool, cells: array<string, int|null>}>, total: array<string, int>}>, total: array<string, int>}  $result
     * @param  list<array{label: string|null, columns: array<string, string>}>  $columnGroups
     */
    private function gradeTable(array $result, array $columnGroups, string $rowHeader): void
    {
        $keys = [];
        $groupRow = [$rowHeader];
        $columnRow = [null];
        $firstHeaderRow = $this->rowNumber + 1;

        foreach ($columnGroups as $group) {
            $start = count($groupRow);

            foreach ($group['columns'] as $key => $label) {
                $keys[] = $key;
                $groupRow[] = $group['label'] === null ? $label : null;
                $columnRow[] = $group['label'] === null ? null : $label;
            }

            if ($group['label'] === null) {
                for ($column = $start; $column < count($groupRow); $column++) {
                    $this->options->mergeCells($column, $firstHeaderRow, $column, $firstHeaderRow + 1, $this->sheetIndex);
                }

                continue;
            }

            $groupRow[$start] = $group['label'];

            if (count($group['columns']) > 1) {
                $this->options->mergeCells($start, $firstHeaderRow, count($groupRow) - 1, $firstHeaderRow, $this->sheetIndex);
            }
        }

        $this->options->mergeCells(0, $firstHeaderRow, 0, $firstHeaderRow + 1, $this->sheetIndex);
        $this->headerRow($groupRow);
        $this->headerRow($columnRow);

        $cellsOf = fn (array $cells): array => array_map(fn (string $key): mixed => $cells[$key] ?? null, $keys);

        foreach ($result['groups'] as $group) {
            $this->writer->addRow(Row::fromValues([$group['label']], $this->groupStyle()));
            $this->rowNumber++;

            foreach ($group['rows'] as $row) {
                $label = ($row['indent'] ?? false) ? '    '.$row['label'] : $row['label'];
                $this->writer->addRow(Row::fromValues([$label, ...$cellsOf($row['cells'])]));
                $this->rowNumber++;
            }

            $this->writer->addRow(Row::fromValues(['Jumlah '.$group['label'], ...$cellsOf($group['total'])], $this->boldStyle()));
            $this->rowNumber++;
        }

        $this->writer->addRow(Row::fromValues(['Jumlah keseluruhan', ...$cellsOf($result['total'])], $this->totalStyle()));
        $this->rowNumber++;

        $this->writer->getCurrentSheet()->setColumnWidth(34, 1);
    }

    private function startSheet(string $name, string $title): void
    {
        $sheet = $this->sheetIndex === 0 && $this->rowNumber === 0
            ? $this->writer->getCurrentSheet()
            : $this->writer->addNewSheetAndMakeItCurrent();

        $sheet->setName($name);
        $this->sheetIndex = $sheet->getIndex();
        $this->rowNumber = 0;

        $period = Carbon::createFromFormat('!Y-m', $this->return->period)->locale('ms');

        $this->writer->addRow(Row::fromValues([str_starts_with($title, 'AHK') ? 'BKJ-BOR-'.$title : $title], (new Style)->setFontBold()->setFontSize(13)));
        $this->writer->addRow(Row::fromValues(['JKN', $this->snapshot['state'] ?? '']));
        $this->writer->addRow(Row::fromValues(['BULAN', mb_strtoupper($period->translatedFormat('F'))]));
        $this->writer->addRow(Row::fromValues(['TAHUN', $period->format('Y')]));
        $this->rowNumber += 4;
        $this->blank();
    }

    private function heading(string $label): void
    {
        $this->writer->addRow(Row::fromValues([$label], $this->groupStyle()));
        $this->rowNumber++;
    }

    private function pair(string $label, mixed $value, bool $bold = false): void
    {
        $this->writer->addRow(Row::fromValues([$label, $value], $bold ? $this->boldStyle() : null));
        $this->rowNumber++;
    }

    private function note(string $text): void
    {
        $this->writer->addRow(Row::fromValues([$text], (new Style)->setFontItalic()->setFontColor('6B7280')));
        $this->rowNumber++;
    }

    private function blank(): void
    {
        $this->writer->addRow(Row::fromValues([]));
        $this->rowNumber++;
    }

    /**
     * @param  list<string|null>  $labels
     */
    private function headerRow(array $labels): void
    {
        $this->writer->addRow(Row::fromValues($labels, (new Style)
            ->setFontBold()
            ->setBackgroundColor('D9E2F3')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setShouldWrapText()));
        $this->rowNumber++;
    }

    private function groupStyle(): Style
    {
        return (new Style)->setFontBold()->setBackgroundColor('F2F2F2');
    }

    private function boldStyle(): Style
    {
        return (new Style)->setFontBold();
    }

    private function totalStyle(): Style
    {
        return (new Style)->setFontBold()->setBackgroundColor('E2EFDA');
    }
}
