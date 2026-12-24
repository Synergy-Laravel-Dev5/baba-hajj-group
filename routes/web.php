<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BankReportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpenseTransactionController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserActivityController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\TrainingSessionController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\AirlineController;
use App\Http\Controllers\TrainController;
use App\Http\Controllers\HajjApplicationController;
use App\Http\Controllers\FlightController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\TravelRouteController;
use App\Http\Controllers\TransportAllocationController;
use App\Http\Controllers\VisaDocumentController;
use App\Http\Controllers\HajjReadinessController;
use App\Http\Controllers\FlightSeatBlockController;
use App\Http\Controllers\ArrivalGroupController;
use App\Http\Controllers\DepartureGroupController;
use App\Http\Controllers\HajiGroupController;
use App\Http\Controllers\RoomInventoryController;
use App\Http\Controllers\RoomTypeController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\CheckInReportController;
use App\Http\Controllers\MaktabReportController;
use App\Http\Controllers\PersonReportController;
use App\Http\Controllers\FlightReportController;
use App\Http\Controllers\RoomingListController;
use App\Http\Controllers\HotelPersonReportController;
use App\Http\Controllers\BusAssignmentController;
use App\Http\Controllers\PilgrimPassController;
use App\Http\Controllers\PilgrimDocumentController;
use App\Http\Controllers\HajjSeasonController;
use App\Http\Controllers\HotelSaleController;
use App\Http\Controllers\MobileOps\GalleryController;
use App\Http\Controllers\MobileOps\HajjBookController;
use App\Http\Controllers\MobileOps\HujjajGuidelineController;
use App\Http\Controllers\MobileOps\TutorialVideosController;
use App\Http\Controllers\MobileOps\UmrahPackageController;
use App\Http\Controllers\MobileOps\DomesticPackageController;
use App\Http\Controllers\MobileOps\InternationalPackageController;
use App\Http\Controllers\MobileOps\VisaCountryController;
use App\Http\Controllers\MobileOps\VisaInquiryController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::controller(HajjApplicationController::class)->group(function () {
    Route::get('/hajj-application/{package_id?}', 'form')->name('hajj-application.form');
    Route::post('/hajj-application/submit', 'submit')->name('hajj-application.submit');
    Route::get('/hajj-application/success/{id}', 'success')->name('hajj-application.success');
});

Route::get('/booking/{booking}/hajj-agreement', [BookingController::class, 'agreement'])->middleware('signed')->name('booking.agreement');
Route::post('/save-agreement-signature', [BookingController::class, 'saveAgreementSignature'])->name('save.agreement.signature');
// URL::signedRoute('booking.agreement',['booking' => $booking->id]);

// Public Live Mobile E-Pass (accessible by scanning QR code on ID badge)
Route::get('pilgrim/e-pass/{id}', [PilgrimPassController::class, 'show'])->name('pilgrim.epass');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/welcome', function () {
        return redirect()->route('dashboard');
    })->name('welcome');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/change-password', [AuthController::class, 'changePassword'])->name('change.password');
    Route::post('/change-password', [AuthController::class, 'changePasswordPost'])->name('change.password.post');

    // Direct root aliases for Hajj Season
    Route::get('/hajj-season', [HajjSeasonController::class, 'index']);
    Route::get('/hajj-seasons', [HajjSeasonController::class, 'index']);

    Route::prefix('admin')->group(function () {
        Route::controller(RoleController::class)
            ->prefix('role')
            ->group(function () {
                Route::get('/', 'index')->name('role.index');
                Route::get('create', 'create')->name('role.create');
                Route::post('store', 'store')->name('role.store');
                Route::get('edit/{id}', 'edit')->name('role.edit');
                Route::put('update/{id}', 'update')->name('role.update');
                Route::delete('delete/{id}', 'destroy')->name('role.delete');
                Route::get('trash', 'trash')->name('role.trash');
                Route::put('restore/{id}', 'restore')->name('role.restore');
            });

        /*
        |-------------------------
        | USER MODULE (FIXED)
        |-------------------------
        */
        Route::controller(UserController::class)
            ->prefix('user')
            ->group(function () {
                Route::get('/', 'index')->name('user.index');
                Route::get('create', 'create')->name('user.create');
                Route::post('store', 'store')->name('user.store');
                Route::get('edit/{id}', 'edit')->name('user.edit');
                Route::put('update/{id}', 'update')->name('user.update');
                Route::delete('delete/{id}', 'destroy')->name('user.delete');
                Route::get('trash', 'trash')->name('user.trash');
                Route::get('restore/{id}', 'restore')->name('user.restore');
            });

        Route::controller(UserActivityController::class)
            ->prefix('user_activity')
            ->group(function () {
                Route::get('/', 'index')->name('user_activity.index');
            });

        Route::controller(ClientController::class)
            ->prefix('client')
            ->group(function () {
                Route::get('/',            'index')->name('client.index');
                Route::get('create',       'create')->name('client.create');
                Route::post('store',       'store')->name('client.store');
                Route::get('edit/{id}',    'edit')->name('client.edit');
                Route::put('update/{id}',  'update')->name('client.update');
                Route::delete('delete/{id}', 'destroy')->name('client.delete');
                Route::get('trash',        'trash')->name('client.trash');
                Route::get('restore/{id}', 'restore')->name('client.restore');
            });

        Route::controller(BookingController::class)
            ->prefix('booking')
            ->group(function () {
                Route::get('/',            'index')->name('booking.index');
                Route::get('next-package-code', 'getNextPackageCode')->name('booking.next-package-code');
                Route::get('create',       'create')->name('booking.create');
                Route::post('store',       'store')->name('booking.store');
                Route::get('show/{id}',    'show')->name('booking.show');
                Route::get('edit/{id}',    'edit')->name('booking.edit');
                Route::put('update/{id}',  'update')->name('booking.update');
                Route::delete('delete/{id}', 'destroy')->name('booking.delete');
                Route::get('trash',        'trash')->name('booking.trash');
                Route::get('prefix-report', 'prefixReport')->name('booking.prefix-report');
                Route::get('restore/{id}', 'restore')->name('booking.restore');
                Route::get('voucher/{booking}', 'voucher')->name('booking.voucher');
                Route::get('invoice/{booking}', 'invoice')->name('booking.invoice');
                Route::get('invoice/{booking}/pdf', 'invoicePdf')->name('booking.invoice.pdf');
                Route::delete('{booking}/person/{person}', 'deletePerson')->name('booking.person.delete');
            });

        Route::controller(PilgrimPassController::class)->group(function () {
            Route::get('pilgrim/badge/{id}', 'badge')->name('pilgrim.badge');
            Route::get('booking/{booking}/badges', 'bulkBadges')->name('pilgrim.bulk-badges');
        });

        Route::controller(PilgrimDocumentController::class)
            ->prefix('documents')
            ->name('documents.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('booking/{id}', 'fetchBooking')->name('booking');
                Route::post('scan-passport', 'scanPassport')->name('scan-passport');
                Route::post('person/{id}/upload', 'upload')->name('upload');
                Route::post('person/{id}/upload-passport', 'uploadPassport')->name('upload-passport');
                Route::post('person/{id}/password', 'updatePassword')->name('password');
                Route::post('person/{id}/update-all', 'updateAll')->name('update-all');
                Route::delete('person/{id}/delete/{type}', 'deleteDocument')->name('delete');
                Route::get('booking/{id}/zip', 'downloadZip')->name('zip');
            });

        Route::controller(ArrivalGroupController::class)
            ->prefix('arrival-group')
            ->group(function () {
                Route::get('/',            'index')->name('arrival-group.index');
                Route::get('create',       'create')->name('arrival-group.create');
                Route::post('store',       'store')->name('arrival-group.store');
                Route::get('show/{id}',    'show')->name('arrival-group.show');
                Route::get('edit/{id}',    'edit')->name('arrival-group.edit');
                Route::put('update/{id}',  'update')->name('arrival-group.update');
                Route::delete('delete/{id}', 'destroy')->name('arrival-group.delete');
            });

        Route::controller(DepartureGroupController::class)
            ->prefix('departure-group')
            ->group(function () {
                Route::get('/',            'index')->name('departure-group.index');
                Route::get('create',       'create')->name('departure-group.create');
                Route::post('store',       'store')->name('departure-group.store');
                Route::get('show/{id}',    'show')->name('departure-group.show');
                Route::get('edit/{id}',    'edit')->name('departure-group.edit');
                Route::put('update/{id}',  'update')->name('departure-group.update');
                Route::delete('delete/{id}', 'destroy')->name('departure-group.delete');
            });

        Route::controller(HajiGroupController::class)
            ->prefix('haji-group')
            ->group(function () {
                Route::get('/',            'index')->name('haji-group.index');
                Route::get('create',       'create')->name('haji-group.create');
                Route::post('store',       'store')->name('haji-group.store');
                Route::get('show/{id}',    'show')->name('haji-group.show');
                Route::get('edit/{id}',    'edit')->name('haji-group.edit');
                Route::put('update/{id}',  'update')->name('haji-group.update');
                Route::delete('delete/{id}', 'destroy')->name('haji-group.delete');
                Route::post('smart-split/{id}', 'smartSplitBus')->name('haji-group.smart-split-bus');
                Route::post('transfer-persons/{id}', 'transferPersons')->name('haji-group.transfer-persons');
            });

        Route::controller(RoomInventoryController::class)
            ->prefix('room-inventory')
            ->group(function () {
                Route::get('/',            'index')->name('room-inventory.index');
                Route::get('create',       'create')->name('room-inventory.create');
                Route::post('store',       'store')->name('room-inventory.store');
                Route::get('edit/{id}',    'edit')->name('room-inventory.edit');
                Route::put('update/{id}',  'update')->name('room-inventory.update');
                Route::delete('delete/{id}', 'destroy')->name('room-inventory.delete');
            });

        Route::controller(HotelSaleController::class)
            ->prefix('hotel-sales')
            ->group(function () {
                Route::get('/',            'index')->name('hotel-sales.index');
                Route::get('create',       'create')->name('hotel-sales.create');
                Route::post('store',       'store')->name('hotel-sales.store');
                Route::get('show/{id}',    'show')->name('hotel-sales.show');
                Route::get('edit/{id}',    'edit')->name('hotel-sales.edit');
                Route::put('update/{id}',  'update')->name('hotel-sales.update');
                Route::delete('delete/{id}', 'destroy')->name('hotel-sales.delete');
            });

        Route::controller(ExpenseController::class)
            ->prefix('expense')
            ->group(function () {

                Route::get('/', 'index')->name('expense.index');
                Route::get('create', 'create')->name('expense.create');
                Route::post('store', 'store')->name('expense.store');

                Route::get('edit/{id}', 'edit')->name('expense.edit');
                Route::put('update/{id}', 'update')->name('expense.update');

                Route::delete('delete/{id}', 'destroy')->name('expense.delete');
                Route::get('trash', 'trash')->name('expense.trash');
                Route::get('restore/{id}', 'restore')->name('expense.restore');
            });

        Route::controller(ExpenseTransactionController::class)
            ->prefix('expense-transaction')
            ->group(function () {
                Route::get('/', 'index')->name('expense.transaction.index');
                Route::get('create', 'create')->name('expense.transaction.create');
                Route::post('store', 'store')->name('expense.transaction.store');
                Route::get('edit/{id}', 'edit')->name('expense.transaction.edit');
                Route::put('update/{id}', 'update')->name('expense.transaction.update');
                Route::delete('delete/{id}', 'destroy')->name('expense.transaction.delete');
                Route::get('report/filter', 'reportFilter')->name('expense.transaction.report.filter');
                Route::match(['get', 'post'], 'report', 'report')->name('expense.transaction.report');
            });

        Route::controller(InvoiceController::class)
            ->prefix('invoice')
            ->group(function () {
                Route::get('/',             'index')->name('invoice.index');
                Route::get('create',        'create')->name('invoice.create');
                Route::post('store',        'store')->name('invoice.store');
                Route::get('show/{id}',     'show')->name('invoice.show');
                Route::get('pdf/{id}',      'pdf')->name('invoice.pdf');
                Route::get('edit/{id}',     'edit')->name('invoice.edit');
                Route::put('update/{id}',   'update')->name('invoice.update');
                Route::post('payment/{id}', 'recordPayment')->name('invoice.payment');
                Route::delete('delete/{id}', 'destroy')->name('invoice.delete');
            });

        Route::controller(BankController::class)
            ->prefix('bank')
            ->group(function () {
                Route::get('/', 'index')->name('bank.index');
                Route::get('create', 'create')->name('bank.create');
                Route::post('store', 'store')->name('bank.store');
                Route::get('edit/{bank}', 'edit')->name('bank.edit');
                Route::put('update/{bank}', 'update')->name('bank.update');
                Route::patch('toggle-status/{bank}', 'toggleStatus')->name('bank.toggle-status');
                Route::delete('delete/{bank}', 'destroy')->name('bank.destroy');
                Route::get('ledger/{bank}', 'ledger')->name('bank.ledger');
            });

        Route::controller(BankReportController::class)
            ->prefix('bank-report')
            ->group(function () {
                Route::get('/', 'reportFilter')->name('bank-report.index');
                Route::get('filter', 'reportFilter')->name('bank-report.filter');
                Route::match(['get', 'post'], 'view', 'report')->name('bank-report.report');
                Route::get('pdf', 'reportPdf')->name('bank-report.pdf');
            });


        Route::controller(TransactionController::class)
            ->prefix('transaction')
            ->group(function () {
                Route::get('/', 'index')->name('transaction.index');
                Route::get('create', 'create')->name('transaction.create');
                Route::post('store', 'store')->name('transaction.store');
                Route::get('trash', 'trash')->name('transaction.trash');
                Route::post('restore/{id}', 'restore')->name('transaction.restore');
                Route::get('ledger/filter', 'ledgerFilter')->name('transaction.ledger.filter');
                Route::post('ledger/view', 'ledgerView')->name('transaction.ledger.view');
                Route::get('company-ledger/filter', 'companyLedgerFilter')->name('transaction.company-ledger.filter');
                Route::get('company-ledger/view', 'companyLedgerView')->name('transaction.company-ledger.view');
                Route::get('show/{id}', 'show')->name('transaction.show');
                Route::get('edit/{id}', 'edit')->name('transaction.edit');
                Route::put('update/{id}', 'update')->name('transaction.update');
                Route::post('delete/{id}', 'destroy')->name('transaction.destroy');
                Route::get('invoice/filter', 'invoiceFilter')->name('transaction.invoice.filter');
                Route::get('invoice/{id}', 'invoice')->name('transaction.invoice');
            });

        Route::controller(CompanyController::class)->prefix('company')->group(function () {
            Route::get('/', 'index')->name('company.index');
            Route::get('create', 'create')->name('company.create');
            Route::post('store', 'store')->name('company.store');
            Route::get('show/{id}', 'show')->name('company.show');
            Route::get('edit/{id}', 'edit')->name('company.edit');
            Route::delete('delete/{id}', 'destroy')->name('company.delete');
            Route::put('update/{id}', 'update')->name('company.update');
            Route::get('trash', 'trash')->name('company.trash');
            Route::get('restore/{id}', 'restore')->name('company.restore');
        });

        Route::controller(SupplierController::class)->prefix('supplier')->group(function () {
            Route::get('/', 'index')->name('supplier.index');
            Route::get('create', 'create')->name('supplier.create');
            Route::post('store', 'store')->name('supplier.store');
            Route::get('show/{id}', 'show')->name('supplier.show');
            Route::get('edit/{id}', 'edit')->name('supplier.edit');
            Route::delete('delete/{id}', 'destroy')->name('supplier.delete');
            Route::put('update/{id}', 'update')->name('supplier.update');
            Route::get('trash', 'trash')->name('supplier.trash');
            Route::get('restore/{id}', 'restore')->name('supplier.restore');
            Route::delete('force-delete/{id}', 'forceDelete')->name('supplier.force-delete');
        });

        Route::controller(PackageController::class)
            ->prefix('package')->group(function () {
                Route::get('/', 'index')->name('package.index');
                Route::get('next-code', 'getNextCode')->name('package.next-code');
                Route::get('create', 'create')->name('package.create');
                Route::post('store', 'store')->name('package.store');
                Route::get('edit/{id}', 'edit')->name('package.edit');
                Route::get('show/{id}', 'show')->name('package.show');
                Route::get('pdf/{id}', 'pdf')->name('package.pdf');
                Route::put('update/{id}', 'update')->name('package.update');
                Route::delete('delete/{id}', 'destroy')->name('package.delete');
                Route::get('trash', 'trash')->name('package.trash');
                Route::get('restore/{id}', 'restore')->name('package.restore');
            });

        Route::controller(HajjSeasonController::class)
            ->prefix('hajj-seasons')->group(function () {
                Route::get('/', 'index')->name('hajj-season.index');
                Route::post('store', 'store')->name('hajj-season.store');
                Route::put('update/{id}', 'update')->name('hajj-season.update');
                Route::post('activate/{id}', 'setActive')->name('hajj-season.activate');
                Route::delete('delete/{id}', 'destroy')->name('hajj-season.delete');
            });

        Route::controller(HajjSeasonController::class)
            ->prefix('hajj-season')->group(function () {
                Route::get('/', 'index');
                Route::post('store', 'store');
                Route::put('update/{id}', 'update');
                Route::post('activate/{id}', 'setActive');
                Route::delete('delete/{id}', 'destroy');
            });

        Route::controller(HajjApplicationController::class)
            ->prefix('hajj-application')->group(function () {
                Route::get('/', 'index')->name('hajj-application.index');
                Route::get('show/{id}', 'show')->name('hajj-application.show');
                Route::patch('status/{id}', 'updateStatus')->name('hajj-application.updateStatus');
                Route::delete('delete/{id}', 'destroy')->name('hajj-application.delete');
            });

        Route::controller(TrainingSessionController::class)
            ->prefix('training-session')->group(function () {
                Route::get('/', 'index')->name('training-session.index');
                Route::get('create', 'create')->name('training-session.create');
                Route::post('store', 'store')->name('training-session.store');
                Route::get('edit/{id}', 'edit')->name('training-session.edit');
                Route::put('update/{id}', 'update')->name('training-session.update');
                Route::delete('delete/{id}', 'destroy')->name('training-session.delete');
            });

        Route::controller(LeadController::class)->prefix('lead')->group(function () {
            Route::get('/', 'index')->name('lead.index');
            Route::get('create', 'create')->name('lead.create');
            Route::post('store', 'store')->name('lead.store');
            Route::get('show/{lead}', 'show')->name('lead.show');
            Route::get('edit/{lead}', 'edit')->name('lead.edit');
            Route::put('update/{lead}', 'update')->name('lead.update');
            Route::delete('delete/{lead}', 'destroy')->name('lead.delete');
            Route::get('trash', 'trash')->name('lead.trash');
            Route::get('restore/{id}', 'restore')->name('lead.restore');
        });

        Route::post('/leads/{lead}/follow-ups', [FollowUpController::class, 'store'])->name('followUp.store');
        Route::post('/follow-ups/{followUp}/take', [FollowUpController::class, 'take'])->name('followUp.take');

        Route::controller(HotelController::class)
            ->prefix('hotel')->group(function () {
                Route::get('/', 'index')->name('hotel.index');
                Route::get('create', 'create')->name('hotel.create');
                Route::post('store', 'store')->name('hotel.store');
                Route::get('edit/{id}', 'edit')->name('hotel.edit');
                Route::put('update/{id}', 'update')->name('hotel.update');
                Route::delete('delete/{id}', 'destroy')->name('hotel.delete');
                Route::get('trash', 'trash')->name('hotel.trash');
                Route::get('restore/{id}', 'restore')->name('hotel.restore');
            });

        Route::controller(RoomTypeController::class)
            ->prefix('room-type')->group(function () {
                Route::get('/', 'index')->name('room-type.index');
                Route::get('create', 'create')->name('room-type.create');
                Route::post('store', 'store')->name('room-type.store');
                Route::get('edit/{id}', 'edit')->name('room-type.edit');
                Route::put('update/{id}', 'update')->name('room-type.update');
                Route::delete('delete/{id}', 'destroy')->name('room-type.delete');
                Route::get('trash', 'trash')->name('room-type.trash');
                Route::get('restore/{id}', 'restore')->name('room-type.restore');
            });

        Route::controller(MealPlanController::class)
            ->prefix('meal-plan')->group(function () {
                Route::get('/', 'index')->name('meal-plan.index');
                Route::get('create', 'create')->name('meal-plan.create');
                Route::post('store', 'store')->name('meal-plan.store');
                Route::get('edit/{id}', 'edit')->name('meal-plan.edit');
                Route::put('update/{id}', 'update')->name('meal-plan.update');
                Route::delete('delete/{id}', 'destroy')->name('meal-plan.delete');
                Route::get('trash', 'trash')->name('meal-plan.trash');
                Route::get('restore/{id}', 'restore')->name('meal-plan.restore');
            });

        Route::controller(VehicleController::class)
            ->prefix('vehicle')->group(function () {
                Route::get('/', 'index')->name('vehicle.index');
                Route::get('create', 'create')->name('vehicle.create');
                Route::post('store', 'store')->name('vehicle.store');
                Route::get('edit/{id}', 'edit')->name('vehicle.edit');
                Route::put('update/{id}', 'update')->name('vehicle.update');
                Route::delete('delete/{id}', 'destroy')->name('vehicle.delete');
                Route::get('trash', 'trash')->name('vehicle.trash');
                Route::get('restore/{id}', 'restore')->name('vehicle.restore');
            });

        Route::controller(AirlineController::class)
            ->prefix('airline')->group(function () {
                Route::get('/', 'index')->name('airline.index');
                Route::get('create', 'create')->name('airline.create');
                Route::post('store', 'store')->name('airline.store');
                Route::get('edit/{id}', 'edit')->name('airline.edit');
                Route::put('update/{id}', 'update')->name('airline.update');
                Route::delete('delete/{id}', 'destroy')->name('airline.delete');
                Route::get('trash', 'trash')->name('airline.trash');
                Route::get('restore/{id}', 'restore')->name('airline.restore');
            });

        Route::controller(FlightController::class)
            ->prefix('flight')->group(function () {
                Route::get('/', 'index')->name('flight.index');
                Route::get('create', 'create')->name('flight.create');
                Route::post('store', 'store')->name('flight.store');
                Route::get('show/{id}', 'show')->name('flight.show');
                Route::get('edit/{id}', 'edit')->name('flight.edit');
                Route::put('update/{id}', 'update')->name('flight.update');
                Route::delete('delete/{id}', 'destroy')->name('flight.delete');
                Route::get('trash', 'trash')->name('flight.trash');
                Route::get('restore/{id}', 'restore')->name('flight.restore');
            });

        Route::controller(RouteController::class)
            ->prefix('route')->group(function () {
                Route::get('/', 'index')->name('route.index');
                Route::get('create', 'create')->name('route.create');
                Route::post('store', 'store')->name('route.store');
                Route::get('edit/{id}', 'edit')->name('route.edit');
                Route::put('update/{id}', 'update')->name('route.update');
                Route::delete('delete/{id}', 'destroy')->name('route.delete');
                Route::get('trash', 'trash')->name('route.trash');
                Route::get('restore/{id}', 'restore')->name('route.restore');
            });

        Route::controller(TravelRouteController::class)
            ->prefix('travel-route')->group(function () {
                Route::get('/', 'index')->name('travel-route.index');
                Route::get('create', 'create')->name('travel-route.create');
                Route::post('store', 'store')->name('travel-route.store');
                Route::get('show/{id}', 'show')->name('travel-route.show');
                Route::get('edit/{id}', 'edit')->name('travel-route.edit');
                Route::put('update/{id}', 'update')->name('travel-route.update');
                Route::delete('delete/{id}', 'destroy')->name('travel-route.delete');
                Route::get('trash', 'trash')->name('travel-route.trash');
                Route::get('restore/{id}', 'restore')->name('travel-route.restore');
            });

        Route::controller(TrainController::class)
            ->prefix('train')->group(function () {
                Route::get('/', 'index')->name('train.index');
                Route::get('create', 'create')->name('train.create');
                Route::post('store', 'store')->name('train.store');
                Route::get('edit/{id}', 'edit')->name('train.edit');
                Route::put('update/{id}', 'update')->name('train.update');
                Route::delete('delete/{id}', 'destroy')->name('train.delete');
                Route::get('trash', 'trash')->name('train.trash');
                Route::get('restore/{id}', 'restore')->name('train.restore');
            });
        Route::controller(CheckInReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('check-in', 'index')->name('report.check-in');
                Route::get('check-in/export-pdf', 'exportPdf')->name('report.check-in.export-pdf');
                Route::get('check-in/export-excel', 'exportExcel')->name('report.check-in.export-excel');
            });

        Route::controller(HotelPersonReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('hotel-person', 'index')->name('report.hotel-person');
                Route::get('hotel-person/export-pdf', 'exportPdf')->name('report.hotel-person.export-pdf');
                Route::get('hotel-person/export-excel', 'exportExcel')->name('report.hotel-person.export-excel');
            });

        Route::controller(MaktabReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('maktab', 'index')->name('report.maktab');
                Route::get('maktab/export-pdf', 'exportPdf')->name('report.maktab.export-pdf');
                Route::get('maktab/export-excel', 'exportExcel')->name('report.maktab.export-excel');
            });

        Route::controller(PersonReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('persons', 'index')->name('report.person');
                Route::get('persons/export-pdf', 'exportPdf')->name('report.person.export-pdf');
                Route::get('persons/export-excel', 'exportExcel')->name('report.person.export-excel');
            });

        Route::controller(FlightReportController::class)
            ->prefix('reports')->group(function () {
                Route::get('flights', 'index')->name('report.flight');
                Route::get('flights/search-pilgrims', 'searchPilgrims')->name('report.flight.search-pilgrims');
                Route::post('flights/bulk-assign', 'bulkAssignFlight')->name('report.flight.bulk-assign');
                Route::post('flights/scan-ticket', 'scanTicket')->name('report.flight.scan-ticket');
                Route::get('flights/export-pdf', 'exportPdf')->name('report.flight.export-pdf');
                Route::get('flights/export-excel', 'exportExcel')->name('report.flight.export-excel');
                Route::post('flights/{booking}/upload-tickets', 'uploadTickets')->name('report.flight.upload-tickets');
            });

        Route::controller(RoomingListController::class)->group(function () {
            Route::prefix('reports')->group(function () {
                Route::get('rooming-list', 'index')->name('report.rooming-list');
                Route::get('rooming-list/export-pdf', 'exportPdf')->name('report.rooming-list.export-pdf');
                Route::get('rooming-list/export-excel', 'exportExcel')->name('report.rooming-list.export-excel');
                Route::post('rooming-list/adjust-bed', 'adjustBed')->name('report.rooming-list.adjust-bed');
                Route::post('rooming-list/assign-room', 'assignRoom')->name('report.rooming-list.assign-room');
                Route::post('rooming-list/unassign-room', 'unassignRoom')->name('report.rooming-list.unassign-room');
                Route::get('rooming-list/lookup-pilgrims', 'lookupPilgrims')->name('report.rooming-list.lookup-pilgrims');
            });
            Route::get('api/hotel-room/check-capacity', 'checkCapacityApi')->name('api.hotel-room.check-capacity');
        });

        Route::controller(BusAssignmentController::class)->group(function () {
            Route::prefix('transport')->group(function () {
                Route::get('bus-assignment', 'index')->name('transport.bus-assignment');
                Route::post('bus-assignment/create-bus', 'createBus')->name('transport.bus-assignment.create-bus');
                Route::post('bus-assignment/assign', 'assignBus')->name('transport.bus-assignment.assign');
                Route::post('bus-assignment/unassign', 'unassignBus')->name('transport.bus-assignment.unassign');
                Route::post('bus-assignment/update-seat', 'updateSeat')->name('transport.bus-assignment.update-seat');
                Route::get('bus-assignment/export-pdf', 'exportPdf')->name('transport.bus-assignment.export-pdf');
                Route::get('bus-assignment/export-excel', 'exportExcel')->name('transport.bus-assignment.export-excel');
            });
            Route::get('reports/bus-assignment', 'index')->name('report.bus-assignment');
        });

        Route::controller(TransportAllocationController::class)->prefix('transport/allocation')->name('transport.allocation.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('booking/{bookingId}', 'store')->name('store');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
        });

        Route::controller(VisaDocumentController::class)->prefix('visa-documents')->name('visa-documents.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('person/{personId}/upload', 'upload')->name('upload');
            Route::delete('person/{personId}', 'destroy')->name('destroy');
        });

        Route::get('reports/readiness', [HajjReadinessController::class, 'index'])->name('report.readiness');

        Route::controller(FlightSeatBlockController::class)->prefix('flight-blocks')->name('flight-blocks.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
        });

        Route::prefix('mobile-ops')->name('mobile-ops.')->group(function () {
            // Dashboard & Inquiries
            Route::get('/dashboard', [App\Http\Controllers\MobileOps\DashboardController::class, 'index'])->name('dashboard');
            Route::get('/inquiries', [App\Http\Controllers\MobileOps\DashboardController::class, 'inquiries'])->name('inquiries.index');
            Route::post('/inquiries/{id}/status', [App\Http\Controllers\MobileOps\DashboardController::class, 'updateInquiryStatus'])->name('inquiries.status');
            Route::post('/inquiries/{id}/confirm', [App\Http\Controllers\MobileOps\DashboardController::class, 'confirmBooking'])->name('inquiries.confirm');
            Route::get('/api-docs', [App\Http\Controllers\MobileOps\DashboardController::class, 'apiDocs'])->name('api-docs');

            // Live In-App Chat
            Route::get('/chat', [App\Http\Controllers\MobileOps\ChatController::class, 'index'])->name('chat.index');
            Route::get('/chat/{userId}/messages', [App\Http\Controllers\MobileOps\ChatController::class, 'getMessages'])->name('chat.messages');
            Route::post('/chat/{userId}/send', [App\Http\Controllers\MobileOps\ChatController::class, 'sendMessage'])->name('chat.send');

            // App Registered Users
            Route::get('/users', [App\Http\Controllers\MobileOps\AppUserController::class, 'index'])->name('users.index');
            Route::post('/users/{id}/toggle-status', [App\Http\Controllers\MobileOps\AppUserController::class, 'toggleStatus'])->name('users.toggle-status');

            // Gallery / Ziarat CRUD & Trash
            Route::get('/gallery/trash', [GalleryController::class, 'trash'])->name('gallery.trash');
            Route::post('/gallery/{id}/restore', [GalleryController::class, 'restore'])->name('gallery.restore');
            Route::get('/ziarat/trash', [GalleryController::class, 'trash'])->name('ziarat.trash');
            Route::post('/ziarat/{id}/restore', [GalleryController::class, 'restore'])->name('ziarat.restore');
            Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
            Route::post('/gallery', [GalleryController::class, 'store'])->name('gallery.store');
            Route::post('/gallery/{id}/update', [GalleryController::class, 'update'])->name('gallery.update');
            Route::delete('/gallery/{id}', [GalleryController::class, 'destroy'])->name('gallery.destroy');

            // Gallery Individual Images Management
            Route::delete('/gallery/image/{id}', [GalleryController::class, 'deleteImage'])->name('gallery.image.delete');
            Route::post('/gallery/image/{id}/primary', [GalleryController::class, 'setPrimaryImage'])->name('gallery.image.primary');

            // Hajj Information Books & Trash
            Route::get('/books/trash', [HajjBookController::class, 'trash'])->name('books.trash');
            Route::post('/books/{id}/restore', [HajjBookController::class, 'restore'])->name('books.restore');
            Route::get('/books', [HajjBookController::class, 'index'])->name('books.index');
            Route::post('/books', [HajjBookController::class, 'store'])->name('books.store');
            Route::post('/books/{id}/update', [HajjBookController::class, 'update'])->name('books.update');
            Route::delete('/books/{id}', [HajjBookController::class, 'destroy'])->name('books.destroy');

            // Hujjaj Information / Guidelines & Trash
            Route::get('/guidelines/trash', [HujjajGuidelineController::class, 'trash'])->name('guidelines.trash');
            Route::post('/guidelines/{id}/restore', [HujjajGuidelineController::class, 'restore'])->name('guidelines.restore');
            Route::get('/guidelines', [HujjajGuidelineController::class, 'index'])->name('guidelines.index');
            Route::post('/guidelines', [HujjajGuidelineController::class, 'store'])->name('guidelines.store');
            Route::post('/guidelines/{id}/update', [HujjajGuidelineController::class, 'update'])->name('guidelines.update');
            Route::delete('/guidelines/{id}', [HujjajGuidelineController::class, 'destroy'])->name('guidelines.destroy');

            // Hajj Video Tutorials & Trash
            Route::get('/videos/trash', [TutorialVideosController::class, 'trash'])->name('videos.trash');
            Route::post('/videos/{id}/restore', [TutorialVideosController::class, 'restore'])->name('videos.restore');
            Route::get('/videos', [TutorialVideosController::class, 'index'])->name('videos.index');
            Route::post('/videos', [TutorialVideosController::class, 'store'])->name('videos.store');
            Route::post('/videos/{id}/update', [TutorialVideosController::class, 'update'])->name('videos.update');
            Route::delete('/videos/{id}', [TutorialVideosController::class, 'destroy'])->name('videos.destroy');

            // Visa Countries Management & Trash
            Route::get('/visa-countries/trash', [VisaCountryController::class, 'trash'])->name('visa-countries.trash');
            Route::post('/visa-countries/{id}/restore', [VisaCountryController::class, 'restore'])->name('visa-countries.restore');
            Route::get('/visa-countries', [VisaCountryController::class, 'index'])->name('visa-countries.index');
            Route::get('/visa-countries/create', [VisaCountryController::class, 'create'])->name('visa-countries.create');
            Route::post('/visa-countries', [VisaCountryController::class, 'store'])->name('visa-countries.store');
            Route::get('/visa-countries/{id}/edit', [VisaCountryController::class, 'edit'])->name('visa-countries.edit');
            Route::post('/visa-countries/{id}/update', [VisaCountryController::class, 'update'])->name('visa-countries.update');
            Route::delete('/visa-countries/{id}', [VisaCountryController::class, 'destroy'])->name('visa-countries.destroy');

            // Visa Inquiries
            Route::get('/visa-inquiries', [VisaInquiryController::class, 'index'])->name('visa-inquiries.index');
            Route::get('/visa-inquiries/{id}', [VisaInquiryController::class, 'show'])->name('visa-inquiries.show');
            Route::post('/visa-inquiries/{id}/status', [VisaInquiryController::class, 'updateStatus'])->name('visa-inquiries.status');
            Route::delete('/visa-inquiries/{id}', [VisaInquiryController::class, 'destroy'])->name('visa-inquiries.destroy');

            // Hajj Package Module (Mobile Ops Mode)
            Route::get('/hajj-packages', [App\Http\Controllers\MobileOps\HajjPackageController::class, 'index'])->name('hajj-packages.index');
            Route::get('/hajj-packages/create', [App\Http\Controllers\MobileOps\HajjPackageController::class, 'create'])->name('hajj-packages.create');
            Route::get('/hajj-packages/{id}/edit', [App\Http\Controllers\MobileOps\HajjPackageController::class, 'edit'])->name('hajj-packages.edit');
            Route::delete('/hajj-packages/{id}', [App\Http\Controllers\MobileOps\HajjPackageController::class, 'destroy'])->name('hajj-packages.destroy');
            Route::get('/hajj-packages/trash', [App\Http\Controllers\MobileOps\HajjPackageController::class, 'trash'])->name('hajj-packages.trash');
            Route::post('/hajj-packages/{id}/restore', [App\Http\Controllers\MobileOps\HajjPackageController::class, 'restore'])->name('hajj-packages.restore');

            // Umrah Package Module
            Route::get('/umrah-packages', [UmrahPackageController::class, 'index'])->name('umrah-packages.index');
            Route::get('/umrah-packages/create', [UmrahPackageController::class, 'create'])->name('umrah-packages.create');
            Route::post('/umrah-packages', [UmrahPackageController::class, 'store'])->name('umrah-packages.store');
            Route::get('/umrah-packages/{id}/edit', [UmrahPackageController::class, 'edit'])->name('umrah-packages.edit');
            Route::put('/umrah-packages/{id}', [UmrahPackageController::class, 'update'])->name('umrah-packages.update');
            Route::delete('/umrah-packages/{id}', [UmrahPackageController::class, 'destroy'])->name('umrah-packages.destroy');
            Route::get('/umrah-packages/trash', [UmrahPackageController::class, 'trash'])->name('umrah-packages.trash');
            Route::post('/umrah-packages/{id}/restore', [UmrahPackageController::class, 'restore'])->name('umrah-packages.restore');

            // Domestic Package Module
            Route::get('/domestic-packages', [DomesticPackageController::class, 'index'])->name('domestic-packages.index');
            Route::get('/domestic-packages/create', [DomesticPackageController::class, 'create'])->name('domestic-packages.create');
            Route::post('/domestic-packages', [DomesticPackageController::class, 'store'])->name('domestic-packages.store');
            Route::get('/domestic-packages/{id}/edit', [DomesticPackageController::class, 'edit'])->name('domestic-packages.edit');
            Route::put('/domestic-packages/{id}', [DomesticPackageController::class, 'update'])->name('domestic-packages.update');
            Route::delete('/domestic-packages/{id}', [DomesticPackageController::class, 'destroy'])->name('domestic-packages.destroy');
            Route::get('/domestic-packages/trash', [DomesticPackageController::class, 'trash'])->name('domestic-packages.trash');
            Route::post('/domestic-packages/{id}/restore', [DomesticPackageController::class, 'restore'])->name('domestic-packages.restore');

            // International Package Module
            Route::get('/international-packages', [InternationalPackageController::class, 'index'])->name('international-packages.index');
            Route::get('/international-packages/create', [InternationalPackageController::class, 'create'])->name('international-packages.create');
            Route::post('/international-packages', [InternationalPackageController::class, 'store'])->name('international-packages.store');
            Route::get('/international-packages/{id}/edit', [InternationalPackageController::class, 'edit'])->name('international-packages.edit');
            Route::put('/international-packages/{id}', [InternationalPackageController::class, 'update'])->name('international-packages.update');
            Route::delete('/international-packages/{id}', [InternationalPackageController::class, 'destroy'])->name('international-packages.destroy');
            Route::get('/international-packages/trash', [InternationalPackageController::class, 'trash'])->name('international-packages.trash');
            Route::post('/international-packages/{id}/restore', [InternationalPackageController::class, 'restore'])->name('international-packages.restore');
        });
    });
});
