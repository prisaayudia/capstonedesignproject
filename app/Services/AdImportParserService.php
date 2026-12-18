<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class AdImportParserService
{
    /** @var array<int, array{IDR: int, USD: int}> */
    protected array $columnCurrencyHints = [];

    /**
     * Parse an uploaded CSV, XLSX, or XML/HTML XLS ad report and compute totals,
     * date bounds, granularity (Daily/Monthly/Yearly), and KPIs automatically.
     */
    public function parseUploadedFile(UploadedFile $file): array
    {
        $this->columnCurrencyHints = [];
        $path = $file->getRealPath();
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $rows = $this->extractRows($path, $ext);

        if (empty($rows)) {
            throw new \InvalidArgumentException('File kosong atau format isi file tidak dapat dibaca.');
        }

        $headerInfo = $this->locateHeaderMapping($rows);
        if (!$headerInfo) {
            throw new \InvalidArgumentException(
                'Header kolom tidak ditemukan. Pastikan file memuat minimal kolom Local Ad Spend, Ad Generated Sales, Impressions, Clicks, atau Ad Generated Orders.'
            );
        }

        $headerIdx = $headerInfo['header_row_index'];
        $colMap = $headerInfo['columns'];

        $parsedRows = [];
        $budgetEntries = [];
        $totalSpend = 0.0;
        $totalRevenue = 0.0;
        $totalImpressions = 0;
        $totalClicks = 0;
        $totalOrders = 0;

        $detectedGranularities = [];
        $minDate = null;
        $maxDate = null;

        for ($i = $headerIdx + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if ($this->isEmptyRow($row) || $this->isSummaryRow($row) || $this->isSubHeaderRow($row)) {
                continue;
            }

            $budget = $colMap['budget'] !== null ? $this->parseNumeric($row[$colMap['budget']] ?? null) : 0.0;
            $spend = $colMap['spend'] !== null ? $this->parseNumeric($row[$colMap['spend']] ?? null) : 0.0;
            $revenue = $colMap['revenue'] !== null ? $this->parseNumeric($row[$colMap['revenue']] ?? null) : 0.0;
            $impressions = $colMap['impressions'] !== null ? (int) round($this->parseNumeric($row[$colMap['impressions']] ?? null)) : 0;
            $clicks = $colMap['clicks'] !== null ? (int) round($this->parseNumeric($row[$colMap['clicks']] ?? null)) : 0;
            $orders = $colMap['orders'] !== null ? (int) round($this->parseNumeric($row[$colMap['orders']] ?? null)) : 0;

            $periodValues = [];
            $rowGranularity = null;
            $rowStartDate = null;
            $rowEndDate = null;

            foreach ($colMap['period_cols'] as $pIdx) {
                $rawVal = trim((string) ($row[$pIdx] ?? ''));
                if ($rawVal === '') {
                    continue;
                }
                $periodValues[] = $rawVal;
                $parsedPeriod = $this->parsePeriodCell($rawVal);
                if ($parsedPeriod['granularity'] && !$rowGranularity) {
                    $rowGranularity = $parsedPeriod['granularity'];
                }
                if ($parsedPeriod['start_date']) {
                    $rowStartDate = $rowStartDate
                        ? min($rowStartDate, $parsedPeriod['start_date'])
                        : $parsedPeriod['start_date'];
                }
                if ($parsedPeriod['end_date']) {
                    $rowEndDate = $rowEndDate
                        ? max($rowEndDate, $parsedPeriod['end_date'])
                        : $parsedPeriod['end_date'];
                }
            }

            // Skip rows with no metrics and no valid period/date (e.g. currency/unit sub-headers)
            if ($budget == 0 && $spend == 0 && $revenue == 0 && $impressions == 0 && $clicks == 0 && $orders == 0 && !$rowStartDate && !$rowEndDate && !$rowGranularity) {
                continue;
            }

            if ($rowGranularity) {
                $detectedGranularities[] = $rowGranularity;
            }
            if ($rowStartDate) {
                $minDate = $minDate ? min($minDate, $rowStartDate) : $rowStartDate;
            }
            if ($rowEndDate) {
                $maxDate = $maxDate ? max($maxDate, $rowEndDate) : $rowEndDate;
            }

            if ($budget > 0) {
                $budgetEntries[] = [
                    'date' => $rowEndDate ?? $rowStartDate ?? '',
                    'order' => count($parsedRows),
                    'budget' => $budget,
                ];
            }
            $totalSpend += $spend;
            $totalRevenue += $revenue;
            $totalImpressions += max(0, $impressions);
            $totalClicks += max(0, $clicks);
            $totalOrders += max(0, $orders);

            $rowRoas = $spend > 0 ? round($revenue / $spend, 2) : 0.0;
            $rowCtr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0;

            $parsedRows[] = [
                'period_label' => !empty($periodValues) ? implode(' - ', array_unique($periodValues)) : ('Baris ' . (count($parsedRows) + 1)),
                'granularity' => $rowGranularity ?? 'Daily',
                'budget' => round($budget, 2),
                'actual_spend' => round($spend, 2),
                'revenue' => round($revenue, 2),
                'impressions' => max(0, $impressions),
                'clicks' => max(0, $clicks),
                'orders' => max(0, $orders),
                'ctr' => $rowCtr,
                'roas' => $rowRoas,
            ];
        }

        if (empty($parsedRows)) {
            throw new \InvalidArgumentException('Tidak ditemukan baris data angka pada file yang diunggah.');
        }

        // Anggaran Iklan (Advertiser Budget) bukan dijumlahkan per baris, melainkan anggaran kampanye awal–akhir (terbaru/tetap)
        $campaignBudget = 0.0;
        if (!empty($budgetEntries)) {
            usort($budgetEntries, function ($a, $b) {
                $cmp = strcmp((string) $a['date'], (string) $b['date']);
                return $cmp !== 0 ? $cmp : ($a['order'] <=> $b['order']);
            });
            $campaignBudget = (float) end($budgetEntries)['budget'];
        }

        $kpiService = new KpiService();
        $kpis = $kpiService->calculateMetrics(
            $totalSpend,
            $totalRevenue,
            $totalImpressions,
            $totalClicks,
            $totalOrders,
            $campaignBudget
        );

        $granularityLabel = 'Daily';
        if (!empty($detectedGranularities)) {
            $counts = array_count_values($detectedGranularities);
            arsort($counts);
            $granularityLabel = (string) array_key_first($counts);
        }

        return [
            'file_name' => $file->getClientOriginalName(),
            'row_count' => count($parsedRows),
            'period_granularity' => $granularityLabel,
            'start_date' => $minDate,
            'end_date' => $maxDate ?? $minDate,
            'report_date' => $maxDate ?? $minDate,
            'has_budget_column' => $colMap['budget'] !== null,
            'totals' => [
                'budget' => $colMap['budget'] !== null ? round($campaignBudget, 2) : null,
                'actual_spend' => round($totalSpend, 2),
                'revenue' => round($totalRevenue, 2),
                'impressions' => $totalImpressions,
                'clicks' => $totalClicks,
                'orders' => $totalOrders,
            ],
            'kpis' => $kpis,
            'detected_columns' => $headerInfo['labels'],
            'rows' => array_slice($parsedRows, 0, 50),
        ];
    }

    /**
     * Dispatch reader based on extension and magic signature.
     */
    protected function extractRows(string $path, string $ext): array
    {
        $head = @file_get_contents($path, false, null, 0, 512) ?: '';

        // OOXML (.xlsx) starts with ZIP signature "PK"
        if ($ext === 'xlsx' || str_starts_with($head, "PK\x03\x04")) {
            return $this->readXlsx($path);
        }

        // Legacy HTML/XML exports saved with .xls extension
        if ($ext === 'xls' || str_contains(strtolower($head), '<html') || str_contains(strtolower($head), '<workbook')) {
            if (str_starts_with($head, "\xD0\xCF\x11\xE0")) {
                throw new \InvalidArgumentException('Format Excel biner lama (.xls 97-2003) belum didukung langsung. Silakan Save As menjadi .xlsx atau .csv.');
            }
            return $this->readMarkupTable($path);
        }

        return $this->readCsv($path);
    }

    /**
     * Read comma-, semicolon-, or tab-delimited CSV safely.
     */
    protected function readCsv(string $path): array
    {
        $content = @file_get_contents($path);
        if ($content === false) {
            return [];
        }

        // Strip UTF-8 BOM
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $lines = preg_split("/\r\n|\n|\r/", $content);
        $sample = implode("\n", array_slice(array_filter($lines, fn($l) => trim($l) !== ''), 0, 5));

        $delimiters = [',' => 0, ';' => 0, "\t" => 0];
        foreach ($delimiters as $delim => &$score) {
            $score = substr_count($sample, $delim);
        }
        arsort($delimiters);
        $bestDelim = (string) array_key_first($delimiters);
        if ($delimiters[$bestDelim] === 0) {
            $bestDelim = ',';
        }

        $rows = [];
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        while (($data = fgetcsv($handle, 0, $bestDelim)) !== false) {
            $rows[] = array_map(fn($v) => trim((string) $v), $data);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * Read modern Excel (.xlsx) natively via ZipArchive + SimpleXML.
     */
    protected function readXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('File Excel (.xlsx) tidak valid atau rusak.');
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xml = @simplexml_load_string($ssXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) ($r->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // Determine first worksheet path via workbook.xml + rels fallback to sheet1.xml
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $wbXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wbXml !== false && $relsXml !== false) {
            $wb = @simplexml_load_string($wbXml);
            $rels = @simplexml_load_string($relsXml);
            $relMap = [];
            if ($rels) {
                foreach ($rels->Relationship as $rel) {
                    $relMap[(string) $rel['Id']] = (string) $rel['Target'];
                }
            }
            if ($wb && isset($wb->sheets->sheet[0])) {
                $rAttrs = $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = (string) ($rAttrs['id'] ?? '');
                if ($rId && isset($relMap[$rId])) {
                    $target = ltrim($relMap[$rId], '/');
                    if (!str_starts_with($target, 'xl/')) {
                        $target = 'xl/' . $target;
                    }
                    if ($zip->locateName($target) !== false) {
                        $sheetPath = $target;
                    }
                }
            }
        }

        $styleNumFmts = [];
        $stylesXml = $zip->getFromName('xl/styles.xml');
        if ($stylesXml !== false) {
            $st = @simplexml_load_string($stylesXml);
            if ($st) {
                $customFmts = [];
                if (isset($st->numFmts->numFmt)) {
                    foreach ($st->numFmts->numFmt as $nf) {
                        $customFmts[(int) $nf['numFmtId']] = (string) $nf['formatCode'];
                    }
                }
                if (isset($st->cellXfs->xf)) {
                    foreach ($st->cellXfs->xf as $xf) {
                        $nfId = (int) ($xf['numFmtId'] ?? 0);
                        $styleNumFmts[] = $customFmts[$nfId] ?? '';
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName($sheetPath);
        $zip->close();

        if ($sheetXml === false) {
            throw new \InvalidArgumentException('Worksheet di dalam file Excel (.xlsx) tidak ditemukan.');
        }

        $sheet = @simplexml_load_string($sheetXml);
        if (!$sheet || !isset($sheet->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $rowNode) {
            $rowData = [];
            $maxCol = 0;
            foreach ($rowNode->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $ref !== '' ? $this->excelRefToColIndex($ref) : count($rowData);
                $maxCol = max($maxCol, $colIdx);

                $styleAttr = isset($cell['s']) ? (int) $cell['s'] : null;
                if ($styleAttr !== null && isset($styleNumFmts[$styleAttr])) {
                    $fmt = strtolower($styleNumFmts[$styleAttr]);
                    if ($fmt !== '') {
                        if (!isset($this->columnCurrencyHints[$colIdx])) {
                            $this->columnCurrencyHints[$colIdx] = ['IDR' => 0, 'USD' => 0];
                        }
                        if (str_contains($fmt, 'rp') || str_contains($fmt, 'idr')) {
                            $this->columnCurrencyHints[$colIdx]['IDR']++;
                        } elseif (str_contains($fmt, '$') || str_contains($fmt, 'usd')) {
                            $this->columnCurrencyHints[$colIdx]['USD']++;
                        }
                    }
                }

                $type = (string) ($cell['t'] ?? '');
                $value = '';
                if ($type === 's') {
                    $ssIndex = (int) ($cell->v ?? 0);
                    $value = $sharedStrings[$ssIndex] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) ($cell->is->t ?? '');
                } else {
                    $value = (string) ($cell->v ?? '');
                }

                $rowData[$colIdx] = trim($value);
            }

            $normalized = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $normalized[] = $rowData[$c] ?? '';
            }
            $rows[] = $normalized;
        }

        return $rows;
    }

    /**
     * Read HTML/XML-based .xls exports cleanly.
     */
    protected function readMarkupTable(string $path): array
    {
        $content = @file_get_contents($path) ?: '';
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML($content);
        libxml_clear_errors();

        $rows = [];
        foreach ($dom->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $child) {
                if (in_array(strtolower($child->nodeName), ['th', 'td'], true)) {
                    $cells[] = trim(preg_replace('/\s+/', ' ', $child->textContent));
                }
            }
            if (!empty($cells)) {
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    protected function excelRefToColIndex(string $ref): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $index - 1);
    }

    /**
     * Locate header row and resolve metric + period column indices.
     */
    protected function locateHeaderMapping(array $rows): ?array
    {
        $maxScan = min(20, count($rows));
        $bestMatch = null;
        $bestScore = 0;

        for ($r = 0; $r < $maxScan; $r++) {
            $row = $rows[$r];
            $cols = [
                'period_cols' => [],
                'budget' => null,
                'spend' => null,
                'revenue' => null,
                'impressions' => null,
                'clicks' => null,
                'orders' => null,
            ];
            $budgetCandidates = [];
            $spendCandidates = [];
            $revenueCandidates = [];
            $labels = [];
            $metricHits = 0;

            foreach ($row as $idx => $cell) {
                $norm = strtolower(trim(preg_replace('/\s+/', ' ', (string) $cell)));
                if ($norm === '') {
                    continue;
                }

                // Period / Daily/Monthly/Yearly columns (supports duplicate adjacent columns)
                if (
                    str_contains($norm, 'daily/monthly/yearly') ||
                    str_contains($norm, 'daily / monthly / yearly') ||
                    in_array($norm, ['date', 'tanggal', 'period', 'periode', 'month', 'bulan', 'year', 'tahun', 'day', 'hari', 'report date', 'waktu'], true)
                ) {
                    $cols['period_cols'][] = $idx;
                    $labels[] = trim((string) $cell);
                    continue;
                }

                if (str_contains($norm, 'advertiser budget') || str_contains($norm, 'anggaran iklan') || str_contains($norm, 'campaign budget') || str_contains($norm, 'daily budget') || str_contains($norm, 'total budget') || $norm === 'budget' || $norm === 'anggaran') {
                    $budgetCandidates[] = $idx;
                    continue;
                }

                if (str_contains($norm, 'local ad spend') || str_contains($norm, 'ad spend') || str_contains($norm, 'actual spend') || str_contains($norm, 'biaya iklan') || str_contains($norm, 'local spend') || preg_match('/\bspend\b/', $norm) || $norm === 'biaya') {
                    $spendCandidates[] = $idx;
                    continue;
                }

                if (str_contains($norm, 'ad generated sales') || str_contains($norm, 'generated sales') || str_contains($norm, 'gross sales') || str_contains($norm, 'pendapatan') || str_contains($norm, 'omzet') || preg_match('/\b(sales|revenue|gmv)\b/', $norm)) {
                    $revenueCandidates[] = $idx;
                    continue;
                }

                if ($cols['impressions'] === null && (str_contains($norm, 'impression') || str_contains($norm, 'tayangan') || $norm === 'impr')) {
                    $cols['impressions'] = $idx;
                    $labels[] = trim((string) $cell);
                    $metricHits++;
                    continue;
                }

                if ($cols['clicks'] === null && (str_contains($norm, 'click') || $norm === 'klik' || str_contains($norm, 'jumlah klik'))) {
                    $cols['clicks'] = $idx;
                    $labels[] = trim((string) $cell);
                    $metricHits++;
                    continue;
                }

                if ($cols['orders'] === null && (str_contains($norm, 'ad generated order') || str_contains($norm, 'generated order') || in_array($norm, ['orders', 'order', 'pesanan', 'jumlah pesanan', 'conversions'], true))) {
                    $cols['orders'] = $idx;
                    $labels[] = trim((string) $cell);
                    $metricHits++;
                    continue;
                }
            }

            if (!empty($budgetCandidates)) {
                $cols['budget'] = $this->pickIdrMoneyColumn($budgetCandidates, $rows, $r);
                $labels[] = trim((string) ($row[$cols['budget']] ?? 'Advertiser Budget'));
                $metricHits++;
            }
            if (!empty($spendCandidates)) {
                $cols['spend'] = $this->pickIdrMoneyColumn($spendCandidates, $rows, $r);
                $labels[] = trim((string) ($row[$cols['spend']] ?? 'Local Ad Spend'));
                $metricHits++;
            }
            if (!empty($revenueCandidates)) {
                $cols['revenue'] = $this->pickIdrMoneyColumn($revenueCandidates, $rows, $r);
                $labels[] = trim((string) ($row[$cols['revenue']] ?? 'Ad Generated Sales'));
                $metricHits++;
            }

            if ($metricHits >= 2 && $metricHits > $bestScore) {
                // Also capture period columns on the row right above if the export split them across 2 header rows
                if (empty($cols['period_cols']) && $r > 0) {
                    foreach ($rows[$r - 1] as $pIdx => $pCell) {
                        $pNorm = strtolower(trim(preg_replace('/\s+/', ' ', (string) $pCell)));
                        if (str_contains($pNorm, 'daily/monthly/yearly') || in_array($pNorm, ['date', 'tanggal', 'periode'], true)) {
                            $cols['period_cols'][] = $pIdx;
                        }
                    }
                }

                $bestScore = $metricHits;
                $bestMatch = [
                    'header_row_index' => $r,
                    'columns' => $cols,
                    'labels' => array_values(array_unique($labels)),
                ];
            }
        }

        return $bestMatch;
    }

    protected function pickIdrMoneyColumn(array $candidates, array $rows, int $headerIdx): int
    {
        if (count($candidates) === 1) {
            return $candidates[0];
        }

        $bestIdx = $candidates[0];
        $bestScore = -999999;

        foreach ($candidates as $idx) {
            $score = 0;
            $header = strtolower(trim((string) ($rows[$headerIdx][$idx] ?? '')));
            $subHeader = strtolower(trim((string) ($rows[$headerIdx + 1][$idx] ?? '')));

            // 1. Header currency & locality cues
            if (preg_match('/\b(idr|rp|rupiah)\b/', $header) || str_contains($header, '(idr)') || str_contains($header, '(rp)')) {
                $score += 1000;
            }
            if (str_contains($header, 'local')) {
                $score += 400;
            }
            if (preg_match('/\b(usd|us\$)\b/', $header) || str_contains($header, '$')) {
                $score -= 1000;
            }

            // 2. Sub-header row currency label cues ("USD" vs "IDR")
            if (preg_match('/\b(idr|rp)\b/', $subHeader)) {
                $score += 800;
            } elseif (preg_match('/\b(usd|us\$)\b/', $subHeader) || str_contains($subHeader, '$')) {
                $score -= 800;
            }

            // 3. Excel XML currency number format hints
            $hint = $this->columnCurrencyHints[$idx] ?? ['IDR' => 0, 'USD' => 0];
            if ($hint['IDR'] > $hint['USD']) {
                $score += 600;
            } elseif ($hint['USD'] > $hint['IDR']) {
                $score -= 600;
            }

            // 4. Sample data cell currency markers & magnitude (IDR >= 1000 vs USD < 500)
            $maxVal = 0.0;
            $idrCellHits = 0;
            $usdCellHits = 0;
            $scanEnd = min(count($rows), $headerIdx + 12);
            for ($r = $headerIdx + 1; $r < $scanEnd; $r++) {
                $rawCell = trim((string) ($rows[$r][$idx] ?? ''));
                if ($rawCell === '') {
                    continue;
                }
                $lowCell = strtolower($rawCell);
                if (str_contains($lowCell, 'rp') || str_contains($lowCell, 'idr')) {
                    $idrCellHits++;
                }
                if (str_contains($lowCell, '$') || str_contains($lowCell, 'usd')) {
                    $usdCellHits++;
                }
                $num = $this->parseNumeric($rawCell);
                if ($num > $maxVal) {
                    $maxVal = $num;
                }
            }

            if ($idrCellHits > $usdCellHits) {
                $score += 500;
            } elseif ($usdCellHits > $idrCellHits) {
                $score -= 500;
            }

            if ($maxVal >= 1000) {
                $score += 200;
            } elseif ($maxVal > 0 && $maxVal < 500) {
                $score -= 100;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIdx = $idx;
            }
        }

        return $bestIdx;
    }

    protected function isSubHeaderRow(array $row): bool
    {
        $hasCurrencyLabel = false;
        foreach ($row as $cell) {
            $t = strtolower(trim((string) $cell));
            if ($t === '') {
                continue;
            }
            if (in_array($t, ['idr', 'usd', 'rp', 'us$', 'currency', 'mata uang'], true)) {
                $hasCurrencyLabel = true;
                continue;
            }
            return false;
        }
        return $hasCurrencyLabel;
    }

    protected function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }
        return true;
    }

    protected function isSummaryRow(array $row): bool
    {
        for ($i = 0; $i < min(3, count($row)); $i++) {
            $val = strtolower(trim((string) ($row[$i] ?? '')));
            if (in_array($val, ['total', 'grand total', 'subtotal', 'summary', 'ringkasan', 'jumlah', 'all'], true) || str_starts_with($val, 'total ')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Parse Indonesian or English formatted numbers (e.g. "Rp 1.500.000", "1,500,000.50", "150000").
     */
    protected function parseNumeric($val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            return (float) $val;
        }

        $str = trim((string) $val);
        $str = str_ireplace(['rp', 'idr', '$', ' '], '', $str);
        $str = preg_replace('/[^0-9,.\-]/', '', $str);

        if ($str === '' || $str === '-' || $str === '.' || $str === ',') {
            return 0.0;
        }

        $hasDot = str_contains($str, '.');
        $hasComma = str_contains($str, ',');

        if ($hasDot && $hasComma) {
            // Whichever separator appears last is decimal
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif ($hasComma) {
            $parts = explode(',', $str);
            if (count($parts) > 2 || strlen(end($parts)) === 3) {
                $str = str_replace(',', '', $str);
            } else {
                $str = str_replace(',', '.', $str);
            }
        } elseif ($hasDot) {
            $parts = explode('.', $str);
            // Multiple dots or trailing 3 digits ("150.000") treated as thousands separator
            if (count($parts) > 2 || (strlen(end($parts)) === 3 && (int) $parts[0] >= 1)) {
                $str = str_replace('.', '', $str);
            }
        }

        return is_numeric($str) ? (float) $str : 0.0;
    }

    /**
     * Parse Daily/Monthly/Yearly value or Excel serial into granularity & [start_date, end_date].
     */
    protected function parsePeriodCell(string $raw): array
    {
        $val = trim($raw);
        $lower = strtolower($val);

        if (in_array($lower, ['daily', 'harian'], true)) {
            return ['granularity' => 'Daily', 'start_date' => null, 'end_date' => null];
        }
        if (in_array($lower, ['monthly', 'bulanan'], true)) {
            return ['granularity' => 'Monthly', 'start_date' => null, 'end_date' => null];
        }
        if (in_array($lower, ['yearly', 'tahunan'], true)) {
            return ['granularity' => 'Yearly', 'start_date' => null, 'end_date' => null];
        }

        // Excel serial date number (approx 1982..2091)
        if (is_numeric($val)) {
            $num = (float) $val;
            if ($num >= 30000 && $num <= 70000) {
                $dt = Carbon::createFromTimestampUTC(((int) round($num) - 25569) * 86400);
                return ['granularity' => 'Daily', 'start_date' => $dt->toDateString(), 'end_date' => $dt->toDateString()];
            }
            if (preg_match('/^(20\d{2})$/', $val, $m)) {
                return ['granularity' => 'Yearly', 'start_date' => "{$m[1]}-01-01", 'end_date' => "{$m[1]}-12-31"];
            }
        }

        // Indonesian month names translation for Carbon parsing
        $idMonths = [
            'januari' => 'January', 'februari' => 'February', 'maret' => 'March', 'april' => 'April',
            'mei' => 'May', 'juni' => 'June', 'juli' => 'July', 'agustus' => 'August', 'agt' => 'Aug',
            'september' => 'September', 'oktober' => 'October', 'okt' => 'Oct', 'november' => 'November',
            'desember' => 'December', 'des' => 'Dec',
        ];
        $normVal = str_ireplace(array_keys($idMonths), array_values($idMonths), $val);

        // Month format YYYY-MM
        if (preg_match('/^(20\d{2})[-\/](0?[1-9]|1[0-2])$/', $normVal, $m)) {
            $dt = Carbon::createFromDate((int) $m[1], (int) $m[2], 1);
            return ['granularity' => 'Monthly', 'start_date' => $dt->startOfMonth()->toDateString(), 'end_date' => $dt->endOfMonth()->toDateString()];
        }

        // "Dec 2026" or "December 2026"
        if (preg_match('/^[A-Za-z]{3,9}\s+20\d{2}$/', $normVal)) {
            try {
                $dt = Carbon::parse('1 ' . $normVal);
                return ['granularity' => 'Monthly', 'start_date' => $dt->startOfMonth()->toDateString(), 'end_date' => $dt->endOfMonth()->toDateString()];
            } catch (\Throwable $e) {
            }
        }

        // Explicit range e.g. "2026-12-01 - 2026-12-07"
        if (preg_match('/(.+?)\s+(?:-|to|s\/d)\s+(.+)/i', $normVal, $rm)) {
            $p1 = $this->parseSingleDate($rm[1]);
            $p2 = $this->parseSingleDate($rm[2]);
            if ($p1 && $p2) {
                return ['granularity' => 'Daily', 'start_date' => min($p1, $p2), 'end_date' => max($p1, $p2)];
            }
        }

        $single = $this->parseSingleDate($normVal);
        if ($single) {
            return ['granularity' => 'Daily', 'start_date' => $single, 'end_date' => $single];
        }

        return ['granularity' => null, 'start_date' => null, 'end_date' => null];
    }

    protected function parseSingleDate(string $val): ?string
    {
        $val = trim($val);
        if ($val === '') {
            return null;
        }

        // Strip trailing time if present (e.g. "2026-12-01 00:00:00")
        $val = preg_replace('/\s+\d{1,2}:\d{2}(:\d{2})?$/', '', $val);

        if (preg_match('/^(20\d{2})[-\/](\d{1,2})[-\/](\d{1,2})$/', $val, $m)) {
            try {
                return Carbon::createFromDate((int) $m[1], (int) $m[2], (int) $m[3])->toDateString();
            } catch (\Throwable $e) {
                return null;
            }
        }

        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](20\d{2})$/', $val, $m)) {
            $p1 = (int) $m[1];
            $p2 = (int) $m[2];
            $yr = (int) $m[3];
            try {
                if ($p2 > 12) {
                    return Carbon::createFromDate($yr, $p1, $p2)->toDateString();
                }
                return Carbon::createFromDate($yr, $p2, $p1)->toDateString();
            } catch (\Throwable $e) {
                return null;
            }
        }

        try {
            return Carbon::parse($val)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
