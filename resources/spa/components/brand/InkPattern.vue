<!-- Decorative flash-sheet line art (stars, rose swirls, daggers) as a tiling SVG pattern. -->
<template>
    <svg aria-hidden="true">
        <defs>
            <pattern id="tm-ink" width="220" height="220" patternUnits="userSpaceOnUse" patternTransform="rotate(-8)">
                <g fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M40 18l6 14 15 1-11 10 4 15-14-8-13 8 3-15-11-10 15-1z" />
                    <path d="M150 20v70M142 34h16M150 90l-5 18h10z M146 20h8l-4-10z" />
                    <circle cx="70" cy="140" r="22" />
                    <path d="M70 140c8-10 18-2 10 8s-24 4-20-12 26-18 34-4M48 156c-10 14-6 30 6 36M92 156c10 14 6 30-6 36" />
                    <path d="M150 150c18-16 40-14 52-2-16-2-28 4-34 16-6-8-12-12-18-14z" />
                    <circle cx="20" cy="90" r="2" fill="currentColor" />
                    <circle cx="200" cy="80" r="2" fill="currentColor" />
                    <circle cx="120" cy="200" r="2" fill="currentColor" />
                </g>
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#tm-ink)" />
    </svg>
</template>
