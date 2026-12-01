{{--
    Logo resmi SPS Nurul Salam. Urutan sumber: logo dari Pengaturan Sekolah → file resmi di public/images → emblem SVG cadangan.
    Versi .webp (512px, ±43 KB) didahulukan karena .jpg aslinya 2048px (±1,6 MB).
--}}
@php
    $alt = 'Logo '.setting('school_name', 'SPS Nurul Salam');
    $src = null;

    if ($uploaded = setting('logo')) {
        $src = \Illuminate\Support\Facades\Storage::url($uploaded);
    } else {
        foreach (['webp', 'png', 'jpg'] as $extension) {
            if (is_file(public_path("images/logo-sps-nurul-salam.{$extension}"))) {
                $src = asset("images/logo-sps-nurul-salam.{$extension}");
                break;
            }
        }
    }
@endphp
@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => 'rounded-full object-contain']) }}>
@else
    <svg viewBox="0 0 48 48" role="img" aria-label="{{ $alt }}" {{ $attributes }}>
        <rect width="48" height="48" rx="16" fill="#ffffff"/>
        <circle cx="31" cy="16" r="6" fill="#F5B52E"/>
        <path d="M13 35c0-11 7-18 18-18-1 11-7 18-18 18Z" fill="#855836"/>
        <path d="M13 35c4-5 8-8 13-11" stroke="#ffffff" stroke-width="2" stroke-linecap="round" fill="none"/>
    </svg>
@endif
