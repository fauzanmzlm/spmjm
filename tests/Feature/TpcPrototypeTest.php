<?php

namespace Tests\Feature;

use App\Filament\Pages\ModulBelumDibina;
use App\Filament\Pages\PrototaipTpc;
use App\Models\Facility;
use App\Models\User;
use App\Support\SpmjmMenu;
use App\Support\Tpc\Prototype;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->assertFalse(Prototype::enabled());
        $this->assertTrue(SpmjmMenu::isPlaceholder(SpmjmMenu::findItem($module)));
        $this->assertSame(ModulBelumDibina::getUrl(['modul' => $module]), SpmjmMenu::urlFor(SpmjmMenu::findItem($module)));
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
