@php
    $nameLength = mb_strlen($card['name']);
@endphp

<div
    class="fi-nurse-card-stage"
    style="--card-songket-kepala: url('{{ asset('images/songket-kepala.svg') }}'); --card-songket-tabur: url('{{ asset('images/songket-tabur.svg') }}')"
    x-data="{
        turns: 0,
        get isBackShown() {
            return this.turns % 2 === 1
        },
        flip() {
            this.turns++
        },
        follow(event) {
            if (event.pointerType === 'touch') {
                return
            }

            this.$el.style.setProperty('--card-x', ((event.clientX / window.innerWidth) * 2 - 1).toFixed(3))
            this.$el.style.setProperty('--card-y', ((event.clientY / window.innerHeight) * 2 - 1).toFixed(3))
        },
    }"
    x-on:pointermove="follow($event)"
    x-on:click.self="close()"
    x-bind:style="{ '--card-turns': turns }"
>
    <button
        type="button"
        class="fi-nurse-card-close"
        x-on:click="close()"
    >
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" class="size-6" />
        <span class="sr-only">{{ \App\Support\Labels::titleCase('Tutup kad') }}</span>
    </button>

    <div class="fi-nurse-card-rig">
        <div class="fi-nurse-card-strap" aria-hidden="true"></div>
        <div class="fi-nurse-card-clip" aria-hidden="true"></div>

        <div class="fi-nurse-card-tilt">
            <div class="fi-nurse-card-entry">
                <div
                    @class(['fi-nurse-card', 'fi-nurse-card-inactive' => ! $card['isActive']])
                    x-on:click="flip()"
                >
                    <section
                        class="fi-nurse-card-face fi-nurse-card-front"
                        aria-label="{{ \App\Support\Labels::titleCase('Bahagian depan kad') }}"
                        x-bind:aria-hidden="isBackShown.toString()"
                    >
                        <div class="fi-nurse-card-tabur" aria-hidden="true"></div>
                        <div class="fi-nurse-card-slot" aria-hidden="true"></div>

                        <header class="fi-nurse-card-header">
                            <img src="{{ asset('images/jata-negara.png') }}" alt="Jata Negara">
                            <div>
                                <p>Kementerian Kesihatan Malaysia</p>
                                <p>Kad Digital Jururawat</p>
                            </div>
                        </header>

                        <div class="fi-nurse-card-portrait">
                            <div class="fi-nurse-card-kepala" aria-hidden="true"></div>
                            <div class="fi-nurse-card-photo">
                                @if ($card['photoUrl'])
                                    <img src="{{ $card['photoUrl'] }}" alt="{{ $card['name'] }}">
                                @else
                                    <span aria-hidden="true">{{ $card['initials'] }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="fi-nurse-card-identity">
                            <h3 @class([
                                'fi-nurse-card-name',
                                'fi-nurse-card-name-long' => $nameLength > 22,
                                'fi-nurse-card-name-longest' => $nameLength > 44,
                            ])>{{ $card['name'] }}</h3>
                            <p class="fi-nurse-card-position">{{ $card['position'] }}</p>
                            <p class="fi-nurse-card-place">{{ $card['ward'] }}<br>{{ $card['facility'] }}</p>
                        </div>

                        <dl class="fi-nurse-card-numbers">
                            <div>
                                <dt>No. Staf</dt>
                                <dd>{{ $card['staffNo'] }}</dd>
                            </div>
                            <div>
                                <dt>No. LJM</dt>
                                <dd>{{ $card['ljmNo'] }}</dd>
                            </div>
                        </dl>

                        <div class="fi-nurse-card-status fi-nurse-card-status-{{ $card['statusTone'] }}">
                            <x-filament::icon
                                :icon="match ($card['statusTone']) {
                                    'success' => \Filament\Support\Icons\Heroicon::CheckCircle,
                                    'warning' => \Filament\Support\Icons\Heroicon::ExclamationCircle,
                                    'danger' => \Filament\Support\Icons\Heroicon::XCircle,
                                    'muted' => \Filament\Support\Icons\Heroicon::MinusCircle,
                                }"
                            />
                            <div>
                                <p>{{ $card['statusLabel'] }}</p>
                                <p>{{ $card['statusDetail'] }}</p>
                            </div>
                        </div>

                        <div class="fi-nurse-card-glare" aria-hidden="true"></div>
                    </section>

                    <section
                        class="fi-nurse-card-face fi-nurse-card-back"
                        aria-label="{{ \App\Support\Labels::titleCase('Bahagian belakang kad') }}"
                        x-bind:aria-hidden="(! isBackShown).toString()"
                    >
                        <div class="fi-nurse-card-slot" aria-hidden="true"></div>

                        <div class="fi-nurse-card-qr">
                            <div role="img" aria-label="Kod QR ke profil {{ $card['name'] }}">{!! $card['qrCode'] !!}</div>
                            <p>Imbas untuk buka profil dalam SPMJM.<br>Log masuk diperlukan.</p>
                        </div>

                        <dl class="fi-nurse-card-credentials">
                            @foreach ($card['credentials'] as $label => $value)
                                <div>
                                    <dt>{{ \App\Support\Labels::titleCase($label) }}</dt>
                                    <dd>{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        <p class="fi-nurse-card-generated">Dijana pada {{ $card['generatedAt'] }}</p>
                        <div class="fi-nurse-card-kepala" aria-hidden="true"></div>
                        <div class="fi-nurse-card-glare" aria-hidden="true"></div>
                    </section>
                </div>
            </div>
        </div>
    </div>

    <button
        type="button"
        class="fi-nurse-card-flip"
        x-on:click="flip()"
    >
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::ArrowPath" class="size-5" />
        <span x-text="isBackShown ? 'Lihat Depan' : 'Lihat Belakang'">Lihat Belakang</span>
    </button>
</div>
