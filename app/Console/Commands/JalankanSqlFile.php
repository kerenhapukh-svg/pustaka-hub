<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

/**
 * Menjalankan berkas .sql (db/*.sql) memakai koneksi aplikasi dan mencetak
 * hasilnya sebagai tabel teks. Dipakai untuk mereproduksi bukti eksekusi
 * (Lampiran G) tanpa bergantung pada antarmuka klien MySQL tertentu.
 *
 *   php artisan pustaka:sql db/03_queries.sql
 */
class JalankanSqlFile extends Command
{
    protected $signature = 'pustaka:sql
                            {file : Path berkas .sql, mis. db/03_queries.sql}
                            {--continue : Lanjutkan walaupun ada statement yang gagal}';

    protected $description = 'Jalankan berkas SQL dan tampilkan hasil tiap statement';

    public function handle(): int
    {
        $file = $this->argument('file');
        $path = is_file($file) ? $file : base_path($file);

        if (! is_file($path)) {
            $this->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $pdo = DB::connection()->getPdo();
        $statements = $this->pecahStatement(file_get_contents($path));
        $gagal = 0;
        $nomor = 0;

        foreach ($statements as $sql) {
            $nomor++;

            if ($this->hanyaKomentar($sql)) {
                continue;
            }

            $bersih = $this->buangKomentarAwal($sql);

            $this->line('');
            $this->line('<fg=yellow>['.$nomor.']</> '.$this->ringkas($sql));

            try {
                $jenis = strtoupper(strtok($bersih, " \t\r\n("));

                if (in_array($jenis, ['SELECT', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN', 'WITH', 'TABLE'], true)) {
                    $stmt = $pdo->query($bersih);
                    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
                    $stmt?->closeCursor();

                    if ($rows === []) {
                        $this->line('    (0 baris)');
                    } else {
                        $this->cetakTabel($rows);
                        $this->line('    ('.count($rows).' baris)');
                    }
                } else {
                    $affected = $pdo->exec($bersih);
                    $this->line('    OK — '.$affected.' baris terpengaruh');
                }
            } catch (Throwable $e) {
                $gagal++;
                $this->line('    <fg=red>ERROR: '.$e->getMessage().'</>');

                if (! $this->option('continue')) {
                    return self::FAILURE;
                }
            }
        }

        $this->line('');
        $this->info("Selesai: {$nomor} statement, {$gagal} gagal.");

        return $gagal === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** @return array<int, string> */
    private function pecahStatement(string $sql): array
    {
        $delimiter = ';';
        $buffer = '';
        $hasil = [];

        foreach (preg_split("/\r\n|\n|\r/", $sql) as $line) {
            if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) {
                $this->dorong($buffer, $delimiter, $hasil);
                $delimiter = $m[1];

                continue;
            }

            $buffer .= $line."\n";

            if (str_ends_with(rtrim($buffer), $delimiter)) {
                $this->dorong($buffer, $delimiter, $hasil);
            }
        }

        $this->dorong($buffer, $delimiter, $hasil);

        return $hasil;
    }

    /** @param array<int, string> $hasil */
    private function dorong(string &$buffer, string $delimiter, array &$hasil): void
    {
        $isi = trim($buffer);
        $buffer = '';

        if ($isi === '') {
            return;
        }

        if (str_ends_with($isi, $delimiter)) {
            $isi = substr($isi, 0, -strlen($delimiter));
        }

        if (trim($isi) !== '') {
            $hasil[] = trim($isi);
        }
    }

    private function hanyaKomentar(string $sql): bool
    {
        $tanpaKomentar = preg_replace('/--[^\n]*/', '', $sql);
        $tanpaKomentar = preg_replace('#/\*.*?\*/#s', '', $tanpaKomentar);

        return trim((string) $tanpaKomentar) === '';
    }

    private function buangKomentarAwal(string $sql): string
    {
        do {
            $sebelum = $sql;
            $sql = preg_replace('/^\s*--[^\n]*\n/', '', $sql, 1) ?? $sql;
            $sql = preg_replace('#^\s*/\*.*?\*/\s*#s', '', $sql, 1) ?? $sql;
        } while ($sql !== $sebelum);

        return trim($sql);
    }

    private function ringkas(string $sql): string
    {
        $satuBaris = preg_replace('/\s+/', ' ', $sql);

        return mb_strlen($satuBaris) > 150 ? mb_substr($satuBaris, 0, 147).'...' : $satuBaris;
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function cetakTabel(array $rows): void
    {
        $kolom = array_keys($rows[0]);
        $lebar = [];

        foreach ($kolom as $k) {
            $lebar[$k] = mb_strlen((string) $k);

            foreach ($rows as $r) {
                $nilai = $r[$k] ?? 'NULL';
                $lebar[$k] = max($lebar[$k], mb_strlen((string) $nilai));
            }
        }

        $garis = '+'.implode('+', array_map(fn ($w) => str_repeat('-', $w + 2), $lebar)).'+';

        $cetakBaris = function (array $nilai) use ($kolom, $lebar) {
            $sel = [];

            foreach ($kolom as $k) {
                $sel[] = ' '.str_pad((string) ($nilai[$k] ?? 'NULL'), $lebar[$k]).' ';
            }

            $this->line('    '.implode('|', $sel));
        };

        $this->line('    '.$garis);
        $cetakBaris(array_combine($kolom, $kolom));
        $this->line('    '.$garis);

        foreach ($rows as $r) {
            $cetakBaris($r);
        }

        $this->line('    '.$garis);
    }
}
