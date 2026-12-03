<nav class="nav flex-column flex-grow-1 gap-1">
    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>

    <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1" style="font-size: 0.68rem;">Website Content</div>
    <a class="nav-link {{ request()->routeIs('admin.clinic-info.*') ? 'active' : '' }}" href="{{ route('admin.clinic-info.edit') }}">
        <i class="bi bi-hospital"></i> Clinic Information
    </a>
    <a class="nav-link {{ request()->routeIs('admin.homepage.*') ? 'active' : '' }}" href="{{ route('admin.homepage.edit') }}">
        <i class="bi bi-house-gear"></i> Home Page Management
    </a>
    <a class="nav-link {{ request()->routeIs('admin.about.*') ? 'active' : '' }}" href="{{ route('admin.about.edit') }}">
        <i class="bi bi-info-circle"></i> About Us Management
    </a>

    <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1" style="font-size: 0.68rem;">Clinical Directory</div>
    <a class="nav-link {{ request()->routeIs('admin.doctors.*') ? 'active' : '' }}" href="{{ route('admin.doctors.index') }}">
        <i class="bi bi-person-badge"></i> Doctor Management
    </a>
    <a class="nav-link {{ request()->routeIs('admin.departments.*') ? 'active' : '' }}" href="{{ route('admin.departments.index') }}">
        <i class="bi bi-diagram-3"></i> Department Management
    </a>
    <a class="nav-link {{ request()->routeIs('admin.specializations.*') ? 'active' : '' }}" href="{{ route('admin.specializations.index') }}">
        <i class="bi bi-bookmark-star"></i> Specialization Management
    </a>
    <a class="nav-link {{ request()->routeIs('admin.services.*') ? 'active' : '' }}" href="{{ route('admin.services.index') }}">
        <i class="bi bi-heart-pulse"></i> Services Management
    </a>
    <a class="nav-link {{ request()->routeIs('admin.facilities.*') ? 'active' : '' }}" href="{{ route('admin.facilities.index') }}">
        <i class="bi bi-building-check"></i> Facilities Management
    </a>

    <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1" style="font-size: 0.68rem;">Media &amp; Feedback</div>
    <a class="nav-link {{ request()->routeIs('admin.gallery.*') ? 'active' : '' }}" href="{{ route('admin.gallery.index') }}">
        <i class="bi bi-images"></i> Gallery Management
    </a>
    <a class="nav-link {{ request()->routeIs('admin.testimonials.*') ? 'active' : '' }}" href="{{ route('admin.testimonials.index') }}">
        <i class="bi bi-chat-quote"></i> Testimonials Management
    </a>

    <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1" style="font-size: 0.68rem;">Patients &amp; Inquiries</div>
    <a class="nav-link {{ request()->routeIs('admin.appointments.*') ? 'active' : '' }}" href="{{ route('admin.appointments.index') }}">
        <i class="bi bi-calendar2-check"></i> Appointment Requests
    </a>
    <a class="nav-link {{ request()->routeIs('admin.contact-info.*', 'admin.messages.*') ? 'active' : '' }}" href="{{ route('admin.contact-info.edit') }}">
        <i class="bi bi-geo-alt"></i> Contact Information
    </a>

    <div class="text-uppercase text-white-50 fw-bold px-2 pt-3 pb-1" style="font-size: 0.68rem;">Configuration</div>
    <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
        <i class="bi bi-sliders"></i> Website Settings
    </a>
    <a class="nav-link {{ request()->routeIs('admin.seo.*') ? 'active' : '' }}" href="{{ route('admin.seo.edit') }}">
        <i class="bi bi-search"></i> SEO Settings
    </a>
    <a class="nav-link {{ request()->routeIs('admin.profile*') ? 'active' : '' }}" href="{{ route('admin.profile') }}">
        <i class="bi bi-person-circle"></i> Admin Profile
    </a>
</nav>

<div class="pt-3 mt-3 border-top border-secondary border-opacity-25">
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="nav-link text-info">
        <i class="bi bi-box-arrow-up-right"></i> Public Website
    </a>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent text-danger">
            <i class="bi bi-box-arrow-right"></i> Logout
        </button>
    </form>
</div>
