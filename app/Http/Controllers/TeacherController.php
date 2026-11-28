<?php

namespace App\Http\Controllers;

use App\Models\CashWithdrawal;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Models\WasteDeposit;
use App\Models\WastePrice;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(): View
    {
        $title = 'SudiCan - Dashboard';
        $today = now()->translatedFormat('l, d F Y');

        $totalWaste = (float) WasteDeposit::sum('weight');
        $totalDepositValue = (float) WasteDeposit::sum('value');
        $totalApprovedWithdrawal = (float) CashWithdrawal::approved()->sum('amount');
        $totalCash = max(0, $totalDepositValue - $totalApprovedWithdrawal);
        $activeClassCount = Classroom::count();
        $pendingCount = CashWithdrawal::pending()->count();

        $stats = [
            [
                'label' => 'Total Sampah Terkumpul',
                'value' => number_format($totalWaste, 0, ',', '.').' kg',
                'trend' => 'bulan ini',
                'trendUp' => true,
            ],
            [
                'label' => 'Total Perputaran Kas Sekolah',
                'value' => 'Rp '.number_format($totalCash, 0, ',', '.'),
                'trend' => 'bulan ini',
                'trendUp' => true,
            ],
            [
                'label' => 'Kelas Aktif',
                'value' => $activeClassCount.' Kelas',
                'trend' => 'terdaftar di sistem',
                'trendUp' => null,
            ],
            [
                'label' => 'Pengajuan Pending',
                'value' => (string) $pendingCount,
                'trend' => $pendingCount > 0 ? 'menunggu validasi Anda' : 'semua pengajuan selesai',
                'trendUp' => null,
                'warn' => $pendingCount > 0,
            ],
        ];

        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $sum = (float) WasteDeposit::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->sum('weight');
            $months[] = [
                'label' => $date->translatedFormat('M'),
                'value' => (int) round($sum),
            ];
        }

        $topClasses = Classroom::orderByDesc('points')->take(5)->get()->map(fn ($c, $idx) => [
            'id' => $c->id,
            'rank' => $idx + 1,
            'name' => $c->name,
            'points' => (int) $c->points,
        ])->all();

        $recentDeposits = WasteDeposit::with('classroom')->latest()->take(3)->get()->map(fn ($d) => [
            'date' => $d->created_at ? $d->created_at->translatedFormat('d M Y') : '-',
            'class' => $d->classroom?->name ?? '-',
            'type' => 'Setoran',
            'detail' => $d->waste_type.' · '.(float) $d->weight.' kg',
            'amount' => '+Rp'.number_format($d->value, 0, ',', '.'),
            'positive' => true,
            'raw_date' => $d->created_at,
        ]);

        $recentWithdrawals = CashWithdrawal::with('classroom')->approved()->latest()->take(2)->get()->map(fn ($w) => [
            'date' => $w->created_at ? $w->created_at->translatedFormat('d M Y') : '-',
            'class' => $w->classroom?->name ?? '-',
            'type' => 'Penarikan',
            'detail' => $w->purpose,
            'amount' => '-Rp'.number_format($w->amount, 0, ',', '.'),
            'positive' => false,
            'raw_date' => $w->created_at,
        ]);

        $activities = $recentDeposits->concat($recentWithdrawals)->sortByDesc('raw_date')->values()->all();

        return view('teachers.index', [
            'title' => $title,
            'today' => $today,
            'stats' => $stats,
            'monthly' => $months,
            'topClasses' => $topClasses,
            'activities' => $activities,
        ]);
    }

    public function show(string $id): View
    {
        $title = 'SudiCan - Detail Kelas';
        $classroom = Classroom::with(['wasteDeposits' => fn ($q) => $q->latest()->take(15)])->findOrFail($id);

        $history = $classroom->wasteDeposits->map(fn ($d) => [
            'date' => $d->created_at ? $d->created_at->translatedFormat('d M Y') : '-',
            'type' => $d->waste_type,
            'weight' => (float) $d->weight.' kg',
            'amount' => '+Rp'.number_format($d->value, 0, ',', '.'),
        ])->all();

        return view('teachers.admin.show', [
            'title' => $title,
            'class' => $classroom,
            'history' => $history,
        ]);
    }

    public function create(): View
    {
        return view('teachers.admin.create', [
            'title' => 'SudiCan - Tambah Kelas',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('classrooms', 'name')],
            'homeroom_teacher' => ['required', 'string', 'max:100'],
            'members' => ['required', 'integer', 'min:1'],
        ]);

        Classroom::create([
            'name' => $validated['name'],
            'homeroom_teacher' => $validated['homeroom_teacher'],
            'members' => $validated['members'],
            'points' => 0,
        ]);

        return redirect()->route('teachers.index')->with('success', 'Kelas baru berhasil ditambahkan.');
    }

    public function wasteDeposit(): View
    {
        $title = 'SudiCan - Waste Deposit';

        $classrooms = Classroom::orderByRaw("
            CASE 
                WHEN name LIKE 'X %' THEN 1 
                WHEN name LIKE 'XI %' THEN 2 
                WHEN name LIKE 'XII %' THEN 3 
                ELSE 4 
            END, name
        ")->get();

        $classes = $classrooms->pluck('name')->all();

        $wastePrices = WastePrice::all()->map(fn ($wp) => [
            'name' => $wp->name,
            'price' => (int) $wp->price,
        ])->all();

        $history = WasteDeposit::with('classroom')->latest()->take(15)->get()->map(fn ($d) => [
            'time' => $d->created_at ? $d->created_at->translatedFormat('d M · H:i') : '-',
            'class' => $d->classroom?->name ?? '-',
            'type' => $d->waste_type,
            'weight' => (float) $d->weight.' kg',
            'amount' => '+Rp'.number_format($d->value, 0, ',', '.'),
            'points' => (int) $d->points,
        ])->all();

        $selectedClassId = session('last_deposited_class_id') ?? $classrooms->first()?->id;
        $selectedClass = $classrooms->firstWhere('id', $selectedClassId)?->name ?? ($classes[0] ?? 'Kelas Belum Terdaftar');
        $selectedWaste = $wastePrices[0]['name'] ?? 'Botol Plastik';
        $unitPrice = $wastePrices[0]['price'] ?? 3000;
        $defaultWeight = 1.0;

        return view('teachers.waste-deposit', [
            'title' => $title,
            'classrooms' => $classrooms,
            'classes' => $classes,
            'wasteTypes' => $wastePrices,
            'history' => $history,
            'selectedClassId' => $selectedClassId,
            'selectedClass' => $selectedClass,
            'selectedWaste' => $selectedWaste,
            'weight' => $defaultWeight,
            'previewRupiah' => 'Rp '.number_format($unitPrice * $defaultWeight, 0, ',', '.'),
            'previewPoints' => round($defaultWeight * 10).' pts',
        ]);
    }

    public function storeWasteDeposit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'class' => ['nullable', 'string'],
            'waste_type' => ['required', 'string'],
            'weight' => ['required', 'numeric', 'min:0.1'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $classroom = null;
        if (! empty($validated['classroom_id'])) {
            $classroom = Classroom::find($validated['classroom_id']);
        }
        if (! $classroom && ! empty($validated['class'])) {
            $classroom = Classroom::findByNameOrAlias($validated['class'])
                ?? Classroom::where('name', $validated['class'])->first();
        }

        if (! $classroom) {
            return back()->withErrors(['classroom_id' => 'Kelas penyetor wajib dipilih dan harus valid.'])->withInput();
        }

        $wastePrice = WastePrice::where('name', $validated['waste_type'])->first();

        $unitPrice = $wastePrice ? (float) $wastePrice->price : 3000;
        $value = round($validated['weight'] * $unitPrice);
        $points = (int) round($validated['weight'] * 10);

        DB::transaction(function () use ($classroom, $wastePrice, $validated, $value, $points) {
            $classroom->wasteDeposits()->create([
                'waste_price_id' => $wastePrice?->id,
                'waste_type' => $validated['waste_type'],
                'weight' => $validated['weight'],
                'value' => $value,
                'points' => $points,
                'validator_id' => Auth::id(),
                'validator_name' => Auth::user()?->name ?? 'Admin SudiCan',
                'deposit_date' => now(),
                'note' => $validated['note'] ?? null,
            ]);

            $classroom->increment('points', $points);
        });

        session()->flash('last_deposited_class_id', $classroom->id);

        return redirect()->route('teachers.waste-deposit')->with('success', "Setoran sampah untuk kelas {$classroom->name} berhasil dicatat (+{$points} pts).");
    }

    public function cashReport(): View
    {
        $title = 'SudiCan - Cash Report';

        $totalDepositValue = (float) WasteDeposit::sum('value');
        $totalApprovedWithdrawal = (float) CashWithdrawal::approved()->sum('amount');
        $totalSchoolCash = max(0, $totalDepositValue - $totalApprovedWithdrawal);

        $monthWithdrawal = (float) CashWithdrawal::approved()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');

        $monthWithdrawalCount = CashWithdrawal::approved()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $pendingCount = CashWithdrawal::pending()->count();
        $classCount = Classroom::count();

        $stats = [
            [
                'label' => 'Saldo Kas Sekolah',
                'value' => 'Rp '.number_format($totalSchoolCash, 0, ',', '.'),
                'note' => 'terkumpul dari '.$classCount.' kelas',
            ],
            [
                'label' => 'Total Penarikan Bulan Ini',
                'value' => 'Rp '.number_format($monthWithdrawal, 0, ',', '.'),
                'note' => 'dari '.$monthWithdrawalCount.' transaksi',
            ],
            [
                'label' => 'Menunggu Validasi',
                'value' => (string) $pendingCount,
                'note' => 'pengajuan perlu diproses',
                'warn' => $pendingCount > 0,
            ],
        ];

        $classBalances = [];
        $pending = CashWithdrawal::with(['classroom', 'user'])
            ->pending()
            ->latest()
            ->get()
            ->map(function ($w) use (&$classBalances) {
                $classId = $w->classroom_id;
                if ($classId && ! isset($classBalances[$classId])) {
                    $classBalances[$classId] = $w->classroom ? $w->classroom->availableBalance() : 0;
                }
                $balanceStr = $classId && isset($classBalances[$classId])
                    ? 'Rp '.number_format($classBalances[$classId], 0, ',', '.')
                    : '-';

                return [
                    'id' => $w->id,
                    'class' => $w->classroom?->name ?? 'Kelas tidak diketahui',
                    'requester' => $w->user?->name ?? 'Pengurus Kelas',
                    'classBalance' => $balanceStr,
                    'submittedAt' => $w->created_at ? $w->created_at->translatedFormat('d M Y · H:i') : '-',
                    'amount' => 'Rp '.number_format($w->amount, 0, ',', '.'),
                    'purpose' => $w->purpose,
                    'neededAt' => $w->needed_at ? $w->needed_at->translatedFormat('d M Y') : '-',
                    'note' => $w->note ?? '-',
                ];
            })->all();

        $history = CashWithdrawal::with(['classroom', 'user', 'approver'])
            ->whereIn('status', ['approved', 'rejected'])
            ->latest()
            ->take(15)
            ->get()
            ->map(fn ($w) => [
                'id' => $w->id,
                'class' => $w->classroom?->name ?? 'Kelas tidak diketahui',
                'requester' => $w->user?->name ?? 'Pengurus Kelas',
                'date' => $w->updated_at ? $w->updated_at->translatedFormat('d M Y · H:i') : '-',
                'amount' => 'Rp '.number_format($w->amount, 0, ',', '.'),
                'purpose' => $w->purpose,
                'status' => $w->status,
                'approver' => $w->approver?->name ?? 'Admin Sekolah',
            ])->all();

        return view('teachers.cash-report', [
            'title' => $title,
            'stats' => $stats,
            'pending' => $pending,
            'history' => $history,
        ]);
    }

    public function approveWithdrawal(string $id): RedirectResponse
    {
        $withdrawal = CashWithdrawal::with('classroom')->findOrFail($id);

        if ($withdrawal->status !== 'pending') {
            return redirect()->route('teachers.cash-report')->with('error', "Pengajuan #{$id} sudah diproses sebelumnya.");
        }

        if ($withdrawal->classroom && (float) $withdrawal->amount > $withdrawal->classroom->availableBalance()) {
            return redirect()->route('teachers.cash-report')->with('error', "Saldo kas kelas {$withdrawal->classroom->name} tidak mencukupi untuk pencairan pengajuan #{$id}.");
        }

        $withdrawal->approve(Auth::id());

        return redirect()->route('teachers.cash-report')->with('success', "Pengajuan #{$id} disetujui dan dicairkan.");
    }

    public function rejectWithdrawal(string $id): RedirectResponse
    {
        $withdrawal = CashWithdrawal::findOrFail($id);

        if ($withdrawal->status !== 'pending') {
            return redirect()->route('teachers.cash-report')->with('error', "Pengajuan #{$id} sudah diproses sebelumnya.");
        }

        $withdrawal->reject();

        return redirect()->route('teachers.cash-report')->with('success', "Pengajuan #{$id} ditolak.");
    }

    public function edit(string $id): View
    {
        $classroom = Classroom::findOrFail($id);

        return view('teachers.admin.edit', [
            'title' => 'SudiCan - Edit Kelas',
            'class' => $classroom,
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $classroom = Classroom::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('classrooms', 'name')->ignore($classroom->id)],
            'homeroom_teacher' => ['required', 'string', 'max:100'],
            'members' => ['required', 'integer', 'min:1'],
        ]);

        $classroom->update($validated);

        return redirect()->route('teachers.show', $classroom->id)->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        Classroom::findOrFail($id)->delete();

        return redirect()->route('teachers.index')->with('success', "Kelas #{$id} berhasil dihapus.");
    }

    public function wastePrices(): View
    {
        return view('teachers.admin.waste-prices', [
            'title' => 'SudiCan - Manajemen Harga Sampah',
            'prices' => WastePrice::latest()->get(),
        ]);
    }

    public function wastePricesCreate(): View
    {
        return view('teachers.admin.waste-price-form', [
            'title' => 'SudiCan - Tambah Jenis Sampah',
            'formAction' => route('teachers.waste-prices.store'),
            'method' => 'POST',
            'item' => null,
        ]);
    }

    public function wastePricesStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:waste_prices,name'],
            'unit' => ['required', 'string', 'max:20'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        WastePrice::create($validated);

        return redirect()->route('teachers.waste-prices.index')->with('success', 'Jenis sampah baru berhasil ditambahkan.');
    }

    public function wastePricesEdit(string $id): View
    {
        $wastePrice = WastePrice::findOrFail($id);

        return view('teachers.admin.waste-price-form', [
            'title' => 'SudiCan - Edit Jenis Sampah',
            'formAction' => route('teachers.waste-prices.update', $wastePrice->id),
            'method' => 'PUT',
            'item' => $wastePrice,
        ]);
    }

    public function wastePricesUpdate(Request $request, string $id): RedirectResponse
    {
        $wastePrice = WastePrice::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('waste_prices', 'name')->ignore($wastePrice->id)],
            'unit' => ['required', 'string', 'max:20'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $wastePrice->update($validated);

        return redirect()->route('teachers.waste-prices.index')->with('success', 'Harga jenis sampah berhasil diperbarui.');
    }

    public function wastePricesDestroy(string $id): RedirectResponse
    {
        WastePrice::findOrFail($id)->delete();

        return redirect()->route('teachers.waste-prices.index')->with('success', 'Jenis sampah berhasil dihapus.');
    }

    public function accounts(Request $request): View
    {
        $search = $request->query('search');
        $roleFilter = $request->query('role');

        $query = User::with(['classroom', 'student', 'teacher'])->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('nis', 'like', "%{$search}%")
                            ->orWhere('class', 'like', "%{$search}%");
                    })
                    ->orWhereHas('classroom', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($roleFilter === 'pengurus') {
            $query->where('role', 'student')->where('has_selected_class', true);
        } elseif ($roleFilter === 'unassigned') {
            $query->where('role', 'student')->where('has_selected_class', false);
        } elseif ($roleFilter === 'student') {
            $query->where('role', 'student');
        } elseif ($roleFilter === 'teacher') {
            $query->whereIn('role', ['teacher', 'admin']);
        }

        $users = $query->paginate(15)->withQueryString();

        $stats = [
            'total_users' => User::count(),
            'total_teachers' => User::whereIn('role', ['teacher', 'admin'])->count(),
            'total_class_managers' => User::where('role', 'student')->where('has_selected_class', true)->count(),
            'total_unassigned_students' => User::where('role', 'student')->where('has_selected_class', false)->count(),
        ];

        return view('teachers.admin.accounts', [
            'title' => 'SudiCan - Manajemen Akun',
            'users' => $users,
            'stats' => $stats,
            'currentSearch' => $search,
            'currentRole' => $roleFilter,
        ]);
    }

    public function destroyAccount(string $id): RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();

        $user = User::findOrFail($id);

        if ($currentUser && $user->id === $currentUser->id) {
            return redirect()->route('teachers.accounts')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if (! $user->isStudent()) {
            return redirect()->route('teachers.accounts')->with('error', 'Hanya akun pengurus kelas atau siswa yang dapat dihapus dari halaman ini.');
        }

        $userName = $user->name;
        $className = $user->classroom?->name ?? $user->student?->class;

        Student::where('user_id', $user->id)->delete();
        $user->delete();

        $label = $className ? " ({$className})" : '';

        return redirect()->route('teachers.accounts')->with('success', "Data pengurus kelas {$userName}{$label} berhasil dihapus. Kelas tersebut kini dapat dipilih kembali oleh siswa lain.");
    }
}
