{{-- Dibujo de línea para la portada de un espacio. $tema = clave de MkEspacio::TEMAS. --}}
@php $__t = $tema ?? 'general'; @endphp
<svg class="es-ilus" viewBox="0 0 240 140" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($__t)
    @case('redes')
        <rect x="118" y="14" width="64" height="118" rx="12"/><path d="M140 22h20"/>
        <rect x="126" y="34" width="48" height="36" rx="5"/><path d="M130 64l12-12 9 8 7-6 12 10"/>
        <path d="M126 80h40M126 90h30"/><path d="M134 112c0-6 9-6 9 0 0-6 9-6 9 0 0 6-9 11-9 11s-9-5-9-11z"/>
        <path d="M44 40h54a8 8 0 0 1 8 8v22a8 8 0 0 1-8 8H66l-14 12V78h-8a8 8 0 0 1-8-8V48a8 8 0 0 1 8-8z"/><path d="M52 54h38M52 64h26"/>
        <circle cx="206" cy="42" r="14"/><path d="M200 42h12M206 36v12"/><path d="M198 92l16 10M198 112l16-10"/><circle cx="196" cy="102" r="5"/><circle cx="218" cy="90" r="5"/><circle cx="218" cy="114" r="5"/>
        @break
    @case('diseno')
        <rect x="96" y="20" width="96" height="76" rx="8"/><path d="M96 34h96"/><circle cx="105" cy="27" r="2"/><circle cx="113" cy="27" r="2"/>
        <path d="M108 84l22-26 16 18 10-10 22 18"/><circle cx="168" cy="50" r="7"/>
        <path d="M40 118c0-26 20-46 46-46 20 0 30 12 26 22-3 8-14 6-16 14-2 7 6 10 2 16-6 8-58 8-58-6z"/>
        <circle cx="62" cy="96" r="5"/><circle cx="78" cy="86" r="5"/><circle cx="96" cy="90" r="4"/>
        <path d="M206 30l14 14-44 64-18 6 6-18z"/><path d="M200 38l12 12"/>
        @break
    @case('video')
        <rect x="70" y="44" width="120" height="80" rx="10"/><path d="M70 44l14-26h106l-14 26"/><path d="M104 18l-14 26M138 18l-14 26M172 18l-14 26"/>
        <path d="M120 66v36l30-18z"/><circle cx="40" cy="70" r="18"/><circle cx="40" cy="70" r="5"/><path d="M40 52v-8M58 70h8M22 70h-8"/>
        <path d="M206 54l20-10v52l-20-10"/>
        @break
    @case('foto')
        <rect x="64" y="40" width="130" height="86" rx="12"/><path d="M96 40l10-16h46l10 16"/><circle cx="129" cy="83" r="26"/><circle cx="129" cy="83" r="13"/>
        <path d="M174 54h8"/><rect x="18" y="58" width="34" height="44" rx="4"/><path d="M24 94l8-10 6 6 8-8"/><circle cx="208" cy="34" r="4"/><path d="M208 18v8M208 42v8M192 34h8M216 34h8"/>
        @break
    @case('evento')
        <path d="M40 124V54h160v70"/><path d="M30 54h180l-12-24H42z"/><rect x="64" y="70" width="52" height="34" rx="4"/><path d="M72 96l12-12 8 7 6-5 10 10"/>
        <path d="M136 124V76h40v48"/><path d="M146 92h20"/><path d="M84 124v-14M100 124v-14"/>
        <rect x="200" y="78" width="26" height="36" rx="4"/><path d="M206 88h14M206 96h10"/><path d="M213 78V66"/>
        @break
    @case('campana')
        <path d="M60 62l90-34v86L60 82z"/><path d="M60 62H40a8 8 0 0 0-8 8v4a8 8 0 0 0 8 8h20"/><path d="M50 82l10 34h16l-6-30"/>
        <path d="M174 56l22-12M176 72h26M174 88l22 12"/><path d="M150 46c14 8 14 44 0 52"/>
        @break
    @default
        <rect x="70" y="26" width="84" height="104" rx="8"/><path d="M94 26v-6h36v6"/><path d="M86 52l6 6 12-12M112 52h28M86 78l6 6 12-12M112 78h28M86 104l6 6 12-12M112 104h20"/>
        <path d="M172 70h40v54h-40z"/><path d="M180 84h24M180 96h24M180 108h14"/><circle cx="40" cy="52" r="14"/><path d="M34 52l5 5 8-9"/>
@endswitch
</svg>
