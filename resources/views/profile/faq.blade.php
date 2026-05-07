@extends('layouts.app')

@section('content')
<section class="section-main mb-4">
    <div class="about-box">
        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <p class="issAbout-me mb-0" data-translate="profile_faq_title">Soalan lazim</p>
            <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary btn-sm">
                <span data-translate="profile_faq_back">Kembali</span>
            </a>
        </div>
    </div>

    @php
        $typeKey = [
            'monogami' => 'profile_faq_type_monogami',
            'poligami' => 'profile_faq_type_poligami',
        ];
        $phaseKey = [
            'sebelum' => 'profile_faq_phase_sebelum',
            'selepas' => 'profile_faq_phase_selepas',
        ];
    @endphp

    @forelse($typesToShow as $type)
        <div class="about-box">
            <p class="issAbout-me">
                <span data-translate="{{ $typeKey[$type] ?? 'profile_faq_type_unknown' }}">
                    {{ ucfirst($type) }}
                </span>
            </p>

            @foreach(['sebelum','selepas'] as $phase)
                @php $items = $grouped[$type][$phase] ?? []; @endphp

                @if(!empty($items))
                    <div class="p-3 border rounded-3 bg-white mb-3">
                        <div class="fw-bold mb-2">
                            <span data-translate="{{ $phaseKey[$phase] ?? 'profile_faq_phase_unknown' }}">
                                {{ ucfirst($phase) }}
                            </span>
                        </div>

                        <div class="accordion" id="acc-{{ $type }}-{{ $phase }}">
                            @foreach($items as $i => $q)
                                @php
                                    $collapseId = "c-{$type}-{$phase}-{$i}";
                                    $headingId  = "h-{$type}-{$phase}-{$i}";
                                @endphp

                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="{{ $headingId }}">
                                        <button class="accordion-button {{ $i === 0 ? '' : 'collapsed' }}" type="button"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#{{ $collapseId }}"
                                                aria-expanded="{{ $i === 0 ? 'true' : 'false' }}"
                                                aria-controls="{{ $collapseId }}">
                                            {{ $q->question }}
                                        </button>
                                    </h2>
                                    <div id="{{ $collapseId }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}"
                                         aria-labelledby="{{ $headingId }}"
                                         data-bs-parent="#acc-{{ $type }}-{{ $phase }}">
                                        <div class="accordion-body">
                                            {!! nl2br(e($q->answer)) !!}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @empty
        <div class="about-box">
            <div class="p-3 border rounded-3 bg-white">
                <div class="fw-bold" data-translate="profile_faq_empty">Tiada soalan untuk dipaparkan.</div>
            </div>
        </div>
    @endforelse
</section>
@endsection

