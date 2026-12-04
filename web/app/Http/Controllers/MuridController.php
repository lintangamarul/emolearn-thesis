<?php

namespace App\Http\Controllers;

use App\Jobs\PredictReflectionJob;
use App\Models\MediaPembelajaran;
use App\Models\Refleksi;
use App\Models\SesiRefleksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MuridController extends Controller
{
    public const SUPPORTIVE_MESSAGES = [
        'Senang' => 'Senang mendengar kamu menikmati sesi belajar ini! Terus pertahankan semangat belajarmu ya.',
        'Antusias' => 'Luar biasa! Rasa ingin tahu dan antusiasmemu sangat bagus untuk terus mengeksplorasi materi baru.',
        'Netral' => 'Terima kasih sudah menyelesaikan sesi belajar dan mengisi refleksi hari ini dengan baik.',
        'Bingung' => 'Tidak apa-apa kalau masih ada bagian yang membingungkan. Gurumu akan membaca masukanmu agar materi berikutnya dijelaskan lebih mudah.',
        'Bosan' => 'Terima kasih atas kejujuranmu! Masukanmu sangat membantu Bapak/Ibu Guru membuat aktivitas belajar berikutnya lebih seru dan interaktif.',
        'Frustrasi' => 'Terima kasih sudah bertahan dan menyampaikan kendalamu. Bapak/Ibu Guru akan menindaklanjuti kendala teknis/tugas ini agar kamu lebih nyaman belajar.',
        'Campuran' => 'Terima kasih sudah jujur menyampaikan pengalaman dan bagian yang masih terasa kurang nyaman. Masukanmu akan menjadi bahan perhatian Bapak/Ibu Guru untuk sesi berikutnya.',
    ];

    public const STUDENT_DIMENSI_LABELS = [
        'konten_materi' => 'Isi & Penjelasan Materi Pelajaran',
        'antarmuka_ui' => 'Tampilan, Tulisan, & Tombol Aplikasi',
        'sistem_teknis' => 'Jaringan, Loading, & Gangguan Teknis',
        'metode_interaksi' => 'Cara Belajar, Tugas, Kuis, & Diskusi',
        'tidak_spesifik' => 'Tidak Ada Bagian Tertentu',
    ];

    public function index(): View
    {
        $user = Auth::user();
        $sesiAktif = SesiRefleksi::with(['mapel', 'guru', 'kelas', 'opsiMedia'])
            ->when($user->kelas_id, fn ($q) => $q->where('kelas_id', $user->kelas_id))
            ->where('status', 'dibuka')
            ->latest()
            ->get();

        $riwayat = Refleksi::with(['sesi.mapel', 'sesi.guru', 'mediaUtama', 'prediksi'])
            ->where('murid_id', $user->id)
            ->latest('submitted_at')
            ->get();

        $sudahDiisiIds = $riwayat->pluck('sesi_id')->all();
        $sesiPerluDiisi = $sesiAktif->reject(fn ($s) => in_array($s->id, $sudahDiisiIds, true))->values();

        $feedbackMap = [];
        foreach ($riwayat as $item) {
            $feedbackMap[$item->id] = $this->resolveSupportiveFeedback($item);
        }

        return view('murid.dashboard', [
            'user' => $user,
            'sesiAktif' => $sesiAktif,
            'sesiPerluDiisi' => $sesiPerluDiisi,
            'riwayat' => $riwayat,
            'sudahDiisiIds' => $sudahDiisiIds,
            'supportiveMessages' => self::SUPPORTIVE_MESSAGES,
            'feedbackMap' => $feedbackMap,
        ]);
    }

    protected function resolveSupportiveFeedback(Refleksi $item): array
    {
        $pred = $item->prediksi;
        $emo = $pred?->label_emosi ?? 'Netral';
        $sent = $pred?->label_sentimen ?? 'Netral';
        $text = mb_strtolower((string) $item->teks);

        $negativeCues = [
            'kurang nyaman', 'tidak nyaman', 'gak nyaman', 'ga nyaman',
            'kurang paham', 'belum paham', 'tidak paham', 'gak paham', 'ga paham',
            'bingung', 'membingungkan', 'pusing', 'susah', 'sulit',
            'bosan', 'bosen', 'jenuh', 'ngantuk', 'monoton',
            'kesel', 'kesal', 'stres', 'capek', 'nyerah', 'menyerah',
            'error', 'eror', 'force close', 'lemot', 'lambat', 'gagal', 'kendala', 'masalah', 'hilang',
        ];

        $hasNegativeTextCue = false;
        foreach ($negativeCues as $cue) {
            if (str_contains($text, $cue)) {
                $hasNegativeTextCue = true;
                break;
            }
        }

        $selfNegative = in_array($item->emosi_mandiri, ['Bingung', 'Bosan', 'Frustrasi'], true);
        $lowScale = ($item->skala_paham <= 2 || $item->skala_nyaman <= 2);

        // Pastikan keluhan/sentimen negatif/campuran tidak pernah mendapat pujian yang tidak nyambung
        if ($sent === 'Negatif' || in_array($emo, ['Bingung', 'Bosan', 'Frustrasi'], true)) {
            $key = in_array($emo, ['Bingung', 'Bosan', 'Frustrasi'], true) ? $emo : 'Campuran';
            return [
                'tone' => 'empathetic',
                'message' => self::SUPPORTIVE_MESSAGES[$key],
            ];
        }

        if ($selfNegative) {
            return [
                'tone' => 'empathetic',
                'message' => self::SUPPORTIVE_MESSAGES[$item->emosi_mandiri],
            ];
        }

        if ($hasNegativeTextCue || $lowScale) {
            if (str_contains($text, 'bingung') || str_contains($text, 'paham') || str_contains($text, 'sulit') || $item->skala_paham <= 2) {
                return ['tone' => 'empathetic', 'message' => self::SUPPORTIVE_MESSAGES['Bingung']];
            }
            if (str_contains($text, 'bosan') || str_contains($text, 'bosen') || str_contains($text, 'jenuh') || str_contains($text, 'ngantuk')) {
                return ['tone' => 'empathetic', 'message' => self::SUPPORTIVE_MESSAGES['Bosan']];
            }
            if (str_contains($text, 'error') || str_contains($text, 'eror') || str_contains($text, 'force close') || str_contains($text, 'gagal') || $item->skala_nyaman <= 2) {
                return ['tone' => 'empathetic', 'message' => self::SUPPORTIVE_MESSAGES['Frustrasi']];
            }

            return [
                'tone' => 'empathetic',
                'message' => self::SUPPORTIVE_MESSAGES['Campuran'],
            ];
        }

        return [
            'tone' => in_array($emo, ['Senang', 'Antusias'], true) ? 'positive' : 'neutral',
            'message' => self::SUPPORTIVE_MESSAGES[$emo] ?? self::SUPPORTIVE_MESSAGES['Netral'],
        ];
    }

    public function showForm(SesiRefleksi $sesi): View|RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeStudentSession($user, $sesi);

        $existing = Refleksi::where('sesi_id', $sesi->id)
            ->where('murid_id', $user->id)
            ->first();

        if ($existing) {
            return redirect()->route('murid.dashboard')
                ->with('status', 'Kamu sudah mengisi refleksi untuk sesi ini.');
        }

        if ($sesi->status !== 'dibuka') {
            return redirect()->route('murid.dashboard')
                ->with('status', 'Sesi refleksi ini sudah ditutup oleh Bapak/Ibu Guru.');
        }

        $opsiMedia = $sesi->opsiMedia()->where('is_active', true)->get();
        if ($opsiMedia->isEmpty()) {
            $opsiMedia = MediaPembelajaran::where('is_active', true)->get();
        }

        return view('murid.form', [
            'sesi' => $sesi->load(['mapel', 'guru', 'kelas']),
            'opsiMedia' => $opsiMedia,
            'dimensiLabels' => self::STUDENT_DIMENSI_LABELS,
        ]);
    }

    public function submitForm(Request $request, SesiRefleksi $sesi): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeStudentSession($user, $sesi);

        if ($sesi->status !== 'dibuka') {
            return redirect()->route('murid.dashboard')
                ->with('status', 'Sesi refleksi ini sudah ditutup sehingga tidak dapat menerima jawaban baru.');
        }

        $data = $request->validate([
            'media_utama_id' => ['required', 'exists:media_pembelajaran,id'],
            'media_tambahan' => ['nullable', 'array'],
            'dimensi_interaksi' => ['required', 'in:konten_materi,antarmuka_ui,sistem_teknis,metode_interaksi,tidak_spesifik'],
            'teks' => [
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $wordCount = count(preg_split('/\s+/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY));
                    if ($wordCount < 5) {
                        $fail('Ceritakan pengalamanmu minimal dalam 5 kata agar dapat dianalisis dengan baik.');
                    }
                },
            ],
            'skala_paham' => ['required', 'integer', 'min:1', 'max:5'],
            'skala_nyaman' => ['required', 'integer', 'min:1', 'max:5'],
            'emosi_mandiri' => ['nullable', 'in:Senang,Antusias,Netral,Bingung,Bosan,Frustrasi'],
        ]);

        $emosiMandiri = $data['emosi_mandiri'] ?? null;
        $sentimenMandiri = $emosiMandiri ? (Refleksi::EMOTION_TO_SENTIMENT[$emosiMandiri] ?? null) : null;

        $refleksi = Refleksi::updateOrCreate(
            [
                'sesi_id' => $sesi->id,
                'murid_id' => $user->id,
            ],
            [
                'media_utama_id' => $data['media_utama_id'],
                'media_tambahan' => $data['media_tambahan'] ?? [],
                'teks' => trim($data['teks']),
                'dimensi_interaksi' => $data['dimensi_interaksi'],
                'skala_paham' => (int) $data['skala_paham'],
                'skala_nyaman' => (int) $data['skala_nyaman'],
                'emosi_mandiri' => $emosiMandiri,
                'sentimen_mandiri' => $sentimenMandiri,
                'consent_penelitian' => true,
                'sumber' => 'app',
                'submitted_at' => now(),
            ]
        );

        PredictReflectionJob::dispatchSync($refleksi->id, true);

        return redirect()->route('murid.dashboard')
            ->with('status', 'Terima kasih! Refleksi interaksi belajarmu berhasil dikirim.');
    }

    protected function authorizeStudentSession($user, SesiRefleksi $sesi): void
    {
        if (! $user->isAdmin() && $user->kelas_id && (int) $sesi->kelas_id !== (int) $user->kelas_id) {
            abort(403, 'Sesi refleksi ini bukan untuk kelas Anda.');
        }
    }
}

