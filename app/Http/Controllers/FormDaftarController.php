<?php

namespace App\Http\Controllers;

use App\Services\OrangTuaResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class FormDaftarController extends Controller
{
    public function index(Request $request)
    {
        $orangTua = app(OrangTuaResolver::class)->current();

        if (!$orangTua) {
            return redirect()->route('profil.ortu')
                ->with('warning', 'Lengkapi profil orang tua terlebih dahulu.');
        }

        $requestedSiswaUid = $request->integer('siswa');

        $draftQuery = DB::table('calon_siswa as cs')
            ->leftJoin('pendaftaran as p', 'p.calon_siswa_id', '=', 'cs.uid')
            ->where('cs.uid_orangtua', $orangTua->uid)
            ->where(function ($query) {
                $query->where('cs.status', 'draft')
                    ->orWhere(function ($subQuery) {
                        $subQuery->where('p.status_pendaftaran', 'rejected')
                            ->whereIn('p.jenis_penolakan', ['berkas', 'batch_penuh']);
                    });
            })
            ->select(
                'cs.*',
                'p.uid as pendaftaran_uid',
                'p.alasan_penolakan',
                'p.jenis_penolakan'
            );

        if ($requestedSiswaUid > 0) {
            $draft = (clone $draftQuery)
                ->where('cs.uid', $requestedSiswaUid)
                ->first();
        } else {
            $draft = $draftQuery
                ->orderByDesc('cs.uid')
                ->first();
        }

        $berkas = collect();

        if ($draft && !empty($draft->pendaftaran_uid)) {
            $berkas = DB::table('berkas')
                ->where('id_pendaftar', $draft->pendaftaran_uid)
                ->get()
                ->keyBy('jenis_berkas');
        }

        $batchAktif = DB::table('batch_pendaftaran')
            ->where('is_active', 1)
            ->orderByDesc('tanggal_buka')
            ->orderByDesc('uid')
            ->first();

        return view('dashboard_user.form_daftar', compact('draft', 'berkas', 'orangTua', 'batchAktif'));
    }

    public function store(Request $request)
    {
        $request->validate([
            // Anak pertama
            'nama_lengkap' => 'required|string|min:3|max:255',
            'nik' => 'required|digits:16',
            'tanggal_lahir' => 'required|date|before_or_equal:today',
            'gol_darah' => 'nullable|string|max:3',
            'agama' => 'required|string|max:50',
            'alamat' => 'required|string|min:5|max:250',
            'tempat_lahir' => 'required|string|min:3|max:255',

            'kartu_keluarga'
            => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'akte_kelahiran'
            => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'ktp_ortu'
            => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'pas_foto'
            => 'required|file|mimes:jpg,jpeg,png|max:2048',
            'surat_baptis'
            => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',

            // Anak tambahan
            'anak' => 'nullable|array',
            'anak.*.nama_lengkap'
            => 'required|string|min:3|max:255',
            'anak.*.nik'
            => 'required|digits:16',
            'anak.*.tanggal_lahir'
            => 'required|date|before_or_equal:today',
            'anak.*.gol_darah'
            => 'nullable|string|max:3',
            'anak.*.agama'
            => 'required|string|max:50',
            'anak.*.alamat'
            => 'required|string|min:5|max:250',
            'anak.*.tempat_lahir'
            => 'required|string|min:3|max:255',

            'anak.*.kartu_keluarga'
            => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'anak.*.akte_kelahiran'
            => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'anak.*.ktp_ortu'
            => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'anak.*.pas_foto'
            => 'required|file|mimes:jpg,jpeg,png|max:2048',
            'anak.*.surat_baptis'
            => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $orangTua = app(OrangTuaResolver::class)->current();

        if (!$orangTua) {
            return redirect()->route('profil.ortu')
                ->with(
                    'warning',
                    'Lengkapi profil orang tua terlebih dahulu.'
                );
        }

        $daftarAnak = $this->buildDaftarAnak($request);

        $this->validasiNikGandaDalamForm($daftarAnak);
        $this->validasiSuratBaptis($request, $daftarAnak);

        $uploadedPaths = [];

        try {
            DB::transaction(function () use ($request, $daftarAnak, $orangTua, &$uploadedPaths) {
                $batchAktif = null;

                foreach ($daftarAnak as $anak) {
                    $existing = DB::table('calon_siswa as cs')
                        ->leftJoin(
                            'pendaftaran as p',
                            'p.calon_siswa_id',
                            '=',
                            'cs.uid'
                        )
                        ->where('cs.nik', $anak['nik'])
                        ->select([
                            'cs.*',
                            'cs.status as status_siswa',
                            'p.uid as pendaftaran_uid',
                            'p.no_pendaftaran',
                            'p.id_batch_pendaftaran',
                            'p.status_pendaftaran',
                            'p.jenis_penolakan',
                            'p.tanggal_daftar',
                        ])
                        ->orderByDesc('p.uid')
                        ->lockForUpdate()
                        ->first();

                    if (
                        $existing
                        && (int) $existing->uid_orangtua
                        !== (int) $orangTua->uid
                    ) {
                        throw ValidationException::withMessages([
                            $this->fieldKey($anak, 'nik')
                            => 'NIK ' . $anak['nik']
                                . ' sudah digunakan oleh pendaftar lain.',
                        ]);
                    }

                    $isDraft = $existing
                        && ($existing->status_siswa ?? null) === 'draft'
                        && (
                            empty($existing->pendaftaran_uid)
                            || ($existing->status_pendaftaran ?? null)
                            === 'draft'
                        );

                    $isRevisiBerkas = $existing
                        && ($existing->status_pendaftaran ?? null)
                        === 'rejected'
                        && ($existing->jenis_penolakan ?? null)
                        === 'berkas';

                    $isDaftarUlangBatchPenuh = $existing
                        && ($existing->status_pendaftaran ?? null)
                        === 'rejected'
                        && ($existing->jenis_penolakan ?? null)
                        === 'batch_penuh';

                    if (
                        $existing
                        && !$isDraft
                        && !$isRevisiBerkas
                        && !$isDaftarUlangBatchPenuh
                    ) {
                        throw ValidationException::withMessages([
                            $this->fieldKey($anak, 'nik')
                            => 'NIK ' . $anak['nik']
                                . ' sudah pernah disubmit. '
                                . 'Silakan cek halaman riwayat pendaftaran.',
                        ]);
                    }

                    if ($isRevisiBerkas) {
                        $batchId = (int) $existing->id_batch_pendaftaran;

                        $batchPenuh = false;
                    } else {
                        if (!$batchAktif) {
                            $batchAktif = $this->getBatchAktif();
                        }

                        $batchId = (int) $batchAktif->uid;

                        $jumlahPendaftar = DB::table('pendaftaran')
                            ->where(
                                'id_batch_pendaftaran',
                                $batchId
                            )
                            ->whereNotIn('status_pendaftaran', ['rejected', 'draft'])
                            ->count();

                        $batchPenuh = $jumlahPendaftar
                            >= (int) $batchAktif->kuota;
                    }

                    $statusPendaftaran = $batchPenuh
                        ? 'rejected'
                        : 'pending';

                    $dataCalonSiswa = [
                        'nama' => $anak['nama_lengkap'],
                        'nik' => $anak['nik'],
                        'tanggal_lahir' => $anak['tanggal_lahir'],
                        'golongan_darah'
                        => $anak['gol_darah'] ?? null,
                        'agama' => strtolower(trim((string) $anak['agama'])),
                        'alamat' => $anak['alamat'],
                        'tempat_lahir' => $anak['tempat_lahir'],
                        'uid_orangtua' => $orangTua->uid,
                        'status' => $statusPendaftaran,
                        'updated_at' => now(),
                    ];

                    if ($existing) {
                        DB::table('calon_siswa')
                            ->where('uid', $existing->uid)
                            ->update($dataCalonSiswa);

                        $uidCalonSiswa = (int) $existing->uid;
                    } else {
                        $dataCalonSiswa['created_at'] = now();

                        $uidCalonSiswa = DB::table(
                            'calon_siswa'
                        )->insertGetId($dataCalonSiswa);
                    }

                    $noPendaftaran = $isRevisiBerkas
                        ? (
                            $existing->no_pendaftaran
                            ?? $existing->nomor_registrasi
                            ?? null
                        )
                        : null;

                    if (!$noPendaftaran) {
                        $noPendaftaran =
                            $this->generateNoPendaftar(
                                $uidCalonSiswa
                            );
                    }

                    DB::table('calon_siswa')
                        ->where('uid', $uidCalonSiswa)
                        ->update([
                            'nomor_registrasi'
                            => $noPendaftaran,
                        ]);

                    $dataPendaftaran = [
                        'no_pendaftaran' => $noPendaftaran,
                        'id_batch_pendaftaran' => $batchId,
                        'status_pendaftaran'
                        => $statusPendaftaran,
                        'jenis_penolakan' => $batchPenuh
                            ? 'batch_penuh'
                            : null,
                        'diverifikasi_oleh' => null,
                        'alasan_penolakan' => $batchPenuh
                            ? 'Mohon maaf, batch pendaftaran '
                            . 'sudah penuh.'
                            : null,
                        'tanggal_daftar' => $isRevisiBerkas
                            ? (
                                $existing->tanggal_daftar
                                ?? now()->toDateString()
                            )
                            : now()->toDateString(),
                        'calon_siswa_id' => $uidCalonSiswa,
                    ];

                    if (Schema::hasColumn('pendaftaran', 'tanggal_verifikasi')) {
                        $dataPendaftaran['tanggal_verifikasi'] = null;
                    }

                    if (
                        $existing
                        && !empty($existing->pendaftaran_uid)
                    ) {
                        DB::table('pendaftaran')
                            ->where(
                                'uid',
                                $existing->pendaftaran_uid
                            )
                            ->update($dataPendaftaran);

                        $uidPendaftaran = (int) $existing->pendaftaran_uid;
                    } else {
                        $uidPendaftaran = DB::table(
                            'pendaftaran'
                        )->insertGetId($dataPendaftaran);
                    }

                    $this->replaceBerkas(
                        $request,
                        $uidPendaftaran,
                        $anak['file_prefix'],
                        $anak['nama_lengkap'],
                        $anak['nik'],
                        $uploadedPaths
                    );
                }
            });
        } catch (Throwable $exception) {
            foreach (
                array_unique($uploadedPaths)
                as $uploadedPath
            ) {
                Storage::disk('local')->delete(
                    $uploadedPath
                );
            }

            throw $exception;
        }

        return redirect()->route('dashboard')
            ->with(
                'success',
                'Data pendaftaran berhasil dikirim.'
            );
    }

    private function buildDaftarAnak(Request $request): array
    {
        $daftarAnak = [];

        // Anak pertama, karena field-nya masih name biasa
        $daftarAnak[] = [
            'index' => 0,
            'file_prefix' => null,
            'nama_lengkap' => $request->input('nama_lengkap'),
            'nik' => $request->input('nik'),
            'tanggal_lahir' => $request->input('tanggal_lahir'),
            'gol_darah' => $request->input('gol_darah'),
            'agama' => $request->input('agama'),
            'alamat' => $request->input('alamat'),
            'tempat_lahir' => $request->input('tempat_lahir'),
        ];

        // Anak tambahan dari tombol + Tambah Anak
        foreach ($request->input('anak', []) as $index => $anak) {
            $daftarAnak[] = [
                'index' => $index,
                'file_prefix' => "anak.$index",
                'nama_lengkap' => $anak['nama_lengkap'] ?? null,
                'nik' => $anak['nik'] ?? null,
                'tanggal_lahir' => $anak['tanggal_lahir'] ?? null,
                'gol_darah' => $anak['gol_darah'] ?? null,
                'agama' => $anak['agama'] ?? null,
                'alamat' => $anak['alamat'] ?? null,
                'tempat_lahir' => $anak['tempat_lahir'] ?? null,
            ];
        }

        return $daftarAnak;
    }

    private function fieldKey(array $anak, string $field): string
    {
        return $anak['file_prefix']
            ? $anak['file_prefix'] . '.' . $field
            : $field;
    }

    private function validasiNikGandaDalamForm(array $daftarAnak): void
    {
        $nikList = [];

        foreach ($daftarAnak as $anak) {
            if (in_array($anak['nik'], $nikList)) {
                throw ValidationException::withMessages([
                    $this->fieldKey($anak, 'nik') => 'NIK tidak boleh sama antar data anak dalam satu formulir.',
                ]);
            }

            $nikList[] = $anak['nik'];
        }
    }

    private function validasiSuratBaptis(Request $request, array $daftarAnak): void
    {
        foreach ($daftarAnak as $anak) {
            if (strtolower(trim((string) ($anak['agama'] ?? ''))) !== 'katolik') {
                continue;
            }

            $fieldSuratBaptis = $anak['file_prefix']
                ? $anak['file_prefix'] . '.surat_baptis'
                : 'surat_baptis';

            if (!$request->hasFile($fieldSuratBaptis)) {
                throw ValidationException::withMessages([
                    $this->fieldKey($anak, 'surat_baptis') => 'Surat Baptis wajib diupload untuk calon murid Katolik.',
                ]);
            }
        }
    }

    private function replaceBerkas(
        Request $request,
        int $uidPendaftaran,
        ?string $filePrefix,
        ?string $namaAnak,
        ?string $nikAnak,
        array &$uploadedPaths
    ): void {
        $oldBerkas = DB::table('berkas')
            ->where('id_pendaftar', $uidPendaftaran)
            ->get();

        $oldPaths = $oldBerkas
            ->pluck('file_url')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $files = [
            'kartu_keluarga' => 'Kartu Keluarga',
            'akte_kelahiran' => 'Akte Kelahiran',
            'ktp_ortu' => 'E-KTP Orang Tua',
            'pas_foto' => 'Pas Foto',
            'surat_baptis' => 'Surat Baptis',
        ];

        $folder = $this->buildBerkasFolder(
            $uidPendaftaran,
            $namaAnak,
            $nikAnak
        );

        $newBerkas = [];

        foreach ($files as $inputName => $jenisBerkas) {
            $fieldName = $filePrefix
                ? $filePrefix . '.' . $inputName
                : $inputName;

            if (!$request->hasFile($fieldName)) {
                continue;
            }

            $file = $request->file($fieldName);
            $extension = strtolower(
                $file->extension() ?: $file->getClientOriginalExtension()
            );

            $fileName = Str::slug($jenisBerkas)
                . '-'
                . now()->format('YmdHis')
                . '-'
                . Str::random(8)
                . '.'
                . $extension;

            $path = $file->storeAs(
                $folder,
                $fileName,
                'local'
            );

            if (!$path) {
                throw new \RuntimeException(
                    'Berkas gagal disimpan ke penyimpanan.'
                );
            }

            $uploadedPaths[] = $path;

            $newBerkas[] = [
                'id_pendaftar' => $uidPendaftaran,
                'jenis_berkas' => $jenisBerkas,
                'file_url' => $path,
                'is_valid' => 0,
            ];
        }

        DB::table('berkas')
            ->where('id_pendaftar', $uidPendaftaran)
            ->delete();

        if ($newBerkas !== []) {
            DB::table('berkas')->insert($newBerkas);
        }

        if ($oldPaths !== []) {
            DB::afterCommit(function () use ($oldPaths) {
                foreach ($oldPaths as $oldPath) {
                    Storage::disk('local')->delete($oldPath);
                }
            });
        }
    }

    private function buildBerkasFolder(
        int $uidPendaftaran,
        ?string $namaAnak = null,
        ?string $nikAnak = null
    ): string {
        $userId = Auth::id() ?? 'guest';

        return "berkas/u{$userId}/p{$uidPendaftaran}";
    }

    private function getBatchAktif(): object
    {
        $batch = DB::table('batch_pendaftaran')
            ->where('is_active', 1)
            ->orderByDesc('tanggal_buka')
            ->orderByDesc('uid')
            ->lockForUpdate()
            ->first();

        if (!$batch) {
            throw ValidationException::withMessages([
                'batch_pendaftaran'
                => 'Batch pendaftaran aktif belum tersedia.',
            ]);
        }

        $today = now()->toDateString();

        if (
            (!empty($batch->tanggal_buka) && $today < $batch->tanggal_buka)
            || (!empty($batch->tanggal_tutup) && $today > $batch->tanggal_tutup)
        ) {
            throw ValidationException::withMessages([
                'batch_pendaftaran'
                => 'Periode batch pendaftaran aktif saat ini belum dibuka atau sudah berakhir.',
            ]);
        }

        return $batch;
    }
    public function saveDraft(Request $request)
    {
        $orangTua = app(OrangTuaResolver::class)->current();

        if (!$orangTua) {
            return response()->json([
                'success' => false,
                'message' => 'Profil orang tua belum ditemukan.',
            ], 422);
        }

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|min:3|max:255',
            'nik' => 'required|digits:16',
            'tanggal_lahir' => 'required|date',
            'gol_darah' => 'nullable|string|max:3',
            'agama' => 'required|string|max:50',
            'alamat' => 'required|string|min:5|max:250',
            'tempat_lahir' => 'required|string|min:3|max:255',
        ], [
            'nik.digits' => 'NIK wajib berisi tepat 16 digit.',
            '*.required' => 'Field wajib belum lengkap.',
        ]);

        return DB::transaction(function () use ($validated, $orangTua) {
            $existingByNik = DB::table('calon_siswa')
                ->where('nik', $validated['nik'])
                ->lockForUpdate()
                ->first();

            if ($existingByNik) {
                if ((int) $existingByNik->uid_orangtua !== (int) $orangTua->uid) {
                    return response()->json([
                        'success' => false,
                        'message' => 'NIK ini sudah digunakan pada akun orang tua lain.',
                    ], 422);
                }

                if ($existingByNik->status !== 'draft') {
                    return response()->json([
                        'success' => false,
                        'message' => 'NIK ini sudah pernah disubmit. Silakan cek halaman riwayat pendaftaran.',
                    ], 422);
                }

                $draft = $existingByNik;
            } else {
                $draft = DB::table('calon_siswa')
                    ->where('uid_orangtua', $orangTua->uid)
                    ->where('status', 'draft')
                    ->orderByDesc('uid')
                    ->lockForUpdate()
                    ->first();
            }

            $data = [
                'nama' => $validated['nama_lengkap'],
                'nik' => $validated['nik'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'alamat' => $validated['alamat'],
                'agama' => $validated['agama'],
                'golongan_darah' => $validated['gol_darah'] ?? null,
                'tempat_lahir' => $validated['tempat_lahir'],
                'uid_orangtua' => $orangTua->uid,
                'status' => 'draft',
                'nomor_registrasi' => null,
                'updated_at' => now(),
            ];

            if ($draft) {
                DB::table('calon_siswa')
                    ->where('uid', $draft->uid)
                    ->update($data);

                $uidCalonSiswa = $draft->uid;
            } else {
                $data['created_at'] = now();

                $uidCalonSiswa = DB::table('calon_siswa')
                    ->insertGetId($data);
            }

            return response()->json([
                'success' => true,
                'message' => 'Draft formulir anak berhasil disimpan.',
                'uid' => $uidCalonSiswa,
            ]);
        });
    }
    private function generateNoPendaftar(int $uidCalonSiswa): string
    {
        return 'REG-' . now()->format('Ymd') . '-' . str_pad($uidCalonSiswa, 5, '0', STR_PAD_LEFT);
    }
}
