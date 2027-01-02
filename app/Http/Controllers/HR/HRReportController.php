<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Department;
use Illuminate\Http\Request;
use Carbon\Carbon;

class HRReportController extends Controller
{
    public function index()
    {
        $totalEmployees = Employee::count();
        $inactiveEmployees = Employee::where('is_active', false)->count();
        $turnoverRate = $totalEmployees > 0 ? round(($inactiveEmployees / $totalEmployees) * 100, 1) : 0;
        $averageSalary = Employee::where('is_active', true)->avg('base_salary') ?? 0;
        $totalAttendances = Attendance::count();
        $presentAttendances = Attendance::whereIn('status', ['present', 'late'])->count();
        $attendanceRate = $totalAttendances > 0 ? round(($presentAttendances / $totalAttendances) * 100, 1) : 98.2;

        $salaryDistRaw = Employee::whereNotNull('department_id')
            ->where('is_active', true)
            ->selectRaw('department_id, SUM(base_salary) as total')
            ->groupBy('department_id')->with('department')->get();
        $salaryDistColors = ['#115e59', '#6366f1', '#fb923c', '#eab308', '#ec4899', '#8b5cf6'];
        $salaryDistList = $salaryDistRaw->map(function($item, $idx) use ($salaryDistColors) {
            return ['name' => $item->department->name_ar ?? 'غير محدد', 'amount' => $item->total, 'color' => $salaryDistColors[$idx % count($salaryDistColors)]];
        });
        $salaryDistLabels = $salaryDistRaw->map(fn($i) => $i->department->name_ar ?? 'غير محدد');
        $salaryDistValues = $salaryDistRaw->map(fn($i) => $i->total);

        // OPTIMIZED: Single query for 7-day attendance instead of 14 separate queries
        $weekStart = now()->subDays(6)->format('Y-m-d');
        $weekAttendance = Attendance::where('work_date', '>=', $weekStart)
            ->selectRaw("work_date, status, COUNT(*) as cnt")
            ->groupBy('work_date', 'status')
            ->get()
            ->groupBy('work_date');

        $attendanceDays = $attendancePresents = $attendanceAbsents = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $attendanceDays[] = now()->subDays($i)->locale('ar')->dayName;
            $dayData = $weekAttendance->get($date, collect());
            $attendancePresents[] = $dayData->whereIn('status', ['present', 'late'])->sum('cnt');
            $attendanceAbsents[] = $dayData->where('status', 'absent')->sum('cnt');
        }

        // OPTIMIZED: Single query for 12-month growth instead of 12 separate queries
        $growthLabels = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
        $cumSum = Employee::whereYear('created_at', '<', now()->year)->count();
        $monthCounts = Employee::whereYear('created_at', now()->year)
            ->selectRaw("EXTRACT(MONTH FROM created_at) as m, COUNT(*) as cnt")
            ->groupBy('m')
            ->pluck('cnt', 'm');

        $growthData = [];
        for ($month = 1; $month <= 12; $month++) {
            $cumSum += ($monthCounts[$month] ?? 0);
            $growthData[] = $cumSum;
        }

        $allEmployees = Employee::with('department')->where('is_active', true)->orderBy('full_name_ar')->get();

        return view('hr.reports.index', compact(
            'totalEmployees','turnoverRate','averageSalary','attendanceRate',
            'salaryDistLabels','salaryDistValues','salaryDistColors','salaryDistList',
            'attendanceDays','attendancePresents','attendanceAbsents',
            'growthLabels','growthData','allEmployees'
        ));
    }

    // 1. Monthly Payroll Summary (paid & unpaid)
    public function payrollSummary(Request $request)
    {
        $month = $request->get('month', now()->month);
        $year  = $request->get('year',  now()->year);

        $allActive = Employee::where('is_active', true)->with('department')->get();
        $paidIds   = Payroll::where('pay_period_month', $month)->where('pay_period_year', $year)->where('status','paid')->pluck('employee_id');

        $paidPayrolls = Payroll::where('pay_period_month', $month)->where('pay_period_year', $year)->where('status','paid')->with('employee.department')->get();
        $unpaidEmployees = $allActive->whereNotIn('id', $paidIds)->values();

        $totalPaid    = $paidPayrolls->sum('net_salary');
        $totalUnpaid  = $unpaidEmployees->sum('base_salary');
        $totalExpected = $allActive->sum('base_salary');

        return view('hr.reports.payroll_summary', compact('paidPayrolls','unpaidEmployees','totalPaid','totalUnpaid','totalExpected','month','year'));
    }

    // 2. Employees List
    public function employeesList(Request $request)
    {
        $dept = $request->get('department_id');
        $query = Employee::with('department')->orderBy('full_name_ar');
        if ($dept) $query->where('department_id', $dept);
        $employees = $query->get();
        $departments = Department::orderBy('name_ar')->get();
        return view('hr.reports.employees_list', compact('employees','departments','dept'));
    }

    // 3. Departments Report
    public function departments()
    {
        $departments = Department::withCount(['employees' => fn($q) => $q->where('is_active', true)])
            ->with(['employees' => fn($q) => $q->where('is_active', true)->select('id','department_id','base_salary')])
            ->get()
            ->map(function($dept) {
                $dept->total_salary = $dept->employees->sum('base_salary');
                return $dept;
            });
        return view('hr.reports.departments', compact('departments'));
    }

    // 4. Full Employee Profile
    public function employeeFull(Request $request, Employee $employee)
    {
        $employee->load('department');
        $month = $request->get('month', 'all');
        $year  = $request->get('year', now()->year);

        // Payrolls
        $payrollQuery = Payroll::where('employee_id', $employee->id)->where('pay_period_year', $year);
        if ($month !== 'all') {
            $payrollQuery->where('pay_period_month', $month);
        }
        $payrolls = $payrollQuery->orderBy('pay_period_year','desc')->orderBy('pay_period_month','desc')->get();
        
        // All Requests (loans & withdrawals)
        $requestsQuery = LeaveRequest::where('employee_id', $employee->id)->whereYear('created_at', $year);
        if ($month !== 'all') {
            $requestsQuery->whereMonth('created_at', $month);
        }
        $allRequests = $requestsQuery->orderBy('created_at','desc')->get();
        
        $isLoan = fn($r) => in_array(strtolower($r->leave_type ?? ''), ['advance', 'loan', 'قرض']) || str_contains(strtolower($r->leave_type ?? ''), 'قرض');
        $isWithdrawal = fn($r) => in_array(strtolower($r->leave_type ?? ''), ['withdrawal', 'سحب']) || str_contains(strtolower($r->leave_type ?? ''), 'سحب');
        
        $loans = $allRequests->filter($isLoan)->values();
        $withdrawals = $allRequests->filter($isWithdrawal)->values();

        // Vouchers (سندات مالية: خصومات، سلف، مكافآت)
        $voucherQuery = \App\Models\Voucher::where('employee_id', $employee->id)->whereYear('date', $year);
        if ($month !== 'all') {
            $voucherQuery->whereMonth('date', $month);
        }
        $vouchers = $voucherQuery->orderBy('date', 'desc')->orderBy('created_at', 'desc')->get();

        // Attendance
        $attendanceQuery = Attendance::where('employee_id', $employee->id)->whereYear('work_date', $year);
        if ($month !== 'all') {
            $attendanceQuery->whereMonth('work_date', $month);
        }
        $attendances = $attendanceQuery->orderBy('work_date','desc')->get();

        $attendanceSummary = [
            'present' => $attendances->where('status','present')->count(),
            'late'    => $attendances->where('status','late')->count(),
            'absent'  => $attendances->where('status','absent')->count(),
            'total'   => $attendances->count(),
        ];

        // Entitlements (استحقاقات وخصومات)
        $entitlementQuery = \App\Models\Entitlement::where('employee_id', $employee->id)->whereYear('date', $year);
        if ($month !== 'all') {
            $entitlementQuery->whereMonth('date', $month);
        }
        $entitlements = $entitlementQuery->orderBy('date','desc')->orderBy('time','desc')->get();

        $financialSummary = [
            'paid_salaries'   => (float) $payrolls->where('status', 'paid')->sum('net_salary'),
            'incentives'      => (float) $entitlements->where('type', 'incentive')->sum('amount') + (float) $vouchers->where('type', 'reward')->whereIn('status', ['approved', 'paid'])->sum('amount'),
            'deductions'      => (float) $entitlements->where('type', 'deduction')->filter(fn($e) => empty($e->is_refunded))->sum('amount') + (float) $vouchers->where('type', 'deduction')->whereIn('status', ['approved', 'paid'])->sum('amount'),
            'refunded'        => (float) $entitlements->where('type', 'deduction')->filter(fn($e) => !empty($e->is_refunded))->sum('amount'),
            'withdrawals'     => (float) $withdrawals->whereIn('status', ['approved', 'paid'])->sum('amount') + (float) $loans->whereIn('status', ['approved', 'paid'])->sum('amount') + (float) $vouchers->where('type', 'loan')->whereIn('status', ['approved', 'paid'])->sum('amount'),
        ];

        // Tasks (المهام)
        $tasks = \App\Models\Task::where('employee_id', $employee->id)->orderBy('created_at','desc')->get();

        // Documents (الوثائق)
        $today = now();
        $docs = [];
        $fields = [
            'national_id_expiry'   => 'الإقامة / الهوية الوطنية',
            'passport_expiry'      => 'جواز السفر',
            'health_cert_expiry'   => 'الشهادة الصحية',
            'contract_expiry_date' => 'العقد',
            'insurance_expiry_date'=> 'التأمين',
        ];
        foreach ($fields as $field => $label) {
            if (!empty($employee->$field)) {
                $expiry  = Carbon::parse($employee->$field);
                $days    = $today->diffInDays($expiry, false);
                $status  = $days < 0 ? 'expired' : ($days <= 30 ? 'warning' : 'ok');
                $docs[]  = ['label' => $label, 'date' => $expiry->format('Y-m-d'), 'days' => (int)$days, 'status' => $status];
            }
        }

        return view('hr.reports.employee_full', compact(
            'employee','payrolls','loans','withdrawals','vouchers','attendances','attendanceSummary',
            'entitlements','financialSummary','tasks','docs','month','year'
        ));
    }

    // 4b. Dedicated Employee Financial Report
    public function employeeFinancial(Request $request, Employee $employee)
    {
        $employee->load('department');
        $month = $request->get('month', now()->month);
        $year  = (int) $request->get('year', now()->year);

        $transactions = collect();

        // 1. Entitlements (حوافز، خصومات، خصومات تأديبية)
        $entQuery = \App\Models\Entitlement::where('employee_id', $employee->id)->whereYear('date', $year);
        if ($month !== 'all') {
            $entQuery->whereMonth('date', (int) $month);
        }
        foreach ($entQuery->get() as $e) {
            $isIncentive = $e->type === 'incentive';
            $isRefunded = (bool) $e->is_refunded;
            $typeLabel = $isIncentive
                ? 'حافز'
                : ($e->is_disciplinary ? 'خصم تأديبي' : 'خصم إداري');

            $transactions->push((object) [
                'date'       => $e->date ? $e->date->format('Y-m-d') : $e->created_at->format('Y-m-d'),
                'type_label' => $typeLabel,
                'details'    => trim(($e->title ?? '') . ($e->reason ? ' — ' . $e->reason : '')),
                'status'     => $isRefunded ? 'تم الاسترجاع للراتب' : 'معتمد',
                'addition'   => $isIncentive ? (float) $e->amount : 0.0,
                'deduction'  => (!$isIncentive && !$isRefunded) ? (float) $e->amount : 0.0,
                'is_refunded'=> $isRefunded,
                'raw_amount' => (float) $e->amount,
            ]);
        }

        // 2. Vouchers (سندات مالية: مكافآت، سلف، خصومات)
        $voucherQuery = \App\Models\Voucher::where('employee_id', $employee->id)
            ->whereIn('status', ['approved', 'paid'])
            ->whereYear('date', $year);
        if ($month !== 'all') {
            $voucherQuery->whereMonth('date', (int) $month);
        }
        foreach ($voucherQuery->get() as $v) {
            $isReward = $v->type === 'reward';
            $transactions->push((object) [
                'date'       => $v->date ? $v->date->format('Y-m-d') : $v->created_at->format('Y-m-d'),
                'type_label' => 'سند: ' . $v->typeLabelAr(),
                'details'    => $v->reason ?: '-',
                'status'     => $v->status === 'paid' ? 'مصروف / مسدد' : 'معتمد',
                'addition'   => $isReward ? (float) $v->amount : 0.0,
                'deduction'  => !$isReward ? (float) $v->amount : 0.0,
                'is_refunded'=> false,
                'raw_amount' => (float) $v->amount,
            ]);
        }

        // 3. Leave Requests (سحوبات من الراتب وسلف)
        $lrQuery = LeaveRequest::where('employee_id', $employee->id)
            ->whereIn('status', ['approved', 'paid'])
            ->where(function ($q) {
                $q->whereIn('leave_type', ['loan', 'advance', 'قرض', 'withdrawal', 'سحب'])
                  ->orWhere('leave_type', 'like', '%سحب%')
                  ->orWhere('leave_type', 'like', '%قرض%');
            })
            ->whereYear('created_at', $year);
        if ($month !== 'all') {
            $lrQuery->whereMonth('created_at', (int) $month);
        }
        foreach ($lrQuery->get() as $lr) {
            $amount = (float) ($lr->amount ?? 0);
            if ($amount <= 0 && preg_match('/بقيمة\s*([\d\.]+)/', (string) $lr->reason, $m)) {
                $amount = (float) $m[1];
            }
            $isLoan = in_array(strtolower($lr->leave_type ?? ''), ['loan', 'advance', 'قرض']) || str_contains((string) $lr->leave_type, 'قرض');
            $transactions->push((object) [
                'date'       => $lr->created_at->format('Y-m-d'),
                'type_label' => $isLoan ? 'سلفة / قرض' : 'سحب من الراتب',
                'details'    => $lr->reason ?: '-',
                'status'     => $lr->status === 'paid' ? 'مسدد مع الراتب' : 'معتمد',
                'addition'   => 0.0,
                'deduction'  => $amount,
                'is_refunded'=> false,
                'raw_amount' => $amount,
            ]);
        }

        // 4. Attendance Deductions (خصومات الغياب والتأخير)
        $attQuery = Attendance::where('employee_id', $employee->id)
            ->whereYear('work_date', $year)
            ->where(function ($q) {
                $q->where('status', 'absent')
                  ->orWhere(fn($sq) => $sq->where('delay_minutes', '>', 0)->where('deduction_amount', '>', 0));
            });
        if ($month !== 'all') {
            $attQuery->whereMonth('work_date', (int) $month);
        }
        $dailyRate = ($employee->base_salary ?? 0) / 30;
        foreach ($attQuery->get() as $att) {
            $isAbsent = $att->status === 'absent';
            $amt = (float) ($att->deduction_amount > 0 ? $att->deduction_amount : ($isAbsent ? round($dailyRate, 2) : 0));
            if ($amt <= 0) {
                continue;
            }
            $transactions->push((object) [
                'date'       => Carbon::parse($att->work_date)->format('Y-m-d'),
                'type_label' => $isAbsent ? 'خصم غياب' : 'خصم تأخير',
                'details'    => $isAbsent ? 'غياب يوم كامل' : "تأخير ({$att->delay_minutes} دقيقة)",
                'status'     => $att->is_deducted ? 'محوّل للراتب' : 'محتسب',
                'addition'   => 0.0,
                'deduction'  => $amt,
                'is_refunded'=> false,
                'raw_amount' => $amt,
            ]);
        }

        $transactions = $transactions->sortByDesc('date')->values();

        // Payrolls for this period
        $payrollQuery = Payroll::where('employee_id', $employee->id)->where('pay_period_year', $year);
        if ($month !== 'all') {
            $payrollQuery->where('pay_period_month', (int) $month);
        }
        $payrolls = $payrollQuery->orderBy('pay_period_year', 'desc')->orderBy('pay_period_month', 'desc')->get();

        $totalAdditions  = (float) $transactions->sum('addition');
        $totalDeductions = (float) $transactions->sum('deduction');
        $baseSalary      = (float) ($employee->base_salary ?? 0);

        if ($month !== 'all') {
            $expected = PayrollController::calculateExpectedSalary($employee, (int) $month, $year);
            $remainingSalary = (float) ($expected['net'] ?? ($baseSalary + $totalAdditions - $totalDeductions));
        } else {
            $remainingSalary = $baseSalary + $totalAdditions - $totalDeductions;
        }

        return view('hr.reports.employee_financial', compact(
            'employee', 'transactions', 'payrolls', 'baseSalary',
            'totalAdditions', 'totalDeductions', 'remainingSalary', 'month', 'year'
        ));
    }

    // 5. Employee Salary Report
    public function employeeSalary(Request $request, Employee $employee)
    {
        $employee->load('department');
        $payrolls = Payroll::where('employee_id', $employee->id)->orderBy('pay_period_year','desc')->orderBy('pay_period_month','desc')->get();
        return view('hr.reports.employee_salary', compact('employee','payrolls'));
    }

    // 6. Employee Withdrawals Report
    public function employeeWithdrawals(Request $request, Employee $employee)
    {
        $employee->load('department');
        $allRequests = LeaveRequest::where('employee_id', $employee->id)->orderBy('created_at','desc')->get();
        $isWithdrawal = fn($r) => in_array(strtolower($r->leave_type ?? ''), ['withdrawal', 'سحب']) || str_contains(strtolower($r->leave_type ?? ''), 'سحب');
        $withdrawals = $allRequests->filter($isWithdrawal)->values();
        
        return view('hr.reports.employee_withdrawals', compact('employee','withdrawals'));
    }

    // 7. All Months Payroll History
    public function payrollHistory(Request $request)
    {
        $employeeId = $request->get('employee_id');
        $allEmployees = Employee::where('is_active', true)->orderBy('full_name_ar')->get();

        $query = Payroll::with('employee.department')->orderBy('pay_period_year','desc')->orderBy('pay_period_month','desc');
        if ($employeeId) $query->where('employee_id', $employeeId);
        $payrolls = $query->get();

        $grouped = $payrolls->groupBy(fn($p) => $p->pay_period_year . '-' . str_pad($p->pay_period_month, 2, '0', STR_PAD_LEFT));

        return view('hr.reports.payroll_history', compact('grouped','allEmployees','employeeId'));
    }

    // 8. Employee Absences Report
    public function employeeAbsences(Request $request, Employee $employee)
    {
        $employee->load('department');
        $from = $request->get('from', now()->startOfMonth()->format('Y-m-d'));
        $to   = $request->get('to',   now()->format('Y-m-d'));
        $absences = Attendance::where('employee_id', $employee->id)->where('status','absent')
            ->whereBetween('work_date', [$from, $to])->orderBy('work_date')->get();
        return view('hr.reports.employee_absences', compact('employee','absences','from','to'));
    }

    // 9. Employee Late Report
    public function employeeLate(Request $request, Employee $employee)
    {
        $employee->load('department');
        $from = $request->get('from', now()->startOfMonth()->format('Y-m-d'));
        $to   = $request->get('to',   now()->format('Y-m-d'));
        $lates = Attendance::where('employee_id', $employee->id)->where('status','late')
            ->whereBetween('work_date', [$from, $to])->orderBy('work_date')->get();
        return view('hr.reports.employee_late', compact('employee','lates','from','to'));
    }

    // 10. Monthly Attendance Report
    public function employeeAttendance(Request $request, Employee $employee)
    {
        $employee->load('department');
        $month = $request->get('month', now()->month);
        $year  = $request->get('year',  now()->year);

        $query = Attendance::where('employee_id', $employee->id)->whereYear('work_date', $year);
        
        if ($month !== 'all') {
            $query->whereMonth('work_date', $month);
        }

        $attendances = $query->orderBy('work_date')->get();

        $summary = [
            'present' => $attendances->where('status','present')->count(),
            'late'    => $attendances->where('status','late')->count(),
            'absent'  => $attendances->where('status','absent')->count(),
        ];
        return view('hr.reports.employee_attendance', compact('employee','attendances','summary','month','year'));
    }

    // 11. Documents Validity Report
    public function employeeDocuments(Request $request, Employee $employee)
    {
        $employee->load('department');
        $today = now();
        $docs = [];
        $fields = [
            'national_id_expiry'   => 'الإقامة / الهوية الوطنية',
            'passport_expiry'      => 'جواز السفر',
            'health_cert_expiry'   => 'الشهادة الصحية',
            'contract_expiry_date' => 'العقد',
            'insurance_expiry_date'=> 'التأمين',
        ];
        foreach ($fields as $field => $label) {
            if (!empty($employee->$field)) {
                $expiry  = Carbon::parse($employee->$field);
                $days    = $today->diffInDays($expiry, false);
                $status  = $days < 0 ? 'expired' : ($days <= 30 ? 'warning' : 'ok');
                $docs[]  = ['label' => $label, 'date' => $expiry->format('Y-m-d'), 'days' => (int)$days, 'status' => $status];
            }
        }
        return view('hr.reports.employee_documents', compact('employee','docs'));
    }
}

