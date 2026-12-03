<?php

use App\Http\Controllers\Admin\AppointmentController as AdminAppointmentController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DepartmentController as AdminDepartmentController;
use App\Http\Controllers\Admin\DoctorController as AdminDoctorController;
use App\Http\Controllers\Admin\FacilityController as AdminFacilityController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\SpecializationController as AdminSpecializationController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SpecializationController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\ThemePreferenceController;
use Illuminate\Support\Facades\Route;

// Persistent Database-Backed Public Media Assets (Survives Ephemeral Container Redeploys)
Route::get('/media/{uuid}', [MediaController::class, 'show'])->whereUuid('uuid')->name('media.show');
Route::post('/theme/preference', [ThemePreferenceController::class, 'update'])->name('theme.preference.update');

// Public Clinic Website (13 Complete Pages)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about-us', [PageController::class, 'about'])->name('about');
Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
Route::get('/doctors/{doctor:slug}', [DoctorController::class, 'show'])->name('doctors.show');
Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
Route::get('/departments/{department:slug}', [DepartmentController::class, 'show'])->name('departments.show');
Route::get('/specializations', [SpecializationController::class, 'index'])->name('specializations.index');
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service:slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/facilities', [FacilityController::class, 'index'])->name('facilities.index');
Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');

// Appointment Request
Route::get('/book-appointment', [AppointmentController::class, 'create'])->name('appointments.create');
Route::redirect('/appointment-request', '/book-appointment', 301);
Route::post('/book-appointment', [AppointmentController::class, 'store'])->middleware('throttle:public-forms')->name('appointments.store');
Route::get('/appointments/confirmation/{appointmentNumber}', [AppointmentController::class, 'confirmation'])->name('appointments.confirmation');

// Contact & Legal Pages
Route::get('/contact-us', [ContactController::class, 'index'])->name('contact.index');
Route::post('/contact-us', [ContactController::class, 'store'])->middleware('throttle:public-forms')->name('contact.store');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('terms');

// Single Admin Authentication (No Separate Staff or Patient Logins)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::redirect('/admin/login', '/login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Centralized Single Admin Panel
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Clinic Info, Home Page, About Us, Contact Info, Website Settings, SEO Settings
    Route::get('/clinic-info', [AdminSettingController::class, 'clinicInfo'])->name('clinic-info.edit');
    Route::put('/clinic-info', [AdminSettingController::class, 'updateClinicInfo'])->name('clinic-info.update');

    Route::get('/homepage', [AdminSettingController::class, 'homepage'])->name('homepage.edit');
    Route::put('/homepage', [AdminSettingController::class, 'updateHomepage'])->name('homepage.update');

    Route::get('/about', [AdminSettingController::class, 'about'])->name('about.edit');
    Route::put('/about', [AdminSettingController::class, 'updateAbout'])->name('about.update');

    Route::get('/contact-info', [AdminSettingController::class, 'contactInfo'])->name('contact-info.edit');
    Route::put('/contact-info', [AdminSettingController::class, 'updateContactInfo'])->name('contact-info.update');

    Route::get('/settings', [AdminSettingController::class, 'websiteSettings'])->name('settings.index');
    Route::put('/settings', [AdminSettingController::class, 'updateWebsiteSettings'])->name('settings.update');

    Route::get('/seo', [AdminSettingController::class, 'seo'])->name('seo.edit');
    Route::put('/seo', [AdminSettingController::class, 'updateSeo'])->name('seo.update');

    // Content & Directory Management (CRUD + Status Toggle + Ordering + Images)
    Route::resource('doctors', AdminDoctorController::class)->except(['show']);
    Route::patch('/doctors/{doctor}/toggle', [AdminDoctorController::class, 'toggleStatus'])->name('doctors.toggle');

    Route::get('/departments', [AdminDepartmentController::class, 'index'])->name('departments.index');
    Route::post('/departments', [AdminDepartmentController::class, 'store'])->name('departments.store');
    Route::put('/departments/{department}', [AdminDepartmentController::class, 'update'])->name('departments.update');
    Route::patch('/departments/{department}/toggle', [AdminDepartmentController::class, 'toggleStatus'])->name('departments.toggle');
    Route::delete('/departments/{department}', [AdminDepartmentController::class, 'destroy'])->name('departments.destroy');

    Route::get('/specializations', [AdminSpecializationController::class, 'index'])->name('specializations.index');
    Route::post('/specializations', [AdminSpecializationController::class, 'store'])->name('specializations.store');
    Route::put('/specializations/{specialization}', [AdminSpecializationController::class, 'update'])->name('specializations.update');
    Route::patch('/specializations/{specialization}/toggle', [AdminSpecializationController::class, 'toggleStatus'])->name('specializations.toggle');
    Route::delete('/specializations/{specialization}', [AdminSpecializationController::class, 'destroy'])->name('specializations.destroy');

    Route::resource('services', AdminServiceController::class)->except(['show']);
    Route::patch('/services/{service}/toggle', [AdminServiceController::class, 'toggleStatus'])->name('services.toggle');

    Route::resource('facilities', AdminFacilityController::class)->except(['show']);
    Route::patch('/facilities/{facility}/toggle', [AdminFacilityController::class, 'toggleStatus'])->name('facilities.toggle');

    Route::get('/gallery', [AdminGalleryController::class, 'index'])->name('gallery.index');
    Route::post('/gallery', [AdminGalleryController::class, 'store'])->name('gallery.store');
    Route::put('/gallery/{galleryItem}', [AdminGalleryController::class, 'update'])->name('gallery.update');
    Route::patch('/gallery/{galleryItem}/toggle', [AdminGalleryController::class, 'toggleStatus'])->name('gallery.toggle');
    Route::delete('/gallery/{galleryItem}', [AdminGalleryController::class, 'destroy'])->name('gallery.destroy');

    Route::get('/testimonials', [AdminTestimonialController::class, 'index'])->name('testimonials.index');
    Route::post('/testimonials', [AdminTestimonialController::class, 'store'])->name('testimonials.store');
    Route::put('/testimonials/{testimonial}', [AdminTestimonialController::class, 'update'])->name('testimonials.update');
    Route::patch('/testimonials/{testimonial}/toggle', [AdminTestimonialController::class, 'toggleStatus'])->name('testimonials.toggle');
    Route::delete('/testimonials/{testimonial}', [AdminTestimonialController::class, 'destroy'])->name('testimonials.destroy');

    // Appointment Requests & Contact Inquiries
    Route::get('/appointments', [AdminAppointmentController::class, 'index'])->name('appointments.index');
    Route::patch('/appointments/{appointment}/status', [AdminAppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::delete('/appointments/{appointment}', [AdminAppointmentController::class, 'destroy'])->name('appointments.destroy');

    Route::get('/messages', [AdminContactMessageController::class, 'index'])->name('messages.index');
    Route::patch('/messages/{message}', [AdminContactMessageController::class, 'update'])->name('messages.update');
    Route::delete('/messages/{message}', [AdminContactMessageController::class, 'destroy'])->name('messages.destroy');

    // Admin Profile
    Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
});
