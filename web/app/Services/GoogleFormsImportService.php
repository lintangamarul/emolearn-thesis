<?php

namespace App\Services;

use App\Jobs\PredictReflectionJob;
use App\Models\ImporBatch;
use App\Models\MediaPembelajaran;
use App\Models\Refleksi;
use App\Models\SesiRefleksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GoogleFormsImportService
{
    /**
     * Membaca header dan beberapa baris pertama CSV untuk Dynamic Column Mapping UI (Q10, Q14).
     */
    public function parseCsvPreview(string $csvContent, int $previewRows = 5): array
    {
        // Hapus UTF-8 BOM jika ada
        $csvContent = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent);
        $lines = preg_split('/\r\n|\r|\n/', trim($csvContent));
        if (empty($lines)) {
            return ['headers' => [], 'rows' => [], 'delimiter' => ',', 'total_rows' => 0];
        }

        $firstLine = $lines[0];
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csvContent);
        rewind($stream);

        $headers = fgetcsv($stream, 0, $delimiter) ?: [];
        $headers = array_map(fn ($h) => trim((string) $h), $headers);

        $rows = [];
        $totalRows = 0;
        while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $totalRows++;
            if (count($rows) < $previewRows) {
                $assoc = [];
                foreach ($headers as $idx => $h) {
                    $assoc[$h ?: "col_{$idx}"] = $row[$idx] ?? '';
                }
                $rows[] = $assoc;
            }
        }
        fclose($stream);

        return [
            'headers' => $headers,
            'rows' => $rows,
            'delimiter' => $delimiter,
            'total_rows' => $totalRows,
            'suggested_mapping' => $this->guessColumnMapping($headers),
        ];
    }

    public function guessColumnMapping(array $headers): array
    {
        $mapping = [
            'teks' => '',
            'nama_atau_email' => '',
            'media' => '',
            'dimensi_interaksi' => '',
            'skala_paham' => '',
            'skala_nyaman' => '',
            'emosi_mandiri' => '',
        ];

        foreach ($headers as $h) {
            $lower = mb_strtolower($h);
            if ($mapping['teks'] === '' && preg_match('/(refleksi|teks|text|ceritakan|pengalaman|perasaan|ulasan|komentar)/', $lower)) {
                $mapping['teks'] = $h;
            } elseif ($mapping['nama_atau_email'] === '' && preg_match('/(nama|email|nis|siswa|murid|name)/', $lower)) {
                $mapping['nama_atau_email'] = $h;
            } elseif ($mapping['media'] === '' && preg_match('/(media|aplikasi|platform)/', $lower)) {
                $mapping['media'] = $h;
            } elseif ($mapping['dimensi_interaksi'] === '' && preg_match('/(aspek|aspect|dimensi|bagian)/', $lower)) {
                $mapping['dimensi_interaksi'] = $h;
            } elseif ($mapping['skala_paham'] === '' && preg_match('/(paham|mengerti)/', $lower)) {
                $mapping['skala_paham'] = $h;
            } elseif ($mapping['skala_nyaman'] === '' && preg_match('/(nyaman|mudah)/', $lower)) {
                $mapping['skala_nyaman'] = $h;
            } elseif ($mapping['emosi_mandiri'] === '' && preg_match('/(label|emosi|emotion)/', $lower)) {
                $mapping['emosi_mandiri'] = $h;
            }
        }

        return $mapping;
    }

    /**
     * Mengimpor CSV Google Forms ke SesiRefleksi dan menjalankan prediksi Multitask + XAI.
     */
    public function importCsvToSession(
        SesiRefleksi $sesi,
        User $uploader,
        string $fileName,
        string $csvContent,
        array $columnMapping
    ): ImporBatch {
        $csvContent = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent);
        $firstLine = strtok($csvContent, "\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csvContent);
        rewind($stream);

        $headers = fgetcsv($stream, 0, $delimiter) ?: [];
        $headers = array_map(fn ($h) => trim((string) $h), $headers);
        $headerIndex = array_flip($headers);

        $getVal = function (array $row, string $field) use ($columnMapping, $headerIndex): string {
            $colName = $columnMapping[$field] ?? '';
            if ($colName === '' || ! isset($headerIndex[$colName])) {
                return '';
            }
            return trim((string) ($row[$headerIndex[$colName]] ?? ''));
        };

        $mediaCatalog = MediaPembelajaran::pluck('id', 'nama')->mapWithKeys(fn ($id, $n) => [mb_strtolower($n) => $id]);
        $defaultMediaId = $sesi->opsiMedia()->first()?->id ?? MediaPembelajaran::first()?->id;

        $totalBaris = 0;
        $barisValid = 0;
        $barisGalat = 0;
        $errors = [];

        $batch = ImporBatch::create([
            'pengunggah_id' => $uploader->id,
            'sesi_id' => $sesi->id,
            'nama_file' => $fileName,
            'hash_file' => hash('sha256', $csvContent),
            'pemetaan_kolom' => $columnMapping,
            'status' => 'diproses',
        ]);

        $createdReflections = [];

        DB::beginTransaction();
        try {
            $rowNumber = 1;
            while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
                $rowNumber++;
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $totalBaris++;

                // Batasi maksimal 250 baris per impor sinkron agar responsif
                if ($totalBaris > 250) {
                    break;
                }

                $teks = $getVal($row, 'teks');
                $wordCount = count(preg_split('/\s+/u', $teks, -1, PREG_SPLIT_NO_EMPTY));
                if ($wordCount < 3) {
                    $barisGalat++;
                    $errors[] = "Baris {$rowNumber}: Teks refleksi terlalu pendek (< 3 kata).";
                    continue;
                }

                $identitas = $getVal($row, 'nama_atau_email');
                $murid = null;
                if ($identitas !== '') {
                    $murid = User::where('role', 'murid')
                        ->where(function ($q) use ($identitas) {
                            $q->where('email', $identitas)
                                ->orWhere('nis_nip', $identitas)
                                ->orWhere('name', $identitas);
                        })->first();
                }

                $mediaInput = mb_strtolower($getVal($row, 'media'));
                $mediaId = $mediaCatalog[$mediaInput] ?? $defaultMediaId;

                $dimInput = mb_strtolower($getVal($row, 'dimensi_interaksi'));
                $dimensi = 'konten_materi';
                if (in_array($dimInput, ['konten_materi', 'antarmuka_ui', 'sistem_teknis', 'metode_interaksi'], true)) {
                    $dimensi = $dimInput;
                } elseif (str_contains($dimInput, 'ui') || str_contains($dimInput, 'tampilan')) {
                    $dimensi = 'antarmuka_ui';
                } elseif (str_contains($dimInput, 'teknis') || str_contains($dimInput, 'sistem')) {
                    $dimensi = 'sistem_teknis';
                } elseif (str_contains($dimInput, 'metode') || str_contains($dimInput, 'interaksi')) {
                    $dimensi = 'metode_interaksi';
                }

                $paham = (int) ($getVal($row, 'skala_paham') ?: 3);
                $nyaman = (int) ($getVal($row, 'skala_nyaman') ?: 3);
                $paham = max(1, min(5, $paham));
                $nyaman = max(1, min(5, $nyaman));

                $emosiMandiri = ucfirst(mb_strtolower($getVal($row, 'emosi_mandiri')));
                if (! isset(Refleksi::EMOTION_TO_SENTIMENT[$emosiMandiri])) {
                    $emosiMandiri = null;
                }
                $sentimenMandiri = $emosiMandiri ? Refleksi::EMOTION_TO_SENTIMENT[$emosiMandiri] : null;

                $ref = Refleksi::create([
                    'sesi_id' => $sesi->id,
                    'murid_id' => $murid?->id,
                    'nama_responden_impor' => $murid ? null : ($identitas ?: "Responden CSV #{$totalBaris}"),
                    'media_utama_id' => $mediaId,
                    'teks' => mb_substr($teks, 0, 1000),
                    'dimensi_interaksi' => $dimensi,
                    'skala_paham' => $paham,
                    'skala_nyaman' => $nyaman,
                    'emosi_mandiri' => $emosiMandiri,
                    'sentimen_mandiri' => $sentimenMandiri,
                    'consent_penelitian' => true,
                    'sumber' => 'google_forms',
                    'impor_batch_id' => $batch->id,
                    'submitted_at' => now(),
                ]);

                $createdReflections[] = $ref;
                $barisValid++;
            }

            $batch->update([
                'status' => 'selesai',
                'total_baris' => $totalBaris,
                'baris_valid' => $barisValid,
                'baris_galat' => $barisGalat,
                'laporan_galat' => array_slice($errors, 0, 30),
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($stream);
            throw $e;
        }

        fclose($stream);

        // Jalankan prediksi batch Multitask + XAI untuk seluruh refleksi hasil impor
        foreach (array_chunk($createdReflections, 25) as $chunk) {
            foreach ($chunk as $ref) {
                PredictReflectionJob::dispatchSync($ref->id, false);
            }
        }

        app(RecommendationEngine::class)->evaluateForSession($sesi);

        return $batch;
    }
}

