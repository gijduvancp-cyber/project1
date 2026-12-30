<?php

namespace App\Providers\Filament;

use App\Domain\Operations\Staff;
use App\Filament\Pages\ManagementReports;
use App\Filament\Resources\Inventory\StockReceiptResource;
use App\Filament\Resources\Sales\SaleResource;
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
            ->brandName('ADETTO')
            ->colors(['primary' => Color::Indigo])
            ->sidebarCollapsibleOnDesktop()
            ->darkMode()
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->assets([
                Js::make('adet-admin-sidebar', resource_path('js/filament/admin-sidebar.js')),
            ])
            ->navigationGroups([
                NavigationGroup::make('Ombor')->collapsed(),
                NavigationGroup::make('Savdo')->collapsed(),
                NavigationGroup::make('Foydalanuvchilar')->collapsed(),
                NavigationGroup::make('Sozlamalar')->collapsed(),
            ])
            ->widgets([StoreOverview::class])
            ->navigationItems([
                NavigationItem::make('Omborga mahsulot qo‘shish')->group('Ombor')
                    ->url(fn () => StockReceiptResource::getUrl('create'))
                    ->visible(fn () => StockReceiptResource::canCreate()),
                NavigationItem::make('Kassa')->group('Savdo')
                    ->url(fn () => SaleResource::getUrl('create'))
                    ->visible(fn () => SaleResource::canCreate()),
                NavigationItem::make('Xodimlarni boshqarish')->group('Foydalanuvchilar')
                    ->url(fn () => route('operations.index', 'staff'))->visible(fn () => ($user = Filament::auth()->user()) && Staff::permits($user)),
                NavigationItem::make('Do‘kon sozlamalari')->group('Sozlamalar')
                    ->url(fn () => route('operations.index', 'settings'))->visible(fn () => AdminUi::allows('users.manage')),
                NavigationItem::make('Inventarizatsiya')->group('Ombor')
                    ->url(fn () => route('operations.index', 'stock'))->visible(fn () => AdminUi::allows('inventory.manage')),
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
