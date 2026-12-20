<div class="fi-login-footer">
    <nav class="fi-login-shortcuts" aria-label="Pautan pantas">
        <a
            href="https://www.moh.gov.my"
            class="fi-login-shortcut"
            target="_blank"
            rel="noopener noreferrer"
        >
            <span class="fi-login-shortcut-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="3.5" y="5" width="17" height="12" rx="1.5"/>
                    <path d="M8 19h8M12 17v2"/>
                </svg>
            </span>
            <span>Portal KKM</span>
        </a>
        <a href="{{ route('video-pengenalan') }}" class="fi-login-shortcut">
            <span class="fi-login-shortcut-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <path d="M9 7.5v9l8-4.5-8-4.5Z"/>
                </svg>
            </span>
            <span>Video Pengenalan</span>
        </a>
        <a href="{{ route('manual-pengguna') }}" class="fi-login-shortcut">
            <span class="fi-login-shortcut-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M12 6.4c-1.9-1.3-4.4-2-7.2-2v13.2c2.8 0 5.3.7 7.2 2 1.9-1.3 4.4-2 7.2-2V4.4c-2.8 0-5.3.7-7.2 2Z"/>
                    <path d="M12 6.4v13.2"/>
                </svg>
            </span>
            <span>Manual Pengguna</span>
        </a>
    </nav>
    <p class="fi-login-copyright">
        Hakcipta Terpelihara © {{ now()->year }} Kementerian Kesihatan Malaysia
    </p>
</div>
