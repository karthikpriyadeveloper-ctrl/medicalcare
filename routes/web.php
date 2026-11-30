<?php

use App\Http\Controllers\Admin\AppointmentController as AdminAppointmentController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DepartmentController as AdminDepartmentController;
use App\Http\Controllers\Admin\DoctorController as AdminDoctorController;
use App\Http\Controllers\Admin\ExpenseController as AdminExpenseController;
use App\Http\Controllers\Admin\NurseController as AdminNurseController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PatientController as AdminPatientController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\SpecializationController as AdminSpecializationController;
use App\Http\Controllers\Admin\SupplierController as AdminSupplierController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VisitController as AdminVisitController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\ReportController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Central\ClinicInstanceController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Clinical\DoctorOrderController;
use App\Http\Controllers\Clinical\PatientRecordController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Doctor\DashboardController as DoctorPanelController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Lab\LaboratoryController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Nurse\DashboardController as NursePanelController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Patient\AddressController as PatientAddressController;
use App\Http\Controllers\Patient\AppointmentController as PatientAppointmentController;
use App\Http\Controllers\Patient\DashboardController as PatientDashboardController;
use App\Http\Controllers\Patient\HistoryController as PatientHistoryController;
use App\Http\Controllers\Patient\OrderController as PatientOrderController;
use App\Http\Controllers\Patient\ProfileController as PatientProfileController;
use App\Http\Controllers\Patient\StaffController as PatientStaffController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Pharmacy\PharmacyController;
use App\Http\Controllers\Reception\DashboardController as ReceptionDashboardController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ThemePreferenceController;
use Illuminate\Support\Facades\Route;

// Persistent Database-Backed Public Media Assets (Survives Ephemeral Container Redeploys)
Route::get('/media/{uuid}', [MediaController::class, 'show'])->whereUuid('uuid')->name('media.show');
Route::post('/theme/preference', [ThemePreferenceController::class, 'update'])->name('theme.preference.update');

// Public Pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about-us', [PageController::class, 'about'])->name('about');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('terms');

Route::get('/contact-us', [ContactController::class, 'index'])->name('contact.index');
Route::post('/contact-us', [ContactController::class, 'store'])->middleware('throttle:public-forms')->name('contact.store');

// Doctors & Services
Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
Route::get('/doctors/{doctor:slug}', [DoctorController::class, 'show'])->name('doctors.show');

Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service:slug}', [ServiceController::class, 'show'])->name('services.show');

// Appointments
Route::get('/book-appointment', [AppointmentController::class, 'create'])->name('appointments.create');
Route::get('/appointments/slots', [AppointmentController::class, 'slots'])->name('appointments.slots');
Route::post('/book-appointment', [AppointmentController::class, 'store'])->middleware('throttle:public-forms')->name('appointments.store');
Route::get('/appointments/confirmation/{appointmentNumber}', [AppointmentController::class, 'confirmation'])->name('appointments.confirmation');

// Pharmacy & Cart
Route::get('/pharmacy', [ShopController::class, 'index'])->name('shop.index');
Route::get('/pharmacy/products/{product:slug}', [ShopController::class, 'show'])->name('shop.show');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{cartItem}', [CartController::class, 'remove'])->name('cart.remove');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Checkout & Razorpay Payment (Authenticated Users)
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/confirmation/{order}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');

    Route::get('/payment/razorpay/{order}', [PaymentController::class, 'razorpay'])->name('payment.razorpay');
    Route::post('/payment/razorpay/{order}/verify', [PaymentController::class, 'verify'])->name('payment.razorpay.verify');
    Route::post('/payment/razorpay/{order}/failed', [PaymentController::class, 'markFailed'])->name('payment.razorpay.failed');

    // Patient Dashboard
    Route::prefix('patient')->name('patient.')->group(function (): void {
        Route::get('/dashboard', [PatientDashboardController::class, 'index'])->name('dashboard');
        Route::get('/history', [PatientHistoryController::class, 'index'])->name('history');
        Route::get('/history/{visit}/print', [PatientHistoryController::class, 'print'])->name('history.print');
        Route::get('/staff', [PatientStaffController::class, 'index'])->name('staff');
        Route::get('/appointments', [PatientAppointmentController::class, 'index'])->name('appointments');
        Route::patch('/appointments/{appointment}/cancel', [PatientAppointmentController::class, 'cancel'])->name('appointments.cancel');

        Route::get('/orders', [PatientOrderController::class, 'index'])->name('orders');
        Route::get('/orders/{order}', [PatientOrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/invoice', [PatientOrderController::class, 'invoice'])->name('orders.invoice');
        Route::patch('/orders/{order}/cancel', [PatientOrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('/orders/{order}/prescription', [PatientOrderController::class, 'downloadPrescription'])->name('orders.prescription');

        Route::get('/profile', [PatientProfileController::class, 'edit'])->name('profile');
        Route::put('/profile', [PatientProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [PatientProfileController::class, 'updatePassword'])->name('profile.password');

        Route::get('/addresses', [PatientAddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [PatientAddressController::class, 'store'])->name('addresses.store');
        Route::put('/addresses/{address}', [PatientAddressController::class, 'update'])->name('addresses.update');
        Route::patch('/addresses/{address}/default', [PatientAddressController::class, 'setDefault'])->name('addresses.default');
        Route::delete('/addresses/{address}', [PatientAddressController::class, 'destroy'])->name('addresses.destroy');
    });
});

// Clinical EMR: Patient Master Records, Vital Signs, Medical History & Private Attachments
Route::prefix('clinic')->name('clinic.')->middleware(['auth', 'active'])->group(function (): void {
    Route::get('/patients', [PatientRecordController::class, 'index'])->middleware('permission:patients.view')->name('patients.index');
    Route::get('/patients/create', [PatientRecordController::class, 'create'])->middleware('permission:patients.create')->name('patients.create');
    Route::post('/patients', [PatientRecordController::class, 'store'])->middleware('permission:patients.create')->name('patients.store');
    Route::get('/patients/{patient}', [PatientRecordController::class, 'show'])->name('patients.show');
    Route::get('/patients/{patient}/edit', [PatientRecordController::class, 'edit'])->middleware('permission:patients.update')->name('patients.edit');
    Route::put('/patients/{patient}', [PatientRecordController::class, 'update'])->middleware('permission:patients.update')->name('patients.update');
    Route::delete('/patients/{patient}', [PatientRecordController::class, 'destroy'])->middleware('permission:patients.update')->name('patients.destroy');
    Route::post('/patients/{patient}/vitals', [PatientRecordController::class, 'storeVitals'])->middleware('permission:vitals.record')->name('patients.vitals.store');
    Route::post('/patients/{patient}/medical-records', [PatientRecordController::class, 'storeMedicalRecord'])->middleware('permission:medical_records.manage')->name('patients.medical-records.store');
    Route::get('/medical-records/{medicalRecord}/attachment', [PatientRecordController::class, 'downloadAttachment'])->name('medical-records.attachment');

    Route::get('/orders', [DoctorOrderController::class, 'index'])->middleware('permission:doctor_orders.view')->name('orders.index');
    Route::post('/orders', [DoctorOrderController::class, 'store'])->middleware('permission:doctor_orders.create')->name('orders.store');
    Route::patch('/orders/{doctorOrder}/execute', [DoctorOrderController::class, 'execute'])->middleware('permission:doctor_orders.execute')->name('orders.execute');
    Route::patch('/orders/{doctorOrder}/cancel', [DoctorOrderController::class, 'cancel'])->middleware('permission:doctor_orders.create')->name('orders.cancel');
});

// Receptionist Panel
Route::prefix('reception')->name('reception.')->middleware(['auth', 'active', 'role:receptionist|admin'])->group(function (): void {
    Route::get('/dashboard', [ReceptionDashboardController::class, 'index'])->name('dashboard');
    Route::post('/walk-in', [ReceptionDashboardController::class, 'registerWalkIn'])->name('walkin');
    Route::post('/check-in/{appointment}', [ReceptionDashboardController::class, 'checkIn'])->name('checkin');
});

// Pharmacy Inventory, Batches & Prescription Dispensing Panel
Route::prefix('pharmacy-desk')->name('pharmacy.')->middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', [PharmacyController::class, 'dashboard'])->middleware('permission:pharmacy.view')->name('dashboard');
    Route::get('/inventory', [PharmacyController::class, 'inventory'])->middleware('permission:pharmacy.view')->name('inventory');
    Route::post('/medicines', [PharmacyController::class, 'storeMedicine'])->middleware('permission:pharmacy.manage')->name('medicines.store');
    Route::put('/medicines/{medicine}', [PharmacyController::class, 'updateMedicine'])->middleware('permission:pharmacy.manage')->name('medicines.update');
    Route::delete('/medicines/{medicine}', [PharmacyController::class, 'destroyMedicine'])->middleware('permission:pharmacy.manage')->name('medicines.destroy');
    Route::post('/medicines/{medicine}/batches', [PharmacyController::class, 'storeBatch'])->middleware('permission:pharmacy.manage')->name('batches.store');
    Route::delete('/batches/{batch}', [PharmacyController::class, 'destroyBatch'])->middleware('permission:pharmacy.manage')->name('batches.destroy');
    Route::post('/prescriptions/{visitPrescription}/dispense', [PharmacyController::class, 'dispensePrescription'])->middleware('permission:prescriptions.dispense')->name('prescriptions.dispense');
});

// Laboratory Catalog, Orders, Specimen Tracking & Private Reports
Route::prefix('lab')->name('lab.')->middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', [LaboratoryController::class, 'dashboard'])->middleware('permission:lab.view')->name('dashboard');
    Route::get('/catalog', [LaboratoryController::class, 'catalog'])->middleware('permission:lab.view')->name('catalog');
    Route::post('/catalog', [LaboratoryController::class, 'storeTest'])->middleware('permission:lab.manage')->name('catalog.store');
    Route::put('/catalog/{labTest}', [LaboratoryController::class, 'updateTest'])->middleware('permission:lab.manage')->name('catalog.update');
    Route::delete('/catalog/{labTest}', [LaboratoryController::class, 'destroyTest'])->middleware('permission:lab.manage')->name('catalog.destroy');
    Route::post('/orders', [LaboratoryController::class, 'storeOrder'])->middleware('permission:lab.order')->name('orders.store');
    Route::get('/orders/{labOrder}', [LaboratoryController::class, 'showOrder'])->name('orders.show');
    Route::patch('/orders/{labOrder}/collect', [LaboratoryController::class, 'collectSample'])->middleware('permission:lab.manage')->name('orders.collect');
    Route::put('/orders/{labOrder}/results', [LaboratoryController::class, 'updateResults'])->middleware('permission:lab.manage')->name('orders.results');
    Route::get('/orders/{labOrder}/report', [LaboratoryController::class, 'downloadReport'])->name('orders.report');
});

// Unified Clinic Billing, Invoices, Payments, Refunds & Analytics Reports
Route::prefix('billing')->name('billing.')->middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', [BillingController::class, 'dashboard'])->middleware('permission:invoices.view')->name('dashboard');
    Route::post('/invoices', [BillingController::class, 'store'])->middleware('permission:invoices.create')->name('invoices.store');
    Route::get('/invoices/{invoice}', [BillingController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/payments', [BillingController::class, 'storePayment'])->middleware('permission:payments.record')->name('invoices.payments.store');
    Route::post('/invoices/{invoice}/refunds', [BillingController::class, 'storeRefund'])->middleware('permission:payments.refund')->name('invoices.refunds.store');
    Route::patch('/invoices/{invoice}/void', [BillingController::class, 'void'])->middleware('permission:invoices.manage')->name('invoices.void');
});

Route::prefix('reports')->name('reports.')->middleware(['auth', 'active'])->group(function (): void {
    Route::get('/', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('index');
    Route::get('/export', [ReportController::class, 'exportCsv'])->middleware('permission:reports.export')->name('export');
});

// Central Super Admin Control Plane (Isolated Multi-Instance Provisioning & Backups)
Route::prefix('central')->name('central.')->middleware(['auth', 'active', 'app.mode:central', 'permission:clinics.manage'])->group(function (): void {
    Route::get('/clinics', [ClinicInstanceController::class, 'index'])->name('clinics.index');
    Route::post('/clinics', [ClinicInstanceController::class, 'store'])->name('clinics.store');
    Route::get('/clinics/{clinicInstance}', [ClinicInstanceController::class, 'show'])->name('clinics.show');
    Route::patch('/clinics/{clinicInstance}/status', [ClinicInstanceController::class, 'toggleStatus'])->name('clinics.status');
    Route::post('/clinics/{clinicInstance}/backup', [ClinicInstanceController::class, 'triggerBackup'])->name('clinics.backup');
});

// Nurse Panel (Walk-In Registration, Weight/BP Vitals -> Doctor -> Live Notification -> Injection/Tablets -> Bill & WhatsApp)
Route::prefix('nurse')->name('nurse.')->middleware(['auth', 'nurse'])->group(function (): void {
    Route::get('/dashboard', [NursePanelController::class, 'index'])->name('dashboard');
    Route::post('/walk-in', [NursePanelController::class, 'storeWalkIn'])->name('walkin');
    Route::post('/check-in/{appointment}', [NursePanelController::class, 'checkIn'])->name('checkin');
    Route::get('/orders/{visit}', [NursePanelController::class, 'showOrder'])->name('orders.show');
    Route::put('/orders/{visit}/complete', [NursePanelController::class, 'completeAndBill'])->name('orders.complete');
    Route::get('/orders/{visit}/whatsapp', [NursePanelController::class, 'sendWhatsapp'])->name('orders.whatsapp');
    Route::get('/orders/{visit}/print', [NursePanelController::class, 'print'])->name('orders.print');
    Route::get('/notifications/poll', [NursePanelController::class, 'pollNotifications'])->name('notifications.poll');
    Route::get('/appointments', [NursePanelController::class, 'appointments'])->name('appointments');
    Route::get('/history', [NursePanelController::class, 'history'])->name('history');
    Route::get('/staff', [NursePanelController::class, 'staff'])->name('staff');
});

// Doctor Panel (Waiting Patients from Nurse -> Consult -> Prescribe Injections & Ordered Tablets -> Send to Nurse)
Route::prefix('doctor')->name('doctor.')->middleware(['auth', 'doctor'])->group(function (): void {
    Route::get('/dashboard', [DoctorPanelController::class, 'index'])->name('dashboard');
    Route::get('/consult/{visit}', [DoctorPanelController::class, 'consult'])->name('consult');
    Route::put('/consult/{visit}', [DoctorPanelController::class, 'sendToNurse'])->name('consult.save');
    Route::get('/queue/poll', [DoctorPanelController::class, 'pollQueue'])->name('queue.poll');
    Route::get('/visits/{visit}/print', [DoctorPanelController::class, 'print'])->name('visits.print');
    Route::get('/history', [DoctorPanelController::class, 'history'])->name('history');
    Route::get('/appointments', [DoctorPanelController::class, 'appointments'])->name('appointments');
    Route::get('/staff', [DoctorPanelController::class, 'staff'])->name('staff');
});

// Admin Portal
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/queue', [AdminVisitController::class, 'queue'])->name('queue.index');
    Route::post('/queue/walk-in', [AdminVisitController::class, 'storeWalkIn'])->name('queue.walkin');
    Route::post('/queue/check-in/{appointment}', [AdminVisitController::class, 'checkIn'])->name('queue.checkin');

    Route::get('/visits', [AdminVisitController::class, 'index'])->name('visits.index');
    Route::get('/visits/{visit}', [AdminVisitController::class, 'show'])->name('visits.show');
    Route::put('/visits/{visit}', [AdminVisitController::class, 'update'])->name('visits.update');
    Route::get('/visits/{visit}/print', [AdminVisitController::class, 'print'])->name('visits.print');

    Route::get('/doctors/schedules', [AdminDoctorController::class, 'schedules'])->name('doctors.schedules');
    Route::put('/doctors/{doctor}/schedules', [AdminDoctorController::class, 'updateSchedule'])->name('doctors.schedules.update');
    Route::resource('doctors', AdminDoctorController::class)->except(['show']);
    Route::get('/nurses', [AdminNurseController::class, 'index'])->name('nurses.index');
    Route::post('/nurses', [AdminNurseController::class, 'store'])->name('nurses.store');
    Route::put('/nurses/{nurse}', [AdminNurseController::class, 'update'])->name('nurses.update');
    Route::delete('/nurses/{nurse}', [AdminNurseController::class, 'destroy'])->name('nurses.destroy');

    Route::get('/departments', [AdminDepartmentController::class, 'index'])->name('departments.index');
    Route::get('/departments/heads', [AdminDepartmentController::class, 'heads'])->name('departments.heads');
    Route::patch('/departments/{department}/head', [AdminDepartmentController::class, 'assignHead'])->name('departments.assign-head');
    Route::post('/departments', [AdminDepartmentController::class, 'store'])->name('departments.store');
    Route::put('/departments/{department}', [AdminDepartmentController::class, 'update'])->name('departments.update');
    Route::delete('/departments/{department}', [AdminDepartmentController::class, 'destroy'])->name('departments.destroy');

    Route::get('/specializations', [AdminSpecializationController::class, 'index'])->name('specializations.index');
    Route::post('/specializations', [AdminSpecializationController::class, 'store'])->name('specializations.store');
    Route::put('/specializations/{specialization}', [AdminSpecializationController::class, 'update'])->name('specializations.update');
    Route::delete('/specializations/{specialization}', [AdminSpecializationController::class, 'destroy'])->name('specializations.destroy');

    Route::get('/suppliers', [AdminSupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/suppliers', [AdminSupplierController::class, 'store'])->name('suppliers.store');
    Route::put('/suppliers/{supplier}', [AdminSupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/suppliers/{supplier}', [AdminSupplierController::class, 'destroy'])->name('suppliers.destroy');

    Route::get('/rooms', [AdminRoomController::class, 'index'])->name('rooms.index');
    Route::post('/rooms', [AdminRoomController::class, 'store'])->name('rooms.store');
    Route::put('/rooms/{room}', [AdminRoomController::class, 'update'])->name('rooms.update');
    Route::delete('/rooms/{room}', [AdminRoomController::class, 'destroy'])->name('rooms.destroy');
    Route::post('/rooms/{room}/beds', [AdminRoomController::class, 'storeBed'])->name('rooms.beds.store');
    Route::put('/beds/{bed}', [AdminRoomController::class, 'updateBed'])->name('beds.update');
    Route::delete('/beds/{bed}', [AdminRoomController::class, 'destroyBed'])->name('beds.destroy');

    Route::get('/expenses', [AdminExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [AdminExpenseController::class, 'store'])->name('expenses.store');
    Route::put('/expenses/{expense}', [AdminExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [AdminExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::resource('services', AdminServiceController::class)->except(['show']);
    Route::resource('products', AdminProductController::class)->except(['show']);

    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/patients', [AdminPatientController::class, 'index'])->name('patients.index');
    Route::get('/patients/{patient}', [AdminPatientController::class, 'show'])->name('patients.show');
    Route::patch('/patients/{patient}/toggle', [AdminPatientController::class, 'toggleStatus'])->name('patients.toggle');

    Route::get('/appointments', [AdminAppointmentController::class, 'index'])->name('appointments.index');
    Route::patch('/appointments/{appointment}/status', [AdminAppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::delete('/appointments/{appointment}', [AdminAppointmentController::class, 'destroy'])->name('appointments.destroy');

    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
    Route::patch('/orders/{order}/prescription', [AdminOrderController::class, 'verifyPrescription'])->name('orders.prescription.verify');
    Route::get('/orders/{order}/prescription', [AdminOrderController::class, 'downloadPrescription'])->name('orders.prescription.download');

    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
    Route::patch('/payments/{payment}/status', [AdminPaymentController::class, 'updateStatus'])->name('payments.status');

    Route::get('/testimonials', [AdminTestimonialController::class, 'index'])->name('testimonials.index');
    Route::post('/testimonials', [AdminTestimonialController::class, 'store'])->name('testimonials.store');
    Route::put('/testimonials/{testimonial}', [AdminTestimonialController::class, 'update'])->name('testimonials.update');
    Route::delete('/testimonials/{testimonial}', [AdminTestimonialController::class, 'destroy'])->name('testimonials.destroy');

    Route::get('/messages', [AdminContactMessageController::class, 'index'])->name('messages.index');
    Route::patch('/messages/{message}', [AdminContactMessageController::class, 'update'])->name('messages.update');
    Route::delete('/messages/{message}', [AdminContactMessageController::class, 'destroy'])->name('messages.destroy');

    Route::resource('users', AdminUserController::class)->except(['show']);
    Route::patch('/users/{user}/toggle', [AdminUserController::class, 'toggleStatus'])->name('users.toggle');

    Route::get('/roles', [AdminRoleController::class, 'index'])->name('roles.index');
    Route::put('/roles/{role}', [AdminRoleController::class, 'update'])->name('roles.update');
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');

    Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
});
