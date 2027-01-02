{{-- بطاقة معلومات الموظف الكاملة --}}
<div class="bg-slate-50 rounded-xl p-5 mb-6 flex flex-col md:flex-row items-center gap-5 print-bg border border-slate-200">
    <div class="w-20 h-20 rounded-full overflow-hidden border-4 border-white shadow flex-shrink-0">
        <img src="{{ $employee->avatar_url ?? 'https://ui-avatars.com/api/?name='.urlencode($employee->full_name_ar ?: $employee->full_name).'&background=1e293b&color=fff&size=200' }}" class="w-full h-full object-cover">
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 flex-1 text-sm w-full">
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">الاسم الكامل</span>
            <strong class="text-primary">{{ $employee->full_name_ar ?: $employee->full_name }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">الرقم الوظيفي</span>
            <strong>{{ $employee->employee_code ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">القسم</span>
            <strong>{{ $employee->department->name_ar ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">المسمى الوظيفي</span>
            <strong>{{ $employee->job_title_ar ?? $employee->job_title ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">الراتب الأساسي</span>
            <strong class="text-indigo-700 font-extrabold" dir="ltr">{{ number_format($employee->base_salary ?? 0, 2) }} ر.س</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">بدل السكن</span>
            <strong dir="ltr">{{ number_format($employee->housing_allowance ?? 0, 2) }} ر.س</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">تاريخ التعيين</span>
            <strong>{{ $employee->hire_date ? \Carbon\Carbon::parse($employee->hire_date)->format('Y-m-d') : '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">الجنسية</span>
            <strong>{{ $employee->nationality ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">رقم الهوية / الإقامة</span>
            <strong>{{ $employee->national_id ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">رقم الجواز</span>
            <strong>{{ $employee->passport_number ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">رقم الجوال</span>
            <strong dir="ltr">{{ $employee->phone ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">البريد الإلكتروني</span>
            <strong>{{ $employee->email ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">الحساب البنكي / الآيبان</span>
            <strong dir="ltr">{{ $employee->bank_account ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">أيام وساعات العمل</span>
            <strong>{{ $employee->working_days ?? 30 }} يوم / {{ $employee->daily_work_hours ?? 8 }} ساعات</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">نوع التوظيف</span>
            <strong>{{ $employee->employment_type ?? '-' }}</strong>
        </div>
        <div>
            <span class="block text-slate-400 text-xs mb-0.5">الحالة</span>
            @if($employee->is_active)
                <span class="bg-emerald-100 text-emerald-700 text-xs font-bold px-2 py-0.5 rounded-full print-bg">نشط</span>
            @else
                <span class="bg-red-100 text-red-700 text-xs font-bold px-2 py-0.5 rounded-full print-bg">غير نشط</span>
            @endif
        </div>
    </div>
</div>
