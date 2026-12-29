<?php

namespace Tests\Feature;

use App\Filament\Pages\ModulBelumDibina;
use App\Filament\Pages\PrototaipTpc;
use App\Models\Facility;
use App\Models\User;
use App\Support\SpmjmMenu;
use App\Support\Tpc\Prototype;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcPrototypeTest extends TestCase
{
    use RefreshDatabase;

    private const LOGS = 'permohonan-logs-tpc';

    private const LJM = 'pendaftaran-ljm';

    protected function setUp(): void
    {
        parent::setUp();
        config(['spmjm.tpc.prototypes' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function modules(): array
    {
        return ['LOGS' => [self::LOGS], 'LJM' => [self::LJM]];
    }

    #[DataProvider('modules')]
    public function test_the_module_stays_unbuilt_when_prototypes_are_off(string $module): void
    {
        config(['spmjm.tpc.prototypes' => false]);
        $this->actingAs($this->userWithRole('admin'));

        $this->get(ModulBelumDibina::getUrl(['modul' => $module]))->assertOk()->assertSee('Belum dibina');
        $this->get(PrototaipTpc::getUrl(['modul' => $module]))->assertNotFound();
        $this->assertSame(ModulBelumDibina::getUrl(['modul' => $module]), $this->menuItem($module)->getUrl());
        $this->assertNull($this->menuItem($module)->getBadge());
    }

    #[DataProvider('modules')]
    public function test_prototypes_never_open_in_production(string $module): void
    {
        $this->actingAs($this->userWithRole('admin'));
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->assertFalse(Prototype::enabled());
        $this->assertTrue(SpmjmMenu::isPlaceholder(SpmjmMenu::findItem($module)));
        $this->assertSame(ModulBelumDibina::getUrl(['modul' => $module]), SpmjmMenu::urlFor(SpmjmMenu::findItem($module)));
        $this->get(PrototaipTpc::getUrl(['modul' => $module]))->assertNotFound();
        $this->get(PrototaipTpc::getUrl(['modul' => $module, 'skrin' => 'borang']))->assertNotFound();
    }

    #[DataProvider('modules')]
    public function test_the_menu_and_dashboard_open_the_prototype_and_label_it(string $module): void
    {
        $this->actingAs($this->userWithRole('admin'));
        $url = PrototaipTpc::getUrl(['modul' => $module]);

        $this->assertSame($url, $this->menuItem($module)->getUrl());
        $this->assertSame('Prototaip', $this->menuItem($module)->getBadge());
        $this->get(ModulBelumDibina::getUrl(['modul' => $module]))->assertRedirect($url);

        $item = collect(SpmjmMenu::dashboardModules(auth()->user()))->pluck('items')->flatten(1)->firstWhere('url', $url);
        $this->assertTrue($item['prototype']);
        $this->assertFalse($item['placeholder']);
        $this->get('/admin')->assertOk()->assertSeeInOrder([$item['label'], 'Prototaip']);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function access(): array
    {
        return [
            'admin LOGS' => ['admin', self::LOGS, true],
            'admin LJM' => ['admin', self::LJM, true],
            'unit_tpc LOGS' => ['unit_tpc', self::LOGS, true],
            'unit_tpc LJM' => ['unit_tpc', self::LJM, true],
            'pendaftar LOGS' => ['pendaftar', self::LOGS, true],
            'pendaftar LJM' => ['pendaftar', self::LJM, true],
            'fasiliti LOGS' => ['fasiliti', self::LOGS, true],
            'fasiliti LJM' => ['fasiliti', self::LJM, false],
            'matron LOGS' => ['matron', self::LOGS, false],
            'matron LJM' => ['matron', self::LJM, false],
            'nurse LOGS' => ['nurse', self::LOGS, false],
            'nurse LJM' => ['nurse', self::LJM, false],
        ];
    }

    #[DataProvider('access')]
    public function test_each_role_opens_only_its_modules(string $role, string $module, bool $isAllowed): void
    {
        $this->actingAs($this->userWithRole($role));

        $this->get(PrototaipTpc::getUrl(['modul' => $module]))->assertStatus($isAllowed ? 200 : 403);
        $this->assertSame($isAllowed, $this->menuItem($module)->isVisible());
    }

    public function test_an_unknown_module_or_screen_is_not_found(): void
    {
        $this->actingAs($this->userWithRole('admin'));

        $this->get('/admin/prototaip-tpc/tiada')->assertNotFound();
        $this->get('/admin/prototaip-tpc/'.self::LOGS.'/tiada')->assertNotFound();
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: list<string>}>
     */
    public static function screens(): array
    {
        return [
            'LOGS senarai' => [self::LOGS, 'senarai', 'Fasiliti', ['Menunggu semakan', 'Tidak lengkap', 'Menunggu pengesahan', 'Selesai', 'Mohon LOGS']],
            'LOGS borang' => [self::LOGS, 'borang', 'Fasiliti', ['Salinan TPC', 'Surat pengesahan majikan', 'Hantar permohonan']],
            'LOGS semakan' => [self::LOGS, 'semakan', 'Unit TPC', ['Rekod Tatatertib', 'dalam tempoh 10 tahun', 'Tidak lengkap', 'Lengkap, sedia surat']],
            'LOGS kemas kini' => [self::LOGS, 'kemas-kini', 'Fasiliti', ['Dipulangkan 10/12/2026', 'Hantar semula']],
            'LOGS draf surat' => [self::LOGS, 'draf-surat', 'Unit TPC', ['LETTER OF GOOD STANDING', 'DRAF', 'Hantar kepada Pendaftar']],
            'LOGS pengesahan' => [self::LOGS, 'pengesahan', 'Pendaftar', ['LETTER OF GOOD STANDING', 'Kembalikan', 'Sahkan surat']],
            'LOGS selesai' => [self::LOGS, 'selesai', 'Fasiliti', ['Surat LOGS telah disahkan', 'Lihat surat LOGS']],
            'LOGS surat' => [self::LOGS, 'surat', 'Fasiliti', ['LETTER OF GOOD STANDING', 'CONTOH']],
            'LJM borang' => [self::LJM, 'borang', 'Pemohon MTO', ['Transkrip latihan', 'tidak pernah melakukan sebarang kesalahan termasuk penipuan', 'dikenakan tindakan undang-undang', 'Perakuan Pengenalan', 'Hantar permohonan']],
            'LJM senarai' => [self::LJM, 'senarai', 'Unit TPC', ['Menunggu semakan', 'Tidak lengkap', 'Menunggu bayaran RM30', 'Gagal peperiksaan', 'Selesai']],
            'LJM semakan' => [self::LJM, 'semakan', 'Unit TPC', ['Kedua-dua pengakuan ditanda', 'Tarikh VOR Diterima', 'Tarikh VOT Diterima', 'Tidak lengkap', 'Lengkap']],
            'LJM kemas kini' => [self::LJM, 'kemas-kini', 'Pemohon MTO', ['Dipulangkan 08/12/2026', 'Hantar semula']],
            'LJM bayar peperiksaan' => [self::LJM, 'bayar-peperiksaan', 'Pemohon MTO', ['SIMULASI', 'RM30.00']],
            'LJM lulus' => [self::LJM, 'keputusan-lulus', 'Pemohon MTO', ['Lulus peperiksaan', 'Teruskan ke bayaran RM25.00']],
            'LJM gagal' => [self::LJM, 'keputusan-gagal', 'Pemohon MTO', ['Gagal peperiksaan', 'maksimum 3 kali', 'Bayar untuk mengulang']],
            'LJM bayar pendaftaran' => [self::LJM, 'bayar-pendaftaran', 'Pemohon MTO', ['SIMULASI', 'RM25.00']],
            'LJM selesai' => [self::LJM, 'selesai', 'Pemohon MTO', ['Pendaftaran selesai', 'Lihat Perakuan Pendaftaran']],
            'LJM perakuan' => [self::LJM, 'perakuan', 'Pemohon MTO', ['PERAKUAN PENDAFTARAN', 'CONTOH']],
        ];
    }

    /**
     * @param  list<string>  $texts
     */
    #[DataProvider('screens')]
    public function test_every_screen_says_it_is_a_prototype_and_whose_view_it_is(string $module, string $screen, string $role, array $texts): void
    {
        $this->actingAs($this->userWithRole('admin'));

        $page = $this->get(PrototaipTpc::getUrl(['modul' => $module, 'skrin' => $screen]))
            ->assertOk()
            ->assertSee('PROTOTAIP')
            ->assertSee('tiada apa-apa disimpan')
            ->assertSee("Paparan {$role}")
            ->assertSee('Soalan untuk MOH');

        foreach ($texts as $text) {
            $page->assertSee($text);
        }
    }

    #[DataProvider('modules')]
    public function test_every_link_and_question_of_a_screen_exists(string $module): void
    {
        $screens = Prototype::screens($module);

        foreach ($screens as $key => $screen) {
            $targets = array_filter([$screen['next']['screen'] ?? null, $screen['return']['screen'] ?? null, ...array_column($screen['rows'] ?? [], 'skrin')]);

            $this->assertSame([], array_diff($targets, array_keys($screens)), "Skrin {$key} membuka skrin yang tiada.");
            $this->assertNotSame([], $screen['questions'], "Skrin {$key} tiada soalan.");
            $this->assertSame([], array_diff($screen['questions'], array_keys(Prototype::QUESTIONS)), "Skrin {$key} menyebut soalan yang tiada.");
            $this->assertArrayHasKey($screen['step'] ?? '01', Prototype::MODULES[$module]::STEPS);
        }
    }

    /**
     * @return array<string, array{0: string, 1: list<string>, 2: list<string>}>
     */
    public static function officialForms(): array
    {
        return [
            'GLO-8' => [
                self::LOGS,
                ['Nama', 'No. TPC', 'No. Pasport', 'Warganegara', 'Alamat Surat-menyurat', 'Telefon Bimbit', 'E-mel', 'Fasiliti Terakhir di Malaysia', 'Tempoh dan Tahun Berkhidmat', 'Alamat Penuh Lembaga atau Majlis Kejururawatan yang Dituju'],
                ['Salinan TPC', 'Surat pengesahan majikan sekarang'],
            ],
            'Borang A' => [
                self::LJM,
                ['Nama', 'No. KP', 'Taraf Kewarganegaraan', 'Jantina', 'Tarikh Lahir', 'Tempat Lahir', 'Agama', 'Bangsa', 'Taraf Perkahwinan', 'Alamat Tetap', 'Telefon Rumah', 'Telefon Bimbit', 'E-mel', 'Tempat Latihan', 'Negara Latihan', 'Alamat Tempat Latihan', 'Latihan Dari', 'Latihan Hingga', 'Jenis Calon', 'No. Daftar PJ atau JM', 'Tajaan', 'Lembaga Kejururawatan yang Berdaftar Sekarang'],
                ['Surat beranak', 'Kad pengenalan', 'SPM atau setaraf', 'Gambar beruniform', 'Transkrip latihan'],
            ],
        ];
    }

    /**
     * @param  list<string>  $fields
     * @param  list<string>  $attachments
     */
    #[DataProvider('officialForms')]
    public function test_the_form_asks_for_the_fields_of_the_official_form(string $module, array $fields, array $attachments): void
    {
        $this->actingAs($this->userWithRole('admin'));

        $form = Livewire::test(PrototaipTpc::class, ['modul' => $module, 'skrin' => 'borang'])->instance()->form;
        $labels = array_map(fn (Field $field): string => (string) $field->getLabel(), array_values($form->getFlatFields()));

        $this->assertSame([], array_diff($fields, $labels));
        $this->assertSame($attachments, array_keys(Prototype::screens($module)['borang']['attachments']));
    }

    #[DataProvider('modules')]
    public function test_every_screen_has_its_own_name_in_the_list_of_screens(string $module): void
    {
        $titles = array_column(Prototype::screens($module), 'title');

        $this->assertSame($titles, array_values(array_unique($titles)));
    }

    public function test_using_the_prototype_saves_nothing(): void
    {
        $this->actingAs($this->userWithRole('unit_tpc'));
        $before = $this->rowCounts();

        foreach (array_keys(Prototype::MODULES) as $module) {
            foreach (Prototype::screens($module) as $key => $screen) {
                $page = Livewire::test(PrototaipTpc::class, ['modul' => $module, 'skrin' => $key]);

                if (isset($screen['fields'])) {
                    $page->fillForm(array_fill_keys(array_keys($page->instance()->form->getFlatFields()), null));
                }

                $page->callAction('seterusnya')->assertRedirect($page->instance()->screenUrl($screen['next']['screen']));

                if ($screen['next']['saves'] ?? false) {
                    $page->assertNotified('Prototaip: tiada data disimpan');
                }
            }
        }

        $this->assertSame($before, $this->rowCounts());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function returns(): array
    {
        return [
            'LOGS tidak lengkap' => [self::LOGS, 'semakan', 'kemas-kini'],
            'LOGS dikembalikan Pendaftar' => [self::LOGS, 'pengesahan', 'draf-surat'],
            'LJM tidak lengkap' => [self::LJM, 'semakan', 'kemas-kini'],
        ];
    }

    #[DataProvider('returns')]
    public function test_sending_back_needs_a_reason_and_opens_the_earlier_step(string $module, string $screen, string $earlier): void
    {
        $this->actingAs($this->userWithRole('unit_tpc'));
        $open = fn (): Testable => Livewire::test(PrototaipTpc::class, ['modul' => $module, 'skrin' => $screen]);

        // Filament leaves the dialogs to the table on a page that can show one, and these screens show none.
        $open()->assertSeeHtml('wire:partial="action-modals"');
        $open()->callAction('pulangkan', ['reason' => ''])->assertHasActionErrors(['reason' => 'required'])->assertNoRedirect();

        $page = $open();
        $page->callAction('pulangkan', ['reason' => 'Dokumen tidak jelas.'])
            ->assertHasNoActionErrors()
            ->assertNotified('Prototaip: tiada data disimpan')
            ->assertRedirect($page->instance()->screenUrl($earlier));
    }

    /**
     * @return array<string, int>
     */
    private function rowCounts(): array
    {
        return collect(Schema::getTableListing(schemaQualified: false))
            ->reject(fn (string $table): bool => in_array($table, ['sessions', 'cache'], true))
            ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
            ->all();
    }

    private function userWithRole(string $role): User
    {
        return $role === 'fasiliti'
            ? User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create()
            : User::factory()->create(['role' => $role]);
    }

    private function menuItem(string $module): NavigationItem
    {
        return collect(SpmjmMenu::placeholderNavigationItems())
            ->firstOrFail(fn (NavigationItem $item): bool => $item->getKey() === "spmjm-placeholder-{$module}");
    }
}
