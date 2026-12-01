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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentController extends Controller
{
    /**
     * Display the student list with search and filters.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $class = trim((string) $request->query('class'));
        $positionId = $request->integer('position');

        $students = Student::query()
            ->with('position')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->when($class !== '', fn ($query) => $query->where('class', $class))
            ->when($positionId > 0, fn ($query) => $query->where('position_id', $positionId))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $classes = Student::query()
            ->select('class')
            ->distinct()
            ->orderBy('class')
            ->pluck('class');

        return view('admin.students.index', [
            'students' => $students,
            'classes' => $classes,
            'positions' => Position::orderBy('name')->get(),
            'search' => $search,
            'class' => $class,
            'positionId' => $positionId,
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
     * Show the form for creating a student.
     */
    public function create(): View
    {
        return view('admin.students.create', [
            'positions' => Position::orderBy('name')->get(),
        ]);
    }

    /**
     * Store a new student together with its login account.
     */
    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $position = $this->resolvePosition($data['position_id'] ?? null);

        DB::transaction(function () use ($data, $position) {
            $user = User::create([
                'username' => $data['nis'],
                'password' => Str::random(32),
                'role' => $this->roleFor($position),
            ]);

            Student::create([
                'user_id' => $user->id,
                'position_id' => $position?->id,
                'nis' => $data['nis'],
                'name' => $data['name'],
                'class' => $data['class'],
                'bio' => $data['bio'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Data siswa berhasil ditambahkan. Siswa dapat login menggunakan NIS.');
    }

    /**
     * Show the form for editing a student.
     */
    public function edit(Student $student): View
    {
        return view('admin.students.edit', [
            'student' => $student->load('position'),
            'positions' => Position::orderBy('name')->get(),
        ]);
    }

    /**
     * Update the student record.
     */
    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();
        $position = $this->resolvePosition($data['position_id'] ?? null);

        DB::transaction(function () use ($data, $student, $position) {
            $student->update([
                'position_id' => $position?->id,
                'name' => $data['name'],
                'class' => $data['class'],
                'bio' => $data['bio'] ?? null,
            ]);

            $student->user?->update(['role' => $this->roleFor($position)]);
        });

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Data siswa berhasil diperbarui.');
    }

    /**
     * Soft delete the student and revoke its login account.
     */
    public function destroy(Student $student): RedirectResponse
    {
        DB::transaction(function () use ($student) {
            $user = $student->user;

            $student->delete();

            $user?->delete();
        });

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Data siswa dipindahkan ke arsip dan akun loginnya dinonaktifkan.');
    }

    private function resolvePosition(?int $positionId): ?Position
    {
        return $positionId ? Position::find($positionId) : null;
    }

    private function roleFor(?Position $position): string
    {
        if ($position && Str::contains(Str::lower($position->name), 'bendahara')) {
            return User::ROLE_TREASURER;
        }

        return User::ROLE_STUDENT;
    }
}
