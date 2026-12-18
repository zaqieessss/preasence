@php
    $iconName = $name ?? 'star';
    $iconClass = $class ?? 'w-5 h-5';
@endphp
@switch($iconName)
    {{-- NATAL --}}
    @case('tree')
    @case('santa-hat')
    @case('gift')
    @case('bell')
    @case('candy-cane')
    @case('snowman')
    @case('stocking')
    @case('star')
    @case('holly')
    @case('reindeer')
    @case('gingerbread')
    @case('ornament')
    @case('snowflake')
        @include('partials.christmas-icon', ['name' => $iconName, 'class' => $iconClass])
        @break

    {{-- IDUL FITRI & IDUL ADHA --}}
    @case('crescent')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="snMoonGold" x1="16" y1="10" x2="50" y2="52" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#fef08a"/><stop offset="50%" stop-color="#facc15"/><stop offset="100%" stop-color="#d97706"/>
                </linearGradient>
            </defs>
            <path d="M44 43A19.5 19.5 0 0124.5 11.5A20.5 20.5 0 1052.5 39.5A19 19 0 0144 43Z" fill="url(#snMoonGold)" stroke="#b45309" stroke-width="1.4" stroke-linejoin="round"/>
            <path d="M46 14L48 18.8L52.8 20.8L48 22.8L46 27.6L44 22.8L39.2 20.8L44 18.8L46 14Z" fill="#fef08a" stroke="#eab308" stroke-width="1"/>
        </svg>
        @break
    @case('mosque')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="snDome" x1="32" y1="11" x2="32" y2="28" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#34d399"/><stop offset="100%" stop-color="#059669"/>
                </linearGradient>
            </defs>
            <path d="M32 7V12" stroke="#eab308" stroke-width="2.2" stroke-linecap="round"/>
            <circle cx="32" cy="6.5" r="2" fill="#facc15"/>
            <path d="M32 11C32 11 45.5 19 45.5 28H18.5C18.5 19 32 11 32 11Z" fill="url(#snDome)" stroke="#065f46" stroke-width="1.4" stroke-linejoin="round"/>
            <rect x="16" y="28" width="32" height="26" rx="2" fill="#f0fdf4" stroke="#059669" stroke-width="1.5"/>
            <path d="M26 54V41C26 37 38 37 38 41V54" fill="#059669"/>
            <rect x="8" y="24" width="6" height="30" rx="2" fill="#10b981" stroke="#047857" stroke-width="1.2"/>
            <rect x="50" y="24" width="6" height="30" rx="2" fill="#10b981" stroke="#047857" stroke-width="1.2"/>
            <path d="M8 24L11 16.5L14 24H8ZM50 24L53 16.5L56 24H50Z" fill="#facc15" stroke="#b45309" stroke-width="1"/>
        </svg>
        @break
    @case('ketupat')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="snKetupat" x1="16" y1="10" x2="48" y2="42" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#4ade80"/><stop offset="100%" stop-color="#15803d"/>
                </linearGradient>
            </defs>
            <path d="M32 6L52 26L32 46L12 26L32 6Z" fill="url(#snKetupat)" stroke="#14532d" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M22 16L42 36M42 16L22 36" stroke="#dcfce7" stroke-width="2.6"/>
            <path d="M27 11L37 21M27 31L37 41" stroke="#166534" stroke-width="2.2"/>
            <path d="M28 46L23 58M36 46L41 58" stroke="#15803d" stroke-width="3.2" stroke-linecap="round"/>
        </svg>
        @break
    @case('bedug')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M20 40L12.5 56.5M44 40L51.5 56.5" stroke="#78350f" stroke-width="3.4" stroke-linecap="round"/>
            <ellipse cx="32" cy="28" rx="20.5" ry="13.5" fill="#b45309" stroke="#78350f" stroke-width="1.5"/>
            <ellipse cx="16" cy="28" rx="5.5" ry="12.2" fill="#fef3c7" stroke="#78350f" stroke-width="1.5"/>
            <path d="M25 16V40M36 15V41" stroke="#fde047" stroke-width="2" opacity="0.85"/>
        </svg>
        @break
    @case('thr-envelope')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <rect x="9" y="16" width="46" height="32" rx="5" fill="#10b981" stroke="#047857" stroke-width="1.5"/>
            <path d="M10 19L32 34L54 19" stroke="#fef08a" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="32" cy="34" r="5.2" fill="#facc15" stroke="#b45309" stroke-width="1.2"/>
        </svg>
        @break
    @case('sheep')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="snWool" cx="40%" cy="35%" r="65%">
                    <stop offset="0%" stop-color="#ffffff"/><stop offset="100%" stop-color="#e2e8f0"/>
                </radialGradient>
            </defs>
            <path d="M24 46V56M40 46V56" stroke="#334155" stroke-width="3.6" stroke-linecap="round"/>
            <circle cx="32" cy="31" r="16.5" fill="url(#snWool)" stroke="#cbd5e1" stroke-width="1.4"/>
            <circle cx="20.5" cy="24" r="7" fill="url(#snWool)" stroke="#cbd5e1" stroke-width="1.2"/>
            <circle cx="43.5" cy="24" r="7" fill="url(#snWool)" stroke="#cbd5e1" stroke-width="1.2"/>
            <circle cx="32" cy="17.5" r="7.5" fill="url(#snWool)" stroke="#cbd5e1" stroke-width="1.2"/>
            <ellipse cx="17.5" cy="31" rx="5.2" ry="3.2" transform="rotate(-22 17.5 31)" fill="#334155"/>
            <ellipse cx="46.5" cy="31" rx="5.2" ry="3.2" transform="rotate(22 46.5 31)" fill="#334155"/>
            <ellipse cx="32" cy="35.5" rx="9.2" ry="10.2" fill="#334155"/>
            <circle cx="28.3" cy="33" r="1.7" fill="#ffffff"/>
            <circle cx="35.7" cy="33" r="1.7" fill="#ffffff"/>
            <circle cx="26.2" cy="37.2" r="1.8" fill="#fda4af" opacity="0.75"/>
            <circle cx="37.8" cy="37.2" r="1.8" fill="#fda4af" opacity="0.75"/>
            <path d="M30 39.8C31.2 41.3 32.8 41.3 34 39.8" stroke="#cbd5e1" stroke-width="1.6" stroke-linecap="round"/>
        </svg>
        @break

    {{-- VALENTINE --}}
    @case('heart')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="snHeartGrad" cx="35%" cy="30%" r="70%">
                    <stop offset="0%" stop-color="#fda4af"/><stop offset="45%" stop-color="#f43f5e"/><stop offset="100%" stop-color="#be123c"/>
                </radialGradient>
            </defs>
            <path d="M32 54.5C32 54.5 9.5 39.5 9.5 23.5C9.5 15.8 15.5 10 22.8 10C27 10 30.2 12.2 32 15.5C33.8 12.2 37 10 41.2 10C48.5 10 54.5 15.8 54.5 23.5C54.5 39.5 32 54.5 32 54.5Z" fill="url(#snHeartGrad)" stroke="#9f1239" stroke-width="1.4" stroke-linejoin="round"/>
            <ellipse cx="21" cy="19.5" rx="4" ry="2.2" transform="rotate(-35 21 19.5)" fill="#ffffff" opacity="0.6"/>
        </svg>
        @break
    @case('rose')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M32 31V57" stroke="#16a34a" stroke-width="3.2" stroke-linecap="round"/>
            <path d="M32 45C39 40 45 41 47 46C41 48 36 47 32 45Z" fill="#22c55e" stroke="#15803d" stroke-width="1.2"/>
            <path d="M32 48C25 43 19 44 17 49C23 51 28 50 32 48Z" fill="#16a34a" stroke="#15803d" stroke-width="1.2"/>
            <circle cx="32" cy="21" r="12.5" fill="#e11d48" stroke="#9f1239" stroke-width="1.4"/>
            <path d="M23.5 19C26 13.5 38 13.5 40.5 19C38 25.5 26 25.5 23.5 19Z" fill="#fb7185"/>
            <path d="M28 18C30 16 34 16 36 18" stroke="#fff1f2" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        @break
    @case('love-letter')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <rect x="8" y="15" width="48" height="34" rx="5" fill="#fff1f2" stroke="#fb7185" stroke-width="1.7"/>
            <path d="M9 18L32 34L55 18" stroke="#fb7185" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M32 41.5C32 41.5 24 36.2 24 31C24 28.4 26.2 26.6 28.6 26.6C30.1 26.6 31.3 27.4 32 28.6C32.7 27.4 33.9 26.6 35.4 26.6C37.8 26.6 40 28.4 40 31C40 36.2 32 41.5 32 41.5Z" fill="#e11d48"/>
        </svg>
        @break
    @case('chocolate')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <rect x="16" y="10" width="32" height="44" rx="5" fill="#78350f" stroke="#451a03" stroke-width="1.5"/>
            <path d="M16 21H48M16 32H48M32 10V36" stroke="#92400e" stroke-width="1.8"/>
            <path d="M16 35H48V49C48 51.8 45.8 54 43 54H21C18.2 54 16 51.8 16 49V35Z" fill="#f43f5e" stroke="#be123c" stroke-width="1.4"/>
            <path d="M16 35L24 39L32 35L40 39L48 35" stroke="#fde047" stroke-width="2"/>
        </svg>
        @break

    {{-- HALLOWEEN --}}
    @case('pumpkin')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="snPump" cx="40%" cy="32%" r="68%">
                    <stop offset="0%" stop-color="#fb923c"/><stop offset="60%" stop-color="#f97316"/><stop offset="100%" stop-color="#c2410c"/>
                </radialGradient>
            </defs>
            <path d="M32 12C33 7 37 5 41 6" stroke="#15803d" stroke-width="3.2" stroke-linecap="round"/>
            <ellipse cx="32" cy="36" rx="22" ry="17.5" fill="url(#snPump)" stroke="#9a3412" stroke-width="1.5"/>
            <ellipse cx="32" cy="36" rx="11" ry="17.5" fill="#ea580c" stroke="#9a3412" stroke-width="1.1"/>
            <path d="M21.5 29L27.5 33L21 34.8Z" fill="#fef08a"/>
            <path d="M42.5 29L36.5 33L43 34.8Z" fill="#fef08a"/>
            <path d="M22 41C26 46.5 38 46.5 42 41L39 43.2L35 41L32 43.8L29 41L25 43.2L22 41Z" fill="#fef08a"/>
        </svg>
        @break
    @case('witch-hat')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M35 8L17 44H47L35 8Z" fill="#1e1b4b" stroke="#0f172a" stroke-width="1.5" stroke-linejoin="round"/>
            <ellipse cx="32" cy="45" rx="24" ry="6" fill="#312e81" stroke="#0f172a" stroke-width="1.5"/>
            <path d="M20 38H44V43H20V38Z" fill="#f97316"/>
            <rect x="29" y="37" width="6" height="7" rx="1" stroke="#facc15" stroke-width="1.8" fill="none"/>
        </svg>
        @break
    @case('ghost')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="snGhost" cx="40%" cy="30%" r="70%">
                    <stop offset="0%" stop-color="#ffffff"/><stop offset="100%" stop-color="#e2e8f0"/>
                </radialGradient>
            </defs>
            <path d="M15 51V29C15 18.5 22.6 11 32 11C41.4 11 49 18.5 49 29V51L42 46L36 51L32 46L28 51L22 46L15 51Z" fill="url(#snGhost)" stroke="#cbd5e1" stroke-width="1.6" stroke-linejoin="round"/>
            <circle cx="26.5" cy="27" r="2.7" fill="#0f172a"/><circle cx="25.7" cy="26.1" r="0.8" fill="#ffffff"/>
            <circle cx="37.5" cy="27" r="2.7" fill="#0f172a"/><circle cx="36.7" cy="26.1" r="0.8" fill="#ffffff"/>
            <circle cx="22.8" cy="31.2" r="2.3" fill="#fda4af" opacity="0.75"/>
            <circle cx="41.2" cy="31.2" r="2.3" fill="#fda4af" opacity="0.75"/>
            <ellipse cx="32" cy="34.8" rx="2.8" ry="3.5" fill="#0f172a"/>
        </svg>
        @break
    @case('candy')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M19 32L9 24V40L19 32ZM45 32L55 24V40L45 32Z" fill="#9333ea" stroke="#6b21a8" stroke-width="1.4" stroke-linejoin="round"/>
            <circle cx="32" cy="32" r="13.5" fill="#f97316" stroke="#c2410c" stroke-width="1.5"/>
            <path d="M24 24L40 40M29 21L43 35" stroke="#fef08a" stroke-width="3" stroke-linecap="round"/>
        </svg>
        @break
    @case('bat')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M32 25C27 19 15 17 8 24C12 27 16 33 22 33C25 33 28 38 32 41C36 38 39 33 42 33C48 33 52 27 56 24C49 17 37 19 32 25Z" fill="#1e293b" stroke="#0f172a" stroke-width="1.5" stroke-linejoin="round"/>
            <path d="M28 24L27 18L31 22M36 24L37 18L33 22" fill="#1e293b"/>
            <circle cx="29.5" cy="29" r="1.5" fill="#fbbf24"/>
            <circle cx="34.5" cy="29" r="1.5" fill="#fbbf24"/>
        </svg>
        @break

    {{-- IMLEK / TAHUN BARU IMLEK --}}
    @case('lantern')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="snLanternRed" cx="38%" cy="35%" r="65%">
                    <stop offset="0%" stop-color="#fca5a5"/>
                    <stop offset="45%" stop-color="#ef4444"/>
                    <stop offset="100%" stop-color="#991b1b"/>
                </radialGradient>
                <linearGradient id="snLanternGold" x1="20" y1="10" x2="44" y2="54" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#fef08a"/>
                    <stop offset="55%" stop-color="#facc15"/>
                    <stop offset="100%" stop-color="#d97706"/>
                </linearGradient>
            </defs>
            <path d="M32 4V11" stroke="#b45309" stroke-width="2.2" stroke-linecap="round"/>
            <circle cx="32" cy="5.5" r="2" fill="#facc15"/>
            <rect x="23" y="10.5" width="18" height="4.5" rx="2" fill="url(#snLanternGold)" stroke="#b45309" stroke-width="1.2"/>
            <ellipse cx="32" cy="30" rx="18" ry="15.5" fill="url(#snLanternRed)" stroke="#991b1b" stroke-width="1.5"/>
            <ellipse cx="32" cy="30" rx="11.5" ry="15.2" stroke="#fcd34d" stroke-width="1.2" opacity="0.8"/>
            <ellipse cx="32" cy="30" rx="5.2" ry="15.4" stroke="#fcd34d" stroke-width="1.2" opacity="0.85"/>
            <ellipse cx="25.5" cy="23.5" rx="3.5" ry="2" transform="rotate(-25 25.5 23.5)" fill="#ffffff" opacity="0.35"/>
            <rect x="24" y="45" width="16" height="4.2" rx="2" fill="url(#snLanternGold)" stroke="#b45309" stroke-width="1.2"/>
            <path d="M27 49.5L25 58.5M32 49.5V59.5M37 49.5L39 58.5" stroke="#ef4444" stroke-width="2.4" stroke-linecap="round"/>
            <circle cx="32" cy="52" r="2" fill="#facc15"/>
        </svg>
        @break
    @case('angpao')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="snAngpaoRed" x1="14" y1="8" x2="50" y2="56" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#f87171"/>
                    <stop offset="35%" stop-color="#dc2626"/>
                    <stop offset="100%" stop-color="#991b1b"/>
                </linearGradient>
                <linearGradient id="snAngpaoGold" x1="24" y1="22" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#fef08a"/>
                    <stop offset="55%" stop-color="#facc15"/>
                    <stop offset="100%" stop-color="#d97706"/>
                </linearGradient>
            </defs>
            <rect x="14" y="8" width="36" height="48" rx="6" fill="url(#snAngpaoRed)" stroke="#7f1d1d" stroke-width="1.6"/>
            <path d="M14.5 17C22 28 42 28 49.5 17" stroke="#facc15" stroke-width="2.4" stroke-linecap="round"/>
            <path d="M15 11.5C15 9.8 16.3 8.5 18 8.5H46C47.7 8.5 49 9.8 49 11.5V16.5C41.5 26 22.5 26 15 16.5V11.5Z" fill="#b91c1c" opacity="0.55"/>
            <circle cx="32" cy="35" r="8.5" fill="url(#snAngpaoGold)" stroke="#b45309" stroke-width="1.4"/>
            <rect x="29" y="32" width="6" height="6" rx="1" fill="#dc2626" stroke="#b45309" stroke-width="1"/>
            <path d="M20 49H44" stroke="#fca5a5" stroke-width="1.6" stroke-linecap="round" opacity="0.55"/>
        </svg>
        @break
    @case('barongsai')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="snLionRed" cx="45%" cy="35%" r="65%">
                    <stop offset="0%" stop-color="#f87171"/>
                    <stop offset="50%" stop-color="#dc2626"/>
                    <stop offset="100%" stop-color="#991b1b"/>
                </radialGradient>
                <linearGradient id="snLionGold" x1="20" y1="8" x2="44" y2="30" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#fef08a"/>
                    <stop offset="100%" stop-color="#eab308"/>
                </linearGradient>
            </defs>
            {{-- Ears / Pom-poms --}}
            <circle cx="14.5" cy="21" r="6" fill="#fef3c7" stroke="#eab308" stroke-width="1.4"/>
            <circle cx="49.5" cy="21" r="6" fill="#fef3c7" stroke="#eab308" stroke-width="1.4"/>
            {{-- Lion Head --}}
            <path d="M13 33C13 20.5 21.5 13 32 13C42.5 13 51 20.5 51 33C51 44.5 42.5 51 32 51C21.5 51 13 44.5 13 33Z" fill="url(#snLionRed)" stroke="#7f1d1d" stroke-width="1.5"/>
            {{-- Golden Horn --}}
            <path d="M32 6L35.8 14.5H28.2L32 6Z" fill="url(#snLionGold)" stroke="#b45309" stroke-width="1.2" stroke-linejoin="round"/>
            {{-- Fluffy White Eyebrows --}}
            <path d="M17.5 26C20 22.5 24.5 22.5 27.5 25.5" stroke="#ffffff" stroke-width="3.4" stroke-linecap="round"/>
            <path d="M46.5 26C44 22.5 39.5 22.5 36.5 25.5" stroke="#ffffff" stroke-width="3.4" stroke-linecap="round"/>
            {{-- Big Cute Eyes --}}
            <circle cx="23.5" cy="30.5" r="3.8" fill="#ffffff"/>
            <circle cx="23.8" cy="30.5" r="2.3" fill="#0f172a"/>
            <circle cx="22.8" cy="29.5" r="0.9" fill="#ffffff"/>
            <circle cx="40.5" cy="30.5" r="3.8" fill="#ffffff"/>
            <circle cx="40.2" cy="30.5" r="2.3" fill="#0f172a"/>
            <circle cx="39.2" cy="29.5" r="0.9" fill="#ffffff"/>
            {{-- Gold Nose & Fluffy Beard --}}
            <ellipse cx="32" cy="35.5" rx="4.5" ry="3.2" fill="url(#snLionGold)" stroke="#b45309" stroke-width="1.1"/>
            <path d="M17 44.5C21 49.5 26 51.5 32 51.5C38 51.5 43 49.5 47 44.5" stroke="#fef3c7" stroke-width="4.2" stroke-linecap="round"/>
            <circle cx="20.5" cy="48.5" r="3" fill="#ffffff" stroke="#cbd5e1" stroke-width="0.9"/>
            <circle cx="32" cy="51.5" r="3.2" fill="#ffffff" stroke="#cbd5e1" stroke-width="0.9"/>
            <circle cx="43.5" cy="48.5" r="3" fill="#ffffff" stroke="#cbd5e1" stroke-width="0.9"/>
        </svg>
        @break
    @case('ingot')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="snIngotTop" x1="18" y1="16" x2="46" y2="34" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#fef9c3"/>
                    <stop offset="50%" stop-color="#fde047"/>
                    <stop offset="100%" stop-color="#eab308"/>
                </linearGradient>
                <linearGradient id="snIngotBody" x1="10" y1="28" x2="54" y2="48" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#facc15"/>
                    <stop offset="55%" stop-color="#eab308"/>
                    <stop offset="100%" stop-color="#b45309"/>
                </linearGradient>
            </defs>
            <ellipse cx="32" cy="25" rx="13.5" ry="7.5" fill="url(#snIngotTop)" stroke="#b45309" stroke-width="1.4"/>
            <path d="M8.5 27.5C13 28.5 18 31 22 33.5C28 36.5 36 36.5 42 33.5C46 31 51 28.5 55.5 27.5C54 39.5 46 47.5 32 47.5C18 47.5 10 39.5 8.5 27.5Z" fill="url(#snIngotBody)" stroke="#92400e" stroke-width="1.6" stroke-linejoin="round"/>
            <ellipse cx="29" cy="23.5" rx="6.5" ry="2.6" fill="#ffffff" opacity="0.5"/>
            <path d="M21 40.5C27 43 37 43 43 40.5" stroke="#fef08a" stroke-width="2" stroke-linecap="round" opacity="0.75"/>
        </svg>
        @break
    @case('firecracker')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="snCrackerRed" x1="20" y1="18" x2="44" y2="54" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#f87171"/>
                    <stop offset="50%" stop-color="#dc2626"/>
                    <stop offset="100%" stop-color="#991b1b"/>
                </linearGradient>
            </defs>
            <path d="M32 10V54" stroke="#eab308" stroke-width="2.4" stroke-linecap="round"/>
            {{-- Golden Sparks --}}
            <path d="M32 4L33.5 8.5L38 10L33.5 11.5L32 16L30.5 11.5L26 10L30.5 8.5L32 4Z" fill="#facc15" stroke="#d97706" stroke-width="0.9"/>
            {{-- Firecracker Tubes --}}
            <rect x="13" y="20" width="15" height="6.5" rx="2.5" transform="rotate(-14 13 20)" fill="url(#snCrackerRed)" stroke="#7f1d1d" stroke-width="1.2"/>
            <rect x="35" y="17" width="15" height="6.5" rx="2.5" transform="rotate(14 35 17)" fill="url(#snCrackerRed)" stroke="#7f1d1d" stroke-width="1.2"/>
            <rect x="13" y="31" width="15" height="6.5" rx="2.5" transform="rotate(-14 13 31)" fill="url(#snCrackerRed)" stroke="#7f1d1d" stroke-width="1.2"/>
            <rect x="35" y="28" width="15" height="6.5" rx="2.5" transform="rotate(14 35 28)" fill="url(#snCrackerRed)" stroke="#7f1d1d" stroke-width="1.2"/>
            <rect x="14" y="42" width="15" height="6.5" rx="2.5" transform="rotate(-14 14 42)" fill="url(#snCrackerRed)" stroke="#7f1d1d" stroke-width="1.2"/>
            <rect x="35" y="39" width="15" height="6.5" rx="2.5" transform="rotate(14 35 39)" fill="url(#snCrackerRed)" stroke="#7f1d1d" stroke-width="1.2"/>
            <circle cx="32" cy="54" r="3" fill="#facc15" stroke="#b45309" stroke-width="1.2"/>
        </svg>
        @break
    @case('dragon')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="snDragonRed" x1="12" y1="14" x2="52" y2="54" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#f87171"/>
                    <stop offset="45%" stop-color="#dc2626"/>
                    <stop offset="100%" stop-color="#991b1b"/>
                </linearGradient>
                <linearGradient id="snDragonGold" x1="20" y1="8" x2="44" y2="48" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#fef08a"/>
                    <stop offset="60%" stop-color="#facc15"/>
                    <stop offset="100%" stop-color="#d97706"/>
                </linearGradient>
            </defs>
            {{-- Golden Antlers / Horns --}}
            <path d="M22 18L16 8M18.5 12L13 13M42 18L48 8M45.5 12L51 13" stroke="#eab308" stroke-width="2.6" stroke-linecap="round"/>
            {{-- Flowing Flame Mane --}}
            <path d="M14 27C9 25 8 29 12 33C8 36 10 41 15 41" fill="#f59e0b" stroke="#b45309" stroke-width="1.2" stroke-linejoin="round"/>
            <path d="M50 27C55 25 56 29 52 33C56 36 54 41 49 41" fill="#f59e0b" stroke="#b45309" stroke-width="1.2" stroke-linejoin="round"/>
            {{-- Dragon Head --}}
            <path d="M15 31C15 20.5 22.5 15 32 15C41.5 15 49 20.5 49 31C49 41 42 47 32 47C22 47 15 41 15 31Z" fill="url(#snDragonRed)" stroke="#7f1d1d" stroke-width="1.5"/>
            {{-- Golden Forehead Crest --}}
            <path d="M26 17.5L32 12L38 17.5L32 22.5L26 17.5Z" fill="url(#snDragonGold)" stroke="#b45309" stroke-width="1.1" stroke-linejoin="round"/>
            {{-- Expressive Eyes --}}
            <circle cx="24" cy="28" r="3.6" fill="#ffffff"/>
            <circle cx="24.4" cy="28" r="2.1" fill="#0f172a"/>
            <circle cx="23.5" cy="27" r="0.8" fill="#ffffff"/>
            <circle cx="40" cy="28" r="3.6" fill="#ffffff"/>
            <circle cx="39.6" cy="28" r="2.1" fill="#0f172a"/>
            <circle cx="38.7" cy="27" r="0.8" fill="#ffffff"/>
            {{-- Snout & Whiskers --}}
            <ellipse cx="32" cy="36.5" rx="11" ry="6.8" fill="#fca5a5" stroke="#b91c1c" stroke-width="1.2"/>
            <circle cx="28" cy="35" r="1.4" fill="#7f1d1d"/>
            <circle cx="36" cy="35" r="1.4" fill="#7f1d1d"/>
            <path d="M28 39.5C30.5 41.2 33.5 41.2 36 39.5" stroke="#7f1d1d" stroke-width="1.5" stroke-linecap="round"/>
            <path d="M21 37C14 39 11 44 13 48M43 37C50 39 53 44 51 48" stroke="#facc15" stroke-width="1.9" stroke-linecap="round"/>
            {{-- Glowing Dragon Pearl --}}
            <circle cx="32" cy="54" r="5" fill="url(#snDragonGold)" stroke="#b45309" stroke-width="1.2"/>
            <circle cx="30.3" cy="52.3" r="1.5" fill="#ffffff" opacity="0.7"/>
        </svg>
        @break
@endswitch
