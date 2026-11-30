{{-- desktop --}}
<ul class="navbar-nav d-none d-lg-flex align-items-lg-center">

    <li class="nav-item">
        <a class="nav-link text-nowrap" href="{{ route('login') }}">{{ __('ui.login') }}</a>
    </li>

    <li>
        <span class="nav-link text-nowrap">|</span>
    </li>

    <li class="nav-item">
        <a class="nav-link text-nowrap" href="{{ route('register') }}">{{ __('ui.signUp') }}</a>
    </li>

{{-- rimosso button registrati --}}

</ul>

{{-- mobile --}}
<div class="d-lg-none">

{{-- rimosso button registrati --}}

    <a class="nav-link mt-3" href="{{ route('login') }}">
        <i class="fa-solid fa-right-to-bracket me-2"></i> {{ __('ui.login') }}
    </a>
</div>
