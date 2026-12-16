<?php

namespace App\Http\Controllers;

use App\Models\GuruProfile;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Role;
use App\Models\SiswaProfile;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\View\View;

class AdminMasterDataController extends Controller
{
    private const TABS = ['guru', 'siswa', 'kelas', 'jurusan', 'mapel'];

    private const SORT_OPTIONS = [
        'guru' => ['name', 'nip', 'created_at'],
        'siswa' => ['name', 'nisn', 'kelas', 'created_at'],
        'kelas' => ['nama_kelas', 'tingkat', 'created_at'],
        'jurusan' => ['nama_jurusan', 'kode_jurusan', 'created_at'],
        'mapel' => ['kode_mapel', 'nama_mapel', 'created_at'],
    ];

    private const DEFAULT_SORT = [
        'guru' => 'name',
        'siswa' => 'name',
        'kelas' => 'nama_kelas',
        'jurusan' => 'nama_jurusan',
        'mapel' => 'nama_mapel',
    ];

    public function index(Request $request): View
    {
        $requestedTab = $request->query('tab', 'guru');
        $tabForSortValidation = is_string($requestedTab) && in_array($requestedTab, self::TABS, true)
            ? $requestedTab
            : 'guru';
        $filters = $request->validate([
            'tab' => ['nullable', 'string', Rule::in(self::TABS)],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'string', Rule::in(self::SORT_OPTIONS[$tabForSortValidation])],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ]);
        $tab = $filters['tab'] ?? 'guru';
        $search = trim($filters['search'] ?? '');
        $sort = $filters['sort'] ?? self::DEFAULT_SORT[$tab];
        $direction = $filters['direction'] ?? ($sort === 'created_at' ? 'desc' : 'asc');
        $jurusanOptions = [];
        $waliKelasOptions = [];

        if ($tab === 'kelas') {
            $jurusanOptions = Jurusan::query()
                ->orderBy('kode_jurusan')
                ->get()
                ->mapWithKeys(fn (Jurusan $jurusan): array => [
                    $jurusan->getKey() => $jurusan->kode_jurusan.' - '.$jurusan->nama_jurusan,
                ])
                ->all();
            $waliKelasOptions = GuruProfile::query()
                ->with('user')
                ->whereHas('user.role', fn (Builder $query): Builder => $query->where('name', 'guru'))
                ->whereDoesntHave('waliKelas')
                ->get()
                ->sortBy(fn (GuruProfile $profile): string => $profile->user->name)
                ->mapWithKeys(fn (GuruProfile $profile): array => [
                    $profile->getKey() => $profile->user->name.($profile->nip ? ' - NIP '.$profile->nip : ''),
                ])
                ->all();
        }

        return view('admin.master-data', [
            'tab' => $tab,
            'tabs' => [
                'guru' => 'Guru',
                'siswa' => 'Siswa',
                'kelas' => 'Kelas',
                'jurusan' => 'Jurusan',
                'mapel' => 'Mata Pelajaran',
            ],
            'tabLabel' => [
                'guru' => 'Guru',
                'siswa' => 'Siswa',
                'kelas' => 'Kelas',
                'jurusan' => 'Jurusan',
                'mapel' => 'Mata Pelajaran',
            ][$tab],
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
            'records' => $this->recordsFor($tab, $search, $sort, $direction),
            'formFields' => $this->formFieldsFor($tab, $jurusanOptions, $waliKelasOptions),
            'mataPelajarans' => $tab === 'guru'
                ? MataPelajaran::query()->orderBy('nama_mapel')->get()
                : collect(),
        ]);
    }

    public function previewClassName(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tingkat' => ['required', 'string', Rule::in(['X', 'XI', 'XII'])],
            'jurusan_id' => ['required', 'integer', 'exists:jurusans,id'],
            'editing_id' => ['nullable', 'integer', 'exists:kelas,id'],
        ]);
        $jurusan = Jurusan::query()->findOrFail($data['jurusan_id']);
        $kelasToIgnore = isset($data['editing_id'])
            ? Kelas::query()->findOrFail($data['editing_id'])
            : null;

        return response()->json([
            'nama_kelas' => $this->nextClassName($data['tingkat'], $jurusan, $kelasToIgnore),
        ]);
    }

    public function store(Request $request, string $tab): RedirectResponse
    {
        abort_unless(in_array($tab, self::TABS, true), 404);

        $data = $this->validatedData($request, $tab);

        DB::transaction(function () use ($data, $tab): void {
            match ($tab) {
                'guru' => $this->createAccount($data, 'guru'),
                'siswa' => $this->createAccount($data, 'siswa'),
                'kelas' => $this->createClass($data),
                'jurusan' => Jurusan::query()->create($data),
                'mapel' => MataPelajaran::query()->create($data),
            };
        });

        return $this->redirectToTab($tab)->with('status', 'Data berhasil ditambahkan.');
    }

    public function update(Request $request, string $tab, int $id): RedirectResponse
    {
        abort_unless(in_array($tab, self::TABS, true), 404);

        $record = $this->findRecord($tab, $id);
        $data = $this->validatedData($request, $tab, $record);

        DB::transaction(function () use ($data, $record, $tab): void {
            match ($tab) {
                'guru' => $this->updateAccount($record, $data, 'guru'),
                'siswa' => $this->updateAccount($record, $data, 'siswa'),
                'kelas' => $this->updateClass($record, $data),
                default => $record->update($data),
            };
        });

        return $this->redirectToTab($tab)->with('status', 'Data berhasil diperbarui.');
    }

    public function destroy(string $tab, int $id): RedirectResponse
    {
        abort_unless(in_array($tab, self::TABS, true), 404);

        $deleted = DB::transaction(function () use ($id, $tab): bool {
            $record = $this->findRecord($tab, $id);

            if ($record instanceof Jurusan) {
                $record = Jurusan::query()->lockForUpdate()->findOrFail($id);

                if ($record->kelas()->exists()) {
                    return false;
                }
            }

            $record->delete();

            return true;
        });

        if (! $deleted) {
            return $this->redirectToTab($tab)
                ->withErrors(['delete' => 'Jurusan tidak dapat dihapus karena masih digunakan oleh kelas.']);
        }

        return $this->redirectToTab($tab)->with('status', 'Data berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, string $tab, ?EloquentModel $record = null): array
    {
        if ($tab === 'guru') {
            $request->merge([
                'mata_pelajaran_ids' => $request->input('mata_pelajaran_ids', []),
            ]);
        }

        $data = $request->validate($this->rulesFor($tab, $record), [
            'required' => 'Kolom :attribute wajib diisi.',
            'email' => 'Masukkan alamat email yang valid.',
            'unique' => 'Nilai :attribute sudah digunakan.',
            'exists' => 'Pilihan :attribute tidak valid.',
            'min' => 'Kata sandi harus memiliki minimal :min karakter.',
            'digits' => ':attribute harus terdiri dari :digits digit.',
            'nisn.required' => 'NISN wajib diisi.',
            'nisn.digits' => 'NISN harus terdiri dari 10 digit angka.',
            'nisn.unique' => 'NISN ini sudah terdaftar pada siswa lain.',
            'nip.required' => 'NIP wajib diisi.',
            'nip.digits' => 'NIP harus terdiri dari 18 digit angka.',
            'nip.unique' => 'NIP ini sudah terdaftar pada guru lain.',
            'mata_pelajaran_ids.*.distinct' => 'Mata pelajaran tidak boleh dipilih lebih dari sekali.',
            'mata_pelajaran_ids.*.exists' => 'Mata pelajaran yang dipilih tidak tersedia.',
            'jurusan_id.required' => 'Jurusan wajib dipilih.',
            'jurusan_id.exists' => 'Jurusan yang dipilih tidak tersedia.',
            'wali_kelas_id.exists' => 'Wali kelas yang dipilih tidak tersedia.',
            'tingkat.in' => 'Tingkat kelas tidak valid.',
        ]);

        return $data;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rulesFor(string $tab, ?EloquentModel $record = null): array
    {
        $userEmailRule = Rule::unique('users', 'email');
        $profileUniqueRule = null;

        if ($record instanceof User) {
            $userEmailRule->ignore($record);
            $profile = $tab === 'guru' ? $record->guruProfile : $record->siswaProfile;
            $profileUniqueRule = $tab === 'guru'
                ? Rule::unique('guru_profiles', 'nip')
                : Rule::unique('siswa_profiles', 'nisn');

            if ($profile !== null) {
                $profileUniqueRule->ignore($profile);
            }
        }

        return match ($tab) {
            'guru' => [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', $userEmailRule],
                'password' => $record === null
                    ? ['required', 'string', 'min:8']
                    : ['nullable', 'string', 'min:8'],
                'nip' => ['required', 'digits:18', $profileUniqueRule ?? Rule::unique('guru_profiles', 'nip')],
                'no_hp' => ['nullable', 'string', 'max:30'],
                'mata_pelajaran_ids' => ['sometimes', 'array'],
                'mata_pelajaran_ids.*' => ['required', 'integer', 'distinct', 'exists:mata_pelajarans,id'],
            ],
            'siswa' => [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', $userEmailRule],
                'password' => $record === null
                    ? ['required', 'string', 'min:8']
                    : ['nullable', 'string', 'min:8'],
                'nisn' => ['required', 'digits:10', $profileUniqueRule ?? Rule::unique('siswa_profiles', 'nisn')],
            ],
            'kelas' => [
                'tingkat' => ['required', 'string', Rule::in(['X', 'XI', 'XII'])],
                'jurusan_id' => ['required', 'integer', 'exists:jurusans,id'],
                'wali_kelas_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('guru_profiles', 'id'),
                    function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                        if ($value === null) {
                            return;
                        }

                        if (! GuruProfile::query()
                            ->whereKey($value)
                            ->whereHas('user.role', fn (Builder $query): Builder => $query->where('name', 'guru'))
                            ->exists()) {
                            $fail('Wali kelas yang dipilih tidak tersedia.');

                            return;
                        }

                        if ($record instanceof Kelas
                            && (string) $record->wali_kelas_id === (string) $value) {
                            return;
                        }

                        $assignedClass = Kelas::query()->where('wali_kelas_id', $value);

                        if ($record instanceof Kelas) {
                            $assignedClass->where('id', '<>', $record->getKey());
                        }

                        if ($assignedClass->exists()) {
                            $fail('Guru ini sudah menjadi wali kelas di kelas lain.');
                        }
                    },
                ],
            ],
            'jurusan' => [
                'kode_jurusan' => ['required', 'string', 'max:30', $this->uniqueRule('jurusans', 'kode_jurusan', $record)],
                'nama_jurusan' => ['required', 'string', 'max:255'],
            ],
            'mapel' => [
                'kode_mapel' => ['required', 'string', 'max:30', $this->uniqueRule('mata_pelajarans', 'kode_mapel', $record)],
                'nama_mapel' => ['required', 'string', 'max:255'],
            ],
        };
    }

    private function uniqueRule(string $table, string $column, ?EloquentModel $record): Unique
    {
        $rule = Rule::unique($table, $column);

        if ($record !== null) {
            $rule->ignore($record);
        }

        return $rule;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createClass(array $data): void
    {
        $jurusan = Jurusan::query()->lockForUpdate()->findOrFail($data['jurusan_id']);
        $data['nama_kelas'] = $this->nextClassName($data['tingkat'], $jurusan);

        Kelas::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function updateClass(EloquentModel $record, array $data): void
    {
        if (! $record instanceof Kelas) {
            abort(404);
        }

        $kelas = Kelas::query()->lockForUpdate()->findOrFail($record->getKey());
        $sameClassGroup = $kelas->tingkat === $data['tingkat']
            && (int) $kelas->jurusan_id === (int) $data['jurusan_id'];

        if ($sameClassGroup) {
            $data['nama_kelas'] = $kelas->nama_kelas;
        } else {
            $jurusan = Jurusan::query()->lockForUpdate()->findOrFail($data['jurusan_id']);
            $data['nama_kelas'] = $this->nextClassName($data['tingkat'], $jurusan, $kelas);
        }

        $kelas->update($data);
    }

    private function nextClassName(string $tingkat, Jurusan $jurusan, ?Kelas $kelasToIgnore = null): string
    {
        $prefix = $tingkat.' '.$jurusan->kode_jurusan;
        $names = Kelas::query()
            ->where('tingkat', $tingkat)
            ->where('jurusan_id', $jurusan->getKey())
            ->pluck('nama_kelas');
        $highestNumber = 0;

        foreach ($names as $name) {
            if (preg_match('/^'.preg_quote($prefix, '/').' (\d+)$/', $name, $matches) === 1) {
                $highestNumber = max($highestNumber, (int) $matches[1]);
            }
        }

        do {
            $candidate = $prefix.' '.++$highestNumber;
            $existingClass = Kelas::query()->where('nama_kelas', $candidate);

            if ($kelasToIgnore !== null) {
                $existingClass->where($kelasToIgnore->getKeyName(), '<>', $kelasToIgnore->getKey());
            }
        } while ($existingClass->exists());

        return $candidate;
    }

    private function createAccount(array $data, string $roleName): void
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role_id' => $role->getKey(),
            'must_change_credentials' => true,
        ]);

        if ($roleName === 'guru') {
            $profile = $user->guruProfile()->create(Arr::only($data, ['nip', 'no_hp']));
            $this->syncTeacherSubjects($profile, $data['mata_pelajaran_ids'] ?? []);

            return;
        }

        $user->siswaProfile()->create(Arr::only($data, ['nisn']));
    }

    private function updateAccount(EloquentModel $record, array $data, string $roleName): void
    {
        if (! $record instanceof User) {
            abort(404);
        }

        $record->fill(Arr::only($data, ['name', 'email']));

        if (filled($data['password'] ?? null)) {
            $record->password = $data['password'];
        }

        $record->save();

        if ($roleName === 'guru') {
            $profile = $record->guruProfile()->updateOrCreate([], Arr::only($data, ['nip', 'no_hp']));
            $this->syncTeacherSubjects($profile, $data['mata_pelajaran_ids'] ?? []);

            return;
        }

        $record->siswaProfile()->updateOrCreate([], Arr::only($data, ['nisn']));
    }

    /**
     * @param  array<int, int|string>  $subjectIds
     */
    private function syncTeacherSubjects(GuruProfile $profile, array $subjectIds): void
    {
        $profile->kelasMapels()->whereNull('kelas_id')->delete();

        foreach ($subjectIds as $subjectId) {
            $profile->kelasMapels()->create([
                'kelas_id' => null,
                'mata_pelajaran_id' => $subjectId,
            ]);
        }
    }

    private function findRecord(string $tab, int $id): EloquentModel
    {
        return match ($tab) {
            'guru' => User::query()
                ->whereHas('role', fn (Builder $query): Builder => $query->where('name', 'guru'))
                ->with('guruProfile')
                ->findOrFail($id),
            'siswa' => User::query()
                ->whereHas('role', fn (Builder $query): Builder => $query->where('name', 'siswa'))
                ->with('siswaProfile')
                ->findOrFail($id),
            'kelas' => Kelas::query()->findOrFail($id),
            'jurusan' => Jurusan::query()->findOrFail($id),
            'mapel' => MataPelajaran::query()->findOrFail($id),
            default => abort(404),
        };
    }

    private function recordsFor(string $tab, string $search, string $sort, string $direction): LengthAwarePaginator
    {
        $query = match ($tab) {
            'guru' => User::query()
                ->whereHas('role', fn (Builder $query): Builder => $query->where('name', 'guru'))
                ->with(['guruProfile.waliKelas', 'guruProfile.kelasMapels.kelas', 'guruProfile.kelasMapels.mataPelajaran']),
            'siswa' => User::query()
                ->whereHas('role', fn (Builder $query): Builder => $query->where('name', 'siswa'))
                ->with(['siswaProfile.kelas']),
            'kelas' => Kelas::query()->with(['jurusan', 'waliKelas.user'])->withCount('siswaProfiles'),
            'jurusan' => Jurusan::query()->withCount('kelas'),
            'mapel' => MataPelajaran::query()->withCount('guruKelasMapels'),
        };

        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $query) use ($pattern, $tab): void {
                match ($tab) {
                    'guru' => $query
                        ->where('name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhereHas('guruProfile', fn (Builder $profile): Builder => $profile
                            ->where('nip', 'like', $pattern)
                            ->orWhere('no_hp', 'like', $pattern)),
                    'siswa' => $query
                        ->where('name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhereHas('siswaProfile', fn (Builder $profile): Builder => $profile
                            ->where('nisn', 'like', $pattern)
                            ->orWhereHas('kelas', fn (Builder $kelas): Builder => $kelas->where('nama_kelas', 'like', $pattern))),
                    'kelas' => $query
                        ->where('nama_kelas', 'like', $pattern)
                        ->orWhere('tingkat', 'like', $pattern)
                        ->orWhereHas('jurusan', fn (Builder $jurusan): Builder => $jurusan
                            ->where('nama_jurusan', 'like', $pattern)
                            ->orWhere('kode_jurusan', 'like', $pattern))
                        ->orWhereHas('waliKelas', fn (Builder $waliKelas): Builder => $waliKelas
                            ->where('nip', 'like', $pattern)
                            ->orWhereHas('user', fn (Builder $user): Builder => $user->where('name', 'like', $pattern))),
                    'jurusan' => $query
                        ->where('nama_jurusan', 'like', $pattern)
                        ->orWhere('kode_jurusan', 'like', $pattern),
                    'mapel' => $query
                        ->where('nama_mapel', 'like', $pattern)
                        ->orWhere('kode_mapel', 'like', $pattern),
                };
            });
        }

        $this->applySorting($query, $tab, $sort, $direction);

        return $query
            ->paginate(10)
            ->withQueryString();
    }

    private function applySorting(Builder $query, string $tab, string $sort, string $direction): void
    {
        $column = match ([$tab, $sort]) {
            ['guru', 'name'] => 'users.name',
            ['guru', 'nip'] => GuruProfile::query()
                ->select('nip')
                ->whereColumn('guru_profiles.user_id', 'users.id')
                ->limit(1),
            ['guru', 'created_at'], ['siswa', 'created_at'] => 'users.created_at',
            ['siswa', 'name'] => 'users.name',
            ['siswa', 'nisn'] => SiswaProfile::query()
                ->select('nisn')
                ->whereColumn('siswa_profiles.user_id', 'users.id')
                ->limit(1),
            ['siswa', 'kelas'] => SiswaProfile::query()
                ->leftJoin('kelas', 'siswa_profiles.kelas_id', '=', 'kelas.id')
                ->select('kelas.nama_kelas')
                ->whereColumn('siswa_profiles.user_id', 'users.id')
                ->limit(1),
            ['kelas', 'nama_kelas'] => 'kelas.nama_kelas',
            ['kelas', 'tingkat'] => 'kelas.tingkat',
            ['kelas', 'created_at'] => 'kelas.created_at',
            ['jurusan', 'nama_jurusan'] => 'jurusans.nama_jurusan',
            ['jurusan', 'kode_jurusan'] => 'jurusans.kode_jurusan',
            ['jurusan', 'created_at'] => 'jurusans.created_at',
            ['mapel', 'kode_mapel'] => 'mata_pelajarans.kode_mapel',
            ['mapel', 'nama_mapel'] => 'mata_pelajarans.nama_mapel',
            ['mapel', 'created_at'] => 'mata_pelajarans.created_at',
        };

        $query
            ->orderBy($column, $direction)
            ->orderBy($query->getModel()->getQualifiedKeyName());
    }

    /**
     * @return array<int, array{name: string, label: string, type: string, required?: bool, options?: array<int|string, string>, placeholder?: string}>
     */
    private function formFieldsFor(string $tab, array $jurusanOptions = [], array $waliKelasOptions = []): array
    {
        return match ($tab) {
            'guru' => [
                ['name' => 'name', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
                ['name' => 'nip', 'label' => 'NIP', 'type' => 'text', 'required' => true, 'placeholder' => '18 digit NIP'],
                ['name' => 'no_hp', 'label' => 'No. HP', 'type' => 'tel'],
                ['name' => 'mata_pelajaran_ids', 'label' => 'Mata Pelajaran yang Diampu', 'type' => 'checkboxes'],
                ['name' => 'password', 'label' => 'Kata Sandi', 'type' => 'password', 'required' => true],
            ],
            'siswa' => [
                ['name' => 'name', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
                ['name' => 'nisn', 'label' => 'NISN', 'type' => 'text', 'required' => true, 'placeholder' => '10 digit'],
                ['name' => 'password', 'label' => 'Kata Sandi', 'type' => 'password', 'required' => true],
            ],
            'kelas' => [
                ['name' => 'tingkat', 'label' => 'Tingkat', 'type' => 'select', 'required' => true, 'options' => ['X' => 'X', 'XI' => 'XI', 'XII' => 'XII']],
                ['name' => 'jurusan_id', 'label' => 'Jurusan', 'type' => 'select', 'required' => true, 'options' => $jurusanOptions],
                ['name' => 'nama_kelas', 'label' => 'Nama Kelas', 'type' => 'text', 'required' => true, 'placeholder' => 'Nama kelas otomatis'],
                ['name' => 'wali_kelas_id', 'label' => 'Wali Kelas', 'type' => 'select', 'options' => $waliKelasOptions],
            ],
            'jurusan' => [
                ['name' => 'kode_jurusan', 'label' => 'Kode Jurusan', 'type' => 'text', 'required' => true],
                ['name' => 'nama_jurusan', 'label' => 'Nama Jurusan', 'type' => 'text', 'required' => true],
            ],
            'mapel' => [
                ['name' => 'kode_mapel', 'label' => 'Kode Mata Pelajaran', 'type' => 'text', 'required' => true],
                ['name' => 'nama_mapel', 'label' => 'Nama Mata Pelajaran', 'type' => 'text', 'required' => true],
            ],
        };
    }

    private function redirectToTab(string $tab): RedirectResponse
    {
        return redirect()->route('admin.master-data', ['tab' => $tab]);
    }
}
