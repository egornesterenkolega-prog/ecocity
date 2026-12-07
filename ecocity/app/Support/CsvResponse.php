<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV для Microsoft Excel: UTF-8 с BOM, разделитель «;», первая строка — заголовки, потоковая выдача. */
class CsvResponse
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int,scalar|null>>  $rows  (можно передать lazy()/cursor() — не загружается в память целиком)
     */
    public static function stream(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row), ';', '"', '\\');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Защита от CSV-инъекций (формулы в Excel) + телефон как текст. */
    private static function cell(mixed $v): string
    {
        $s = (string) $v;
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true) && ! preg_match('/^[+-]?\d+([.,]\d+)?$/', $s) && ! preg_match('/^\+7\d{10}$/', $s)) {
            return "'".$s;
        }

        return $s;
    }
}
