<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStudentRequest;
use App\Http\Requests\Admin\UpdateStudentRequest;
use App\Models\CashPayment;
use App\Models\Position;
use App\Models\Student;
use App\Models\User;
use App\Support\AcademicYear;
use App\Support\ClassGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

/**
 * Mengelola data siswa beserta akun loginnya, termasuk pencarian, filter, dan pengarsipan.
 */
class StudentController extends Controller
{
    /**
     * Menampilkan daftar siswa beserta pencarian, filter kelas/posisi, dan statistik.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $positionId = $request->integer('position');

        // Daftar jurusan beserta tingkat untuk dropdown kelas berkelompok.
        $classGroups = ClassGroup::options();
        $kelas = $this->selectedClass($request, $classGroups);

        return view('admin.students.index', [
            'classGroups' => $classGroups,
            'positions' => Position::orderBy('name')->get(),
            'search' => $search,
            'kelas' => $kelas,
            'positionId' => $positionId,
            // Filter diteruskan ke endpoint DataTables lewat parameter q/kelas/position.
            'filters' => [
                'q' => $search,
                'kelas' => $kelas,
                'position' => $positionId > 0 ? $positionId : null,
            ],
            'stats' => [
                'total' => Student::count(),
                'classes' => Student::query()->distinct()->count('class'),
                'officers' => Student::whereNotNull('position_id')->count(),
                'unpaid' => (int) CashPayment::where('status', CashPayment::STATUS_UNPAID)
                    ->where('academic_year', AcademicYear::current())
                    ->count(),
            ],
        ]);
    }

    /**
     * Menyediakan data siswa untuk tabel server-side.
     */
    public function data(Request $request): JsonResponse
    {
        return DataTables::eloquent($this->filteredQuery($request))
            ->addColumn('student_cell', fn (Student $student): string => view('admin.students.partials.cell', ['student' => $student])->render())
            ->addColumn('position_name', fn (Student $student): string => '<span class="rounded-md bg-[#304970]/10 px-2 py-1 text-[10px] font-semibold text-[#304970]">'.e($student->position?->name ?? 'Anggota').'</span>')
            ->addColumn('actions', fn (Student $student): string => view('admin.students.partials.actions', ['student' => $student])->render())
            ->rawColumns(['student_cell', 'position_name', 'actions'])
            ->toJson();
    }

    /**
     * Membangun query siswa sesuai filter pencarian, kelas, dan jabatan.
     */
    private function filteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->query('q'));
        $kelas = trim((string) $request->query('kelas'));
        $positionId = $request->integer('position');

        // Muat relasi posisi sekaligus agar tidak query berulang (eager loading).
        return Student::query()
            ->with('position')
            // Pencarian hanya dijalankan jika kata kunci tidak kosong.
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->when($kelas !== '', function (Builder $query) use ($kelas): void {
                ClassGroup::apply($query, $kelas);
            })
            ->when($positionId > 0, fn (Builder $query) => $query->where('position_id', $positionId))
            ->orderBy('name');
    }

    /**
     * Pastikan pilihan kelas hanya berisi jurusan/tingkat yang tersedia.
     *
     * @param  array<string, array<int, string>>  $classGroups
     */
    private function selectedClass(Request $request, array $classGroups): string
    {
        $value = trim((string) $request->query('kelas'));

        if ($value === '') {
            return '';
        }

        [$major, $level] = array_pad(explode('|', $value, 2), 2, '');

        if (! isset($classGroups[$major]) || ($level !== '' && ! in_array($level, $classGroups[$major], true))) {
            return '';
        }

        return $value;
    }

    /**
     * Menampilkan formulir untuk menambah siswa.
     */
    public function create(): View
    {
        return view('admin.students.create');
    }

    /**
     * Menyimpan data siswa baru sekaligus membuat akun loginnya.
     */
    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Buat akun dan data siswa dalam satu transaction agar keduanya konsisten.
        DB::transaction(function () use ($data) {
            $user = User::create([
                'username' => $data['nis'],
                'password' => User::initialPasswordFor($data['nis']),
                'role' => User::ROLE_STUDENT,
            ]);

            Student::create([
                'user_id' => $user->id,
                'position_id' => null,
                'nis' => $data['nis'],
                'name' => $data['name'],
                'class' => $data['class'],
                'bio' => $data['bio'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Data siswa berhasil ditambahkan. Siswa dapat login menggunakan NIS (password awal: NIS).');
    }

    /**
     * Menampilkan formulir untuk mengubah data siswa.
     */
    public function edit(Student $student): View
    {
        return view('admin.students.edit', [
            'student' => $student->load('position'),
        ]);
    }

    /**
     * Memperbarui data siswa.
     */
    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();

        $student->update([
            'name' => $data['name'],
            'class' => $data['class'],
            'bio' => $data['bio'] ?? null,
        ]);

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Data siswa berhasil diperbarui.');
    }

    /**
     * Mengarsipkan siswa (soft delete) sekaligus menonaktifkan akun loginnya.
     */
    public function destroy(Student $student): RedirectResponse
    {
        // Hapus siswa dan akun loginnya dalam satu transaction.
        DB::transaction(function () use ($student) {
            $user = $student->user;

            $student->delete();

            $user?->delete();
        });

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Data siswa dipindahkan ke arsip dan akun loginnya dinonaktifkan.');
    }
}
