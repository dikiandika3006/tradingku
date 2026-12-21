<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Info deploy terakhir untuk ditampilkan di sidebar.
 *
 * Sumber utama: folder .git di root aplikasi (Hostinger Git deploy melakukan
 * git pull ke public_html). Waktu diambil dari baris terakhir .git/logs/HEAD,
 * yaitu saat HEAD terakhir berpindah (pull/commit), bukan waktu commit dibuat.
 * Cadangan: file storage/app/last_deploy dari deploy.sh lama.
 */
class LastDeploy
{
    /** @return array{time: Carbon, sha: string, message: ?string}|null */
    public static function get(): ?array
    {
        return self::fromGit(base_path('.git')) ?? self::fromStamp(storage_path('app/last_deploy'));
    }

    protected static function fromGit(string $git): ?array
    {
        if (!is_file("$git/HEAD")) {
            return null;
        }

        $sha = self::resolveHead($git);
        if (!$sha) {
            return null;
        }

        $time = null;
        $message = null;

        // Format baris reflog: "<lama> <baru> <nama> <email> <unix> <zona>\t<pesan>"
        $log = self::lastLine("$git/logs/HEAD");
        if ($log && preg_match('/^[0-9a-f]{40} ([0-9a-f]{40}) .*? (\d{9,}) [+-]\d{4}\t(.*)$/', $log, $m) && $m[1] === $sha) {
            $time = (int) $m[2];
            $message = $m[3];
        }

        // Tanpa reflog: pakai waktu ubah file yang disentuh saat pull
        if ($time === null) {
            foreach (['FETCH_HEAD', 'ORIG_HEAD', 'HEAD'] as $f) {
                if (is_file("$git/$f")) {
                    $time = max($time ?? 0, (int) filemtime("$git/$f"));
                }
            }
        }

        return [
            'time' => Carbon::createFromTimestamp($time, 'Asia/Jakarta'),
            'sha' => substr($sha, 0, 7),
            'message' => $message,
        ];
    }

    protected static function fromStamp(string $stamp): ?array
    {
        if (!is_file($stamp)) {
            return null;
        }

        return [
            'time' => Carbon::createFromTimestamp(filemtime($stamp), 'Asia/Jakarta'),
            'sha' => substr(trim((string) @file_get_contents($stamp)), 0, 7),
            'message' => null,
        ];
    }

    protected static function resolveHead(string $git): ?string
    {
        $head = trim((string) @file_get_contents("$git/HEAD"));
        if (preg_match('/^[0-9a-f]{40}$/', $head)) {
            return $head; // detached HEAD
        }
        if (!str_starts_with($head, 'ref: ')) {
            return null;
        }

        $ref = substr($head, 5);
        if (is_file("$git/$ref")) {
            return trim((string) @file_get_contents("$git/$ref")) ?: null;
        }

        // Ref yang sudah di-pack
        foreach (@file("$git/packed-refs", FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            if (str_ends_with($line, " $ref")) {
                return substr($line, 0, 40);
            }
        }

        return null;
    }

    protected static function lastLine(string $file): ?string
    {
        if (!is_file($file) || !($fh = @fopen($file, 'rb'))) {
            return null;
        }

        // Cukup baca ujung file; reflog bisa panjang
        $size = filesize($file);
        fseek($fh, max(0, $size - 4096));
        $tail = (string) fread($fh, 4096);
        fclose($fh);

        $lines = array_filter(explode("\n", $tail), 'strlen');

        return $lines ? end($lines) : null;
    }
}
