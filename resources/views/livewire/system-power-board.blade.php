<div class="min-h-screen flex items-center justify-center p-4" dir="rtl">
    <div class="w-full max-w-md bg-[#16161a] border {{ $systemShutdown ? 'border-red-500/60' : 'border-emerald-500/60' }} rounded-3xl p-6 shadow-2xl text-center space-y-6">
        <div class="w-20 h-20 mx-auto rounded-full flex items-center justify-center border-2 {{ $systemShutdown ? 'bg-red-500/15 border-red-500/60 text-red-400' : 'bg-emerald-500/15 border-emerald-500/60 text-emerald-400' }}">
            <i class="fa-solid fa-power-off text-3xl"></i>
        </div>

        <div>
            <h1 class="text-xl font-black text-white mb-2">التحكم الأعلى في النظام</h1>
            <span class="inline-block px-4 py-1.5 rounded-full text-xs font-black {{ $systemShutdown ? 'bg-red-500/20 text-red-300 border border-red-500/40' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' }}">
                {{ $systemShutdown ? 'النظام متوقف كلياً الآن' : 'النظام يعمل بشكل طبيعي' }}
            </span>
        </div>

        <p class="text-xs text-gray-400 leading-relaxed">
            عند إيقاف النظام تتوقف جميع الحسابات والشاشات (بما فيها حساب المدير والموظفين والعملاء)، ولا تظهر أي بيانات حتى تضغط على تشغيل النظام.
        </p>

        @if (session()->has('success'))
            <div class="p-3 rounded-xl bg-white/5 border border-primary/40 text-primary text-xs font-bold">
                {{ session('success') }}
            </div>
        @endif

        <div>
            @if($systemShutdown)
                <button type="button"
                        wire:click="toggleSystemShutdown"
                        class="w-full py-3.5 rounded-2xl font-black text-base text-white shadow-lg cursor-pointer"
                        style="background: linear-gradient(135deg, #10b981, #059669);">
                    <i class="fa-solid fa-play ml-1"></i> تشغيل النظام الآن
                </button>
            @else
                <button type="button"
                        wire:click="toggleSystemShutdown"
                        wire:confirm="هل أنت متأكد من إيقاف النظام كلياً على الجميع بما فيهم المدير؟"
                        class="w-full py-3.5 rounded-2xl font-black text-base text-white shadow-lg cursor-pointer"
                        style="background: linear-gradient(135deg, #ef4444, #b91c1c);">
                    <i class="fa-solid fa-power-off ml-1"></i> إيقاف النظام كلياً
                </button>
            @endif
        </div>

        <form action="{{ route('logout') }}" method="POST" class="pt-2 border-t border-white/10">
            @csrf
            <button type="submit" class="w-full py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-gray-300 text-xs font-bold cursor-pointer border border-white/10">
                <i class="fa-solid fa-right-from-bracket ml-1"></i> تسجيل الخروج
            </button>
        </form>
    </div>
</div>
