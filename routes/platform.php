<?php

declare(strict_types=1);

use App\Models\Product;
use App\Orchid\Screens\Brand\BrandListScreen;
use App\Orchid\Screens\Order\OrderInfoScreen;
use App\Orchid\Screens\Order\OrderListScreen;
use App\Orchid\Screens\Order\OrderSourcesListScreen;
use App\Orchid\Screens\Product\PriceCompareListScreen;
use App\Orchid\Screens\Product\ProductAvailabilityListScreen;
use App\Orchid\Screens\Product\ProductChangeListScreen;
use App\Orchid\Screens\Product\ProductCodeListScreen;
use App\Orchid\Screens\Product\ProductCommonListScreen;
use App\Orchid\Screens\Product\ProductCompareArticlesScreen;
use App\Orchid\Screens\Product\ProductInfoScreen;
use App\Orchid\Screens\Product\ProductListScreen;
use App\Orchid\Screens\Product\ProductStockTransactionScreen;
use App\Orchid\Screens\Product\StockCompareListScreen;
use App\Orchid\Screens\Role\RoleEditScreen;
use App\Orchid\Screens\Role\RoleListScreen;
use App\Orchid\Screens\User\UserEditScreen;
use App\Orchid\Screens\User\UserListScreen;
use App\Orchid\Screens\User\UserProfileScreen;
use Illuminate\Support\Facades\Route;
use Tabuna\Breadcrumbs\Trail;

/*
|--------------------------------------------------------------------------
| Dashboard Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the need "dashboard" middleware group. Now create something great!
|
*/

// Platform -> Orders -> Sources
Route::screen('/orders/sources', OrderSourcesListScreen::class)
    ->name('platform.orders.sources')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.orders')
        ->push('Список источников заказов', route('platform.orders.sources')));

// Platform -> Orders -> Sources
Route::screen('/orders/{order_id}', OrderInfoScreen::class)
    ->name('platform.orders.info')
    ->breadcrumbs(fn(Trail $trail, $order_id) => $trail
        ->parent('platform.orders')
        ->push('Информация о заказе ' . $order_id, route('platform.orders.info', $order_id)));

// Platform -> Orders
Route::screen('/orders', OrderListScreen::class)
    ->name('platform.orders')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->push('Список заказов', route('platform.orders')));

// Platform -> Products -> Product codes compare
Route::screen('/products/product_codes', ProductCodeListScreen::class)
    ->name('platform.products.product_codes')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push('Сопоставление кодов', route('platform.products.product_codes')));

// Platform -> Products -> Price compare
Route::screen('/products/price_compare', PriceCompareListScreen::class)
    ->name('platform.products.price_compare')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push('Сопоставление цен', route('platform.products.price_compare')));

// Platform -> Products -> Stock compare
Route::screen('/products/stock_compare', StockCompareListScreen::class)
    ->name('platform.products.stock_compare')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push('Сопоставление остатков', route('platform.products.stock_compare')));

// Platform -> Products -> Product availability
Route::screen('/products/product_availability', ProductAvailabilityListScreen::class)
    ->name('platform.products.product_availability')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push('Доступность товаров', route('platform.products.product_availability')));

// Platform -> Products -> Changes
Route::screen('/changes', ProductChangeListScreen::class)
    ->name('platform.products.changes')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->push('История изменений', route('platform.products.changes')));

// Platform -> Products
Route::screen('/products', ProductListScreen::class)
    ->name('platform.products')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->push('Список товаров', route('platform.products')));

// Platform -> Products -> Common
Route::screen('/products/common', ProductCommonListScreen::class)
    ->name('platform.products.common')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push('Общая информация', route('platform.products.common')));

// Platform -> Products -> Compare articles
Route::screen('/products/compare_articles', ProductCompareArticlesScreen::class)
    ->name('platform.products.compare_articles')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push('Сопоставить артикулы', route('platform.products.compare_articles')));

// Platform -> Products -> Stock transactions
Route::screen('/products/stock_transactions', ProductStockTransactionScreen::class)
    ->name('platform.products.stock_transactions')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push('Список транзакций остатков', route('platform.products.stock_transactions')));

// Platform -> Products -> Info
Route::screen('/products/{product_id}', ProductInfoScreen::class)
    ->name('platform.products.info')
    ->breadcrumbs(fn(Trail $trail, $product_id) => $trail
        ->parent('platform.products')
        ->push('Товар ' . Product::find($product_id)->article));

// Platform -> Brands
Route::screen('/brands', BrandListScreen::class)
    ->name('platform.brands')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->push('Список брендов', route('platform.brands')));


// Platform -> Profile
Route::screen('profile', UserProfileScreen::class)
    ->name('platform.profile')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push(__('Profile'), route('platform.profile')));

// Platform -> System -> Users -> User
Route::screen('users/{user}/edit', UserEditScreen::class)
    ->name('platform.systems.users.edit')
    ->breadcrumbs(fn(Trail $trail, $user) => $trail
        ->parent('platform.systems.users')
        ->push($user->name, route('platform.systems.users.edit', $user)));

// Platform -> System -> Users -> Create
Route::screen('users/create', UserEditScreen::class)
    ->name('platform.systems.users.create')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.systems.users')
        ->push(__('Create'), route('platform.systems.users.create')));

// Platform -> System -> Users
Route::screen('users', UserListScreen::class)
    ->name('platform.systems.users')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push(__('Users'), route('platform.systems.users')));

// Platform -> System -> Roles -> Role
Route::screen('roles/{role}/edit', RoleEditScreen::class)
    ->name('platform.systems.roles.edit')
    ->breadcrumbs(fn(Trail $trail, $role) => $trail
        ->parent('platform.systems.roles')
        ->push($role->name, route('platform.systems.roles.edit', $role)));

// Platform -> System -> Roles -> Create
Route::screen('roles/create', RoleEditScreen::class)
    ->name('platform.systems.roles.create')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.systems.roles')
        ->push(__('Create'), route('platform.systems.roles.create')));

// Platform -> System -> Roles
Route::screen('roles', RoleListScreen::class)
    ->name('platform.systems.roles')
    ->breadcrumbs(fn(Trail $trail) => $trail
        ->parent('platform.products')
        ->push(__('Roles'), route('platform.systems.roles')));
