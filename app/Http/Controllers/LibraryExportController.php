<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Export\LibraryExportService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Descarga segura del respaldo personal de biblioteca en formato JSON o CSV.
 */
final class LibraryExportController extends Controller
{
    public function __invoke(string $format, LibraryExportService $exporter): Response
    {
        $user = Auth::user();
        $date = now()->format('Y-m-d');

        if ($format === 'csv') {
            $csv = $exporter->buildCsvString($user);

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"frickend-biblioteca-{$date}.csv\"",
                'Cache-Control' => 'no-store, private',
            ]);
        }

        $json = json_encode(
            $exporter->buildJsonPayload($user),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ) ?: '{}';

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"frickend-biblioteca-{$date}.json\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
