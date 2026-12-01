@if (session('status'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-[#10B981]/25 bg-[#10B981]/10 px-4 py-3">
        <svg class="mt-0.5 shrink-0 text-[#10B981]" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg>
        <p class="text-[12px] font-semibold text-[#0F766E]">{{ session('status') }}</p>
    </div>
@endif

@if (session('error'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-[#EF4444]/25 bg-[#EF4444]/10 px-4 py-3">
        <svg class="mt-0.5 shrink-0 text-[#EF4444]" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <p class="text-[12px] font-semibold text-[#B91C1C]">{{ session('error') }}</p>
    </div>
@endif

@if ($errors->any() && ! session('status'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-[#EF4444]/25 bg-[#EF4444]/10 px-4 py-3">
        <svg class="mt-0.5 shrink-0 text-[#EF4444]" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <div class="text-[12px] font-semibold text-[#B91C1C]">
            <p>{{ $errors->first() }}</p>
        </div>
    </div>
@endif
