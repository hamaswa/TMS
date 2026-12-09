<?php

use App\Events\NotificationEvent;
use App\Http\Controllers\AdminPasswordController;
use App\Http\Controllers\AdministratorController;
use App\Http\Controllers\AdministratorSubscriptionController;
use App\Http\Controllers\AdminStorefrontClothingController;
use App\Http\Controllers\AdminStorefrontController;
use App\Http\Controllers\AdminStorefrontMerchandisingController;
use App\Http\Controllers\AdminStorefrontModuleSettingsController;
use App\Http\Controllers\AdminStorefrontOrderController;
use App\Http\Controllers\AdminStorefrontTailoringController;
use App\Http\Controllers\BusinessActivityController;
use App\Http\Controllers\BusinessTeamController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\HelpAdminController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\ClientSubscriptionController;
use App\Http\Controllers\ClothBrandController;
use App\Http\Controllers\ClothCategoryController;
use App\Http\Controllers\ClothController;
use App\Http\Controllers\ClothStockController;
use App\Http\Controllers\CounterSaleReturnController;
use App\Http\Controllers\ClothTypeController;
use App\Http\Controllers\CsvController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CounterOrderController;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\EmployeePasswordController;
use App\Http\Controllers\ExpensesController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InventoryLedgerController;
use App\Http\Controllers\MeasurementFieldController;
use App\Http\Controllers\MeasurementTemplateController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfflineWorkspaceController;
use App\Http\Controllers\TailoringComplaintController;
use App\Http\Controllers\OptionsController;
use App\Http\Controllers\OptionTypeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderWorkAssignmentController;
use App\Http\Controllers\ProductionWorkerController;
use App\Http\Controllers\PublicBusinessSignupController;
use App\Http\Controllers\PublicLocaleController;
use App\Http\Controllers\PublicOrderTrackingController;
use App\Http\Controllers\PublicStorefrontCartController;
use App\Http\Controllers\PublicStorefrontCheckoutController;
use App\Http\Controllers\PublicStorefrontController;
use App\Http\Controllers\PublicStorefrontTailoringCartController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PlanRequestReviewController;
use App\Http\Controllers\PlatformPaymentSettingsController;
use App\Http\Controllers\PushNotificationController;
use App\Http\Controllers\AllSalesController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleCustomerController;
use App\Http\Controllers\SaleSessionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StandardMeasurementProfileController;
use App\Http\Controllers\StorefrontPaymentReconciliationController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TailorController;
use App\Http\Controllers\OrderScreenSettingController;
use App\Http\Controllers\TailoringWorkflowSettingController;
use App\Http\Controllers\TailorJobController;
use App\Http\Controllers\TailorRateController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Auth::routes(['register' => false, 'verify' => true]);

Route::get('/offline', [OfflineWorkspaceController::class, 'fallback'])->name('offline.fallback');
Route::get('/tailoring-complaints/{complaint}/acknowledge', [TailoringComplaintController::class, 'acknowledge'])->middleware('signed')->name('tailoring-complaints.acknowledge');

// Business accounts are provisioned by the super administrator and public
// customers register inside a specific storefront. Keep the old URL useful
// without allowing it to create an unscoped user account.
Route::redirect('/register', '/', 301);

Route::get('/language/{locale}', [PublicLocaleController::class, 'update'])
    ->whereIn('locale', ['ur', 'en'])->name('public.locale.update');
// Urdu/English switch for the business, tailor and login pages.
Route::get('/ui-language/{locale}', \App\Http\Controllers\UiLocaleController::class)
    ->whereIn('locale', ['ur', 'en'])->name('ui.locale');
Route::get('/', [PublicStorefrontController::class, 'index'])->middleware('public.locale')->name('storefront.index');
Route::get('/about', [PublicStorefrontController::class, 'about'])->middleware('public.locale')->name('storefront.about');
Route::get('/for-business', [PublicStorefrontController::class, 'business'])->middleware('public.locale')->name('storefront.business');
Route::get('/for-business/signup', [PublicBusinessSignupController::class, 'create'])
    ->middleware('public.locale')->name('storefront.business.signup');
Route::post('/for-business/signup', [PublicBusinessSignupController::class, 'store'])
    ->middleware(['public.locale', 'throttle:3,1'])->name('storefront.business.signup.store');
Route::redirect('/shops', '/', 301)->name('storefront.legacy.index');
Route::get('/shops/{storefront:slug}', [PublicStorefrontController::class, 'show'])->middleware('public.locale')->name('storefront.show');
Route::get('/shops/{storefront:slug}/clothes', [PublicStorefrontController::class, 'clothing'])->middleware('public.locale')->name('storefront.clothing.index');
Route::get('/shops/{storefront:slug}/clothes/{listing}', [PublicStorefrontController::class, 'clothingShow'])->middleware('public.locale')->name('storefront.clothing.show');
Route::get('/shops/{storefront:slug}/collections/{collection:slug}', [PublicStorefrontController::class, 'collection'])->scopeBindings()->middleware('public.locale')->name('storefront.collections.show');
Route::get('/shops/{storefront:slug}/cart', [PublicStorefrontCartController::class, 'show'])->middleware('public.locale')->name('storefront.cart.show');
Route::post('/shops/{storefront:slug}/clothes/{listing}/cart', [PublicStorefrontCartController::class, 'store'])
    ->middleware(['public.locale', 'throttle:30,1'])->name('storefront.cart.store');
Route::patch('/shops/{storefront:slug}/cart/items/{item}', [PublicStorefrontCartController::class, 'update'])->middleware('public.locale')->name('storefront.cart.update');
Route::delete('/shops/{storefront:slug}/cart/items/{item}', [PublicStorefrontCartController::class, 'destroy'])->middleware('public.locale')->name('storefront.cart.destroy');
Route::post('/shops/{storefront:slug}/cart/customer', [PublicStorefrontCartController::class, 'linkCustomer'])
    ->middleware(['public.locale', 'throttle:5,1'])->name('storefront.cart.customer.link');
Route::post('/shops/{storefront:slug}/cart/customer/register', [PublicStorefrontCartController::class, 'registerCustomer'])
    ->middleware(['public.locale', 'throttle:3,1'])->name('storefront.cart.customer.register');
Route::delete('/shops/{storefront:slug}/cart/customer', [PublicStorefrontCartController::class, 'unlinkCustomer'])->middleware('public.locale')->name('storefront.cart.customer.unlink');
Route::post('/shops/{storefront:slug}/checkout', [PublicStorefrontCheckoutController::class, 'store'])
    ->middleware(['public.locale', 'throttle:10,1'])->name('storefront.checkout.store');
Route::get('/shops/{storefront:slug}/orders/{reference}', [PublicStorefrontCheckoutController::class, 'show'])
    ->middleware('public.locale')->name('storefront.orders.show');
Route::post('/shops/{storefront:slug}/orders/{reference}/access', [PublicStorefrontCheckoutController::class, 'authenticate'])
    ->middleware(['public.locale', 'throttle:5,1'])->name('storefront.orders.authenticate');
Route::get('/shops/{storefront:slug}/tailoring', [PublicStorefrontController::class, 'tailoring'])->middleware('public.locale')->name('storefront.tailoring.index');
Route::get('/shops/{storefront:slug}/tailoring/{service}', [PublicStorefrontController::class, 'tailoringShow'])->middleware('public.locale')->name('storefront.tailoring.show');
Route::post('/shops/{storefront:slug}/tailoring/{service}/cart', [PublicStorefrontTailoringCartController::class, 'store'])
    ->middleware(['public.locale', 'throttle:30,1'])->name('storefront.tailoring.cart.store');
Route::delete('/shops/{storefront:slug}/cart/tailoring/{item}', [PublicStorefrontTailoringCartController::class, 'destroy'])
    ->middleware('public.locale')->name('storefront.tailoring.cart.destroy');
Route::post('/shops/{storefront:slug}/inquiries', [PublicStorefrontController::class, 'submitInquiry'])
    ->middleware(['public.locale', 'throttle:10,1'])
    ->name('storefront.inquiries.store');
// Compatibility endpoint for already-open legacy booking forms. New storefront pages use the unified cart.
Route::post('/shops/{storefront:slug}/tailoring-bookings', [PublicStorefrontController::class, 'submitInquiry'])
    ->middleware(['public.locale', 'throttle:10,1'])
    ->name('storefront.tailoring.bookings.store');
Route::get('/shops/{storefront:slug}/tailoring-bookings/{reference}', [PublicStorefrontController::class, 'showBooking'])
    ->middleware('public.locale')->name('storefront.tailoring.bookings.show');
Route::post('/shops/{storefront:slug}/tailoring-bookings/{reference}/access', [PublicStorefrontController::class, 'authenticateBooking'])
    ->middleware(['public.locale', 'throttle:5,1'])->name('storefront.tailoring.bookings.authenticate');

Route::get('/order-status/{order}', [PublicOrderTrackingController::class, 'show'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('orders.track');
// Short link printed in receipt QR codes (a full signed URL is too dense for thermal printers to print scannably).
// The QR spells it in capitals (/T/...) for a compact code; /t/... works too when typed.
Route::get('/T/{order}/{code}', [PublicOrderTrackingController::class, 'short'])
    ->whereNumber('order')->where('code', '[A-Za-z0-9]{12}')
    ->middleware('throttle:60,1')
    ->name('orders.track.short');
Route::get('/t/{order}/{code}', [PublicOrderTrackingController::class, 'short'])
    ->whereNumber('order')->where('code', '[A-Za-z0-9]{12}')
    ->middleware('throttle:60,1');

Route::group(['prefix' => 'employee/security', 'middleware' => ['auth', 'business.status', 'business.activity'], 'as' => 'employee.password.'], function () {
    Route::get('/password', [EmployeePasswordController::class, 'edit'])->name('edit');
    Route::put('/password', [EmployeePasswordController::class, 'update'])->middleware('throttle:6,1')->name('update');
});

Route::get('/platform/easypaisa-qr', [PlatformPaymentSettingsController::class, 'qr'])->middleware('auth')->name('platform.easypaisa-qr');

// Administrator routes
Route::group(['prefix' => 'administrator', 'middleware' => ['auth', 'role:administrative'], 'as' => 'administrator.'], function () {

    Route::get('/', [AdministratorController::class, 'showData'])->name('index');
    Route::get('/password', [AdminPasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [AdminPasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/marketplace', [AdministratorController::class, 'marketplace'])->name('marketplace.index');
    Route::get('/subscriptions', [AdministratorSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/subscription-plans', [SubscriptionPlanController::class, 'index'])->name('subscription-plans.index');
    Route::post('/subscription-plans', [SubscriptionPlanController::class, 'store'])->name('subscription-plans.store');
    Route::put('/subscription-plans/{plan}', [SubscriptionPlanController::class, 'update'])->name('subscription-plans.update');
    Route::get('/payment-settings', [PlatformPaymentSettingsController::class, 'edit'])->name('payment-settings.edit');
    Route::put('/payment-settings', [PlatformPaymentSettingsController::class, 'update'])->name('payment-settings.update');
    // Help chat content, the support WhatsApp number and what shops searched.
    Route::get('/help', [HelpAdminController::class, 'index'])->name('help.index');
    Route::get('/help/searches', [HelpAdminController::class, 'searches'])->name('help.searches');
    Route::get('/help/articles/create', [HelpAdminController::class, 'create'])->name('help.create');
    Route::post('/help/articles', [HelpAdminController::class, 'store'])->name('help.store');
    Route::get('/help/articles/{article}/edit', [HelpAdminController::class, 'edit'])->name('help.edit');
    Route::put('/help/articles/{article}', [HelpAdminController::class, 'update'])->name('help.update');
    Route::delete('/help/articles/{article}', [HelpAdminController::class, 'destroy'])->name('help.destroy');
    Route::post('/help/topics', [HelpAdminController::class, 'storeTopic'])->name('help.topics.store');
    Route::put('/help/topics/{topic}', [HelpAdminController::class, 'updateTopic'])->name('help.topics.update');
    Route::delete('/help/topics/{topic}', [HelpAdminController::class, 'destroyTopic'])->name('help.topics.destroy');
    Route::put('/help/support', [HelpAdminController::class, 'updateSupport'])->name('help.support.update');
    Route::get('/plan-requests/unannounced', [PlanRequestReviewController::class, 'unannounced'])->name('plan-requests.unannounced');
    Route::post('/plan-requests/{planRequest}/approve', [PlanRequestReviewController::class, 'approve'])->name('plan-requests.approve');
    Route::post('/plan-requests/{planRequest}/reject', [PlanRequestReviewController::class, 'reject'])->name('plan-requests.reject');
    Route::get('/plan-requests/{planRequest}/proof', [PlanRequestReviewController::class, 'proof'])->name('plan-requests.proof');
    Route::post('/clients/{id}/subscriptions', [AdministratorSubscriptionController::class, 'storeSubscription'])->name('subscriptions.store');
    Route::post('/clients/{id}/subscriptions/{subscription}/payments', [AdministratorSubscriptionController::class, 'storePayment'])->name('subscription-payments.store');
    Route::patch('/clients/{id}/subscription-payments/{payment}/reverse', [AdministratorSubscriptionController::class, 'reversePayment'])->name('subscription-payments.reverse');
    Route::patch('/clients/{id}/subscriptions/{subscription}/cancel', [AdministratorSubscriptionController::class, 'cancelSubscription'])->name('subscriptions.cancel');
    Route::patch('/clients/{id}/subscriptions/{subscription}/extend-trial', [AdministratorSubscriptionController::class, 'extendTrial'])->name('subscriptions.extend-trial');
    Route::patch('/marketplace/{storefront}/moderation', [AdministratorController::class, 'updateMarketplaceModeration'])
        ->name('marketplace.moderation');
    Route::get('/create', [AdministratorController::class, 'index'])->name('create');
    Route::post('/create', [AdministratorController::class, 'insert'])->name('insert');
    Route::get('/clients/{id}', [AdministratorController::class, 'clientDetails'])->name('clients.show');
    Route::patch('/clients/{id}/status', [AdministratorController::class, 'updateStatus'])->name('clients.status');
    Route::get('/edit/{id}', [AdministratorController::class, 'edit'])->name('edit');
    Route::post('/update/{id}', [AdministratorController::class, 'update'])->name('update');
    Route::delete('/delete/{id}', [AdministratorController::class, 'delete'])->name('delete');
    Route::get('/roles', [AdministratorController::class, 'show'])->name('roles');
    Route::get('/editUserRoles/{id}', [AdministratorController::class, 'editRole'])->name('editUserRoles');
    Route::put('/updateUserRoles/{id}', [AdministratorController::class, 'updateRole'])->name('updateUserRoles');
    Route::get('/new-role', [AdministratorController::class, 'newRole'])->name('role.new');
    Route::post('create-role', [AdministratorController::class, 'createRole'])->name('role.create');
    Route::get('/roles-permis', [AdministratorController::class, 'showRolePermi'])->name('roles-permi');

    Route::get('/roles-edit/{id}', [AdministratorController::class, 'editRoles'])->name('role.edit');
    Route::get('/permi-edit/{id}', [AdministratorController::class, 'editPermissions'])->name('perm.edit');

    Route::post('/roles-update/{id}', [AdministratorController::class, 'updateRoles'])->name('role.update');
    Route::post('/permi-update/{id}', [AdministratorController::class, 'updatePermissions'])->name('perm.update');

    Route::delete('/roles-delete/{id}', [AdministratorController::class, 'deleteRoles'])->name('role.delete');
    Route::delete('/permi-delete/{id}', [AdministratorController::class, 'deletePermissions'])->name('perm.delete');

    Route::get('/notify/{id}', [AdministratorController::class, 'send'])->name('noti');
    Route::post('/send', [AdministratorController::class, 'store'])->name('send');
    // Route::get('/sse-update', [AdministratorController::class, 'SSEupdates']);
});

Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'business.status', 'password.changed', 'role:shop_owner'], 'as' => 'admin.'], function () {
    Route::get('/subscription', [ClientSubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/plans/{plan}/request', [ClientSubscriptionController::class, 'requestPlan'])->name('subscription.request');
    Route::post('/subscription/cancel', [ClientSubscriptionController::class, 'cancel'])->name('subscription.cancel');
    Route::delete('/subscription/cancel', [ClientSubscriptionController::class, 'undoCancel'])->name('subscription.cancel.undo');
    Route::get('/subscription-required', [ClientSubscriptionController::class, 'required'])->name('subscription.required');
    Route::get('/notifications', [NotificationController::class, 'showNotifications'])->name('notifications.index');
    Route::post('/mark-as-read/{id}', [NotificationController::class, 'readNotifications'])->name('notification.read');
    // Help chat: works even without an active plan, so a shop can find out how to renew.
    Route::get('/help/articles', [HelpController::class, 'articles'])->name('help.articles');
    Route::post('/help/log', [HelpController::class, 'log'])->middleware('throttle:30,1')->name('help.log');
    Route::post('/help/feedback', [HelpController::class, 'feedback'])->middleware('throttle:30,1')->name('help.feedback');
});

Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'business.status', 'password.changed', 'role:shop_owner', 'subscription.active', 'business.activity'], 'as' => 'admin.'], function () {
    Route::get('/offline/manifest', [OfflineWorkspaceController::class, 'manifest'])->name('offline.manifest');
    Route::get('/customer-accounts', [CustomerController::class, 'accounts'])
        ->middleware('business.permission:customers.balances')
        ->name('customer-accounts.index');
    Route::post('/customer-payments', [CustomerController::class, 'DirectPayment'])
        ->middleware('business.permission:customers.balances')
        ->name('customer-payments.store');
    Route::get('/customers/{id}/statement', [CustomerController::class, 'statement'])
        ->middleware('business.permission:tailoring.customers|clothing.sales|customers.balances')
        ->name('customers.statement');
    Route::middleware('business.permission:tailoring.customers|clothing.sales')->group(function () {
        Route::get('/Customers/search-results', [CustomerController::class, 'searchDirectory'])->name('customers.search');
        Route::get('/Customers', [CustomerController::class, 'index'])->name('Customers.index');
    });
    Route::get('/financial-reports', [FinancialReportController::class, 'index'])->middleware('business.permission:finance.view')->name('financial-reports.index');
    Route::get('/financial-reports/export/{section}', [FinancialReportController::class, 'export'])->middleware('business.permission:finance.view')->name('financial-reports.export');
    Route::get('/payment-reconciliation', [StorefrontPaymentReconciliationController::class, 'index'])->middleware('business.permission:finance.view')->name('payment-reconciliation.index');
    Route::post('/payment-reconciliation', [StorefrontPaymentReconciliationController::class, 'store'])->middleware('business.permission:finance.view')->name('payment-reconciliation.store');
    Route::get('/payment-reconciliation/export', [StorefrontPaymentReconciliationController::class, 'export'])->middleware('business.permission:finance.view')->name('payment-reconciliation.export');
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/workspace/current', [HomeController::class, 'current'])->name('workspace.current');
    Route::get('/workspace/{workspace}', [HomeController::class, 'switch'])->whereIn('workspace', ['tailoring', 'clothing'])->name('workspace.switch');
    Route::get('/activity-log', [BusinessActivityController::class, 'index'])->middleware('business.permission:activity.view')->name('activity.index');
    Route::get('/activity-log/export', [BusinessActivityController::class, 'export'])->middleware('business.permission:activity.view')->name('activity.export');

    Route::middleware('business.permission:tailoring.orders|clothing.sales')->group(function () {
        Route::get('/counter-orders/start', [CounterOrderController::class, 'start'])->name('counter-orders.start');
        Route::get('/counter-orders/create', [CounterOrderController::class, 'create'])->name('counter-orders.create');
        Route::get('/counter-orders/customers/search', [CounterOrderController::class, 'searchCustomers'])->name('counter-orders.customers.search');
        Route::post('/counter-orders/customers', [CounterOrderController::class, 'storeCustomer'])->name('counter-orders.customers.store');
        Route::post('/counter-orders', [CounterOrderController::class, 'store'])->name('counter-orders.store');
        Route::post('/counter-orders/{counterOrder}/identify-customer', [CounterOrderController::class, 'identifyCustomer'])->name('counter-orders.customer.identify');
        Route::get('/counter-orders/{counterOrder}/edit', [CounterOrderController::class, 'edit'])->name('counter-orders.edit');
        Route::get('/counter-orders/{counterOrder}/print', [CounterOrderController::class, 'print'])->name('counter-orders.print');
        Route::get('/counter-orders/{counterOrder}/items/{item}/print', [CounterOrderController::class, 'printItem'])->name('counter-orders.items.print');
        Route::get('/counter-orders/{counterOrder}/profiles/{profile}/measurements', [CounterOrderController::class, 'editMeasurements'])->name('counter-orders.measurements.edit');
        Route::patch('/counter-orders/{counterOrder}/profiles/{profile}/measurements', [CounterOrderController::class, 'updateMeasurements'])->name('counter-orders.measurements.update');
        Route::post('/counter-orders/{counterOrder}/cloth-items', [CounterOrderController::class, 'addCloth'])->name('counter-orders.cloth-items.store');
        Route::post('/counter-orders/{counterOrder}/cloth-items/bulk', [CounterOrderController::class, 'addClothItems'])->name('counter-orders.cloth-items.bulk');
        Route::post('/counter-orders/{counterOrder}/tailoring-items', [CounterOrderController::class, 'addTailoring'])->name('counter-orders.tailoring-items.store');
        Route::patch('/counter-orders/{counterOrder}/items/{item}', [CounterOrderController::class, 'updateItem'])->name('counter-orders.items.update');
        Route::delete('/counter-orders/{counterOrder}/items/{item}', [CounterOrderController::class, 'removeItem'])->name('counter-orders.items.destroy');
        Route::post('/counter-orders/{counterOrder}/confirm', [CounterOrderController::class, 'confirm'])->name('counter-orders.confirm');
        Route::post('/counter-orders/{counterOrder}/close', [CounterOrderController::class, 'close'])->name('counter-orders.close');
        Route::post('/counter-orders/{counterOrder}/complaints', [CounterOrderController::class, 'storeComplaint'])->name('counter-orders.complaints.store');
        Route::post('/counter-orders/{counterOrder}/complaints/{complaint}/settle', [CounterOrderController::class, 'settleComplaint'])->name('counter-orders.complaints.settle');
        Route::get('/counter-orders/from-sale-session/{saleSession}', [CounterOrderController::class, 'importSaleSession'])->name('counter-orders.sale-session');

        Route::get(
    '/counter-orders/tailors/{tailorId}/rates',
    [CounterOrderController::class, 'getTailorRates']
)->name('counter-orders.tailors.rates');
    });

    Route::middleware('business.permission:storefront.manage')->group(function () {
        Route::get('/storefront', [AdminStorefrontController::class, 'edit'])->name('storefront.edit');
        Route::put('/storefront', [AdminStorefrontController::class, 'update'])->name('storefront.update');
        Route::get('/storefront/settings/{module}', [AdminStorefrontModuleSettingsController::class, 'edit'])
            ->whereIn('module', ['tailoring', 'clothing'])->name('storefront.module-settings.edit');
        Route::put('/storefront/settings/{module}', [AdminStorefrontModuleSettingsController::class, 'update'])
            ->whereIn('module', ['tailoring', 'clothing'])->name('storefront.module-settings.update');
        Route::patch('/storefront/publication', [AdminStorefrontController::class, 'publish'])->name('storefront.publish');
        Route::get('/storefront/preview', [AdminStorefrontController::class, 'preview'])->name('storefront.preview');
        Route::get('/storefront/clothing', [AdminStorefrontClothingController::class, 'index'])->name('storefront.clothing.index');
        Route::put('/storefront/clothing/{cloth}', [AdminStorefrontClothingController::class, 'update'])->name('storefront.clothing.update');
        Route::get('/storefront/merchandising', [AdminStorefrontMerchandisingController::class, 'index'])->name('storefront.merchandising.index');
        Route::post('/storefront/hero-slides', [AdminStorefrontMerchandisingController::class, 'storeHeroSlide'])->name('storefront.hero-slides.store');
        Route::put('/storefront/hero-slides/{heroSlide}', [AdminStorefrontMerchandisingController::class, 'updateHeroSlide'])->name('storefront.hero-slides.update');
        Route::delete('/storefront/hero-slides/{heroSlide}', [AdminStorefrontMerchandisingController::class, 'destroyHeroSlide'])->name('storefront.hero-slides.destroy');
        Route::post('/storefront/collections', [AdminStorefrontMerchandisingController::class, 'storeCollection'])->name('storefront.collections.store');
        Route::put('/storefront/collections/{collection}', [AdminStorefrontMerchandisingController::class, 'updateCollection'])->name('storefront.collections.update');
        Route::delete('/storefront/collections/{collection}', [AdminStorefrontMerchandisingController::class, 'destroyCollection'])->name('storefront.collections.destroy');
        Route::post('/storefront/menu-items', [AdminStorefrontMerchandisingController::class, 'storeMenuItem'])->name('storefront.menu-items.store');
        Route::put('/storefront/menu-items/{menuItem}', [AdminStorefrontMerchandisingController::class, 'updateMenuItem'])->name('storefront.menu-items.update');
        Route::delete('/storefront/menu-items/{menuItem}', [AdminStorefrontMerchandisingController::class, 'destroyMenuItem'])->name('storefront.menu-items.destroy');
        Route::get('/storefront/tailoring', [AdminStorefrontTailoringController::class, 'services'])->name('storefront.tailoring.services');
        Route::post('/storefront/tailoring', [AdminStorefrontTailoringController::class, 'storeService'])->name('storefront.tailoring.store');
        Route::put('/storefront/tailoring/{service}', [AdminStorefrontTailoringController::class, 'updateService'])->name('storefront.tailoring.update');
        Route::get('/storefront/inquiries', [AdminStorefrontTailoringController::class, 'inquiries'])->name('storefront.inquiries.index');
        Route::patch('/storefront/inquiries/{inquiry}', [AdminStorefrontTailoringController::class, 'updateInquiry'])->name('storefront.inquiries.update');
        Route::patch('/storefront/inquiries/{inquiry}/payment-verification', [AdminStorefrontTailoringController::class, 'verifyInquiryPayment'])
            ->name('storefront.inquiries.payment-verification');
        Route::get('/storefront/inquiries/{inquiry}/payment-evidence', [AdminStorefrontTailoringController::class, 'inquiryPaymentEvidence'])
            ->name('storefront.inquiries.payment-evidence');
        Route::patch('/storefront/inquiries/{inquiry}/confirm', [AdminStorefrontTailoringController::class, 'confirmBooking'])
            ->name('storefront.inquiries.confirm');
        Route::patch('/storefront/inquiries/{inquiry}/reject', [AdminStorefrontTailoringController::class, 'rejectBooking'])
            ->name('storefront.inquiries.reject');
        Route::get('/storefront/inquiries/{inquiry}/job-sheet', [AdminStorefrontTailoringController::class, 'bookingJobSheet'])
            ->name('storefront.inquiries.job-sheet');
    });
    Route::middleware(['business.permission:clothing.sales', 'subscription.feature:allow_storefront'])->group(function () {
        Route::get('/storefront/orders', [AdminStorefrontOrderController::class, 'index'])->name('storefront.orders.index');
        Route::patch('/storefront/orders/{order}', [AdminStorefrontOrderController::class, 'update'])->name('storefront.orders.update');
        Route::patch('/storefront/orders/{order}/collect-payment', [AdminStorefrontOrderController::class, 'collectPayment'])
            ->name('storefront.orders.collect-payment');
        Route::get('/storefront/orders/{order}/dispatch-print', [AdminStorefrontOrderController::class, 'dispatchPrint'])
            ->name('storefront.orders.dispatch-print');
        Route::patch('/storefront/orders/{order}/payment-verification', [AdminStorefrontOrderController::class, 'verifyPayment'])
            ->name('storefront.orders.payment-verification');
        Route::get('/storefront/orders/{order}/payment-evidence', [AdminStorefrontOrderController::class, 'paymentEvidence'])
            ->name('storefront.orders.payment-evidence');
        Route::post('/storefront/orders/{order}/returns', [AdminStorefrontOrderController::class, 'storeReturn'])
            ->name('storefront.orders.returns.store');
    });

    Route::middleware('business.permission:settings.manage')->group(function () {
        Route::get('setting', [SettingController::class, 'list'])->name('setting.index');
        Route::get('setting/add', [SettingController::class, 'add'])->name('add-setting');
        Route::post('setting/insert', [SettingController::class, 'insert'])->name('insert-setting');
        Route::get('setting/edit/{id}', [SettingController::class, 'edit'])->name('edit-setting');
        Route::post('setting/update/{id}', [SettingController::class, 'update'])->name('update-setting');
        Route::delete('setting/delete/{id}', [SettingController::class, 'delete'])->name('delete-setting');
        Route::patch('setting/active/{id}', [SettingController::class, 'active'])->name('active-setting');
        Route::patch('setting/deactive/{id}', [SettingController::class, 'deactive'])->name('deactive-setting');
        Route::get('order-screen', [OrderScreenSettingController::class, 'edit'])->name('order-screen.edit');
        Route::put('order-screen', [OrderScreenSettingController::class, 'update'])->name('order-screen.update');
        Route::put('order-serial', [OrderScreenSettingController::class, 'updateSerialStyle'])->name('order-serial.update');
        Route::patch('setting/print-spacing', [SettingController::class, 'printSpacing'])->name('setting.print-spacing');
    });
    Route::get('/user-details', [UserController::class, 'index'])->name('users');
    Route::get('/user-edit/{id}', [UserController::class, 'edit'])->name('user.edit');
    Route::put('/user-update/{id}', [UserController::class, 'update'])->name('user.update');

    Route::middleware('business.permission:team.manage')->group(function () {
        Route::get('/team', [BusinessTeamController::class, 'index'])->name('team.index');
        Route::get('/team/employees', [BusinessTeamController::class, 'employees'])->name('team.employees.index');
        Route::get('/team/roles', [BusinessTeamController::class, 'roles'])->name('team.roles.index');
        Route::get('/team/security', [BusinessTeamController::class, 'security'])->name('team.security');
        Route::post('/team/roles', [BusinessTeamController::class, 'storeRole'])->name('team.roles.store');
        Route::get('/team/roles/{role}/edit', [BusinessTeamController::class, 'editRole'])->name('team.roles.edit');
        Route::put('/team/roles/{role}', [BusinessTeamController::class, 'updateRole'])->name('team.roles.update');
        Route::delete('/team/roles/{role}', [BusinessTeamController::class, 'destroyRole'])->name('team.roles.destroy');
        Route::post('/team/employees', [BusinessTeamController::class, 'storeEmployee'])->name('team.employees.store');
        Route::get('/team/employees/{employee}/edit', [BusinessTeamController::class, 'editEmployee'])->name('team.employees.edit');
        Route::put('/team/employees/{employee}', [BusinessTeamController::class, 'updateEmployee'])->name('team.employees.update');
        Route::patch('/team/employees/{employee}/temporary-password', [BusinessTeamController::class, 'resetPassword'])->name('team.employees.password');
        Route::put('/team/password-policy', [BusinessTeamController::class, 'updatePasswordPolicy'])->name('team.password-policy.update');
    });

    Route::middleware('business.permission:expenses.manage')->group(function () {
        Route::get('/expense', [ExpensesController::class, 'index'])->name('expense.index');
        Route::get('/create-expense', [ExpensesController::class, 'create'])->name('expense.create');
        Route::post('/create-expense', [ExpensesController::class, 'insert'])->name('expense.insert');
        Route::get('/expense-edit/{id}', [ExpensesController::class, 'edit'])->name('expense.edit');
        Route::post('/expense-update/{id}', [ExpensesController::class, 'update'])->name('expense.update');
        Route::delete('/expense-delete/{id}', [ExpensesController::class, 'delete'])->name('expense.delete');
        Route::get('/workers-edit/{id}', [ExpensesController::class, 'workersedit'])->name('worker.edit');
        Route::post('/workers-update/{id}', [ExpensesController::class, 'workersupdate'])->name('worker.update');
        Route::delete('/workers-delete/{id}', [ExpensesController::class, 'workersdelete'])->name('worker.delete');
        Route::post('specific-expense', [ExpensesController::class, 'showSpecificExpense'])->name('expense.specific');
        Route::get('/daily-expense', [ExpensesController::class, 'Dailyindex'])->name('dailyexpense.index');
        Route::get('/create-daily-expense', [ExpensesController::class, 'Dailycreate'])->name('dailyexpense.create');
        Route::post('/create-daily-expense', [ExpensesController::class, 'Dailyinsert'])->name('dailyexpense.insert');
        Route::get('/dailyexpense-edit/{id}', [ExpensesController::class, 'Dailyedit'])->name('dailyexpense.edit');
        Route::post('/dailyexpense-update/{id}', [ExpensesController::class, 'Dailyupdate'])->name('dailyexpense.update');
        Route::delete('/dailyexpense-delete/{id}', [ExpensesController::class, 'Dailydelete'])->name('dailyexpense.delete');
        Route::post('daily-specific-expense', [ExpensesController::class, 'showdailySpecificExpense'])->name('dailyexpense.specific');
    });
});

Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'business.status', 'password.changed', 'role:shop_owner', 'subscription.active', 'module:tailoring', 'business.activity'], 'as' => 'admin.'], function () {
    Route::get('/tailoring-dashboard', [HomeController::class, 'tailoring'])->name('dashboard.tailoring');
    // Route::get('/test', function(){
    //     event(new NotificationEvent("Testing Web Socket"));
    //     return response()->json('Event Dispacthed');
    // });

    // Route::get('/notifications-stream', [UserController::class, 'notificationsStream'])->name('notifications-stream');

    Route::middleware('business.permission:tailoring.customers')->group(function () {
        Route::resource('/Customers', CustomerController::class)->except(['index']);
        Route::post('DirectPayment', [CustomerController::class, 'DirectPayment'])->middleware('business.permission:customers.balances')->name('DirectPayment');
        Route::post('RackNo', [CustomerController::class, 'RackNo'])->name('RackNo');
        Route::get('/export-csv-customers', [CsvController::class, 'exportCsv'])->name('customercsv');
        Route::post('/import-csv-customers', [CsvController::class, 'importCsv'])->name('customerscsv');
    });

    // Sale
    Route::middleware('business.permission:tailoring.orders')->group(function () {
        Route::get('/sale/create', [CounterOrderController::class, 'legacyGenericSale'])->name('sale.create');
        Route::post('/sale', [SaleController::class, 'store'])->name('sale.store');
        Route::resource('/sale', SaleController::class)->only(['index', 'show', 'edit', 'update', 'destroy']);
        Route::get('sale/print/{id}', [SaleController::class, 'print'])->name('sale-print');
    });

    // OptionTypes
    Route::middleware('business.permission:tailoring.configuration')->group(function () {
        Route::get('/tailoring-workflow', [TailoringWorkflowSettingController::class, 'edit'])->name('tailoring-workflow.edit');
        Route::put('/tailoring-workflow', [TailoringWorkflowSettingController::class, 'update'])->name('tailoring-workflow.update');
        Route::put('/option-source', [OptionTypeController::class, 'updateSource'])->name('option-source.update');
        Route::resource('/OptionType', OptionTypeController::class);
        Route::resource('/Options', OptionsController::class);
        Route::resource('/measurement-fields', MeasurementFieldController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('/measurement-templates/{template}/field-title', [MeasurementTemplateController::class, 'updateFieldTitle'])->name('measurement-templates.field-title');
        Route::resource('/measurement-templates', MeasurementTemplateController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::get('/measurement-templates/{template}/standard-profiles', [StandardMeasurementProfileController::class, 'index'])->name('standard-measurement-profiles.index');
        Route::post('/measurement-templates/{template}/standard-profiles', [StandardMeasurementProfileController::class, 'store'])->name('standard-measurement-profiles.store');
        Route::put('/standard-measurement-profiles/{profile}', [StandardMeasurementProfileController::class, 'update'])->name('standard-measurement-profiles.update');
        Route::delete('/standard-measurement-profiles/{profile}', [StandardMeasurementProfileController::class, 'destroy'])->name('standard-measurement-profiles.destroy');
        Route::get('Options/add/{id}', [OptionsController::class, 'add'])->name('options.add');

        // design
        Route::get('/design', [DesignController::class, 'index'])->name('design.index');
        Route::get('/design/create', [DesignController::class, 'create'])->name('design.create');
        Route::post('/design/store', [DesignController::class, 'store'])->name('design.store');
        Route::get('/design/edit/{id}', [DesignController::class, 'edit'])->name('design.edit');
        Route::post('/design/update/{id}', [DesignController::class, 'update'])->name('design.update');
        Route::delete('/design/delete/{id}', [DesignController::class, 'delete'])->name('design.delete');
        Route::get('/design/price/{id}', [DesignController::class, 'price'])->name('design.price');
        Route::get('Lang-change', [SettingController::class, 'langChange'])->name('language.change');
    });

    // Tailor
    Route::resource('/Tailor', TailorController::class)->middleware('business.permission:tailoring.tailors');
    Route::patch('/Tailor/{id}/restore', [TailorController::class, 'restore'])
        ->middleware('business.permission:tailoring.tailors')
        ->name('Tailor.restore');
    Route::middleware('business.permission:tailoring.workshop')->group(function () {
        Route::get('tailor-jobs', [TailorJobController::class, 'adminIndex'])->name('tailor-jobs.index');
        Route::post('tailor-racks', [TailorJobController::class, 'storeRack'])->name('tailor-racks.store');
        Route::post('offline/sync', [OfflineWorkspaceController::class, 'sync'])->name('offline.sync');
        Route::get('orders/{order}/workforce', [OrderWorkAssignmentController::class, 'index'])->name('orders.workforce.index');
        Route::post('orders/{order}/workforce', [OrderWorkAssignmentController::class, 'store'])->name('orders.workforce.store');
        Route::patch('orders/{order}/workforce/{assignment}/status', [OrderWorkAssignmentController::class, 'updateStatus'])->name('orders.workforce.status');
        Route::patch('tailor-jobs/{order}/status', [TailorJobController::class, 'updateStatus'])->name('tailor-jobs.status');
        Route::patch('tailor-jobs/{order}/assign', [TailorJobController::class, 'assignTailor'])->name('tailor-jobs.assign');
        Route::patch('tailor-jobs/{order}/payment', [TailorJobController::class, 'updatePayment'])->name('tailor-jobs.payment');
        Route::post('tailor-jobs/{order}/notifications/{delivery}/retry', [TailorJobController::class, 'retryNotification'])->name('tailor-jobs.notifications.retry');
        Route::post('order-status', [TailorJobController::class, 'updateLegacyStatus'])->name('order.status');
    });
    Route::middleware('business.permission:tailoring.tailors')->group(function () {
        Route::get('production-workers', [ProductionWorkerController::class, 'index'])->name('production-workers.index');
        Route::get('production-workers/create', [ProductionWorkerController::class, 'create'])->name('production-workers.create');
        Route::post('production-workers', [ProductionWorkerController::class, 'store'])->name('production-workers.store');
        Route::get('production-workers/{worker}', [ProductionWorkerController::class, 'show'])->name('production-workers.show');
        Route::get('production-workers/{worker}/edit', [ProductionWorkerController::class, 'edit'])->name('production-workers.edit');
        Route::put('production-workers/{worker}', [ProductionWorkerController::class, 'update'])->name('production-workers.update');
        Route::post('production-work-types', [ProductionWorkerController::class, 'storeWorkType'])->name('production-work-types.store');
        Route::post('production-workers/{worker}/compensation', [ProductionWorkerController::class, 'storeCompensation'])->name('production-workers.compensation.store');
        Route::post('production-workers/{worker}/payments', [ProductionWorkerController::class, 'payment'])->name('production-workers.payments.store');
        Route::get('tailor-orders/{id}', [TailorController::class, 'tailorRecord'])->name('tailor-orders');
        Route::match(['get', 'post'], 'tailor-report/{id}', [TailorController::class, 'tailorReport'])->name('tailor-report');
        Route::get('tailor-weekly-report-print/{id}', [TailorController::class, 'tailorReportPrint'])->name('report-print');
        Route::get('tailor-rates/{id}', [TailorController::class, 'tailorRates'])->name('tailor-rates');
        Route::post('tailor/addRecord/{id}', [TailorController::class, 'addRecord'])->name('tailor.addRecord');
        Route::post('tailor/addAdvanceRecord/{id}', [TailorController::class, 'addAdnvanceRecord'])->name('tailor.addAdvanceRecord');
        Route::post('tailor/security-deposit/{id}', [TailorController::class, 'updateSecurityDeposit'])->name('tailor.securityDeposit');

        // new route
        Route::post('tailor/cutAdvanceRecord/{id}', [TailorController::class, 'cutAdvanceRecord'])->name('tailor.cutAdvanceRecord');
        Route::post('specific-record/{id}', [TailorController::class, 'showSpecificRecord'])->name('record.specific');

        // Tailor Salary or Rates
        Route::get('salary/{user_id}', [TailorController::class, 'tailorSalary'])->name('tailor.salary');
        Route::get('tailors-rates/create/{id}', [TailorRateController::class, 'create'])->name('tailor-rates.create');
        Route::post('tailors-rates/store/{id}', [TailorRateController::class, 'store'])->name('tailor-rates.store');
        Route::delete('tailors-rates/delete/{id}', [TailorRateController::class, 'destroy'])->name('tailor-rates.delete');
        Route::post('tailor-weakly-print/{id}', [TailorController::class, 'tailor_weekly'])->name('tailor.weekly-print');
    });

    // order
    Route::middleware('business.permission:tailoring.orders')->group(function () {
        Route::get('/customers/{customer}/orders', [OrderController::class, 'customerOrders'])->name('customer.orders');
        Route::get('/order/edit/{id}', [OrderController::class, 'edit'])->name('order.edit');
Route::post('/order/{id}/complaints', [OrderController::class, 'storeTailoringComplaint'])->name('order.complaints.store');
Route::post('/order/{id}/complaints/{complaint}/settle', [OrderController::class, 'settleTailoringComplaint'])->name('order.complaints.settle');
        Route::post('/orders/{order}/cancel', [TailoringComplaintController::class, 'cancelOrder'])->name('orders.cancel');
        Route::post('/tailoring-complaints/{complaint}/decision', [TailoringComplaintController::class, 'decide'])->name('tailoring-complaints.decision');
        Route::post('/tailoring-complaints/{complaint}/recovery', [TailoringComplaintController::class, 'recover'])->name('tailoring-complaints.recovery');
        Route::post('/tailoring-complaints/{complaint}/evidence', [TailoringComplaintController::class, 'evidence'])->name('tailoring-complaints.evidence');
        Route::get('/tailoring-complaints/{complaint}/evidence/{evidence}', [TailoringComplaintController::class, 'download'])->name('tailoring-complaints.evidence.download');
        Route::post('/tailoring-complaints/{complaint}/complete-rework', [TailoringComplaintController::class, 'completeRework'])->name('tailoring-complaints.complete-rework');
        Route::put('/order/update/{id}', [OrderController::class, 'update'])->name('order.update');
        Route::get('/order/{id}', [CounterOrderController::class, 'legacyTailoringCreate'])->name('order.create');
        Route::post('/order/insert', [OrderController::class, 'insert'])->name('order.insert');
        Route::get('/getCustomer', [OrderController::class, 'getCustomer'])->name('getCustomer');
        Route::get('order/print/{id}', [OrderController::class, 'print'])->name('order-print');
        Route::get('order/prints/{id}', [OrderController::class, 'two_prints'])->name('order-prints');
        Route::get('search', [OrderController::class, 'search'])->name('search');
        Route::post('/order/update-rack-no/{orderId}', [OrderController::class, 'updateRackNo'])->name('order.updateRackNo');
        Route::post('/order/order-complete', [OrderController::class, 'orderCompleteNotify'])->name('order.notify');
        Route::post('/save-subscription', [NotificationController::class, 'saveSubscription'])->name('save-subscription');
        Route::post('/save-push-noti', [PushNotificationController::class, 'saveSubscription'])->name('save-push');
    });

    Route::get('/total_orde', [OrderController::class, 'totalOrder'])
        ->middleware('business.permission:tailoring.orders|tailoring.workshop')
        ->name('order.total');
    // routes/web.php (inside your existing admin group)
    Route::get('/total_orders/{order}/production-panel', [OrderController::class, 'productionPanel'])
        ->middleware('business.permission:tailoring.orders|tailoring.workshop')
        ->name('orders.production-panel');

    // csv import and export route
});

Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'business.status', 'password.changed', 'role:stock_seller|shop_owner', 'subscription.active', 'module:clothing', 'business.activity'], 'as' => 'admin.'], function () {
    Route::get('/shop-dashboard', [HomeController::class, 'clothing'])->name('dashboard.clothing');
    Route::middleware('business.permission:clothing.suppliers')->group(function () {
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
        Route::post('/suppliers/{supplier}/payments', [SupplierController::class, 'payment'])->name('suppliers.payment');
        Route::patch('/suppliers/{supplier}/payments/{payment}/purchase', [SupplierController::class, 'linkPayment'])->name('suppliers.payments.link');
    });
    Route::middleware('business.permission:clothing.purchases')->group(function () {
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::patch('/purchases/{purchase}/receive', [PurchaseController::class, 'receive'])->name('purchases.receive');
        Route::patch('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
        Route::post('/purchases/{purchase}/payments', [PurchaseController::class, 'payment'])->name('purchases.payment');
        Route::post('/purchases/{purchase}/returns', [PurchaseController::class, 'returnItem'])->name('purchases.return');
        Route::delete('purchases/{purchase}', [PurchaseController::class, 'destroy'])->name('purchases.destroy');
    });
    Route::middleware('business.permission:clothing.inventory')->group(function () {
        Route::get('/inventory-ledger', [InventoryLedgerController::class, 'index'])->name('inventory-ledger.index');
        Route::post('/inventory-ledger/adjustments', [InventoryLedgerController::class, 'adjust'])->name('inventory-ledger.adjust');
        Route::get('/inventory-valuation', [InventoryLedgerController::class, 'valuation'])->name('inventory-valuation.index');
        // Route::get('/', [HomeController::class, 'index'])->name('admin');
        // ClothType
        Route::resource('/clothtype', ClothTypeController::class);

        // ClothCategory
        Route::resource('/clothcategory', ClothCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('/clothcategory/{clothcategory}/toggle', [ClothCategoryController::class, 'toggle'])->name('clothcategory.toggle');

        // ClothBrand
        Route::resource('/clothbrand', ClothBrandController::class);
        Route::get('/clothbrand/{clothBrand}/qr-label', [ClothBrandController::class, 'qrLabel'])->name('clothbrand.qr-label');

        // Cloth
        Route::resource('/cloth', ClothController::class);
        Route::get('/cloth-set-qr-labels', [ClothController::class, 'qrLabels'])->name('cloth.qr-labels');
        Route::get('/cloth/{cloth}/qr-label', [ClothController::class, 'qrLabel'])->name('cloth.qr-label');
        Route::get('/edit-cloth/{id}/{color}', [ClothController::class, 'editCloth'])->name('edit-cloths');
        Route::post('/delete-cloth', [ClothController::class, 'deleteCloth'])->name('delete-cloths');

        // Cloth Stock
        Route::resource('/stock', ClothStockController::class);

        Route::get('/export-csv-clothes', [CsvController::class, 'exportCsvCloths'])->name('clothscsv');
        Route::post('/import-csv-clothes', [CsvController::class, 'importCsvCloths'])->name('clothescsv');
    });

    Route::get('/getType', [ClothStockController::class, 'getType'])->middleware('business.permission:clothing.sales|clothing.inventory')->name('cloth-type.lookup');

    Route::middleware('business.permission:clothing.sales')->group(function () {
        Route::get('/sales-sessions', [SaleSessionController::class, 'index'])->name('sales-sessions.index');
        Route::get('/sales-sessions/feed', [SaleSessionController::class, 'feed'])->name('sales-sessions.feed');
        Route::get('/sales-sessions/{saleSession}', [SaleSessionController::class, 'show'])->name('sales-sessions.show');
        Route::post('/sales-sessions/{saleSession}/claim', [SaleSessionController::class, 'claim'])->name('sales-sessions.claim');
        Route::post('/sales-sessions/{saleSession}/complete', [SaleSessionController::class, 'complete'])->name('sales-sessions.complete');
        Route::get('/cloths-index', [ClothStockController::class, 'index'])->name('cloths.index');
        Route::get('sellcloth', [CounterOrderController::class, 'legacyClothSale'])->name('sellCloth');
        Route::get('/getSale', [ClothStockController::class, 'getSale'])->name('getSale');

        // Define the route for processing the sell form
        Route::post('stock/sell', [ClothStockController::class, 'sellStock'])->name('sellStock');
        Route::get('/print/{id}/{customerId}', [ClothStockController::class, 'printStock'])->name('printStock');
        Route::patch('/counter-sales/{sale}/cancel', [ClothStockController::class, 'cancelCounterSale'])->name('counter-sales.cancel');
        Route::post('/counter-sales/receipts/{receipt}/returns', [CounterSaleReturnController::class, 'store'])->name('counter-sales.returns.store');

        Route::get('/prints/{id}/{customerId}', [ClothStockController::class, 'printStocks'])->name('printStocks');

        Route::get('/getNmbr', [ClothStockController::class, 'getNmbr'])->name('nmbr');
        Route::get('/getId', [ClothStockController::class, 'getId'])->name('Id');

        Route::post('specific-sales', [ClothStockController::class, 'showSpecificSales'])->name('sales.specific');

        Route::get('/customer-add', [CustomerController::class, 'saleCustomer'])->name('customers.sale');
        Route::post('/customer-add', [CustomerController::class, 'AddsaleCustomer'])->name('addcustomers.sale');
        Route::get('/customers-record', [ClothStockController::class, 'showList'])->name('record');
        Route::get('/customers-detail/{id}', [ClothStockController::class, 'customersDetail'])->name('customers.details');
        Route::delete('/dlt/{id}', [ClothStockController::class, 'dlt'])->name('dlt');
        Route::post('SaleDirectPayment', [CustomerController::class, 'SaleDirectPayment'])->middleware('business.permission:customers.balances')->name('sale-direct-payment');

        Route::get('/all-sales', [AllSalesController::class, 'index'])->name('sales.all');
        Route::get('/total_sale', [ClothStockController::class, 'totalSales'])->name('sales.total');
        Route::get('/total_earning', [ClothStockController::class, 'totalEarning'])->name('earning.total');

        // notifications route
        Route::get('/notify-admin', [NotificationController::class, 'AdminNotifications'])->name('notify');
        Route::get('/notify-user', [NotificationController::class, 'UserNotifications'])->name('user');
        Route::post('/order-complete/{id}', [NotificationController::class, 'orderComplete'])->name('order.complete');

        // Online Orders Route
        Route::get('/Online-Orders', [NotificationController::class, 'showOnlineOrders'])->name('orders.online');
    });
});

Route::group(['middleware' => 'Tailor', 'prefix' => 'tailor'], function () {
    Route::get('tailor-dashboard', [TailorController::class, 'tailor_dashboard']);
    Route::get('tailor-order-list', [TailorJobController::class, 'tailorIndex'])->name('tailor.jobs.index');
    Route::patch('jobs/{order}/status', [TailorJobController::class, 'updateStatus'])->name('tailor.jobs.status');
    Route::post('offline/sync', [OfflineWorkspaceController::class, 'sync'])->name('tailor.offline.sync');
    Route::get('offline/manifest', [OfflineWorkspaceController::class, 'manifest'])->name('tailor.offline.manifest');
    Route::get('logout', [TailorController::class, 'logout']);
    Route::post('tailor-weakly-print/{id}', [TailorController::class, 'tailor_weekly']);
    // order-status
    Route::post('order-status', [TailorJobController::class, 'updateLegacyStatus'])->name('tailor.order.status');
});

Route::get('tailor-login', [TailorController::class, 'tailor_login']);
Route::post('tailor-login', [TailorController::class, 'login'])->middleware('throttle:5,1');

// for user come for shopping
Route::group(['prefix' => 'user', 'middleware' => ['auth', 'role:user'], 'as' => 'user.'], function () {
    Route::get('/home', [SaleCustomerController::class, 'shops'])->name('shops');
    Route::get('/{slug}', [SaleCustomerController::class, 'saleCustomer'])->name('selling');
    Route::get('/{slug}/stock/{id}', [SaleCustomerController::class, 'Stock'])->name('customer.stock');
    Route::post('/{slug}/stock', [SaleCustomerController::class, 'stockSearch'])->name('stock.search');
    Route::get('/{slug}/stock_check/{brand_id}/{type_id}/{color}', [SaleCustomerController::class, 'ShowStock'])->name('customer.stock.show');

    Route::post('/{slug}/add_cart', [CartController::class, 'AddCart'])->name('stock.cart');

    Route::get('/{slug}/show_cart', [CartController::class, 'ShowCart'])->name('cart.show');
    Route::delete('/{slug}/delete_cart/{id}', [CartController::class, 'DeleteCart'])->name('cart.delete');
    Route::post('/{slug}/buy_cart/{id}', [CartController::class, 'BuyCart'])->name('cart.buy');

    Route::post('/{slug}/add_order', [CartController::class, 'AddOrder'])->name('stock.order');
    Route::get('/{slug}/thank_you', [CartController::class, 'ThankYou'])->name('thank_you');

    Route::get('/{slug}/customer-details', [SaleCustomerController::class, 'AccountDetails'])->name('customers.details');
    Route::get('edit/{id}', [SaleCustomerController::class, 'edit'])->name('customers.edit');
    Route::post('update/{id}', [SaleCustomerController::class, 'update'])->name('customers.update');
    Route::delete('/{slug}/delete/{id}', [SaleCustomerController::class, 'delete'])->name('customers.delete');

    Route::get('/{slug}/order-history', [CartController::class, 'ShowOrderHistory'])->name('history');

    Route::patch('/{slug}/cancel-order/{id}', [CartController::class, 'CancelOrder'])->name('order.cancel');

    Route::post('/{slug}/again-order/{id}', [CartController::class, 'AgainOrder'])->name('order.again');
});
