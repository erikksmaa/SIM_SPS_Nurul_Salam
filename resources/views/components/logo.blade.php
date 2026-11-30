{{-- Logo sementara: daun + matahari. Ganti dengan logo resmi lewat Pengaturan Sekolah. --}}
@if ($logo = setting('logo'))
    <img src="{{ \Illuminate\Support\Facades\Storage::url($logo) }}" alt="Logo {{ setting('school_name') }}" {{ $attributes->merge(['class' => 'rounded-2xl object-contain']) }}>
@else
    <svg viewBox="0 0 48 48" {{ $attributes }} aria-hidden="true">
        <rect width="48" height="48" rx="16" fill="#ffffff"/>
        <circle cx="31" cy="16" r="6" fill="#F5B52E"/>
        <path d="M13 35c0-11 7-18 18-18-1 11-7 18-18 18Z" fill="#2f8068"/>
        <path d="M13 35c4-5 8-8 13-11" stroke="#ffffff" stroke-width="2" stroke-linecap="round" fill="none"/>
    </svg>
@endif
