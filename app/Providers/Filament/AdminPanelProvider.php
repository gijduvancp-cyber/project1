<?php

namespace App\Providers\Filament;

use App\Domain\Operations\Staff;
use App\Filament\Pages\ManagementReports;
use App\Filament\Support\AdminUi;
use App\Filament\Widgets\StoreOverview;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Js;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName(config('app.name'))
            ->colors(['primary' => Color::Indigo])
            ->sidebarCollapsibleOnDesktop()
            ->darkMode()
            ->viteTheme(file_exists(public_path('build/manifest.json')) ? 'resources/css/filament/admin/theme.css' : null)
            ->assets([
                Js::make('adet-admin-sidebar', resource_path('js/filament/admin-sidebar.js')),
            ])
            ->navigationGroups([
                NavigationGroup::make('Mahsulotlar')->collapsed(),
                NavigationGroup::make('Ombor')->collapsed(),
                NavigationGroup::make('Savdo')->collapsed(),
                NavigationGroup::make('Moliya')->collapsed(),
                NavigationGroup::make('Foydalanuvchilar')->collapsed(),
                NavigationGroup::make('Sozlamalar')->collapsed(),
            ])
            ->widgets([StoreOverview::class])
            ->navigationItems([
                NavigationItem::make('Xodimlarni boshqarish')->group('Foydalanuvchilar')
                    ->url(fn () => route('operations.index', 'staff'))->visible(fn () => ($user = Filament::auth()->user()) && Staff::permits($user)),
                NavigationItem::make('Do‘kon sozlamalari')->group('Sozlamalar')
                    ->url(fn () => route('operations.index', 'settings'))->visible(fn () => AdminUi::allows('users.manage')),
                NavigationItem::make('Inventarizatsiya')->group('Ombor')
                    ->url(fn () => route('operations.index', 'stock'))->visible(fn () => AdminUi::allows('inventory.manage')),
                ...array_map(fn ($section, $label) => NavigationItem::make($label)->group('Moliya')
                    ->url(fn () => route('operations.index', $section))->visible(fn () => AdminUi::allows('finance.manage')),
                    ['settlements', 'expenses', 'audit'], ['Qaytarim hisob-kitobi', 'Xarajatlar', 'Audit']),
            ])
            ->authGuard('web')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->pages([Dashboard::class, ManagementReports::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
