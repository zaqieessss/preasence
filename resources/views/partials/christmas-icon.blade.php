@php
    $iconName = $name ?? 'snowflake';
    $iconClass = $class ?? 'w-5 h-5';
@endphp
@switch($iconName)
    @case('tree')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="xmTreeTop" x1="32" y1="10" x2="32" y2="30" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#4ade80"/><stop offset="100%" stop-color="#16a34a"/>
                </linearGradient>
                <linearGradient id="xmTreeMid" x1="32" y1="20" x2="32" y2="42" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#22c55e"/><stop offset="100%" stop-color="#15803d"/>
                </linearGradient>
                <linearGradient id="xmTreeBot" x1="32" y1="32" x2="32" y2="54" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#16a34a"/><stop offset="100%" stop-color="#14532d"/>
                </linearGradient>
                <linearGradient id="xmTrunk" x1="27" y1="50" x2="37" y2="60" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#92400e"/><stop offset="100%" stop-color="#451a03"/>
                </linearGradient>
            </defs>
            <ellipse cx="32" cy="59" rx="14" ry="2.5" fill="#0f172a" opacity="0.12"/>
            <rect x="27.5" y="50" width="9" height="9.5" rx="2" fill="url(#xmTrunk)"/>
            <path d="M32 29L10 52.5C9.2 53.3 9.8 54.5 11 54.5H53C54.2 54.5 54.8 53.3 54 52.5L32 29Z" fill="url(#xmTreeBot)" stroke="#14532d" stroke-width="1.2" stroke-linejoin="round"/>
            <path d="M32 19L14 41C13.3 41.8 13.9 43 15 43H49C50.1 43 50.7 41.8 50 41L32 19Z" fill="url(#xmTreeMid)" stroke="#15803d" stroke-width="1.2" stroke-linejoin="round"/>
            <path d="M32 10.5L19 28.5C18.4 29.3 19 30.5 20 30.5H44C45 30.5 45.6 29.3 45 28.5L32 10.5Z" fill="url(#xmTreeTop)" stroke="#166534" stroke-width="1.2" stroke-linejoin="round"/>
            <!-- Garland swoop -->
            <path d="M22 28C28 31 36 31 42 27.5M18 39.5C27 43.5 37 43.5 46 39M15 50.5C26 54.5 38 54.5 49 50" stroke="#fef08a" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 3" opacity="0.9"/>
            <!-- Star topper -->
            <circle cx="32" cy="9.5" r="7" fill="#fde047" opacity="0.28"/>
            <path d="M32 2.5L34.3 7.3L39.5 8L35.7 11.7L36.6 16.9L32 14.4L27.4 16.9L28.3 11.7L24.5 8L29.7 7.3L32 2.5Z" fill="#facc15" stroke="#ca8a04" stroke-width="1" stroke-linejoin="round"/>
            <!-- Glossy baubles -->
            <circle cx="26" cy="34" r="2.8" fill="#ef4444"/><circle cx="25" cy="33" r="0.9" fill="#fee2e2"/>
            <circle cx="38" cy="37" r="2.8" fill="#38bdf8"/><circle cx="37" cy="36" r="0.9" fill="#e0f2fe"/>
            <circle cx="22" cy="47" r="3" fill="#facc15"/><circle cx="21" cy="46" r="0.9" fill="#fef9c3"/>
            <circle cx="41" cy="48" r="3" fill="#f43f5e"/><circle cx="40" cy="47" r="0.9" fill="#ffe4e6"/>
            <circle cx="32" cy="24" r="2.4" fill="#fde047"/><circle cx="31.3" cy="23.3" r="0.7" fill="#ffffff"/>
        </svg>
        @break
    @case('santa-hat')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="xmSantaVelvet" x1="14" y1="12" x2="48" y2="44" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#f87171"/><stop offset="45%" stop-color="#dc2626"/><stop offset="100%" stop-color="#991b1b"/>
                </linearGradient>
                <linearGradient id="xmFur" x1="12" y1="36" x2="44" y2="48" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#ffffff"/><stop offset="100%" stop-color="#e2e8f0"/>
                </linearGradient>
            </defs>
            <path d="M13 40C14 21 26 9.5 41.5 11.5C48 12.4 52.5 17 53 24C44.5 22 39.5 27.5 41.5 40H13Z" fill="url(#xmSantaVelvet)" stroke="#7f1d1d" stroke-width="1.3" stroke-linejoin="round"/>
            <path d="M21 22C24 16 31 13.5 38 14.5" stroke="#fca5a5" stroke-width="2" stroke-linecap="round" opacity="0.55"/>
            <!-- Fluffy cloud-like fur brim -->
            <path d="M14 48C10.5 48 8.5 45.2 9.2 42C9.7 39.6 12 38 14.5 38C16 35.8 19.5 35.5 22 36.8C24.5 35 29.5 35 32 36.8C34.5 35.5 38 35.8 39.5 38C42 38 44.3 39.6 44.8 42C45.5 45.2 43.5 48 40 48H14Z" fill="url(#xmFur)" stroke="#cbd5e1" stroke-width="1.3" stroke-linejoin="round"/>
            <!-- Fluffy pom-pom -->
            <circle cx="51.5" cy="25.5" r="6" fill="url(#xmFur)" stroke="#cbd5e1" stroke-width="1.3"/>
            <circle cx="49.5" cy="23.5" r="1.8" fill="#ffffff"/>
        </svg>
        @break
    @case('gift')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="xmGiftBox" x1="12" y1="26" x2="52" y2="56" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#ef4444"/><stop offset="100%" stop-color="#b91c1c"/>
                </linearGradient>
                <linearGradient id="xmGoldRibbon" x1="28" y1="12" x2="36" y2="56" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#fef08a"/><stop offset="50%" stop-color="#facc15"/><stop offset="100%" stop-color="#ca8a04"/>
                </linearGradient>
            </defs>
            <rect x="11" y="27" width="42" height="29" rx="5" fill="url(#xmGiftBox)" stroke="#991b1b" stroke-width="1.4"/>
            <rect x="11" y="27" width="42" height="4" fill="#7f1d1d" opacity="0.25"/>
            <rect x="8" y="19" width="48" height="10" rx="3.5" fill="#f87171" stroke="#991b1b" stroke-width="1.4"/>
            <rect x="28" y="19" width="8" height="37" fill="url(#xmGoldRibbon)"/>
            <path d="M32 19C26.5 9.5 16.5 9 16.5 14.5C16.5 18 22.5 19 32 19ZM32 19C37.5 9.5 47.5 9 47.5 14.5C47.5 18 41.5 19 32 19Z" fill="url(#xmGoldRibbon)" stroke="#a16207" stroke-width="1.3" stroke-linejoin="round"/>
            <circle cx="32" cy="18.5" r="3" fill="#fde047" stroke="#a16207" stroke-width="1.2"/>
        </svg>
        @break
    @case('bell')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="xmBellGold" x1="16" y1="12" x2="48" y2="50" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#fef08a"/><stop offset="45%" stop-color="#facc15"/><stop offset="100%" stop-color="#b45309"/>
                </linearGradient>
            </defs>
            <circle cx="32" cy="50" r="5.5" fill="#92400e"/>
            <circle cx="30.5" cy="48.5" r="1.5" fill="#fde047" opacity="0.6"/>
            <path d="M32 12C22 12 17 19 17 29.5C17 38.5 12.5 42.5 10.5 45.5H53.5C51.5 42.5 47 38.5 47 29.5C47 19 42 12 32 12Z" fill="url(#xmBellGold)" stroke="#92400e" stroke-width="1.4" stroke-linejoin="round"/>
            <path d="M22.5 21C21 24.5 20.5 29 20.5 34.5" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" opacity="0.75"/>
            <path d="M25 12.5C22 7 16.5 9.5 19 14L32 17L45 14C47.5 9.5 42 7 39 12.5" fill="#ef4444" stroke="#991b1b" stroke-width="1.2" stroke-linejoin="round"/>
            <circle cx="32" cy="15.5" r="2.5" fill="#dc2626" stroke="#991b1b" stroke-width="1"/>
        </svg>
        @break
    @case('candy-cane')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M41 24C41 16.8 35.2 11 28 11C20.8 11 15 16.8 15 24V52" stroke="#cbd5e1" stroke-width="11.5" stroke-linecap="round"/>
            <path d="M41 24C41 16.8 35.2 11 28 11C20.8 11 15 16.8 15 24V52" stroke="#ffffff" stroke-width="9.5" stroke-linecap="round"/>
            <path d="M41 24C41 16.8 35.2 11 28 11C20.8 11 15 16.8 15 24V52" stroke="#dc2626" stroke-width="9.5" stroke-linecap="round" stroke-dasharray="6.5 8"/>
            <path d="M39 23C39 17.5 34 13 28 13C22 13 17 17.5 17 23V50" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" opacity="0.55"/>
        </svg>
        @break
    @case('snowman')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="xmSnowBody" cx="38%" cy="32%" r="65%">
                    <stop offset="0%" stop-color="#ffffff"/><stop offset="100%" stop-color="#e2e8f0"/>
                </radialGradient>
            </defs>
            <path d="M16 37L7 31M10 33L8 27.5M48 37L57 31M54 33L56 27.5" stroke="#78350f" stroke-width="2.6" stroke-linecap="round"/>
            <circle cx="32" cy="44" r="14.5" fill="url(#xmSnowBody)" stroke="#cbd5e1" stroke-width="1.4"/>
            <circle cx="32" cy="24" r="10.8" fill="url(#xmSnowBody)" stroke="#cbd5e1" stroke-width="1.4"/>
            <rect x="20.5" y="12.5" width="23" height="3.8" rx="1.9" fill="#0f172a"/>
            <rect x="24" y="4.5" width="16" height="8.5" rx="1.8" fill="#1e293b"/>
            <rect x="24" y="10.5" width="16" height="2.2" fill="#dc2626"/>
            <circle cx="28.2" cy="21.8" r="1.5" fill="#0f172a"/><circle cx="27.8" cy="21.3" r="0.45" fill="#ffffff"/>
            <circle cx="35.8" cy="21.8" r="1.5" fill="#0f172a"/><circle cx="35.4" cy="21.3" r="0.45" fill="#ffffff"/>
            <circle cx="26" cy="25" r="2" fill="#fda4af" opacity="0.75"/>
            <circle cx="38" cy="25" r="2" fill="#fda4af" opacity="0.75"/>
            <path d="M32 23.2L41 25.5L32 27.5Z" fill="#f97316" stroke="#c2410c" stroke-width="0.6" stroke-linejoin="round"/>
            <path d="M22.5 32.5C26 35.5 38 35.5 41.5 32.5" stroke="#dc2626" stroke-width="4.8" stroke-linecap="round"/>
            <path d="M36 34L39.5 44" stroke="#b91c1c" stroke-width="4.2" stroke-linecap="round"/>
            <circle cx="32" cy="41.5" r="1.7" fill="#334155"/>
            <circle cx="32" cy="48.5" r="1.7" fill="#334155"/>
        </svg>
        @break
    @case('stocking')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="xmSockRed" x1="20" y1="14" x2="48" y2="56" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#ef4444"/><stop offset="100%" stop-color="#991b1b"/>
                </linearGradient>
            </defs>
            <path d="M21 14H40V35C40 41 47 43 49 48C51 53 46 57 38 57C28 57 21 50 21 38V14Z" fill="url(#xmSockRed)" stroke="#7f1d1d" stroke-width="1.4" stroke-linejoin="round"/>
            <path d="M21 40C24 39 27 42 26 46C23 44 21 42 21 40Z" fill="#fca5a5" opacity="0.35"/>
            <rect x="18" y="8.5" width="25" height="8.5" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.4"/>
        </svg>
        @break
    @case('star')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="xmStarGold" x1="16" y1="8" x2="48" y2="54" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#fef08a"/><stop offset="50%" stop-color="#facc15"/><stop offset="100%" stop-color="#d97706"/>
                </linearGradient>
            </defs>
            <circle cx="32" cy="32" r="24" fill="#fde047" opacity="0.16"/>
            <path d="M32 6L39.6 21.8L57 24.3L44.4 36.6L47.4 54L32 45.8L16.6 54L19.6 36.6L7 24.3L24.4 21.8L32 6Z" fill="url(#xmStarGold)" stroke="#b45309" stroke-width="1.4" stroke-linejoin="round"/>
        </svg>
        @break
    @case('holly')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M32 32C22 21 11 23 8 33C16 34 22 40 32 32Z" fill="#22c55e" stroke="#14532d" stroke-width="1.3" stroke-linejoin="round"/>
            <path d="M32 32C42 21 53 23 56 33C48 34 42 40 32 32Z" fill="#16a34a" stroke="#14532d" stroke-width="1.3" stroke-linejoin="round"/>
            <path d="M12 31L27 31M37 31L52 31" stroke="#bbf7d0" stroke-width="1" stroke-linecap="round" opacity="0.65"/>
            <circle cx="28.5" cy="35.5" r="4.5" fill="#dc2626" stroke="#7f1d1d" stroke-width="1.1"/>
            <circle cx="35.5" cy="36.5" r="4.5" fill="#ef4444" stroke="#7f1d1d" stroke-width="1.1"/>
            <circle cx="32" cy="30" r="4.5" fill="#b91c1c" stroke="#7f1d1d" stroke-width="1.1"/>
            <circle cx="27.2" cy="34" r="1.2" fill="#fee2e2"/>
            <circle cx="34.2" cy="35" r="1.2" fill="#fee2e2"/>
            <circle cx="30.8" cy="28.5" r="1.2" fill="#fee2e2"/>
        </svg>
        @break
    @case('reindeer')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="xmDeerFur" cx="42%" cy="35%" r="65%">
                    <stop offset="0%" stop-color="#d97706"/><stop offset="100%" stop-color="#92400e"/>
                </radialGradient>
            </defs>
            <path d="M21 20C15.5 13 14.5 7.5 18 4.5M21 15L13.5 13M43 20C48.5 13 49.5 7.5 46 4.5M43 15L50.5 13" stroke="#78350f" stroke-width="3.2" stroke-linecap="round"/>
            <ellipse cx="17" cy="24" rx="5.5" ry="3.2" transform="rotate(-25 17 24)" fill="#92400e"/>
            <ellipse cx="47" cy="24" rx="5.5" ry="3.2" transform="rotate(25 47 24)" fill="#92400e"/>
            <ellipse cx="32" cy="36" rx="14.5" ry="15.5" fill="url(#xmDeerFur)" stroke="#78350f" stroke-width="1.4"/>
            <ellipse cx="32" cy="42.5" rx="10" ry="7.8" fill="#fef3c7"/>
            <circle cx="25.5" cy="32" r="2.3" fill="#0f172a"/><circle cx="24.8" cy="31.2" r="0.75" fill="#ffffff"/>
            <circle cx="38.5" cy="32" r="2.3" fill="#0f172a"/><circle cx="37.8" cy="31.2" r="0.75" fill="#ffffff"/>
            <circle cx="32" cy="39" r="4.6" fill="#ef4444" stroke="#991b1b" stroke-width="1"/>
            <ellipse cx="30.4" cy="37.4" rx="1.5" ry="1" transform="rotate(-25 30.4 37.4)" fill="#fee2e2"/>
        </svg>
        @break
    @case('gingerbread')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="xmCookie" cx="40%" cy="30%" r="70%">
                    <stop offset="0%" stop-color="#d97706"/><stop offset="100%" stop-color="#92400e"/>
                </radialGradient>
            </defs>
            <circle cx="32" cy="19" r="10.2" fill="url(#xmCookie)" stroke="#78350f" stroke-width="1.4"/>
            <path d="M16 32C16 28.5 18.8 27 22 27H42C45.2 27 48 28.5 48 32C48 35 45.5 37 42 37H39L42 51C42.6 54 40.3 57 37.3 57C35 57 33.4 55.4 32.8 53.2L32 47L31.2 53.2C30.6 55.4 29 57 26.7 57C23.7 57 21.4 54 22 51L25 37H22C18.5 37 16 35 16 32Z" fill="url(#xmCookie)" stroke="#78350f" stroke-width="1.4" stroke-linejoin="round"/>
            <circle cx="28.3" cy="17.5" r="1.6" fill="#ffffff"/>
            <circle cx="35.7" cy="17.5" r="1.6" fill="#ffffff"/>
            <circle cx="26.5" cy="21" r="1.6" fill="#fda4af" opacity="0.8"/>
            <circle cx="37.5" cy="21" r="1.6" fill="#fda4af" opacity="0.8"/>
            <path d="M27.5 22.8C29.5 25.2 34.5 25.2 36.5 22.8" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round"/>
            <circle cx="32" cy="33" r="2.3" fill="#ef4444"/><circle cx="31.4" cy="32.4" r="0.6" fill="#fecaca"/>
            <circle cx="32" cy="40" r="2.3" fill="#22c55e"/><circle cx="31.4" cy="39.4" r="0.6" fill="#bbf7d0"/>
        </svg>
        @break
    @case('ornament')
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <defs>
                <radialGradient id="xmBauble" cx="35%" cy="30%" r="68%">
                    <stop offset="0%" stop-color="#f87171"/><stop offset="55%" stop-color="#dc2626"/><stop offset="100%" stop-color="#7f1d1d"/>
                </radialGradient>
            </defs>
            <path d="M32 3.5V11" stroke="#eab308" stroke-width="2.6" stroke-linecap="round"/>
            <rect x="26" y="10.5" width="12" height="6.5" rx="2" fill="#facc15" stroke="#a16207" stroke-width="1.2"/>
            <circle cx="32" cy="36" r="19.5" fill="url(#xmBauble)" stroke="#7f1d1d" stroke-width="1.4"/>
            <path d="M14.5 32C22 37.5 42 37.5 49.5 32" stroke="#facc15" stroke-width="3.5" stroke-linecap="round"/>
            <path d="M13.5 38.5C22 44 42 44 50.5 38.5" stroke="#fef08a" stroke-width="1.8" stroke-linecap="round" opacity="0.85"/>
            <ellipse cx="23.5" cy="25" rx="4.5" ry="2.8" transform="rotate(-32 23.5 25)" fill="#ffffff" opacity="0.45"/>
        </svg>
        @break
    @default
        <svg class="{{ $iconClass }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M32 6V58M9.5 19L54.5 45M54.5 19L9.5 45M26 12L32 18L38 12M26 52L32 46L38 52" stroke="#38bdf8" stroke-width="3.2" stroke-linecap="round"/>
        </svg>
@endswitch
