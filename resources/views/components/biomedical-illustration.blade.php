{{--
    Illustration originale (SVG) d'un poste de maintenance biomédicale :
    moniteur patient avec tracé ECG, pousse-seringue sur pied, chariot d'atelier,
    stéthoscope, bouteille d'oxygène et pictogrammes au trait.
    Couleurs alignées sur la marque (brand-*) ; aucune image externe.
--}}
<svg {{ $attributes->merge(['class' => 'h-auto w-full']) }} viewBox="0 0 560 470" fill="none" role="img" aria-labelledby="illu-title">
    <title id="illu-title">Poste de maintenance biomédicale : moniteur patient, pousse-seringue, chariot d’atelier et bouteille d’oxygène</title>

    {{-- Tache de fond douce --}}
    <path d="M60 300C40 210 95 120 190 95c90-24 140 20 230 10 80-9 125 60 110 150-14 88-80 150-190 160-115 11-260 0-280-115Z" fill="#d6f1ef"/>
    <ellipse cx="290" cy="420" rx="230" ry="18" fill="#1b4141" opacity=".10"/>

    {{-- Pictogrammes au trait dispersés --}}
    <g stroke="#2b9390" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" opacity=".85">
        <path d="M36 92h14m-7-7v14" />
        <rect x="26" y="75" width="34" height="34" rx="9" />
        <path d="M488 70c-8-10-24-4-22 9 2 10 22 22 22 22s20-12 22-22c2-13-14-19-22-9Z" />
        <path d="M462 84h10l4-7 5 13 4-6h12" />
        <circle cx="520" cy="196" r="7" />
        <path d="M520 180v5m0 22v5m16-16h-5m-22 0h-5m27-11-4 4m-16 16-4 4m24 0-4-4m-16-16-4-4" />
        <rect x="18" y="232" width="38" height="16" rx="8" transform="rotate(-30 37 240)" />
        <path d="M37 228l0 24" transform="rotate(-30 37 240)" />
        <path d="M508 300a12 12 0 0 1-16 15l-14 14a5 5 0 0 1-7-7l14-14a12 12 0 0 1 15-16l-7 7 2 5 5 2 8-6Z" />
    </g>
    <g stroke="#46afab" stroke-width="2" stroke-linecap="round" stroke-dasharray="2 7" opacity=".9">
        <path d="M70 40c40 30 90 10 120-15" />
        <path d="M470 390c30-10 50-40 70-35" />
        <path d="M20 330c20 25 45 30 60 20" />
    </g>

    {{-- Pied à perfusion + pousse-seringue --}}
    <g>
        <rect x="104" y="70" width="6" height="320" rx="3" fill="#94a3b8"/>
        <path d="M86 70h42" stroke="#94a3b8" stroke-width="5" stroke-linecap="round"/>
        <path d="M78 400l29-12 29 12" stroke="#64748b" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="78" cy="404" r="6" fill="#334155"/><circle cx="136" cy="404" r="6" fill="#334155"/>
        <rect x="62" y="170" width="92" height="62" rx="12" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>
        <rect x="72" y="180" width="40" height="18" rx="4" fill="#0b2627"/>
        <text x="76" y="193" font-family="ui-monospace, Consolas, monospace" font-size="10" fill="#7ccdc8">5.0 ml</text>
        <circle cx="126" cy="189" r="5" fill="#2b9390"/><circle cx="141" cy="189" r="5" fill="#e2e8f0"/>
        <rect x="70" y="210" width="76" height="12" rx="6" fill="#e2e8f0"/>
        <rect x="74" y="212" width="50" height="8" rx="4" fill="#b0e3df"/>
        <path d="M146 216h10" stroke="#94a3b8" stroke-width="3" stroke-linecap="round"/>
    </g>

    {{-- Chariot d'atelier --}}
    <g>
        <rect x="178" y="262" width="250" height="132" rx="16" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>
        <rect x="170" y="250" width="266" height="20" rx="8" fill="#1f7674"/>
        <rect x="194" y="284" width="218" height="40" rx="8" fill="#f1f5f9" stroke="#e2e8f0" stroke-width="2"/>
        <rect x="194" y="334" width="218" height="44" rx="8" fill="#f1f5f9" stroke="#e2e8f0" stroke-width="2"/>
        <rect x="285" y="300" width="36" height="7" rx="3.5" fill="#94a3b8"/>
        <rect x="285" y="352" width="36" height="7" rx="3.5" fill="#94a3b8"/>
        <path d="M222 306a9 9 0 0 1 12-11l-5 5 1.5 3.5 3.5 1.5 5-5a9 9 0 0 1-11 12l-10 10a3.5 3.5 0 0 1-5-5Z" fill="#2b9390"/>
        <circle cx="196" cy="404" r="9" fill="#334155"/><circle cx="410" cy="404" r="9" fill="#334155"/>
        <rect x="190" y="392" width="12" height="8" fill="#64748b"/><rect x="404" y="392" width="12" height="8" fill="#64748b"/>
    </g>

    {{-- Moniteur patient --}}
    <g>
        <rect x="282" y="222" width="42" height="30" rx="4" fill="#64748b"/>
        <rect x="196" y="78" width="214" height="152" rx="20" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>
        <rect x="210" y="92" width="186" height="112" rx="10" fill="#0b2627"/>
        <path d="M218 150h28l8-18 12 40 10-52 10 44 7-14h22l6-10 8 20 6-10h52" stroke="#46afab" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M218 184h40l6-6 6 12 6-6h50" stroke="#fbbf24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" opacity=".9"/>
        <text x="344" y="114" font-family="ui-monospace, Consolas, monospace" font-size="11" fill="#7ccdc8">FC</text>
        <text x="344" y="138" font-family="ui-monospace, Consolas, monospace" font-size="22" font-weight="700" fill="#7ccdc8">72</text>
        <text x="220" y="112" font-family="ui-monospace, Consolas, monospace" font-size="11" fill="#fbbf24">SpO₂ 98%</text>
        <circle cx="220" cy="217" r="5" fill="#2b9390"/><circle cx="236" cy="217" r="5" fill="#e2e8f0"/><circle cx="252" cy="217" r="5" fill="#e2e8f0"/>
        <rect x="350" y="212" width="44" height="10" rx="5" fill="#e2e8f0"/>
        <rect x="382" y="66" width="30" height="30" rx="9" fill="#dc2626"/>
        <path d="M397 74v14m-7-7h14" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round"/>
    </g>

    {{-- Stéthoscope posé sur le chariot --}}
    <g stroke="#1c4d4d" stroke-width="4" stroke-linecap="round" fill="none">
        <path d="M352 250c0-26 8-34 18-34s18 8 18 34"/>
        <path d="M370 216c0-18 14-22 22-10 6 9 2 26-6 34"/>
        <circle cx="384" cy="244" r="8" fill="#ffffff"/>
    </g>

    {{-- Bouteille d'oxygène --}}
    <g>
        <rect x="456" y="236" width="52" height="166" rx="22" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>
        <path d="M456 262c0-14 11-26 26-26s26 12 26 26" fill="#16a34a" opacity=".85"/>
        <rect x="472" y="214" width="20" height="24" rx="4" fill="#64748b"/>
        <circle cx="482" cy="206" r="9" fill="none" stroke="#64748b" stroke-width="4"/>
        <text x="482" y="330" text-anchor="middle" font-family="Segoe UI, system-ui, sans-serif" font-size="14" font-weight="700" fill="#1c4d4d">O₂</text>
    </g>
</svg>
