<?php

class AdminReportController extends Controller
{
    protected string $portal = 'admin';

    public function __construct()
    {
        require_admin();
    }

    public function index(): void
    {
        [$key, $from, $to, $q] = $this->input();
        $def  = Report::DEFS[$key];
        $rows = (new Report())->run($key, $from, $to, $q, 500);

        $this->view('reports', [
            'title' => 'Reports', 'active' => 'reports', 'key' => $key, 'from' => $from, 'to' => $to, 'q' => $q,
            'titles' => array_map(fn($d) => $d['title'], Report::DEFS), 'cols' => $def['cols'], 'rows' => $rows,
            'canSearch' => $def['q'] !== null, 'usesDates' => str_contains($def['sql'], ':from'),
            'sumLabel' => $def['sum'] ? ucwords(str_replace('_', ' ', $def['sum'])) : null,
            'sum' => $def['sum'] ? array_sum(array_map(fn($r) => (float) $r[$def['sum']], $rows)) : null,
            'exportUrl' => admin_url('/reports/export') . '?' . http_build_query(['report' => $key, 'from' => $from, 'to' => $to, 'q' => $q]),
        ], 'admin');
    }

    public function export(): void
    {
        [$key, $from, $to, $q] = $this->input();
        $def  = Report::DEFS[$key];
        $rows = (new Report())->run($key, $from, $to, $q, 10000);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report-' . $key . '-' . date('Ymd') . '.csv"');
        header('X-Content-Type-Options: nosniff');

        // Excel mein formula ban kar na chal jaye (CSV injection se bachao)
        $safe = fn($v) => (is_string($v) && $v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map(fn($c) => $c[0], $def['cols']));
        foreach ($rows as $r) {
            fputcsv($out, array_map(fn($c) => $safe($r[$c[1]] ?? ''), $def['cols']));
        }
        fclose($out);
        exit;
    }

    private function input(): array
    {
        $key = is_string($_GET['report'] ?? null) ? $_GET['report'] : '';
        if (!isset(Report::DEFS[$key])) {
            $key = 'daily_sales';
        }

        $from = $this->date($_GET['from'] ?? '', date('Y-m-d', strtotime('-30 days')));
        $to   = $this->date($_GET['to'] ?? '', date('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';

        return [$key, $from, $to, $q];
    }

    private function date($value, string $default): string
    {
        $d = is_string($value) ? DateTime::createFromFormat('Y-m-d', $value) : false;

        return ($d && $d->format('Y-m-d') === $value) ? $value : $default;
    }
}