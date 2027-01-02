@extends('hr.reports.layouts.print')
@section('title', 'التقرير المالي للموظف')
@section('subtitle')
<p class="text-sm text-secondary mt-1">
    {{ $employee->full_name_ar ?: $employee->full_name }} —
    {{ $month !== 'all' ? 'شهر ' . $month . '/' . $year : 'سنة ' . $year }}
</p>
@endsection

@section('filters')
<form method="GET" class="flex items-center gap-2">
    <select name="month" class="border border-slate-200 rounded-lg text-sm p-2 bg-slate-50">
        <option value="all" {{ $month === 'all' ? 'selected' : '' }}>كل الشهور</option>
        @foreach(['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'] as $i => $m)
            <option value="{{ $i + 1 }}" {{ (string)$month === (string)($i + 1) ? 'selected' : '' }}>{{ $m }}</option>
        @endforeach
    </select>
    <select name="year" class="border border-slate-200 rounded-lg text-sm p-2 bg-slate-50">
        @for($y = now()->year + 1; $y >= now()->year - 4; $y--)
            <option value="{{ $y }}" {{ (int)$year === $y ? 'selected' : '' }}>{{ $y }}</option>
        @endfor
    </select>
    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold">تطبيق</button>
</form>
@endsection

@section('content')

{{-- 1. بيانات الموظف الكاملة --}}
@include('hr.reports.partials.employee_info', ['employee' => $employee])

{{-- 2. الملخص المالي --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
    <div class="bg-indigo-600 text-white rounded-xl p-4 text-center print-bg">
        <p class="text-xs text-white/80 mb-1">الراتب الأساسي</p>
        <p class="text-xl font-extrabold" dir="ltr">{{ number_format($baseSalary, 2) }} ر.س</p>
    </div>
    <div class="bg-emerald-600 text-white rounded-xl p-4 text-center print-bg">
        <p class="text-xs text-white/80 mb-1">إجمالي الحوافز والمكافآت</p>
        <p class="text-xl font-extrabold" dir="ltr">+{{ number_format($totalAdditions, 2) }} ر.س</p>
    </div>
    <div class="bg-red-600 text-white rounded-xl p-4 text-center print-bg">
        <p class="text-xs text-white/80 mb-1">إجمالي السحوبات والخصومات</p>
        <p class="text-xl font-extrabold" dir="ltr">-{{ number_format($totalDeductions, 2) }} ر.س</p>
    </div>
    <div class="bg-slate-800 text-white rounded-xl p-4 text-center print-bg">
        <p class="text-xs text-white/80 mb-1">المتبقي من الراتب</p>
        <p class="text-xl font-extrabold" dir="ltr">{{ number_format($remainingSalary, 2) }} ر.س</p>
    </div>
</div>

{{-- 3. جدول السحوبات والخصومات والحوافز التفصيلي --}}
<h3 class="font-bold text-primary mb-3 text-base border-b border-slate-200 pb-2">
    📋 تفاصيل السحوبات والخصومات والحوافز ({{ $transactions->count() }})
</h3>
<table class="w-full text-sm text-right mb-8">
    <thead class="bg-slate-800 text-white text-xs print-bg">
        <tr>
            <th class="px-3 py-2">#</th>
            <th class="px-3 py-2">التاريخ</th>
            <th class="px-3 py-2">نوع الحركة</th>
            <th class="px-3 py-2">التفاصيل / السبب</th>
            <th class="px-3 py-2 text-center">الحالة</th>
            <th class="px-3 py-2 text-center">إضافة / حافز</th>
            <th class="px-3 py-2 text-center">خصم / سحب</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transactions as $i => $t)
        <tr class="{{ $i % 2 == 0 ? 'bg-white' : 'bg-slate-50 print-bg' }}">
            <td class="px-3 py-2 text-slate-400">{{ $i + 1 }}</td>
            <td class="px-3 py-2 font-bold" dir="ltr">{{ $t->date }}</td>
            <td class="px-3 py-2 font-bold">{{ $t->type_label }}</td>
            <td class="px-3 py-2 text-xs">{{ $t->details }}</td>
            <td class="px-3 py-2 text-center text-xs font-bold">
                @if($t->is_refunded)
                    <span class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full print-bg">{{ $t->status }}</span>
                @else
                    <span>{{ $t->status }}</span>
                @endif
            </td>
            <td class="px-3 py-2 text-center font-bold text-emerald-700" dir="ltr">
                {{ $t->addition > 0 ? '+' . number_format($t->addition, 2) . ' ر.س' : '—' }}
            </td>
            <td class="px-3 py-2 text-center font-bold {{ $t->is_refunded ? 'line-through text-slate-400' : 'text-red-600' }}" dir="ltr">
                @if($t->is_refunded)
                    {{ number_format($t->raw_amount, 2) }} ر.س
                @elseif($t->deduction > 0)
                    -{{ number_format($t->deduction, 2) }} ر.س
                @else
                    —
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="px-4 py-6 text-center text-slate-400">لا توجد سحوبات أو خصومات أو حوافز مسجلة في هذه الفترة.</td>
        </tr>
        @endforelse
    </tbody>
    <tfoot class="bg-slate-100 print-bg font-bold border-t-2 border-slate-300">
        <tr>
            <td class="px-3 py-2.5" colspan="5">الإجمالي</td>
            <td class="px-3 py-2.5 text-center text-emerald-700" dir="ltr">+{{ number_format($totalAdditions, 2) }} ر.س</td>
            <td class="px-3 py-2.5 text-center text-red-600" dir="ltr">-{{ number_format($totalDeductions, 2) }} ر.س</td>
        </tr>
        <tr class="bg-slate-800 text-white print-bg">
            <td class="px-3 py-3" colspan="5">صافي المتبقي من الراتب (الأساسي {{ number_format($baseSalary, 2) }} + الحوافز - السحوبات والخصومات)</td>
            <td class="px-3 py-3 text-center text-lg font-extrabold" colspan="2" dir="ltr">{{ number_format($remainingSalary, 2) }} ر.س</td>
        </tr>
    </tfoot>
</table>

{{-- 4. سجل صرف الرواتب لنفس الفترة (إن وجد) --}}
@if($payrolls->count() > 0)
<h3 class="font-bold text-primary mb-3 text-base border-b border-slate-200 pb-2">💰 حالة صرف الراتب ({{ $payrolls->count() }})</h3>
<table class="w-full text-sm text-right mb-6">
    <thead class="bg-slate-800 text-white text-xs print-bg">
        <tr>
            <th class="px-3 py-2">الشهر / السنة</th>
            <th class="px-3 py-2 text-center">الراتب الأساسي</th>
            <th class="px-3 py-2 text-center">إجمالي الخصومات</th>
            <th class="px-3 py-2 text-center">الصافي المصروف</th>
            <th class="px-3 py-2 text-center">الحالة</th>
            <th class="px-3 py-2 text-center">تاريخ الصرف</th>
        </tr>
    </thead>
    <tbody>
        @foreach($payrolls as $i => $p)
        <tr class="{{ $i % 2 == 0 ? 'bg-white' : 'bg-slate-50 print-bg' }}">
            <td class="px-3 py-2 font-bold">{{ $p->pay_period_month }}/{{ $p->pay_period_year }}</td>
            <td class="px-3 py-2 text-center" dir="ltr">{{ number_format($p->basic_salary, 2) }} ر.س</td>
            <td class="px-3 py-2 text-center text-red-600" dir="ltr">-{{ number_format($p->absent_deduction + $p->other_deductions + ($p->withdrawal_deduction ?? 0), 2) }} ر.س</td>
            <td class="px-3 py-2 text-center font-bold" dir="ltr">{{ number_format($p->net_salary, 2) }} ر.س</td>
            <td class="px-3 py-2 text-center font-bold">{{ $p->status === 'paid' ? 'تم الصرف' : ($p->status === 'approved' ? 'معتمد' : 'غير مدفوع') }}</td>
            <td class="px-3 py-2 text-center" dir="ltr">{{ $p->paid_at ? \Carbon\Carbon::parse($p->paid_at)->format('Y-m-d') : '-' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

@endsection
