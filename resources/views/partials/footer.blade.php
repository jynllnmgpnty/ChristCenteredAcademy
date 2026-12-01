@once
<style>
    @media (max-width: 1023px) {
        .home-footer-lite,
        .bottom-blue-bar {
            display: none !important;
        }
    }
</style>
@endonce

<footer class="home-footer-lite">
    <div class="home-footer-info">
        <img src="{{ asset('images/logo1.png') }}" alt="CCA Logo">
        <div>
            <strong>{{ $cms['general.school_name'] ?? 'Christ Centered Academy of Lipa City Inc.' }}</strong>
            <span style="display:block; font-size:0.75rem; color:#475569; font-style:italic; margin-top:2px;">{{ $cms['general.tagline'] ?? 'We do what we love, we love what we do' }}</span>
            <span>{{ $cms['general.address'] ?? 'Purok 1, Inosluban, Lipa City, Batangas' }} &bull; 📞 {{ $cms['general.phone'] ?? '(043) 404-9927' }}</span>
        </div>
    </div>
    <div class="footer-links-quick" style="display:flex; align-items:center; gap:16px; font-size:0.85rem; font-weight:800;">
        <a href="{{ route('home') }}" style="color:#07095a; text-decoration:none;">Home</a>
        <a href="{{ route('about') }}" style="color:#07095a; text-decoration:none;">About</a>
        <a href="{{ route('programs') }}" style="color:#07095a; text-decoration:none;">Academics</a>
        <a href="{{ route('admissions') }}" style="color:#07095a; text-decoration:none;">Admissions</a>
        <a href="{{ route('announcements') }}" style="color:#07095a; text-decoration:none;">Announcements</a>
        <a href="{{ route('contact') }}" style="color:#07095a; text-decoration:none;">Contact</a>
        <a href="{{ route('terms') }}" style="color:#07095a; text-decoration:none;">Terms of Use</a>
        <a href="{{ route('privacy') }}" style="color:#07095a; text-decoration:none;">Privacy Notice</a>
        @if(!empty($cms['general.facebook_url']) && $cms['general.facebook_url'] !== '#')
        <a href="{{ $cms['general.facebook_url'] }}" target="_blank" rel="noopener noreferrer" style="color:#1877f2; text-decoration:none;" title="Official Facebook Page">Facebook</a>
        @endif
    </div>
    <div style="font-size:0.82rem; color:#143a91; font-weight:800;">
        &copy; {{ date('Y') }} Christ Centered Academy. All rights reserved.
    </div>
</footer>

<div class="bottom-blue-bar"></div>
