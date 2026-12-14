// (bỏ axios: website public không cần)

// ---- Giao diện public ----
document.addEventListener('DOMContentLoaded', () => {
    // Menu điện thoại
    const panel = document.querySelector('[data-nav-panel]');
    const toggle = (open) => {
        if (!panel) return;
        panel.classList.toggle('hidden', !open);
        document.body.classList.toggle('overflow-hidden', open);
    };
    document.querySelectorAll('[data-nav-open]').forEach((el) => el.addEventListener('click', () => toggle(true)));
    document.querySelectorAll('[data-nav-close]').forEach((el) => el.addEventListener('click', () => toggle(false)));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && toggle(false));

    // Dropdown dạng <details> (chọn ngôn ngữ): bấm ra ngoài thì đóng.
    document.addEventListener('click', (e) => {
        document.querySelectorAll('details[data-dropdown][open]').forEach((d) => {
            if (!d.contains(e.target)) d.removeAttribute('open');
        });
    });

    // Slider banner đầu trang: [data-slider] > [data-slide]; tự chạy 6 giây, dừng khi rê chuột, vuốt trên điện thoại.
    document.querySelectorAll('[data-slider]').forEach((slider) => {
        const slides = [...slider.querySelectorAll('[data-slide]')];
        const dots = [...slider.querySelectorAll('[data-slider-dot]')];
        let current = 0;
        let timer = null;
        const show = (index) => {
            current = (index + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                const active = i === current;
                slide.classList.toggle('is-active', active);
                slide.classList.toggle('opacity-100', active);
                slide.classList.toggle('z-10', active);
                slide.classList.toggle('opacity-0', !active);
                slide.classList.toggle('pointer-events-none', !active);
                slide.toggleAttribute('aria-hidden', !active);
            });
            dots.forEach((dot, i) => {
                const active = i === current;
                dot.classList.toggle('w-10', active);
                dot.classList.toggle('bg-brand', active);
                dot.classList.toggle('w-5', !active);
                dot.classList.toggle('bg-white/50', !active);
            });
        };
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const play = () => {
            clearInterval(timer);
            if (slides.length > 1 && !reduced) timer = setInterval(() => show(current + 1), 6000);
        };
        show(0);
        if (slides.length < 2) return;
        slider.querySelector('[data-slider-prev]')?.addEventListener('click', () => { show(current - 1); play(); });
        slider.querySelector('[data-slider-next]')?.addEventListener('click', () => { show(current + 1); play(); });
        dots.forEach((dot) => dot.addEventListener('click', () => { show(Number(dot.dataset.sliderDot)); play(); }));
        slider.addEventListener('mouseenter', () => clearInterval(timer));
        slider.addEventListener('mouseleave', play);
        let startX = null;
        slider.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
        slider.addEventListener('touchend', (e) => {
            if (startX === null) return;
            const dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 40) { show(current + (dx < 0 ? 1 : -1)); play(); }
            startX = null;
        });
        play();
    });

    // Băng chuyền: [data-carousel] > [data-track] (cuộn ngang, snap) + nút [data-prev]/[data-next].
    document.querySelectorAll('[data-carousel]').forEach((carousel) => {
        const track = carousel.querySelector('[data-track]');
        if (!track) return;
        const step = () => (track.firstElementChild?.getBoundingClientRect().width || track.clientWidth) + 24;
        carousel.querySelector('[data-prev]')?.addEventListener('click', () => {
            track.scrollBy({ left: track.scrollLeft <= 4 ? track.scrollWidth : -step() });
        });
        carousel.querySelector('[data-next]')?.addEventListener('click', () => {
            const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
            track.scrollBy({ left: atEnd ? -track.scrollWidth : step() });
        });
    });

    // Tab: [data-tabs] chứa nút [data-tab=key] và khối [data-panel=key].
    document.querySelectorAll('[data-tabs]').forEach((box) => {
        box.querySelectorAll('[data-tab]').forEach((btn) => btn.addEventListener('click', () => {
            box.querySelectorAll('[data-tab]').forEach((b) => b.setAttribute('aria-selected', b === btn ? 'true' : 'false'));
            box.querySelectorAll('[data-panel]').forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== btn.dataset.tab));
        }));
    });
});
