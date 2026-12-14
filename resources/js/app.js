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

    // Gallery sản phẩm: bấm ảnh nhỏ / nút ‹ › để đổi ảnh lớn.
    document.querySelectorAll('[data-gallery]').forEach((gallery) => {
        const main = gallery.querySelector('[data-gallery-main]');
        const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];
        if (!main || thumbs.length < 2) return;
        let current = 0;
        const show = (index) => {
            current = (index + thumbs.length) % thumbs.length;
            const thumb = thumbs[current];
            main.src = thumb.dataset.src;
            main.alt = thumb.dataset.alt;
            thumbs.forEach((t, i) => {
                t.classList.toggle('border-brand', i === current);
                t.classList.toggle('border-transparent', i !== current);
            });
            thumb.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
        };
        thumbs.forEach((thumb, i) => thumb.addEventListener('click', () => show(i)));
        gallery.querySelector('[data-gallery-prev]')?.addEventListener('click', () => show(current - 1));
        gallery.querySelector('[data-gallery-next]')?.addEventListener('click', () => show(current + 1));
    });

    // Ô sắp xếp: đổi là tải lại danh sách.
    document.querySelectorAll('form[data-auto-submit] select').forEach((select) => {
        select.addEventListener('change', () => select.form.submit());
    });

    // ---- Form yêu cầu báo giá (CLAUDE.md mục 8a) ----
    // Nguồn khách: lưu UTM / gclid / trang giới thiệu của lần vào đầu tiên (30 ngày) để gắn vào lead.
    const ATTR_KEY = 'smacus_attr';
    const ATTR_DAYS = 30;
    const readAttr = () => {
        try {
            const data = JSON.parse(localStorage.getItem(ATTR_KEY) || 'null');
            return data && Date.now() - data.ts < ATTR_DAYS * 864e5 ? data : null;
        } catch { return null; }
    };
    (() => {
        const params = new URLSearchParams(location.search);
        const fromAd = ['utm_source', 'utm_medium', 'utm_campaign', 'gclid'].some((k) => params.get(k));
        const external = document.referrer && !document.referrer.startsWith(location.origin);
        if (!fromAd && (readAttr() || !external)) return;
        const data = { ts: Date.now(), referrer: external ? document.referrer : '' };
        ['utm_source', 'utm_medium', 'utm_campaign', 'gclid'].forEach((k) => { data[k] = params.get(k) || ''; });
        try { localStorage.setItem(ATTR_KEY, JSON.stringify(data)); } catch { /* chế độ ẩn danh */ }
    })();
    const fillAttr = (form) => {
        const data = readAttr() || {};
        form.querySelectorAll('[data-attr]').forEach((input) => {
            input.value = input.dataset.attr === 'source_url' ? location.href : (data[input.dataset.attr] || '');
        });
    };

    const track = (name, params = {}) => {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ event: name, ...params });
        if (typeof window.gtag === 'function') window.gtag('event', name, params);
    };

    // Sự kiện GA4 khi bấm: gọi điện, Zalo, WhatsApp, tải catalogue (thẻ có data-event="click_…" / "download_catalog").
    document.addEventListener('click', (e) => {
        const link = e.target.closest('[data-event^="click_"], [data-event="download_catalog"]');
        if (link) track(link.dataset.event, { link_url: link.href || undefined, link_text: link.textContent.trim().slice(0, 100) || undefined });
    });

    const setProduct = (form, id, name) => {
        const idInput = form.querySelector('[data-quote-product-id]');
        const box = form.querySelector('[data-quote-product]');
        if (!idInput || !box) return;
        idInput.value = id || '';
        box.querySelector('[data-quote-product-name]').textContent = name || '';
        box.classList.toggle('hidden', !id);
    };

    const resetWrapper = (wrapper) => {
        wrapper.querySelector('[data-quote-form]')?.classList.remove('hidden');
        wrapper.querySelector('[data-quote-success]')?.classList.add('hidden');
    };

    // Popup form: <dialog data-quote-dialog="quote|sample">, mở từ nút data-event="open_quote" / "open_sample"
    // (header, nút nổi, banner, trang sản phẩm…). Nút có data-product-id / data-product-name thì tự gắn sản phẩm.
    document.querySelectorAll('dialog[data-quote-dialog]').forEach((dialog) => {
        if (typeof dialog.showModal !== 'function') return;
        const name = dialog.dataset.quoteDialog || 'quote';
        const popupForm = dialog.querySelector('[data-quote-form]');
        document.addEventListener('click', (e) => {
            const trigger = e.target.closest(`[data-event="open_${name}"]`);
            if (!trigger) return;
            e.preventDefault();
            document.querySelector('[data-nav-panel]:not(.hidden) [data-nav-close]')?.click();
            resetWrapper(dialog.querySelector('[data-quote-wrapper]'));
            setProduct(popupForm, trigger.dataset.productId, trigger.dataset.productName);
            dialog.showModal();
            track(`open_${name}`, { product_id: trigger.dataset.productId || undefined });
            setTimeout(() => popupForm.querySelector('input[name="name"]')?.focus(), 50);
        });
        dialog.querySelectorAll('[data-quote-close]').forEach((b) => b.addEventListener('click', () => dialog.close()));
        // Bấm ra ngoài khung (nền mờ) thì đóng.
        dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    });

    // Trang có thể đã được cache (P8) → mã CSRF trong HTML là của người xem trước: lấy mã mới ngay trước khi gửi.
    const refreshCsrf = async (form) => {
        const input = form.querySelector('input[name="_token"]');
        if (!input) return;
        try {
            const response = await fetch('/csrf-token', { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            if (response.ok) input.value = (await response.json()).token;
        } catch { /* giữ mã cũ */ }
    };

    // Gửi form bằng fetch: lỗi hiện ngay dưới từng ô, thành công hiện lời cảm ơn tại chỗ.
    document.querySelectorAll('[data-quote-form]').forEach((form) => {
        const wrapper = form.closest('[data-quote-wrapper]');
        const button = form.querySelector('[data-quote-submit]');
        const showErrors = (errors) => {
            form.querySelectorAll('[data-error-for]').forEach((p) => { p.textContent = ''; });
            form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
            let first = null;
            Object.entries(errors || {}).forEach(([key, messages]) => {
                const field = key.replace(/\.\d+$/, ''); // lỗi từng file: attachments.0 → attachments
                const target = form.querySelector(`[data-error-for="${field}"]`) || form.querySelector('[data-error-for="form"]');
                if (target) target.textContent = [].concat(messages)[0];
                const input = form.querySelector(`[name="${field}"], [name="${field}[]"]`);
                if (input) { input.setAttribute('aria-invalid', 'true'); first ??= input; }
            });
            first?.focus();
        };

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            fillAttr(form);
            button.disabled = true;
            button.textContent = button.dataset.sending;
            try {
                await refreshCsrf(form);
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const data = await response.json().catch(() => ({}));
                if (response.ok && data.ok) {
                    showErrors({});
                    const productId = form.querySelector('[data-quote-product-id]')?.value;
                    form.reset();
                    form.classList.add('hidden');
                    const success = wrapper.querySelector('[data-quote-success]');
                    success.classList.remove('hidden');
                    success.focus();
                    track(form.dataset.eventName || 'submit_quote', { form_location: form.closest('dialog') ? 'popup' : 'page', product_id: productId || undefined });
                } else {
                    showErrors(data.errors || { form: [form.dataset.error || ''] });
                    if (!data.errors && response.status === 413) form.querySelector('[data-error-for="form"]').textContent = document.documentElement.lang === 'vi'
                        ? 'File đính kèm quá lớn. Vui lòng gửi file nhỏ hơn.'
                        : 'Attachments are too large. Please send smaller files.';
                    else if (!data.errors) form.querySelector('[data-error-for="form"]').textContent = document.documentElement.lang === 'vi'
                        ? 'Chưa gửi được (phiên làm việc hết hạn). Vui lòng tải lại trang và gửi lại.'
                        : 'Could not send (session expired). Please reload the page and try again.';
                }
            } catch {
                form.querySelector('[data-error-for="form"]').textContent = document.documentElement.lang === 'vi'
                    ? 'Mất kết nối. Vui lòng thử lại hoặc gọi hotline.'
                    : 'Connection error. Please try again.';
            } finally {
                button.disabled = false;
                button.textContent = button.dataset.label;
            }
        });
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
