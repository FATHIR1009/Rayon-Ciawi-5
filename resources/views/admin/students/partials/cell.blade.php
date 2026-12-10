<div class="flex items-center gap-3">
    @if ($student->avatar)
        <img src="{{ Storage::disk('public')->url($student->avatar) }}" alt="{{ $student->name }}"
             class="h-9 w-9 rounded-full object-cover">
    @else
        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#304970] text-[11px] font-bold uppercase text-white">
            {{ Str::substr($student->name, 0, 1) }}
        </span>
    @endif
    <div>
        <p class="font-semibold">{{ $student->name }}</p>
        <p class="text-[11px] text-[#6B7C96]">{{ $student->bio ?: 'Siswa Rayon Ciawi 5' }}</p>
    </div>
</div>
