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
    ];

    public function index(): View
    {
        $user = Auth::user();
        $sesiAktif = SesiRefleksi::with(['mapel', 'guru', 'kelas', 'opsiMedia'])
            ->when($user->kelas_id, fn ($q) => $q->where('kelas_id', $user->kelas_id))
            ->where('status', 'dibuka')
            ->latest()
            ->get();

        $riwayat = Refleksi::with(['sesi.mapel', 'mediaUtama', 'prediksi'])
            ->where('murid_id', $user->id)
            ->latest('submitted_at')
            ->get();

        $sudahDiisiIds = $riwayat->pluck('sesi_id')->all();

        return view('murid.dashboard', [
            'user' => $user,
            'sesiAktif' => $sesiAktif,
            'riwayat' => $riwayat,
            'sudahDiisiIds' => $sudahDiisiIds,
            'supportiveMessages' => self::SUPPORTIVE_MESSAGES,
        ]);
    }

    public function showForm(SesiRefleksi $sesi): View|RedirectResponse
    {
        $user = Auth::user();
        $existing = Refleksi::where('sesi_id', $sesi->id)
            ->where('murid_id', $user->id)
            ->first();

        if ($existing) {
            return redirect()->route('murid.dashboard')
                ->with('status', 'Kamu sudah mengisi refleksi untuk sesi ini.');
        }

        $opsiMedia = $sesi->opsiMedia()->where('is_active', true)->get();
        if ($opsiMedia->isEmpty()) {
            $opsiMedia = MediaPembelajaran::where('is_active', true)->get();
        }

        return view('murid.form', [
            'sesi' => $sesi->load(['mapel', 'guru', 'kelas']),
            'opsiMedia' => $opsiMedia,
            'dimensiLabels' => Refleksi::DIMENSI_LABELS,
        ]);
    }

    public function submitForm(Request $request, SesiRefleksi $sesi): RedirectResponse
    {
        $user = Auth::user();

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
}

