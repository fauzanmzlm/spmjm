# Pendaftaran & APC Fasa 1 (APC dan RON) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Jururawat KKM memohon APC dan RON dalam SPMJM, dan permohonan yang diluluskan menghasilkan sijil atau surat digital serta rekod lesen.

**Architecture:** Satu rangka permohonan (`registration_applications`, `RegistrationWorkflow`) memegang status, sejarah, akses, bayaran dan kelulusan. Setiap jenis ialah satu kelas `ApplicationKind` (`ApcKind`, `RonKind`) yang memberikan borang, syarat, yuran dan dokumennya. Kelulusan menulis ke `nurse_licenses` yang sedia ada, jadi profil, kad dan laporan terus membaca dari satu tempat.

**Tech Stack:** Laravel 13, Filament 5, Livewire, Spatie Permission, barryvdh/laravel-dompdf, chillerlan/php-qrcode, PHPUnit 12.

**Spec:** `docs/superpowers/specs/2026-12-28-pendaftaran-apc-ron-design.md`

## Global Constraints

- Jangan tambah atau tukar pakej composer atau npm.
- PHP 8.4.1 atau lebih baharu. Dalam container ini `php` ialah 8.3, jadi guna `php8.5 artisan …`.
- Fail baharu dibuat dengan `php artisan make:… --no-interaction` jika ada arahannya.
- Teks skrin dalam Bahasa Melayu, label medan melalui `Labels::titleCase()`, setiap butang ada ikon. Nama kelas, kaedah dan komen dalam Bahasa Inggeris, seperti kod TPC.
- PHPDoc sahaja, tiada komen dalam baris kecuali logik yang luar biasa.
- Setiap perubahan status melalui `Transition::run`, direkod dalam `registration_events` dan `AuditLogger`.
- Lampiran, sijil dan surat disimpan pada disk `local` (peribadi) dalam `pendaftaran/{id}`.
- Aliran TPC mesti kekal sama. Semua 878 ujian sedia ada lulus sebelum kerja ini bermula. Ujian memerlukan `.env` (salinan `.env.example`), kerana teks yang disemak bergantung pada `APP_LOCALE=ms`.
- Zon masa aplikasi ialah `Asia/Kuala_Lumpur`; semua tarikh tutup mengikut zon itu.
- Jangan jalankan serentak kelas ujian yang memakai `Storage::fake('local')`. Semuanya berkongsi satu folder dan akan saling memadam.
- Sebelum setiap commit: `vendor/bin/pint --dirty --format agent`.
- Baca skill `testing-best-practices` sebelum menulis ujian dan `laravel-best-practices` sebelum menulis kod.

## Review Focus

1. **Jururawat bertukar wad atau fasiliti semasa menunggu:** Matron baharu nampak permohonan, tetapi tidak boleh mengesahkannya sehingga borang dikemas kini (Task 8).
2. **Kelulusan selepas tahun bertukar:** permohonan APC 2028 yang diluluskan pada 9 Januari 2028 bermula 9 Januari dan tamat 31 Disember 2028. Tahun yang sudah tamat tidak boleh diluluskan (Task 9).
3. **Dua klik atau dua pegawai serentak:** hanya yang pertama berjaya; satu bil, satu resit, satu lesen (Task 8 dan 9).
4. **Pegawai memohon untuk diri sendiri:** Matron, HR dan Pendaftar tidak boleh mengesahkan atau meluluskan permohonan sendiri (Task 5 dan 9).
5. **Keadaan berubah selepas hantar:** tatatertib menghalang kelulusan, kematian menutup semua permohonan, pemisahan menutup APC sahaja (Task 9).

## Struktur fail

| Laluan | Tanggungjawab |
|---|---|
| `app/Support/Workflow/*` | Pembantu umum yang dipindahkan dari `Support/Tpc`, serta `QrCode` |
| `app/Support/Registration/ApplicationKind.php` | Kontrak setiap jenis dan syarat umum |
| `app/Support/Registration/ApcKind.php`, `RonKind.php` | Borang, syarat, lampiran, yuran, tempoh |
| `app/Support/Registration/ApcYears.php`, `CpdPoints.php` | Tahun dan kategori APC; mata CPD |
| `app/Support/Registration/RegistrationAccess.php` | Siapa nampak dan bertindak |
| `app/Support/Registration/RegistrationSubmission.php` | Kelengkapan sebelum hantar |
| `app/Support/Registration/RegistrationWorkflow.php` | Setiap perubahan status |
| `app/Support/Registration/LicenseIssuer.php`, `LicenseNumber.php` | Lesen baharu, pembatalan lama, nombor |
| `app/Support/Registration/ApcCertificate.php`, `RonLetter.php` | PDF |
| `app/Support/Registration/RegistrationPresenter.php`, `RegistrationNotifier.php` | Paparan butiran; notifikasi |
| `app/Filament/Resources/RegistrationApplications/*` | Senarai, borang, butiran, bayaran |

---

### Task 1: Pindahkan pembantu umum keluar daripada TPC

**Files:**
- Move: `app/Support/Tpc/{Transition,RunningNumber,StoredPdf,ReasonField,AttachmentField,AttachmentPaths}.php` → `app/Support/Workflow/`
- Move: `app/Filament/Resources/TpcQuotaApplications/Pages/Concerns/{RunsWorkflowSteps,ShowsWorkflowErrors}.php` → `app/Filament/Concerns/`
- Create: `app/Support/Workflow/QrCode.php`
- Modify: `CertificateCard`, `CertificateLetter`, `CertificateRegister`, `CertificateWorkflow`, `QuotaLetter`, `QuotaWorkflow` dalam `app/Support/Tpc/`; halaman, borang dan jadual TPC yang mengimport kelas di atas

**Interfaces:**
- Produces: `App\Support\Workflow\{Transition,RunningNumber,StoredPdf,ReasonField,AttachmentField,AttachmentPaths}` dengan kaedah yang tidak berubah; `App\Filament\Concerns\{RunsWorkflowSteps,ShowsWorkflowErrors}`; `QrCode::png(string $url): string` (data URI)

- [ ] **Step 1:** Pindahkan lapan fail dengan `git mv`, tukar namespace dan semua import. Buang perkataan "TPC" daripada PHPDoc yang kini umum.
- [ ] **Step 2:** Pindahkan badan `CertificateCard::qrCode()` ke `QrCode::png()` dan panggilnya dari `CertificateCard`.
- [ ] **Step 3:** Sahkan tiada rujukan lama: `grep -rnE 'Support\\Tpc\\(Transition|RunningNumber|StoredPdf|ReasonField|AttachmentField|AttachmentPaths)|TpcQuotaApplications\\Pages\\Concerns' app tests database`. Dijangka: tiada hasil.
- [ ] **Step 4:** `php artisan test --compact --filter=Tpc`. Dijangka: semua lulus, tanpa mengubah sebarang ujian.
- [ ] **Step 5:** Commit: `refactor: share the application workflow helpers outside TPC`

---

### Task 2: Lesen dengan tarikh mula, pembatalan dan RON

**Files:**
- Create: migrasi `add_registration_fields_to_nurse_licenses_table`; `database/factories/NurseFactory.php`, `NurseLicenseFactory.php`
- Modify: `app/Models/{Nurse,NurseLicense}.php`, `app/Support/{LicenseRules,Labels,NavigationBadges,RecordNurseDeath}.php`, `app/Console/Commands/NotifyLicenseExpiry.php`, `app/Filament/Resources/NurseLicenses/Schemas/NurseLicenseForm.php`, `app/Filament/Resources/NurseLicenses/Tables/NurseLicensesTable.php`
- Test: `tests/Feature/LicenseRulesTest.php`

**Interfaces:**
- Produces:
  - Lajur `nurse_licenses`: `starts_at` date, `facility_id` FK nullOnDelete, `verification_token` string(64) unique, `document_path`, `registrar_name`, `cancelled_on` date, `cancelled_reason` text; semuanya nullable. Baris `license_types` `['code' => 'RON', 'name' => 'Pengekalan Nama (RON)']` melalui `updateOrInsert`.
  - `NurseLicense::STATUS_ACTIVE = 'aktif'`, `STATUS_CANCELLED = 'dibatalkan'`
  - `NurseLicense::coversYear(int $year): bool`: dari tahun `starts_at`, jika tiada `year`, jika tiada tahun `expires_at`; hingga tahun `expires_at`, jika tiada `year`
  - `NurseLicense::isReplaced(): bool` dan `scopeNotReplaced(Builder $query): Builder`: diganti jika jururawat ada lesen sama jenis, tidak dibatalkan, dengan `expires_at` lebih lewat
  - `NurseLicense::facility(): BelongsTo`
  - Factory: `Nurse::factory()` (aktif, `ljm_no`, `registration_date` 2015-06-01, fasiliti KKM, `requires_tpc` false), `NurseLicense::factory()->apc(int $year)` (dikeluarkan 1 September tahun sebelumnya, sah 1 Januari–31 Disember, kategori JB), `->ron(int $fromYear, int $years = 1)`

- [ ] **Step 1:** Tulis ujian yang gagal.

```php
public function test_next_years_apc_does_not_replace_the_current_one_before_it_starts(): void
{
    $this->travelTo('2027-11-10');
    $nurse = Nurse::factory()->create();
    $current = NurseLicense::factory()->for($nurse)->apc(2027)->create();
    $next = NurseLicense::factory()->for($nurse)->apc(2028)->create();

    $this->assertTrue(LicenseRules::currentLicense($nurse->fresh())->is($current));
    $this->assertTrue($nurse->fresh()->canPractice());
    $this->assertSame('APC aktif', LicenseRules::statusLabel($nurse->fresh()));

    $this->travelTo('2028-01-01');
    $this->assertTrue(LicenseRules::currentLicense($nurse->fresh())->is($next));
    $this->assertTrue($nurse->fresh()->canPractice());
}

public function test_an_upcoming_or_cancelled_apc_alone_does_not_allow_practice(): void
{
    $this->travelTo('2027-11-10');
    $upcoming = Nurse::factory()->create();
    NurseLicense::factory()->for($upcoming)->apc(2028)->create();
    $cancelled = Nurse::factory()->create();
    NurseLicense::factory()->for($cancelled)->apc(2027)->create(['status' => 'dibatalkan']);

    $this->assertSame([false, 'APC belum bermula'], [$upcoming->canPractice(), LicenseRules::statusLabel($upcoming)]);
    $this->assertSame([false, 'APC tiada'], [$cancelled->canPractice(), LicenseRules::statusLabel($cancelled)]);
}
```

Tambah juga: `test_a_replaced_licence_raises_no_expiry_alert` (APC 2027 dan 2028 pada 2027-11-10: `licenses:notify-expiry` mencipta 0 `LicenseAlertLog`, `NavigationBadges::licensesNeedingAttention($hr)` ialah `null`; tanpa APC 2028: 1 dan `'1'`), dan `test_covers_year` dengan data provider: `apc(2027)` → 2026 tidak, 2027 ya, 2028 tidak; `ron(2027, 3)` → 2027 ya, 2029 ya, 2030 tidak; lesen lama tanpa `starts_at`, `year` 2026 dan tamat 2027-07-16 → 2026 ya, 2027 ya.

- [ ] **Step 2:** `php artisan test --compact tests/Feature/LicenseRulesTest.php`. Dijangka: gagal, factory tiada.
- [ ] **Step 3:** Tulis migrasi, model dan factory. `Nurse::licenses()` memakai `->chaperone()` supaya `isReplaced()` membaca `$this->nurse->licenses` tanpa pertanyaan tambahan.
- [ ] **Step 4:** Ubah peraturan. `currentLicense()` mengabaikan lesen dibatalkan dan mengutamakan yang sudah bermula, kemudian `expires_at` paling lewat. `canPractice()` menolak `starts_at` masa hadapan. `expiryBucket()` memulangkan `null` jika `isReplaced()`. `Nurse::currentLicense()` memanggil `LicenseRules::currentLicense($this)`. Arahan amaran dan lencana memakai `notReplaced()` dan mengabaikan lesen dibatalkan.
- [ ] **Step 5:** Kemas kini borang lesen: status "Dibatalkan", medan `starts_at` dan `facility_id`, tahun maksimum `now()->year + 1`. `Labels::licenseStatus` dan penapis jadual mengenali "Dibatalkan". `RecordNurseDeath` turut meluputkan `RON`.
- [ ] **Step 6:** Jalankan `LicenseRulesTest`, `NavigationBadgeTest`, `NurseCardTest`, `NurseProfileTest`, `MeninggalDuniaTest`, `DashboardProfilingTest`. Dijangka: semua lulus.
- [ ] **Step 7:** Commit: `feat: give licences a start date, cancellation and the RON type`

---

### Task 3: Akaun kekal selepas pemisahan perkhidmatan

**Files:**
- Create: migrasi `add_user_previous_role_to_nurse_separations_table` (string nullable) dan `reopen_accounts_of_separated_nurses`
- Modify: `app/Support/{RecordNurseSeparation,CancelNurseSeparation}.php`, `app/Filament/Pages/DokumenSaya.php`, `app/Filament/Pages/PemisahanPerkhidmatan.php` (baris 75)
- Test: `tests/Feature/NurseSeparationTest.php`

**Interfaces:**
- Produces: selepas `RecordNurseSeparation::handle()`, akaun kekal `is_active`, `role` menjadi `nurse`, `syncRoles(['nurse'])`, dan `nurse_separations.user_previous_role` menyimpan peranan asal

- [ ] **Step 1:** Namakan semula `test_recording_a_separation_marks_the_nurse_inactive_and_disables_login` kepada `test_recording_a_separation_marks_the_nurse_inactive_and_keeps_a_limited_account`. Tukar `assertFalse(…is_active)` kepada `assertTrue`, kekalkan semakan lain, dan tambah `DokumenSaya`/`ProfilSaya` di bawah.

```php
// Ditambah pada hujung ujian yang dinamakan semula:
$this->actingAs($this->user('jururawat@profiling.demo'));
$this->assertTrue(ProfilSaya::canAccess());
$this->assertFalse(DokumenSaya::canAccess());

public function test_a_separated_matron_loses_staff_access_until_the_separation_is_cancelled(): void
{
    $matron = $this->user('matron@profiling.demo');
    $nurse = Nurse::query()->where('staff_no', 'N005')->firstOrFail();
    $matron->update(['nurse_id' => $nurse->id]);
    $separation = RecordNurseSeparation::handle($nurse, $this->admin, 'bersara_wajib', now()->toDateString());

    $this->assertSame(['nurse', true], [$matron->fresh()->role, $matron->fresh()->hasRole('nurse')]);
    $this->assertFalse(AccessScope::canSearchDirectory($matron->fresh()));

    CancelNurseSeparation::handle($separation, $this->admin, 'Tersilap rekod');
    $this->assertSame(['matron', true], [$matron->fresh()->role, $matron->fresh()->hasRole('matron')]);
}
```

Tambah `test_accounts_closed_by_earlier_separations_are_reopened_as_nurse_accounts`: sediakan pemisahan dengan akaun Matron yang `is_active` false dan `user_was_active` true, `require` fail migrasi `reopen_accounts_of_separated_nurses` lalu panggil `up()`; akaun menjadi aktif dengan peranan `nurse`. Akaun jururawat berstatus `meninggal` dan akaun dengan `user_was_active` false kekal ditutup.

- [ ] **Step 2:** `php artisan test --compact tests/Feature/NurseSeparationTest.php`. Dijangka: tiga ujian baharu gagal.
- [ ] **Step 3:** Ubah dua kelas sokongan, `DokumenSaya::canAccess()` (tolak jika `nurse->separation` wujud) dan dua migrasi. `down()` bagi migrasi data tidak menutup semula akaun. Teks pengesahan baris 75 menjadi: `Jururawat akan ditandakan tidak aktif. Akaunnya dihadkan kepada profil dan permohonan sendiri.`
- [ ] **Step 4:** Jalankan `NurseSeparationTest` dan `NurseSelfServiceTest`. Dijangka: lulus.
- [ ] **Step 5:** Commit: `feat: keep a limited account after a nurse leaves the service`

---

### Task 4: Bil dengan amaun yang dikira

**Files:**
- Modify: `app/Support/PaymentLedger.php`
- Test: `tests/Feature/PaymentLedgerTest.php`

**Interfaces:**
- Produces: `PaymentLedger::open(Payable&Model $payable, string $code, ?string $description = null, ?int $amountSen = null): Payment`. Tanpa dua hujah terakhir, `FEES` dipakai seperti sekarang.

- [ ] **Step 1:** Tulis `test_a_workflow_may_set_the_amount_of_a_new_bill`.

```php
$bill = PaymentLedger::open($this->application, 'RON', 'Yuran RON 3 tahun', 7500);
$again = PaymentLedger::open($this->application, 'RON', 'Yuran RON 1 tahun', 2500);

$this->assertTrue($again->is($bill));
$this->assertSame(['Yuran RON 3 tahun', 'RM75.00'], [$again->description, $again->amountLabel()]);
```

- [ ] **Step 2:** Jalankan ujian. Dijangka: gagal, kod `RON` tidak dikenali.
- [ ] **Step 3:** Laksanakan, kemudian jalankan `PaymentLedgerTest` dan `TpcCertificatePaymentTest`. Dijangka: lulus.
- [ ] **Step 4:** Commit: `feat: let a workflow set the amount of a bill`

---

### Task 5: Permohonan, peranan Unit APC dan akses

**Files:**
- Create: migrasi `create_registration_tables`, `add_unit_apc_role`; `app/Models/RegistrationApplication.php`, `RegistrationEvent.php`; `database/factories/RegistrationApplicationFactory.php`; `app/Support/Registration/RegistrationAccess.php`
- Modify: `app/Models/{Nurse,NurseLicense,User}.php`, `app/Support/Labels.php` (`'unit_apc' => 'Unit APC'`), `database/factories/UserFactory.php`
- Test: `tests/Feature/RegistrationAccessTest.php`

**Interfaces:**
- Produces:
  - Jadual `registration_applications`: `reference_no` unique nullable, `kind` string(2), `nurse_id` FK restrictOnDelete, `facility_id` FK nullOnDelete, `apc_type_id` FK nullOnDelete, `status`, `category` nullable, `year` smallint nullable, `years` tinyint default 1, `nurse_name`, `ic_no`, `ljm_no`, `form_data`/`attachments`/`attachment_names`/`review_data` json, `declaration_accepted` bool, `reviewed_by`/`decided_by` FK users nullOnDelete, `reviewed_at`, `decided_at`, `outcome_reason` text, `submitted_at`, timestamps; indeks `[kind, status]` dan `[nurse_id, status]`
  - Jadual `registration_events`: seperti `tpc_certificate_events`, dengan `registration_application_id`
  - Lajur `nurse_licenses.registration_application_id` FK nullable unique
  - `RegistrationApplication implements Payable`: `KINDS = ['NA' => 'Permohonan APC', 'NR' => 'Permohonan RON']`; status `STATUS_DRAFT 'draf'`, `STATUS_REVIEW 'menunggu_semakan'`, `STATUS_INCOMPLETE 'tidak_lengkap'` (label "Perlu dibetulkan"), `STATUS_PAYMENT 'menunggu_bayaran'`, `STATUS_APPROVAL 'menunggu_kelulusan'`, `STATUS_DONE 'selesai'`, `STATUS_REJECTED 'ditolak'`, `STATUS_CLOSED 'ditutup'`; `STATUSES`, `ENDED`; `nurse()`, `facility()`, `apcType()`, `events()`, `license()`, `payments()`, `reviewer()`, `decider()`; `scopeRunning()`; `isPaid(): bool`; `statusLabel()`, `statusColor()`, `storageDirectory(): string`, `billDetails()`
  - `Nurse::registrationApplications(): HasMany`
  - `User::handlesApplications(): bool`: `isTpcRole()` atau `unit_apc`
  - `RegistrationAccess`: `canViewModule(?User $user, ?string $kind = null): bool`, `applications(Builder $query, ?User $user): Builder`, `canView(?User $user, RegistrationApplication $application): bool`, `canOpenFiles(…): bool`, `canSeeReason(…): bool` (sebab RON), `isApplicant(…): bool`, `canReview(…): bool`, `canDecide(…): bool`, `pendingCount(?User $user, string $kind): int`
  - Factory: `RegistrationApplication::factory()` (draf NA), `->ron()`, `->withStatus(string $status)`; `User::factory()->nurseUser(Nurse $nurse)`, `->matron(Ward $ward)`, `->hr(?Facility $facility = null)`, `->unitApc()`

- [ ] **Step 1:** Tulis ujian akses dengan satu permohonan NA dan satu NR berstatus `menunggu_semakan` bagi jururawat di wad W, fasiliti F.

| Pengguna | Nampak NA | Nampak NR | Fail NA | Semak NA | Semak NR |
|---|---|---|---|---|---|
| Pemohon (jururawat) | ya | ya | ya | tidak | tidak |
| Matron wad W | ya | tidak | ya | ya | tidak |
| Matron wad lain | tidak | tidak | tidak | tidak | tidak |
| HR fasiliti F | ya | tidak | ya | ya | tidak |
| HR negeri lain | tidak | tidak | tidak | tidak | tidak |
| Unit APC | ya | ya | ya | tidak | ya |
| Pendaftar | ya | ya | ya | tidak | tidak |
| Admin | ya | ya | tidak | tidak | tidak |
| Juruaudit kebangsaan | ya | ya | tidak | tidak | tidak |
| Juruaudit negeri, Fasiliti, Unit TPC | tidak | tidak | tidak | tidak | tidak |

Tambah: `test_staff_cannot_review_or_decide_their_own_application` (Matron wad W, HR dan Pendaftar dengan `nurse_id` pemohon: `canReview` dan `canDecide` false, `isApplicant` true); `test_drafts_are_visible_to_the_applicant_only`; `test_a_moved_nurse_is_reviewed_by_the_new_matron` (tukar `ward_id`; Matron baharu nampak, Matron lama tidak); `test_inactive_accounts_see_nothing`; `test_migration_creates_the_unit_apc_role`.

- [ ] **Step 2:** `php artisan test --compact tests/Feature/RegistrationAccessTest.php`. Dijangka: gagal, model tiada.
- [ ] **Step 3:** Laksanakan. Skop Matron dan HR memakai `whereHas('nurse', fn ($nurse) => AccessScope::nurses($nurse, $user))`, digabung (OR) dengan permohonan sendiri mengikut `nurse_id`. `pendingCount`: penyemak mengira `menunggu_semakan` yang boleh disemaknya; Pendaftar mengira `menunggu_kelulusan`; pemohon mengira `tidak_lengkap` dan `menunggu_bayaran`.
- [ ] **Step 4:** Jalankan semula. Dijangka: lulus.
- [ ] **Step 5:** Commit: `feat: add registration applications with their access rules`

---

### Task 6: Peraturan APC

**Files:**
- Create: `app/Support/Registration/{ApplicationKind,ApcKind,ApcYears,CpdPoints}.php`
- Modify: `config/spmjm.php` (`'registration' => ['charge_kkm_apc_fee' => (bool) env('APC_CHARGE_KKM_FEE', false)]`), `.env.example`
- Test: `tests/Feature/RegistrationApcRulesTest.php`

**Interfaces:**
- Consumes: `NurseLicense::coversYear()`, factory Task 2 dan 5
- Produces:

```php
abstract class ApplicationKind
{
    public static function for(string $code): self;                    // 'NA' | 'NR'
    /** @return array<string, string> kod langkah BRS => label */
    abstract public function steps(): array;
    /** $stage: submit|correct|review|bill|pay|decide|replace|issue */
    abstract public function step(string $stage): string;
    abstract public function licenseCode(): string;                    // 'APC' | 'RON'
    /** Sebab tidak boleh memohon. $current diisi apabila permohonan itu sendiri disemak semula. */
    abstract public function block(Nurse $nurse, ?RegistrationApplication $current = null): ?string;
    /** @return array<string, mixed> lajur dan form_data bagi draf baharu */
    abstract public function defaults(Nurse $nurse): array;
    /** @return array<string, mixed> category dan salinan data jururawat, dikira semula setiap simpan */
    abstract public function snapshot(RegistrationApplication $application): array;
    /** @return list<string> kunci form_data yang dibenarkan */
    abstract public function fields(): array;
    /** @return array<string, list<mixed>> */
    abstract public function rules(RegistrationApplication $application): array;
    /** @return array<string, array{label: string, isRequired: bool}> */
    abstract public function attachments(RegistrationApplication $application): array;
    /** @return array<string, string> pengakuan yang mesti ditanda oleh penyemak */
    abstract public function reviewChecks(RegistrationApplication $application): array;
    /** @return array{0: string, 1: int}|null penerangan dan amaun sen */
    abstract public function fee(RegistrationApplication $application): ?array;
    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    abstract public function period(RegistrationApplication $application, CarbonInterface $approvedOn): array;
    /** Syarat yang dikongsi: tatatertib, TPC, No. LJM, permohonan lain. */
    protected function commonBlock(Nurse $nurse, ?RegistrationApplication $current): ?string;
}
```

  - `ApcYears::available(Nurse $nurse): list<int>`; `ApcYears::category(Nurse $nurse, int $year, ?int $declaredYear = null): string`; pemalar `FIRST 'pertama'`, `RENEWAL 'pembaharuan'`, `FROM_RON 'pemegang_ron'`, `LAPSED 'tidak_aktif'`, `NEW_EMPLOYER 'tukar_majikan'`, `LABELS`
  - `CpdPoints::REQUIRED = 20`; `CpdPoints::window(int $year): array{0: CarbonImmutable, 1: CarbonImmutable}`; `CpdPoints::recorded(Nurse $nurse, int $year): int` (hanya status `sah`); `CpdPoints::isRequired(RegistrationApplication $application): bool`; `CpdPoints::total(RegistrationApplication $application): int` (dalam sistem campur `form_data.mata_tambahan`)
  - `form_data` NA: `alamat_surat`, `telefon`, `emel`, `jawatan`, `no_apc_terakhir`, `tahun_apc_terakhir`, `mata_tambahan`, `pernah_tatatertib` (`ya`/`tidak`), `butiran_tatatertib`
  - Lampiran NA: `surat_majikan`, `perakuan_pendaftaran`, `surat_lantikan_spa`, `cpd_lb`, `apc_terakhir`, `lain`

- [ ] **Step 1:** Tulis ujian yang gagal dengan data provider. Jururawat didaftarkan 2015 kecuali dinyatakan.

Tahun yang boleh dimohon (`ApcYears::available`):

| Hari ini | Rekod | Dijangka |
|---|---|---|
| 2027-08-02 | tiada | `[2027]` |
| 2027-02-28 | APC 2027 | `[]` |
| 2027-03-01 | APC 2027 | `[2028]` |
| 2027-08-02 | APC 2027 dan 2028 | `[]` |
| 2027-08-02 | APC 2027 untuk fasiliti lain | `[2027, 2028]` |
| 2027-08-02 | APC 2027 dibatalkan | `[2027]` |

Kategori (`ApcYears::category`):

| Rekod | Tahun | Tahun terakhir diisi | Dijangka |
|---|---|---|---|
| tiada | 2027 | – | `pertama` |
| tiada | 2027 | 2026 | `pembaharuan` |
| tiada | 2027 | 2021 | `tidak_aktif` |
| APC 2027 | 2028 | – | `pembaharuan` |
| APC 2024 | 2027 | – | `tidak_aktif` |
| RON 2025–2027 | 2027 | – | `pemegang_ron` |
| RON 2026 | 2027 | – | `pemegang_ron` |
| APC 2026 dan RON 2027 | 2027 | – | `pemegang_ron` |
| APC 2027 untuk fasiliti lain | 2027 | – | `tukar_majikan` |

Yuran (`ApcKind::fee`), permohonan APC 2028:

| Keadaan | Dijangka |
|---|---|
| Pembaharuan, dihantar 2027-09-30 23:59 | `null` |
| Pembaharuan, dihantar 2027-10-01 00:00 | `['Denda lewat pembaharuan APC', 1000]` |
| Pembaharuan lewat, APC 2027 dikeluarkan 2027-11-03 | `null` |
| Pemegang RON, dihantar 2027-10-01 | `null` |
| Yuran KKM dihidupkan, JB, tepat masa | `['Yuran APC', 1000]` |
| Yuran KKM dihidupkan, JM, lewat | `['Yuran APC dan denda lewat', 1500]` |

CPD: `window(2028)` ialah 2026-09-01 hingga 2027-08-31. Rekod 12 mata pada 2026-09-01, 5 pada 2027-08-31, 9 pada 2026-08-31 dan 9 berstatus `luput` pada 2027-01-10 memberikan `recorded` 17. Dengan `mata_tambahan` 3, `total` ialah 20. `isRequired` false apabila `registration_date` 2026-09-01, true apabila 2026-08-31.

Sekatan (`ApcKind::block`), mesej tepat:

| Keadaan | Mesej |
|---|---|
| `disciplinary_flag`, atau status `tatatertib`/`digantung`/`disenarai_hitam` | `Permohonan tidak dibenarkan kerana terdapat tindakan tatatertib. Hubungi Unit APC.` |
| `requires_tpc` | `Jururawat warga asing menggunakan TPC, bukan APC atau RON.` |
| Tiada `ljm_no` | `No. Pendaftaran LJM belum ada dalam profil anda. Minta HR kemas kini.` |
| Permohonan NR sedang berjalan | `Anda masih ada permohonan PA-NR-2027-0001 yang sedang diproses.` |
| Status `tidak_aktif` | `Permohonan APC hanya untuk jururawat yang masih berkhidmat. Mohon RON jika anda tidak lagi bekerja sebagai jururawat.` |
| Tiada fasiliti | `Fasiliti anda belum direkod. Minta HR kemas kini.` |
| APC 2027 pada 2027-02-28 | `APC 2027 anda masih sah. Permohonan APC 2028 dibuka pada 1 Mac 2027.` |
| APC 2027 dan 2028 | `APC 2028 anda sudah diluluskan.` |

Lampiran wajib mengikut jadual kategori dalam spec; `apc_terakhir` wajib hanya jika tiada rekod APC tahun sebelumnya; `cpd_lb` wajib hanya jika `CpdPoints::isRequired`. Tempoh: APC 2028 diluluskan 2027-10-05 → 2028-01-01 hingga 2028-12-31; diluluskan 2028-01-09 → 2028-01-09 hingga 2028-12-31.

- [ ] **Step 2:** `php artisan test --compact tests/Feature/RegistrationApcRulesTest.php`. Dijangka: gagal.
- [ ] **Step 3:** Laksanakan. Susunan kategori: tukar majikan, RON meliputi tahun itu, APC atau tahun diisi = tahun sebelumnya, RON tahun sebelumnya, mana-mana rekod atau tahun diisi, kali pertama. Semua mengabaikan lesen dibatalkan. Kategori jururawat lalai (`apc_type_id`) datang daripada skim gred (`JURURAWAT`/`JURURAWAT_KONTRAK` → JB, `JURURAWAT_MASYARAKAT` → JM, `PENOLONG_JURURAWAT` → PJ, `BIDAN_TERLATIH` → BD), kemudian APC terakhir, kemudian kosong. Apabila `$current->submitted_at` diisi, `block()` melangkau semakan tahun.
- [ ] **Step 4:** Peraturan borang: semua medan wajib kecuali `no_apc_terakhir`/`tahun_apc_terakhir` (kedua-duanya atau tiada; tahun 1950 hingga tahun dimohon − 1), `mata_tambahan` (0–100) dan `butiran_tatatertib` (wajib jika `ya`). `year` mesti dalam `available()` sehingga penghantaran pertama. Jika CPD diperlukan dan jumlah < 20, ralat pada `form_data.mata_tambahan`: `Mata CPD anda 17 daripada 20 bagi 01/09/2026 hingga 31/08/2027. Hadiri kursus CPD dahulu, atau isi mata yang belum direkod.`
- [ ] **Step 5:** Jalankan semula. Dijangka: lulus. Commit: `feat: add the APC application rules`

---

### Task 7: Peraturan RON

**Files:**
- Create: `app/Support/Registration/RonKind.php`
- Test: `tests/Feature/RegistrationRonRulesTest.php`

**Interfaces:**
- Consumes: `ApplicationKind`
- Produces: `RonKind` (`'NR'`); `RonKind::REASONS`, `RonKind::MAX_YEARS = 3`; kategori `baharu`/`pembaharuan`; `form_data`: `alamat_surat`, `telefon`, `emel`, `sebab`, `butiran_sebab`, `pernah_tatatertib`, `butiran_tatatertib`

- [ ] **Step 1:** Tulis ujian yang gagal.

| Hari ini | Keadaan | `block()` |
|---|---|---|
| 2027-01-01, 2027-09-30 23:59 | Pesara (`bersara_wajib`), tiada RON | `null` |
| 2027-10-01 | Tiada RON | `Permohonan RON dibuka dari 1 Januari hingga 30 September.` |
| 2027-10-05 | Pembetulan, `submitted_at` 2027-09-29 | `null` |
| 2027-05-01 | RON 2027–2029 | `RON anda sah hingga 31/12/2029. Permohonan berikutnya dibuka pada 1 Januari 2030.` |
| 2027-05-01 | `disciplinary_flag` | mesej tatatertib dalam Task 6 |

Yuran: JB 3 tahun → `['Yuran RON 3 tahun', 7500]`; JB 1 → `['Yuran RON 1 tahun', 2500]`; JM, PJ dan BD 2 tahun → `['Yuran RON 2 tahun', 2000]`. `years` 0 dan 4 ditolak.

Tempoh: 3 tahun diluluskan 2027-04-12 → 2027-04-12 hingga 2029-12-31.

Lampiran wajib selain `perakuan_pendaftaran`:

| Sebab | RON pertama | Pembaharuan RON |
|---|---|---|
| `belajar_luar_negara` | `surat_tawaran_universiti` | – |
| `cuti_sakit` | `surat_cuti_sakit` | – |
| `pesara` | `surat_pencen` | – |
| `kerja_luar_negara`, `kerja_bidang_lain`, `tidak_bekerja`, `lain_lain` | `surat_peletakan_jawatan` jika ada APC tahun semasa atau tahun lepas | – |

`butiran_sebab` wajib untuk semua sebab kecuali `pesara` dan `tidak_bekerja`.

- [ ] **Step 2:** Jalankan `RegistrationRonRulesTest`. Dijangka: gagal.
- [ ] **Step 3:** Laksanakan. `year` ialah tahun semasa semasa penghantaran pertama. Label butiran mengikut sebab: Negara, Negara, Bidang kerja, Penyakit, Nyatakan.
- [ ] **Step 4:** Jalankan semula. Dijangka: lulus. Commit: `feat: add the RON application rules`

---

### Task 8: Aliran dari draf ke semakan

**Files:**
- Create: `app/Support/Registration/{RegistrationSubmission,RegistrationWorkflow}.php`
- Modify: `database/factories/RegistrationApplicationFactory.php` (keadaan `ready()`: semua medan dan lampiran wajib, dengan fail PDF pada disk palsu)
- Test: `tests/Feature/RegistrationReviewTest.php`

**Interfaces:**
- Consumes: `ApplicationKind`, `RegistrationAccess`, `Transition`, `RunningNumber`, `AttachmentPaths`, `PaymentLedger::open()`
- Produces:
  - `RegistrationSubmission::validate(RegistrationApplication $application): void`
  - `RegistrationWorkflow::start(User $user, string $kind): RegistrationApplication`
  - `canEdit`, `canDelete`, `canWithdraw(?User $user, RegistrationApplication $application): bool`
  - `saveDraft(User $user, RegistrationApplication $application, array $data): void`; `deleteDraft`, `submit`, `withdraw(User $user, RegistrationApplication $application): void`
  - `returnForCorrection(User $user, RegistrationApplication $application, string $reason): void`
  - `confirm(User $user, RegistrationApplication $application, array $checks): void`
  - `lockedFields(RegistrationApplication $application): list<string>`: `['year', 'years', 'apc_type_id']` selepas bayaran, kosong sebelumnya

- [ ] **Step 1:** Tulis ujian yang gagal.

```php
public function test_a_free_renewal_goes_from_draft_to_the_registrar(): void
{
    $this->travelTo('2027-08-02 09:00');
    $application = $this->readyRenewal(year: 2028);

    RegistrationWorkflow::submit($this->applicant, $application);
    $this->assertSame(['menunggu_semakan', 'PA-NA-2027-0001', 'pembaharuan'], [$application->status, $application->reference_no, $application->category]);

    RegistrationWorkflow::confirm($this->matron, $application, ['perkhidmatan' => true, 'cpd' => true, 'dokumen' => true]);
    $this->assertSame('menunggu_kelulusan', $application->status);
    $this->assertSame(0, $application->payments()->count());
    $this->assertSame(['01', '05'], $application->events()->orderBy('id')->pluck('step')->all());
}

public function test_a_late_renewal_gets_one_bill_with_the_fine(): void
{
    $this->travelTo('2027-10-01 09:00');
    $application = $this->readyRenewal(year: 2028);
    RegistrationWorkflow::submit($this->applicant, $application);
    RegistrationWorkflow::confirm($this->matron, $application, ['perkhidmatan' => true, 'cpd' => true, 'dokumen' => true]);

    $this->assertSame('menunggu_bayaran', $application->status);
    $this->assertSame(['APC', 1000], [$application->payments()->sole()->code, $application->payments()->sole()->amount_sen]);
}
```

Tambah:
- `test_start_opens_the_existing_draft_of_the_same_kind`
- `test_a_second_running_application_is_refused` (NR berjalan, hantar NA: ralat `kelayakan`)
- `test_submission_lists_every_missing_field_and_attachment`
- `test_too_few_cpd_points_cannot_be_submitted`
- `test_attachments_must_belong_to_the_application` (laluan permohonan lain ditolak)
- `test_returned_application_is_corrected_without_moving_the_first_submission_date` (hantar 2027-09-29, pulang, hantar semula 2027-10-04: `submitted_at` kekal 29 September, tiada denda, langkah `01, 05, 06`)
- `test_confirming_needs_every_check`
- `test_two_reviewers_cannot_both_confirm` (salinan model kedua yang lapuk: `ValidationException`, satu bil sahaja)
- `test_a_nurse_who_changed_facility_must_update_the_form_first` (tukar `facility_id` jururawat; `confirm` oleh HR negara gagal dengan `Fasiliti jururawat telah berubah. Pulangkan permohonan untuk dikemas kini.`)
- `test_applicant_may_withdraw_until_payment` (boleh: `menunggu_semakan`, `tidak_lengkap`, `menunggu_bayaran`; tidak: sudah dibayar)
- `test_deleting_a_draft_removes_its_files`

- [ ] **Step 2:** `php artisan test --compact tests/Feature/RegistrationReviewTest.php`. Dijangka: gagal.
- [ ] **Step 3:** Laksanakan. `start` dan `submit` mengunci baris jururawat (`Nurse::query()->lockForUpdate()`) supaya dua permohonan tidak boleh berjalan serentak. No. rujukan: `RunningNumber::next('registration_applications', 'reference_no', "PA-{$kind}-{$tahunSemasa}-")` dalam `Cache::lock('pendaftaran-hantar', 10)`. `saveDraft` menerima `year`, `years`, `apc_type_id`, `form_data`, `attachments`, `attachment_names`, `declaration_accepted`, membuang `lockedFields()`, kemudian menulis `snapshot()`. `confirm` menyimpan `review_data` (pengakuan, dan `mata_cpd` jika CPD diperlukan), `reviewed_by`, `reviewed_at`; terus ke `menunggu_kelulusan` jika tiada yuran atau sudah dibayar.
- [ ] **Step 4:** Jalankan semula. Dijangka: lulus. Commit: `feat: add the registration workflow up to review`

---

### Task 9: Bayaran, kelulusan dan dokumen

**Files:**
- Create: `app/Support/Registration/{LicenseIssuer,LicenseNumber,ApcCertificate,RonLetter}.php`; `resources/views/reports/{apc-certificate,ron-letter}.blade.php`
- Modify: `RegistrationWorkflow`, `ApplicationKind` (tambah `abstract public function render(RegistrationApplication $application, ?NurseLicense $license): string`), `ApcKind`, `RonKind`, `app/Models/NurseLicense.php`, `app/Support/{RecordNurseDeath,RecordNurseSeparation}.php`
- Test: `tests/Feature/RegistrationApprovalTest.php`, `RegistrationDocumentTest.php`

**Interfaces:**
- Produces:
  - `RegistrationWorkflow::duePayment(RegistrationApplication $application): ?Payment`, `canPay`, `confirmPayment(User $user, RegistrationApplication $application, string $channel): void`, `failPayment(User $user, RegistrationApplication $application): void`
  - `canApprove`, `approve(User $user, RegistrationApplication $application): void`, `sendBack(…, string $reason): void`, `reject(…, string $reason): void`
  - `closeRunning(Nurse $nurse, ?string $kind, string $reason): void`
  - `LicenseIssuer::issue(RegistrationApplication $application, User $registrar): NurseLicense`
  - `LicenseNumber::next(string $code, int $year): string`: APC `1/2028` (nombor pertama daripada `config('spmjm.registration.first_apc_number')`, env `APC_FIRST_NUMBER`, lalai 1), RON `RON-2027-0001`
  - `ApcCertificate::data()`/`render()` dan `RonLetter::data()`/`render()` `(RegistrationApplication $application, ?NurseLicense $license)`; tanpa lesen, dokumen ialah draf bercop "DRAF" tanpa kod QR
  - `NurseLicense::validity(): string` (`sah`, `belum_bermula`, `tamat`, `digantung`, `dibatalkan`), `verificationUrl(): string`

- [ ] **Step 1:** Tulis ujian yang gagal.

```php
public function test_approval_issues_next_years_apc_and_keeps_the_current_one(): void
{
    $this->travelTo('2027-08-02 09:00');
    $application = $this->awaitingApproval($this->nurse, year: 2028);
    RegistrationWorkflow::approve($this->registrar, $application);

    $license = $application->license()->sole();
    $this->assertSame('selesai', $application->status);
    $this->assertSame(['1/2028', '2028-01-01', '2028-12-31', 'aktif'], [$license->license_no, $license->starts_at->toDateString(), $license->expires_at->toDateString(), $license->status]);
    // awaitingApproval() menyediakan 22 mata CPD dan APC 2027 yang masih sah.
    $this->assertSame([2028, $this->nurse->facility->name, 22], [$license->year, $license->practice_place, $license->cpd_points]);
    Storage::disk('local')->assertExists($license->document_path);
    $this->assertSame('aktif', $this->nurse->licenses()->where('year', 2027)->sole()->status);
    $this->assertTrue($this->nurse->fresh()->canPractice());
}

public function test_ron_approval_cancels_every_apc_still_in_force(): void
{
    $this->travelTo('2027-04-12 09:00');
    $application = $this->awaitingRonApproval($this->nurse, years: 3);
    RegistrationWorkflow::approve($this->registrar, $application);

    $apc = $this->nurse->licenses()->where('year', 2027)->whereRelation('licenseType', 'code', 'APC')->sole();
    $this->assertSame(['dibatalkan', '2027-04-12', 'Digantikan oleh RON-2027-0001'], [$apc->status, $apc->cancelled_on->toDateString(), $apc->cancelled_reason]);
    $this->assertFalse($this->nurse->fresh()->canPractice());
}
```

Tambah:
- `test_apc_approval_cancels_a_running_ron` dan `test_new_employer_apc_cancels_the_same_years_apc`
- `test_nothing_is_cancelled_before_approval` (status lesen lama selepas hantar, semak dan tolak kekal `aktif`)
- `test_approval_in_january_starts_that_day` (APC 2028 diluluskan 2028-01-09: bermula 2028-01-09); `test_an_ended_year_cannot_be_approved` (APC 2027, 2028-01-02: `Tahun yang dimohon telah tamat. Tolak permohonan ini.`)
- `test_two_registrars_issue_one_licence` dan `test_paying_twice_gives_one_receipt`
- `test_registrar_cannot_approve_their_own_application` (403)
- `test_a_disciplinary_case_opened_after_submission_stops_approval` (mesej tatatertib; `reject` masih boleh)
- `test_sent_back_after_payment_is_not_charged_again` (RON 2 tahun dibayar, dipulangkan, `years` cuba ditukar ke 3: kekal 2, satu bil, selepas `confirm` terus ke `menunggu_kelulusan`)
- `test_failed_file_write_issues_nothing` (disk gagal: tiada lesen, RON lama kekal, status kekal; ikut cara `TpcCertificateApprovalTest`)
- `test_death_closes_everything_and_separation_closes_the_apc_only`
- `test_apc_numbers_run_per_year_from_the_configured_first_number` (125991 → `125991/2028`, `125992/2028`; 2029 bermula semula dari 1 kerana tetapan itu hanya untuk tahun `APC_FIRST_NUMBER_YEAR`)
- `RegistrationDocumentTest`: `data()` sijil mengandungi No. KP, No. LJM, kategori, `31hb Disember 2028`, tarikh mula 01/01/2028, No. resit dan amaun hanya jika ada bayaran; draf tiada kod QR; `render()` bermula dengan `%PDF`; nama 90 aksara masih satu halaman

- [ ] **Step 2:** Jalankan kedua-dua fail ujian. Dijangka: gagal.
- [ ] **Step 3:** Laksanakan. `approve` memegang `Cache::lock('pendaftaran-nombor', 30)->block(10, …)` sebelum transaksi, menyemak semula `commonBlock`, kemudian `LicenseIssuer::issue()`: batalkan lesen lama, cipta lesen, simpan PDF melalui `StoredPdf::put("{$application->storageDirectory()}/dokumen.pdf", …)`. Selepas itu `refreshCompleteness()`. `sendBack` membawa ke `tidak_lengkap`.
- [ ] **Step 4:** Sijil APC mengikut contoh sebenar: "JADUAL KEEMPAT", "PERATURAN-PERATURAN PENDAFTARAN JURURAWAT 1985", "(Peraturan 8)", "PERAKUAN PENGAMALAN JURURAWAT TAHUNAN", "Ini adalah untuk memperakui bahawa … telah didaftarkan sebagai seorang … dalam bahagian am bagi … Daftar Jururawat yang disenggara oleh Lembaga Jururawat Malaysia dan yang Nombor Pendaftarannya ialah … adalah dengan ini diberi kuasa untuk menjalankan amalan kejururawatan di Malaysia. Tarikh habis tempoh perakuan ini ialah 31hb Disember …". Surat RON mengikut `reports/tpc-certificate-letter.blade.php` (Jata Negara, DejaVu Sans). Kaki dokumen: "Dokumen ini dijana oleh komputer. Tandatangan tidak diperlukan." Teks badan RON: "Dengan ini dimaklumkan bahawa nama jururawat berikut dikekalkan dalam Daftar Jururawat bagi tempoh yang dinyatakan. Pemegang RON tidak dibenarkan mengamalkan kejururawatan di Malaysia tanpa APC yang sah."
- [ ] **Step 5:** `RecordNurseDeath` memanggil `closeRunning($nurse, null, 'Jururawat telah direkod meninggal dunia.')`; `RecordNurseSeparation` memanggil `closeRunning($nurse, 'NA', 'Jururawat telah berpisah daripada perkhidmatan.')`.
- [ ] **Step 6:** Jalankan dua fail ujian itu serta `MeninggalDuniaTest`, `NurseSeparationTest` dan `LicenseRulesTest`. Dijangka: lulus. Commit: `feat: approve registration applications and issue APC and RON`

---

### Task 10: Muat turun dan halaman pengesahan

**Files:**
- Create: `app/Http/Controllers/{RegistrationFileController,ApcVerificationController}.php`; `resources/views/public/apc-verification.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/RegistrationFileTest.php`, `ApcVerificationTest.php`

**Interfaces:**
- Produces: laluan `registration.attachment` (`/pendaftaran/{application}/lampiran/{kind}/{index}`), `registration.payment` (`/pendaftaran/{application}/bayaran/{payment}`), `registration.document` (`/pendaftaran/{application}/dokumen`) dalam kumpulan `auth`; laluan awam `apc.verify` (`/sahkan-apc/{token}`, `throttle:60,1`)

- [ ] **Step 1:** Tulis ujian yang gagal. Matriks muat turun bagi permohonan NA yang selesai: pemohon, Matron wad, HR fasiliti, Unit APC dan Pendaftar mendapat 200 untuk lampiran dan dokumen; Admin dan juruaudit kebangsaan 403 untuk kedua-duanya tetapi 200 untuk resit; Matron wad lain dan Fasiliti 403 untuk semua. Resit permohonan lain memberi 404. Draf dokumen (`menunggu_kelulusan`) hanya untuk Pendaftar. Dokumen lesen yang dibatalkan: 403 untuk pemohon.
- [ ] **Step 2:** Ujian awam: `sah` → "SAH / VALID"; `belum_bermula` → "BELUM BERMULA / NOT YET VALID"; `tamat` → "TAMAT / EXPIRED"; `digantung` → "DIGANTUNG / SUSPENDED"; `dibatalkan` → "DIBATALKAN / CANCELLED"; token salah → 404. Setiap satu: No. KP dan sebab pembatalan tidak muncul, pengepala `X-Robots-Tag: noindex, nofollow`. Token hanya dipadankan dengan lesen jenis APC.
- [ ] **Step 3:** Laksanakan mengikut `TpcCertificateFileController` dan `TpcVerificationController`. Jalankan kedua-dua ujian. Dijangka: lulus.
- [ ] **Step 4:** Commit: `feat: serve registration files and verify APC certificates`

---

### Task 11: Skrin butiran, tindakan dan bayaran

**Files:**
- Create: `app/Filament/Resources/RegistrationApplications/RegistrationApplicationResource.php`, `Pages/ViewRegistrationApplication.php`, `Pages/PayRegistrationApplication.php`; `app/Support/Registration/RegistrationPresenter.php`; `resources/views/filament/registration/{application,form,attachments,payments,review}.blade.php`
- Test: `tests/Feature/RegistrationViewTest.php`

**Interfaces:**
- Consumes: semua kaedah `RegistrationWorkflow` dan `RegistrationAccess`; `RunsWorkflowSteps`; paparan `filament.tpc._steps`, `_facts` dan `payment-simulation`
- Produces: `RegistrationApplicationResource` (slug `permohonan-pendaftaran`, `listUrl(string $kind): string`, halaman `index`, `view`, `edit`, `bayar`); tindakan `sahkan`, `pulangkan`, `luluskan`, `tolak`, `bayar`, `tarikBalik`, `dokumen`

- [ ] **Step 1:** Tulis ujian yang gagal:
  - butang yang kelihatan bagi setiap peranan dan status (pemohon: `tarikBalik`, `bayar`; Matron dan Unit APC: `sahkan`, `pulangkan`; Pendaftar: `luluskan`, `pulangkan`, `tolak`; Admin: tiada)
  - `sahkan` tanpa semua pengakuan menunjukkan ralat borang
  - `pulangkan` dan `tolak` memerlukan alasan
  - pemohon nampak sebab pemulangan; Admin tidak nampak sebab RON; juruaudit nampak No. KP bertopeng
  - Matron nampak pecahan CPD: "17 mata dalam sistem + 3 mata diisi pemohon"
  - bil dan amaran "Bayaran tidak akan dikembalikan jika permohonan ditolak." kelihatan sebelum bayaran
  - halaman bayaran: gagal kemudian berjaya memberi satu resit; 404 apabila simulasi dimatikan; "Pembayaran dalam talian belum tersedia" pada butiran
  - amaran "APC anda akan dibatalkan apabila RON diluluskan. Anda tidak boleh mengamal selepas itu." untuk RON jika ada APC sah
- [ ] **Step 2:** Jalankan `RegistrationViewTest`. Dijangka: gagal.
- [ ] **Step 3:** Laksanakan mengikut `ViewTpcCertificateApplication`, `PayTpcCertificateApplication` dan `CertificatePresenter`. Tab: Borang, Lampiran, Bayaran, Semakan, Sejarah. Halaman `index` dan `edit` didaftarkan dalam Task 12.
- [ ] **Step 4:** Jalankan semula. Dijangka: lulus. Commit: `feat: add the registration application page`

---

### Task 12: Senarai, borang, menu dan dashboard

**Files:**
- Create: `Pages/{ListRegistrationApplications,EditRegistrationApplication}.php`, `Schemas/RegistrationApplicationForm.php`, `Tables/RegistrationApplicationsTable.php` dalam resource Task 11
- Modify: `config/spmjm.php`, `app/Support/{SpmjmMenu,NavigationBadges}.php`, `app/Filament/Resources/NurseLicenses/NurseLicenseResource.php`, `app/Filament/Pages/DashboardSistem.php`, `resources/views/filament/pages/dashboard-sistem.blade.php`, `tests/Feature/TpcRoleAccessTest.php`
- Test: `tests/Feature/RegistrationScreensTest.php`

**Interfaces:**
- Produces: menu `permohonan-apc` ("Permohonan APC", skrin `daftar-na`), `permohonan-ron` ("Permohonan RON", skrin `daftar-nr`), `rekod-lesen` ("Rekod APC, RON & TPC", skrin `nurse-licenses`); `NavigationBadges::pendingRegistrationApplications(string $kind, ?User $user = null): ?string`

- [ ] **Step 1:** Tulis ujian yang gagal:
  - Jururawat, Matron dengan `nurse_id`, dan pesara nampak "Permohonan APC" dan "Permohonan RON" serta butang "Permohonan baharu"; Matron tanpa `nurse_id` hanya nampak APC tanpa butang itu; Fasiliti dan Unit TPC tidak nampak kedua-duanya
  - butang dinyahaktifkan dan sebab `block()` dipaparkan sebagai teks di atas senarai, contohnya mesej tatatertib untuk N004
  - memilih tahun atau mengisi `tahun_apc_terakhir` menukar lampiran yang diminta tanpa muat semula
  - jika tiada rekod APC tahun semasa, medan tahun memaparkan "Jika APC 2027 anda belum ada dalam rekod, minta HR rekodkannya dahulu."
  - jika CPD diperlukan, borang memaparkan mata dalam sistem dan tempohnya
  - simpan draf separuh siap, kemudian hantar; medan yang kurang ditanda merah dan isian tidak hilang
  - selepas bayaran, `year`, `years` dan `apc_type_id` dinyahaktifkan
  - lampiran disimpan dalam `pendaftaran/{id}` pada disk `local`
  - lencana menu dan "Perlu Tindakan Anda" pada dashboard mengira tugas Unit APC, Pendaftar, Matron dan HR
- [ ] **Step 2:** Kemas kini `TpcRoleAccessTest`: Pendaftar turut membuka `RegistrationApplicationResource`; Fasiliti dan Unit TPC tidak. Jalankan `RegistrationScreensTest` dan `TpcRoleAccessTest`. Dijangka: gagal.
- [ ] **Step 3:** Laksanakan mengikut halaman TPC yang sepadan. Dashboard memakai `handlesApplications()` untuk akses, dan `getPendingTasks()` menggabungkan tugas TPC dan pendaftaran bagi mana-mana peranan yang ada tugas.
- [ ] **Step 4:** Jalankan `RegistrationScreensTest`, `TpcRoleAccessTest`, `SpmjmShellTest`, `NavigationBadgeTest`, `TitleCaseLabelsTest`. Dijangka: lulus. Commit: `feat: add the registration lists, forms and menu`

---

### Task 13: Notifikasi

**Files:**
- Create: `app/Support/Registration/RegistrationNotifier.php`
- Modify: `RegistrationWorkflow`
- Test: `tests/Feature/RegistrationNotifierTest.php`

**Interfaces:**
- Produces: `RegistrationNotifier::{readyForReview,returned,feeDue,readyForApproval,approved,rejected,closed}(RegistrationApplication $application, …)`

- [ ] **Step 1:** Tulis ujian yang gagal:

| Peristiwa | Penerima | Tajuk |
|---|---|---|
| Hantar NA | Matron wad; jika tiada, HR yang skop fasilitinya merangkumi fasiliti jururawat | Permohonan APC untuk disahkan |
| Hantar NR | Unit APC | Permohonan RON untuk disemak |
| Dipulangkan | Pemohon | Permohonan APC perlu dibetulkan |
| Bil dijana | Pemohon | Permohonan RON lengkap, sila bayar RM75.00 |
| Sedia diluluskan | Pendaftar | Permohonan APC untuk diluluskan |
| Lulus | Pemohon | Permohonan APC diluluskan |
| Ditolak | Pemohon | Permohonan APC ditolak |
| Ditutup oleh sistem | Pemohon | Permohonan APC ditutup |

Tambah: akaun tidak aktif tidak menerima apa-apa; Matron yang memohon untuk diri sendiri tidak menerima "untuk disahkan", HR fasiliti menerimanya; sebab RON tidak muncul dalam mana-mana notifikasi.

- [ ] **Step 2:** Jalankan ujian. Dijangka: gagal. Laksanakan mengikut `CertificateNotifier`, dipanggil selepas `Transition::run` selesai. Jalankan semula bersama `RegistrationReviewTest` dan `RegistrationApprovalTest`. Dijangka: lulus.
- [ ] **Step 3:** Commit: `feat: notify whoever acts next on a registration application`

---

### Task 14: Data demo dan ujian menyeluruh

**Files:**
- Create: `database/seeders/RegistrationSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php` (akaun sentiasa dicipta; permohonan demo hanya dalam `isLocal()`, seperti TPC)
- Test: `tests/Feature/RegistrationJourneyTest.php`, `RegistrationSeederTest.php`

**Interfaces:**
- Produces: akaun `unit.apc@profiling.demo` dan jururawat demo dengan permohonan pada setiap peringkat; selamat dijalankan dua kali

- [ ] **Step 1:** Tulis `RegistrationJourneyTest` melalui skrin Livewire sebenar: (a) pembaharuan APC lewat: hantar, dipulangkan, dibetulkan, disahkan Matron, bayaran gagal kemudian berjaya, dilulus, sijil dimuat turun, halaman awam "BELUM BERMULA", kemudian "SAH" pada 1 Januari; (b) pesara: pemisahan direkod, RON 3 tahun RM75.00, dilulus, APC dibatalkan, HR membatalkan pemisahan, jururawat memohon APC sebagai `pemegang_ron`, RON dibatalkan.
- [ ] **Step 2:** Tulis `RegistrationSeederTest` (setiap status utama wujud; larian kedua tidak menambah rekod). RON demo dibuat dalam `Carbon::withTestNow()` pada tarikh antara Januari dan September supaya seeder berfungsi sepanjang tahun.
- [ ] **Step 3:** Laksanakan seeder. Jalankan kedua-dua ujian. Dijangka: lulus.
- [ ] **Step 4:** Jalankan keseluruhan ujian: `php artisan test --compact`. Dijangka: semua lulus.
- [ ] **Step 5:** `npm run build`, `php artisan migrate:fresh --seed` pada pangkalan data tempatan, kemudian semak setiap skrin baharu dalam pelayar pada lebar 390 px dan 1280 px, mod cerah dan gelap, serta buka kedua-dua PDF. Betulkan apa yang rosak.
- [ ] **Step 6:** Commit: `feat: add demo data and journey tests for APC and RON`
