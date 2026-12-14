<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LogController extends Controller
{
    /**
     * Display parsed Laravel logs with filtering and pagination.
     */
    public function index(Request $request): View
    {
        $logPath = storage_path('logs/laravel.log');
        $exists = file_exists($logPath);
        $fileSizeBytes = $exists ? (filesize($logPath) ?: 0) : 0;
        $fileSizeFormatted = $this->formatBytes($fileSizeBytes);
        $lastModified = $exists && $fileSizeBytes > 0 ? Carbon::createFromTimestamp(filemtime($logPath)) : null;

        $parsedEntries = $exists && $fileSizeBytes > 0 ? $this->parseLogFile($logPath) : [];

        // Level counts before search/level filter
        $levelCounts = [
            'all' => count($parsedEntries),
            'error' => 0,
            'warning' => 0,
            'info' => 0,
            'debug' => 0,
        ];

        foreach ($parsedEntries as $entry) {
            $lvl = strtolower($entry['level']);
            if (in_array($lvl, ['error', 'critical', 'alert', 'emergency'])) {
                $levelCounts['error']++;
            } elseif (in_array($lvl, ['warning', 'notice'])) {
                $levelCounts['warning']++;
            } elseif ($lvl === 'info') {
                $levelCounts['info']++;
            } elseif ($lvl === 'debug') {
                $levelCounts['debug']++;
            }
        }

        // Apply filters
        $search = trim((string) $request->input('search', ''));
        $levelFilter = strtolower(trim((string) $request->input('level', '')));

        if ($search !== '' || $levelFilter !== '') {
            $parsedEntries = array_filter($parsedEntries, function ($entry) use ($search, $levelFilter) {
                // Filter by level
                if ($levelFilter !== '') {
                    $lvl = strtolower($entry['level']);
                    if ($levelFilter === 'error' && ! in_array($lvl, ['error', 'critical', 'alert', 'emergency'])) {
                        return false;
                    } elseif ($levelFilter === 'warning' && ! in_array($lvl, ['warning', 'notice'])) {
                        return false;
                    } elseif ($levelFilter === 'info' && $lvl !== 'info') {
                        return false;
                    } elseif ($levelFilter === 'debug' && $lvl !== 'debug') {
                        return false;
                    }
                }

                // Filter by search query
                if ($search !== '') {
                    $searchLower = strtolower($search);
                    $foundInMsg = str_contains(strtolower($entry['message']), $searchLower);
                    $foundInStack = str_contains(strtolower($entry['stack']), $searchLower);
                    $foundInTime = str_contains(strtolower($entry['timestamp']), $searchLower);

                    if (! $foundInMsg && ! $foundInStack && ! $foundInTime) {
                        return false;
                    }
                }

                return true;
            });
        }

        // Paginate results (25 per page)
        $perPage = 25;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $currentItems = array_slice($parsedEntries, ($currentPage - 1) * $perPage, $perPage);
        $paginator = new LengthAwarePaginator(
            $currentItems,
            count($parsedEntries),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.logs.index', [
            'entries' => $paginator,
            'levelCounts' => $levelCounts,
            'fileSizeFormatted' => $fileSizeFormatted,
            'fileSizeBytes' => $fileSizeBytes,
            'lastModified' => $lastModified,
            'exists' => $exists,
            'currentSearch' => $search,
            'currentLevel' => $levelFilter,
        ]);
    }

    /**
     * Download the raw laravel.log file.
     */
    public function download(): BinaryFileResponse|RedirectResponse
    {
        $logPath = storage_path('logs/laravel.log');

        if (! file_exists($logPath) || filesize($logPath) === 0) {
            return redirect()->route('admin.logs.index')
                ->with('error', 'Log file is currently empty or does not exist.');
        }

        $filename = 'laravel-log-'.now()->format('Y-m-d_H-i-s').'.log';

        return response()->download($logPath, $filename, [
            'Content-Type' => 'text/plain',
        ]);
    }

    /**
     * Clear / empty the laravel.log file.
     */
    public function clear(): RedirectResponse
    {
        $logPath = storage_path('logs/laravel.log');

        if (file_exists($logPath)) {
            $handle = @fopen($logPath, 'w');
            if ($handle) {
                fclose($handle);
            } else {
                @file_put_contents($logPath, '');
            }
            clearstatcache(true, $logPath);
        }

        return redirect()->route('admin.logs.index')
            ->with('success', 'Application log file cleared successfully!');
    }

    /**
     * Parse the log file into structured entries in reverse order (newest first).
     *
     * @return list<array{id: string, timestamp: string, env: string, level: string, message: string, stack: string}>
     */
    protected function parseLogFile(string $filePath): array
    {
        $entries = [];
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            return [];
        }

        // If file is larger than 10MB, seek to the last 10MB to prevent memory exhaustion
        $maxBytes = 10 * 1024 * 1024;
        $size = filesize($filePath) ?: 0;
        if ($size > $maxBytes) {
            fseek($handle, $size - $maxBytes);
            // discard partial first line
            fgets($handle);
        }

        $currentEntry = null;
        $entryIndex = 0;

        while (($line = fgets($handle)) !== false) {
            // Regex to match: [YYYY-MM-DD HH:MM:SS] environment.LEVEL: Message
            if (preg_match('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?)\]\s+([a-zA-Z0-9_\-]+)\.([A-Z]+):\s*(.*)$/', $line, $matches)) {
                if ($currentEntry !== null) {
                    $entries[] = $currentEntry;
                }

                $entryIndex++;
                $currentEntry = [
                    'id' => 'log-entry-'.$entryIndex,
                    'timestamp' => $matches[1],
                    'env' => $matches[2],
                    'level' => strtoupper($matches[3]),
                    'message' => trim($matches[4]),
                    'stack' => '',
                ];
            } elseif ($currentEntry !== null) {
                $currentEntry['stack'] .= $line;
            }
        }

        if ($currentEntry !== null) {
            $entries[] = $currentEntry;
        }

        fclose($handle);

        // Clean up stack traces
        foreach ($entries as &$e) {
            $e['stack'] = trim($e['stack']);
        }
        unset($e);

        // Reverse to display latest logs first
        return array_reverse($entries);
    }

    /**
     * Human readable byte formatting.
     */
    protected function formatBytes(int $bytes, int $precision = 1): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / (1024 ** $power), $precision).' '.$units[$power];
    }
}
