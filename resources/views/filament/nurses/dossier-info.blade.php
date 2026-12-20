@php
    $nurse = $profile['nurse'];
@endphp

<x-filament::section>
    <x-slot name="heading">{{ \App\Support\Labels::titleCase('Peribadi dan kecemasan') }}</x-slot>
    <dl class="grid gap-4 sm:grid-cols-2">
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('No. KP') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['icNo'] }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('No. pasport') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['passportNo'] }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('No. tentera') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->army_no ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Nama') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->name }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Warganegara') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->nationalityCountry?->name ?: ($nurse->nationality ?: '-') }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Penduduk tetap') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->is_permanent_resident ? 'Ya' : 'Tidak' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tarikh lahir') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->date_of_birth?->format('d/m/Y') ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tempat lahir') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->place_of_birth ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Jantina') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->gender ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Umur') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->age() ?? '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Bangsa') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->race?->name ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Agama') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->religion?->name ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Taraf perkahwinan') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->maritalStatus?->name ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('No. telefon bimbit') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->phone ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('No. telefon rumah') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->home_phone ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('E-mel') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->email ?: '-' }}</dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Alamat tetap') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['address'] }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Poskod') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['canSeeSensitive'] ? ($nurse->address_postcode ?: '-') : 'Dilindungi' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Bandar') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['canSeeSensitive'] ? ($nurse->address_city ?: '-') : 'Dilindungi' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Negara') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->addressCountry?->name ?: '-' }}</dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Alamat surat-menyurat') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['mailingAddress'] }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Poskod surat-menyurat') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['canSeeSensitive'] ? ($nurse->mailing_postcode ?: '-') : 'Dilindungi' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Bandar surat-menyurat') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $profile['canSeeSensitive'] ? ($nurse->mailing_city ?: '-') : 'Dilindungi' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Negeri surat menyurat') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->mailingState?->name ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Waris') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->emergency_name ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Telefon waris') }}</dt>
            <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->emergency_phone ?: '-' }}</dd>
        </div>
        @if ($profile['canSeeSensitive'])
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Tatatertib') }}</dt>
                <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $nurse->disciplinary_flag ? 'Ada bendera' : 'Tiada' }}</dd>
            </div>
        @endif
    </dl>
</x-filament::section>
