<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SiswaRosterSeeder extends Seeder
{
    /**
     * Daftar 64 siswa nyata (2 rombel x 32 siswa) berdasarkan daftar NISN & Nama.
     *
     * Format kredensial login:
     * - Email (Username): <nisn>@siswa.emolearn.id
     * - Password Awal   : Siswa#<4_digit_terakhir_nisn> (unik per siswa, 10 karakter)
     *
     * Jalankan mandiri: php artisan db:seed --class=SiswaRosterSeeder
     */
    public static function roster(): array
    {
        return [
            'VIII-A' => [
                ['nisn' => '0123670849', 'name' => 'Abid Aqila Pranaja'],
                ['nisn' => '3123799648', 'name' => 'Adelia Riska Ramadhani'],
                ['nisn' => '0121750440', 'name' => 'Ahmad Alif Kurniawan'],
                ['nisn' => '0125082973', 'name' => 'Aprilia Dwi Maharany'],
                ['nisn' => '3127822455', 'name' => 'Cantika Keyla Oktavia'],
                ['nisn' => '3131033015', 'name' => 'Chelsea Angelica'],
                ['nisn' => '3124658744', 'name' => 'Clarizki Bintang Arbima'],
                ['nisn' => '0134858977', 'name' => 'Dayu Yudo'],
                ['nisn' => '3124164637', 'name' => 'Dennis Rafael Christian Soindemi'],
                ['nisn' => '0128664682', 'name' => 'Dwiky Aji Surya Putra'],
                ['nisn' => '3126176440', 'name' => 'Dzaka Naufal Akwa'],
                ['nisn' => '0123854573', 'name' => 'Fajar Aji Saputro'],
                ['nisn' => '3133102598', 'name' => 'Fatih Haryo Anandito'],
                ['nisn' => '3115291515', 'name' => 'Fraga Putra Wicaksono'],
                ['nisn' => '0125735419', 'name' => 'George Brilliant'],
                ['nisn' => '0132370047', 'name' => 'Gracea Pramudya Lyris'],
                ['nisn' => '0127572151', 'name' => 'Immanuel Putra Pratama'],
                ['nisn' => '0121477519', 'name' => 'Jalu Reza Firmansyah'],
                ['nisn' => '0124439366', 'name' => 'Janeta Ellya Putri Hendriyono'],
                ['nisn' => '0122900752', 'name' => 'Jeremy Yoellino Saputra'],
                ['nisn' => '0123215802', 'name' => 'Magdalena Setyaning Banowati'],
                ['nisn' => '3128423821', 'name' => 'Marchella Angellina Thiffany'],
                ['nisn' => '3123453964', 'name' => 'Meysak Kirana Putri Kuswanto'],
                ['nisn' => '3128847302', 'name' => 'Muhammad Arka Noviandra'],
                ['nisn' => '3128269736', 'name' => 'Muhammad Luthfi Ramadhan'],
                ['nisn' => '0124342599', 'name' => 'Nadatuzzahra Suyono'],
                ['nisn' => '0124278482', 'name' => 'Oktaviani Hasna Faadhilah'],
                ['nisn' => '0125125822', 'name' => 'Rafael Aditya'],
                ['nisn' => '3135697794', 'name' => 'Rafardhan Attala Azzam Sudiro'],
                ['nisn' => '0121223476', 'name' => 'Surya Panduning Teruna'],
                ['nisn' => '3121565751', 'name' => 'Zahratul Fadhilah'],
                ['nisn' => '3128936337', 'name' => 'Zanetha Zahra Fany'],
            ],
            'IX-B' => [
                ['nisn' => '3123453171', 'name' => 'Abdan Maskur'],
                ['nisn' => '3122079834', 'name' => 'Aditya Yudha Pradana'],
                ['nisn' => '0129199572', 'name' => 'Alencia Nindya Cahyani'],
                ['nisn' => '0127307181', 'name' => 'Alya Afifah Yumairoh'],
                ['nisn' => '3134804534', 'name' => 'Annisa Maulidatul Imama'],
                ['nisn' => '0122461395', 'name' => 'Aqilla Salwa Marthadinta'],
                ['nisn' => '0127319680', 'name' => 'Ardhian Putra Ramadhan'],
                ['nisn' => '0131422178', 'name' => 'Arrumi Jenar Zaitunnisa'],
                ['nisn' => '0124885086', 'name' => 'Belinda Cantika Saputri Artawan'],
                ['nisn' => '0111771918', 'name' => 'Bima Raditya Samudra'],
                ['nisn' => '3124374766', 'name' => 'Daffa Anggara Putra'],
                ['nisn' => '0137929617', 'name' => 'Embun Citra Melody'],
                ['nisn' => '0122297130', 'name' => 'Ica Cynthia Apsari'],
                ['nisn' => '0122369216', 'name' => 'Khairul Falah Gilbran'],
                ['nisn' => '3128175075', 'name' => 'Khusnul Laila Ramadhani'],
                ['nisn' => '3121438018', 'name' => 'Mike Putri Narita'],
                ['nisn' => '3122833188', 'name' => 'Muhammad Fakhri Hafizhudin'],
                ['nisn' => '0128402714', 'name' => 'Muhammad Hanif Saputra'],
                ['nisn' => '0122845230', 'name' => 'Muhammad Kanza Gholiy Ar Royan'],
                ['nisn' => '0121122851', 'name' => 'Muhammad Ozan Alvian Pratama'],
                ['nisn' => '3127803027', 'name' => 'Muhammad Zaidan Ariahata'],
                ['nisn' => '3123631990', 'name' => 'Nabila Afiqah Ramadhani'],
                ['nisn' => '3128493568', 'name' => 'Nurul Rona Budi Lestari'],
                ['nisn' => '0122651480', 'name' => 'Qowiyyu Nurazizah'],
                ['nisn' => '3110873215', 'name' => 'Rama Satriani'],
                ['nisn' => '0127816908', 'name' => 'Rassya Putra Firdaus'],
                ['nisn' => '3123268177', 'name' => 'Revy Cahya Nirmala'],
                ['nisn' => '0128004950', 'name' => 'Reyhan Mochammad Aditya'],
                ['nisn' => '0123006074', 'name' => 'Riski Bagus Nurdiansyah'],
                ['nisn' => '0127159005', 'name' => 'Satria Bagaskara'],
                ['nisn' => '3128054421', 'name' => 'Slamet Bagus Anugrah'],
                ['nisn' => '3121574313', 'name' => 'Zulfaa Meetha Salsabilla'],
            ],
        ];
    }

    public static function emailFor(string $nisn): string
    {
        return $nisn . '@siswa.emolearn.id';
    }

    public static function defaultPasswordFor(string $nisn): string
    {
        return 'Siswa#' . substr($nisn, -4);
    }

    public function run(): void
    {
        $tahunAjaran = '2026/2027';
        $guru = User::where('email', 'guru@emolearn.id')->first();
        $mapelInf = MataPelajaran::where('kode', 'INF')->first();

        foreach (self::roster() as $namaKelas => $siswaList) {
            $kelas = Kelas::firstOrCreate([
                'nama' => $namaKelas,
                'tahun_ajaran' => $tahunAjaran,
            ]);

            if ($guru && $mapelInf) {
                DB::table('guru_pengampu')->updateOrInsert([
                    'guru_id' => $guru->id,
                    'kelas_id' => $kelas->id,
                    'mapel_id' => $mapelInf->id,
                ]);
            }

            foreach ($siswaList as $s) {
                $email = self::emailFor($s['nisn']);
                $plainPassword = self::defaultPasswordFor($s['nisn']);

                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $s['name'],
                        'password' => Hash::make($plainPassword),
                        'role' => 'murid',
                        'nis_nip' => $s['nisn'],
                        'kelas_id' => $kelas->id,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
