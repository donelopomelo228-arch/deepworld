(() => {
    'use strict';

    const qs = (selector, root = document) => root.querySelector(selector);
    const qsa = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    function hideLoader() {
        const loader = qs('#loading');
        if (!loader) return;
        loader.classList.add('is-hidden');
        window.setTimeout(() => loader.remove(), 420);
    }

    function initLoader() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', hideLoader, { once: true });
        } else {
            hideLoader();
        }
        window.setTimeout(hideLoader, 2200);
    }

    function initHeader() {
        const header = qs('#siteHeader');
        const toggle = qs('.dw-menu-toggle');
        const nav = qs('#mainNavigation');
        const backdrop = qs('.dw-menu-backdrop');

        const closeMenu = () => {
            document.body.classList.remove('dw-menu-open');
            nav?.classList.remove('is-open');
            backdrop?.classList.remove('is-visible');
            toggle?.setAttribute('aria-expanded', 'false');
        };

        toggle?.addEventListener('click', () => {
            const open = !nav?.classList.contains('is-open');
            nav?.classList.toggle('is-open', open);
            backdrop?.classList.toggle('is-visible', open);
            document.body.classList.toggle('dw-menu-open', open);
            toggle.setAttribute('aria-expanded', String(open));
        });
        backdrop?.addEventListener('click', closeMenu);
        window.addEventListener('resize', () => {
            if (window.innerWidth > 1180) closeMenu();
        });

        qsa('.dw-nav-dropdown-toggle').forEach((button) => {
            button.addEventListener('click', (event) => {
                event.stopPropagation();
                const parent = button.closest('.dw-nav-dropdown');
                const open = !parent?.classList.contains('is-open');
                qsa('.dw-nav-dropdown.is-open').forEach((item) => item.classList.remove('is-open'));
                parent?.classList.toggle('is-open', open);
                button.setAttribute('aria-expanded', String(open));
            });
        });

        const accountButton = qs('.user-dropdown > button');
        accountButton?.addEventListener('click', (event) => {
            event.stopPropagation();
            const dropdown = accountButton.closest('.user-dropdown');
            const open = !dropdown?.classList.contains('is-open');
            dropdown?.classList.toggle('is-open', open);
            accountButton.setAttribute('aria-expanded', String(open));
        });

        document.addEventListener('click', () => {
            qsa('.dw-nav-dropdown.is-open, .user-dropdown.is-open, .dw-live-menu.is-open').forEach((item) => item.classList.remove('is-open'));
            qsa('[data-site-monitor-toggle]').forEach((button) => button.setAttribute('aria-expanded', 'false'));
            qsa('[data-site-monitor-dropdown]').forEach((panel) => panel.setAttribute('aria-hidden', 'true'));
        });

        const updateHeader = () => header?.classList.toggle('is-scrolled', window.scrollY > 12);
        updateHeader();
        window.addEventListener('scroll', updateHeader, { passive: true });
    }

    function initScrollTop() {
        const button = qs('#scrollTop');
        if (!button) return;
        const update = () => button.classList.toggle('show', window.scrollY > 500);
        update();
        window.addEventListener('scroll', update, { passive: true });
        button.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    function initSmoothAnchors() {
        qsa('a[href^="#"]:not([href="#"])').forEach((link) => {
            link.addEventListener('click', (event) => {
                const target = qs(link.getAttribute('href'));
                if (!target) return;
                event.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                history.replaceState(null, '', link.getAttribute('href'));
            });
        });
    }

    function initReveal() {
        const elements = qsa('main section, .dw-content-card, .dw-card, .feature-card, .step, .dw-panel, .dw-news-card, .dw-server-card');
        elements.forEach((element) => element.classList.add('dw-reveal'));
        if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            elements.forEach((element) => element.classList.add('is-visible'));
            return;
        }
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -40px' });
        elements.forEach((element) => observer.observe(element));
    }

    function initCounters() {
        const counters = qsa('[data-target], [data-counter]');
        const animate = (element) => {
            const target = Number(element.dataset.target || element.dataset.counter || 0);
            if (!Number.isFinite(target)) return;
            const duration = 900;
            const start = performance.now();
            const format = new Intl.NumberFormat('ru-RU');
            const step = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const value = Math.round(target * (1 - Math.pow(1 - progress, 3)));
                element.textContent = format.format(value);
                if (progress < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        };
        if (!('IntersectionObserver' in window)) {
            counters.forEach(animate);
            return;
        }
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animate(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });
        counters.forEach((counter) => observer.observe(counter));
    }

    async function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            return;
        }
        const area = document.createElement('textarea');
        area.value = text;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        document.execCommand('copy');
        area.remove();
    }

    function initCopyButtons() {
        qsa('[data-copy]').forEach((button) => {
            button.addEventListener('click', async () => {
                const value = button.dataset.copy || '';
                if (!value) return;
                try {
                    await copyText(value);
                    showNotification(`Скопировано: ${value}`, 'success');
                    button.classList.add('is-copied');
                    window.setTimeout(() => button.classList.remove('is-copied'), 1200);
                } catch {
                    showNotification('Не удалось скопировать значение', 'error');
                }
            });
        });
    }

    function initFaq() {
        qsa('.dw-faq-question').forEach((button) => {
            button.addEventListener('click', () => {
                const item = button.closest('.dw-faq-item');
                const open = !item?.classList.contains('is-open');
                item?.classList.toggle('is-open', open);
                button.setAttribute('aria-expanded', String(open));
            });
        });
    }

    function initTabs() {
        qsa('[data-tabs]').forEach((tabs) => {
            const buttons = qsa('[data-tab-target]', tabs);
            const panels = qsa('[data-tab-panel]', tabs);

            const activate = (button, updateHash = false) => {
                if (!button) return;
                const selector = button.dataset.tabTarget;
                buttons.forEach((item) => {
                    const active = item === button;
                    item.classList.toggle('active', active);
                    item.setAttribute('aria-selected', String(active));
                    item.setAttribute('tabindex', active ? '0' : '-1');
                });
                panels.forEach((panel) => {
                    const active = `#${panel.id}` === selector;
                    panel.classList.toggle('active', active);
                    panel.setAttribute('aria-hidden', String(!active));
                });

                if (updateHash && selector?.startsWith('#')) {
                    history.replaceState(null, '', `${location.pathname}${location.search}${selector}`);
                }
            };

            buttons.forEach((button, index) => {
                button.addEventListener('click', () => activate(button, true));
                button.addEventListener('keydown', (event) => {
                    let nextIndex = index;
                    if (event.key === 'ArrowRight' || event.key === 'ArrowDown') nextIndex = (index + 1) % buttons.length;
                    else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') nextIndex = (index - 1 + buttons.length) % buttons.length;
                    else if (event.key === 'Home') nextIndex = 0;
                    else if (event.key === 'End') nextIndex = buttons.length - 1;
                    else return;
                    event.preventDefault();
                    buttons[nextIndex]?.focus();
                    activate(buttons[nextIndex], true);
                });
            });

            const hashButton = location.hash
                ? buttons.find((button) => button.dataset.tabTarget === location.hash)
                : null;
            activate(hashButton || buttons.find((button) => button.classList.contains('active')) || buttons[0]);
        });
    }

    function initPasswordToggles() {
        qsa('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = qs(button.dataset.passwordToggle || '');
                if (!input) return;
                const visible = input.type === 'text';
                input.type = visible ? 'password' : 'text';
                button.querySelector('i')?.classList.toggle('fa-eye', visible);
                button.querySelector('i')?.classList.toggle('fa-eye-slash', !visible);
            });
        });
    }

    function initFilePreviews() {
        qsa('input[type="file"][data-preview]').forEach((input) => {
            input.addEventListener('change', () => {
                const file = input.files?.[0];
                const image = qs(input.dataset.preview || '');
                if (!file || !image || !file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = () => { image.src = String(reader.result); };
                reader.readAsDataURL(file);
            });
        });
    }

    function initImageFallbacks() {
        qsa('img[data-fallback]').forEach((image) => {
            const applyFallback = () => {
                const fallback = image.dataset.fallback;
                if (!fallback || image.dataset.fallbackApplied === 'true') return;
                image.dataset.fallbackApplied = 'true';
                image.src = fallback;
            };
            image.addEventListener('error', applyFallback, { once: true });
            if (image.complete && image.naturalWidth === 0) applyFallback();
        });
    }

    function initBioCounters() {
        const textarea = qs('#bio');
        const counter = qs('[data-bio-counter]');
        if (!textarea || !counter) return;
        const update = () => { counter.textContent = String(textarea.value.length); };
        update();
        textarea.addEventListener('input', update);
    }

    function initSubmitStates() {
        qsa('form[data-loading-form]').forEach((form) => {
            form.addEventListener('submit', () => {
                const button = qs('button[type="submit"]', form);
                if (!button || button.disabled) return;
                button.dataset.originalHtml = button.innerHTML;
                button.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Обработка…';
                button.disabled = true;
            });
        });
    }

    async function loadServerStatuses() {
        const container = qs('[data-server-status-list]');
        if (!container) return;
        try {
            const response = await fetch('/api/servers.php', { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const payload = await response.json();
            if (!payload.success || !Array.isArray(payload.servers)) throw new Error('Invalid payload');
            payload.servers.forEach((server) => {
                const card = qs(`[data-server-id="${CSS.escape(String(server.id))}"]`, container);
                if (!card) return;
                const status = qs('[data-server-status]', card);
                const players = qs('[data-server-players]', card);
                card.dataset.status = server.status;
                if (status) {
                    status.textContent = server.status_label;
                    status.className = `dw-status-badge is-${server.status}`;
                }
                if (players) players.textContent = `${server.player_count}/${server.max_players}`;
            });
            const updated = qs('[data-server-updated]');
            if (updated) updated.textContent = new Date().toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
        } catch (error) {
            console.warn('DeepWorld server status:', error);
        }
    }

    function initServerStatuses() {
        if (!qs('[data-server-status-list]')) return;
        loadServerStatuses();
        window.setInterval(loadServerStatuses, 60000);
        qs('[data-refresh-servers]')?.addEventListener('click', loadServerStatuses);
    }


    function initServerCatalogFilters() {
        const buttons = qsa('[data-server-filter]');
        const cards = qsa('[data-server-card]');
        if (!buttons.length || !cards.length) return;
        const apply = (filter) => {
            buttons.forEach((button) => button.classList.toggle('active', (button.dataset.serverFilter || 'all') === filter));
            cards.forEach((card) => {
                card.hidden = filter !== 'all' && card.dataset.category !== filter;
            });
            qsa('[data-server-version-group]').forEach((group) => {
                group.hidden = !qsa('[data-server-card]', group).some((card) => !card.hidden);
            });
        };
        buttons.forEach((button) => button.addEventListener('click', () => apply(button.dataset.serverFilter || 'all')));
    }

    function initGuideFilters() {
        const input = qs('[data-guide-search]');
        if (!input) return;
        const cards = qsa('[data-guide-card]');
        input.addEventListener('input', () => {
            const query = input.value.trim().toLowerCase();
            cards.forEach((card) => {
                const haystack = (card.textContent || '').toLowerCase();
                card.hidden = query !== '' && !haystack.includes(query);
            });
        });
    }

    function initModFilters() {
        const buttons = qsa('[data-mod-filter]');
        const cards = qsa('[data-mod-card]');
        if (!buttons.length || !cards.length) return;
        buttons.forEach((button) => button.addEventListener('click', () => {
            const filter = button.dataset.modFilter || 'all';
            buttons.forEach((item) => item.classList.toggle('active', item === button));
            cards.forEach((card) => {
                card.hidden = filter !== 'all' && card.dataset.category !== filter;
            });
        }));
    }

    window.showNotification = function showNotification(message, type = 'info', duration = 4200) {
        let container = qs('#notificationContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'notificationContainer';
            container.className = 'notification-container';
            document.body.appendChild(container);
        }
        const icons = { success: 'fa-circle-check', error: 'fa-circle-exclamation', warning: 'fa-triangle-exclamation', info: 'fa-circle-info' };
        const node = document.createElement('div');
        node.className = `notification notification-${type}`;
        node.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i><span></span><button type="button" aria-label="Закрыть"><i class="fas fa-xmark"></i></button>`;
        qs('span', node).textContent = String(message);
        container.appendChild(node);
        requestAnimationFrame(() => node.classList.add('show'));
        const close = () => {
            node.classList.remove('show');
            window.setTimeout(() => node.remove(), 260);
        };
        qs('button', node)?.addEventListener('click', close);
        window.setTimeout(close, duration);
    };

    window.togglePassword = function togglePassword(id) {
        const input = document.getElementById(id);
        if (input) input.type = input.type === 'password' ? 'text' : 'password';
    };
    window.validateUsername = (input) => input.setCustomValidity(/^[a-zA-Z0-9_]{3,20}$/.test(input.value) ? '' : 'Используйте 3–20 латинских букв, цифр или _.');
    window.validateEmail = (input) => input.setCustomValidity(input.validity.typeMismatch ? 'Введите корректный email.' : '');
    window.checkPasswordStrength = () => {};
    window.checkPasswordMatch = () => {
        const password = qs('#password');
        const confirmation = qs('#confirm_password');
        if (password && confirmation) confirmation.setCustomValidity(password.value === confirmation.value ? '' : 'Пароли не совпадают');
    };
    window.copyServerIP = async (ip) => {
        try { await copyText(ip); showNotification(`IP ${ip} скопирован`, 'success'); } catch { showNotification('Не удалось скопировать IP', 'error'); }
    };
    window.downloadLauncher = (platform = 'windows') => { window.location.href = `/api/download.php?platform=${encodeURIComponent(platform)}`; };


    async function deepworldApi(url, options = {}) {
        const headers = Object.assign({ Accept: 'application/json' }, options.headers || {});
        if (options.method && options.method.toUpperCase() !== 'GET') {
            headers['X-CSRF-Token'] = window.DeepWorld?.csrfToken || '';
        }
        const response = await fetch(url, Object.assign({ cache: 'no-store' }, options, { headers }));
        let payload = null;
        try { payload = await response.json(); } catch { payload = { success: false, message: `HTTP ${response.status}` }; }
        if (!response.ok || !payload?.success) throw new Error(payload?.message || `HTTP ${response.status}`);
        return payload;
    }

    function formatSupportTime(value) {
        if (!value) return '';
        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return String(value);
        return date.toLocaleString('ru-RU', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
    }

    function buildSupportMessage(message, currentUser = true) {
        const row = document.createElement('article');
        const senderType = message.sender_type || 'user';
        const system = senderType === 'system';
        const own = !system && (currentUser ? senderType !== 'agent' : senderType === 'agent');
        const semanticClass = senderType === 'agent' ? 'is-agent' : system ? 'is-system' : 'is-user';
        row.className = `dw-support-message ${semanticClass}${own ? ' is-own' : ' is-external'}`;
        const head = document.createElement('div');
        const name = document.createElement('strong');
        name.textContent = system ? 'DeepWorld' : (own ? 'Вы' : (message.sender_name || (currentUser ? 'Поддержка' : 'Игрок')));
        const time = document.createElement('time');
        time.textContent = formatSupportTime(message.created_at);
        head.append(name, time);
        const body = document.createElement('p');
        body.textContent = message.message || '';
        row.append(head, body);
        return row;
    }

    function initSupportWidget() {
        const root = qs('[data-support-widget]');
        if (!root) return;
        const panel = qs('[data-support-panel]', root);
        const toggle = qs('[data-support-toggle]', root);
        const start = qs('[data-support-start]', root);
        const chat = qs('[data-support-chat]', root);
        const createForm = qs('[data-support-create-form]', root);
        const replyForm = qs('[data-support-reply-form]', root);
        const messages = qs('[data-support-messages]', root);
        const number = qs('[data-support-chat-number]', root);
        const subject = qs('[data-support-chat-subject]', root);
        const status = qs('[data-support-chat-status]', root);
        const unreadBadge = qs('[data-support-unread]', root);
        let ticketId = Number(localStorage.getItem('dwSupportTicket') || 0);
        let guestToken = localStorage.getItem('dwSupportToken') || '';
        let currentTicket = null;
        let pollTimer = null;
        let notificationTimer = null;
        let loading = false;

        const updateUnread = (count) => {
            const value = Math.max(0, Number(count || 0));
            if (!unreadBadge) return;
            unreadBadge.textContent = value > 9 ? '9+' : String(value);
            unreadBadge.hidden = value < 1;
            toggle?.classList.toggle('has-unread', value > 0);
        };

        const checkUnread = async () => {
            try {
                const storedTicketId = Number(localStorage.getItem('dwSupportTicket') || ticketId || 0);
                const storedGuestToken = localStorage.getItem('dwSupportToken') || guestToken || '';
                const query = new URLSearchParams({ action: 'list' });
                if (storedTicketId) query.set('ticket_id', String(storedTicketId));
                if (storedGuestToken) query.set('guest_token', storedGuestToken);
                const payload = await deepworldApi(`/api/support_chat.php?${query}`);
                const unread = (payload.tickets || []).reduce((sum, item) => sum + Number(item.unread_user || 0), 0);
                if (!root.classList.contains('is-open')) updateUnread(unread);
            } catch (error) { console.warn('Support unread:', error); }
        };

        const setOpen = (open) => {
            root.classList.toggle('is-open', open);
            panel?.setAttribute('aria-hidden', String(!open));
            toggle?.setAttribute('aria-expanded', String(open));
            localStorage.setItem('dwSupportOpen', open ? '1' : '0');
            if (open) {
                ticketId = Number(localStorage.getItem('dwSupportTicket') || ticketId || 0);
                guestToken = localStorage.getItem('dwSupportToken') || guestToken || '';
                updateUnread(0);
                loadTicket();
            }
            else if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
        };

        const showStart = () => {
            currentTicket = null;
            start.hidden = false;
            chat.hidden = true;
            start.style.removeProperty('display');
            chat.style.removeProperty('display');
            root.classList.remove('is-chat');
            root.classList.add('is-start');
            panel?.classList.remove('is-chat');
            panel?.classList.add('is-start');
        };

        const renderTicket = (ticket) => {
            currentTicket = ticket;
            updateUnread(0);
            ticketId = Number(ticket.id || 0);
            if (ticketId) localStorage.setItem('dwSupportTicket', String(ticketId));
            start.hidden = true;
            chat.hidden = false;
            start.style.removeProperty('display');
            chat.style.removeProperty('display');
            root.classList.add('is-chat');
            root.classList.remove('is-start');
            panel?.classList.add('is-chat');
            panel?.classList.remove('is-start');
            number.textContent = ticket.number || '';
            subject.textContent = ticket.subject || '';
            status.textContent = ticket.status_label || ticket.status || '';
            status.className = `dw-status-badge is-${ticket.status === 'closed' ? 'offline' : ticket.status === 'answered' ? 'online' : 'development'}`;
            messages.innerHTML = '';
            (ticket.messages || []).forEach((item) => messages.appendChild(buildSupportMessage(item)));
            requestAnimationFrame(() => { messages.scrollTop = messages.scrollHeight; });
            const textarea = qs('textarea', replyForm);
            const submit = qs('button[type="submit"]', replyForm);
            const composer = qs('[data-support-composer]', root);
            const closedNote = qs('[data-support-closed-note]', root);
            const closed = ticket.status === 'closed';
            if (textarea) textarea.disabled = closed;
            if (submit) submit.disabled = closed;
            if (composer) composer.hidden = closed;
            if (closedNote) closedNote.hidden = !closed;
            const closeTicketBtn = qs('[data-support-close-ticket]', root);
            if (closeTicketBtn) closeTicketBtn.hidden = closed;
        };

        const loadTicket = async () => {
            if (loading) return;
            loading = true;
            try {
                const query = new URLSearchParams({ action: 'bootstrap' });
                if (ticketId) query.set('ticket_id', String(ticketId));
                if (guestToken) query.set('guest_token', guestToken);
                const payload = await deepworldApi(`/api/support_chat.php?${query}`);
                if (payload.ticket) renderTicket(payload.ticket);
                else showStart();
                if (!pollTimer && root.classList.contains('is-open')) pollTimer = setInterval(loadTicket, 8000);
            } catch (error) {
                console.warn('Support widget:', error);
                if (root.classList.contains('is-open')) window.showNotification(error.message, 'error');
            } finally { loading = false; }
        };

        toggle?.addEventListener('click', () => setOpen(!root.classList.contains('is-open')));
        qsa('[data-support-close]', root).forEach((btn) => btn.addEventListener('click', () => setOpen(false)));
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && root.classList.contains('is-open')) setOpen(false); });

        createForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = qs('button[type="submit"]', createForm);
            button && (button.disabled = true);
            try {
                const data = Object.fromEntries(new FormData(createForm).entries());
                data.action = 'create';
                const payload = await deepworldApi('/api/support_chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data),
                });
                guestToken = payload.guest_token || guestToken;
                if (guestToken) localStorage.setItem('dwSupportToken', guestToken);
                renderTicket(payload.ticket);
                createForm.reset();
                window.showNotification('Обращение создано', 'success');
            } catch (error) { window.showNotification(error.message, 'error'); }
            finally { button && (button.disabled = false); }
        });

        replyForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const textarea = qs('textarea', replyForm);
            const message = textarea?.value.trim() || '';
            if (!message || !ticketId) return;
            const button = qs('button[type="submit"]', replyForm);
            button && (button.disabled = true);
            try {
                const payload = await deepworldApi('/api/support_chat.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Support-Token': guestToken },
                    body: JSON.stringify({ action: 'reply', ticket_id: ticketId, guest_token: guestToken, message }),
                });
                textarea.value = '';
                renderTicket(payload.ticket);
            } catch (error) { window.showNotification(error.message, 'error'); }
            finally { button && (button.disabled = false); }
        });

        qs('[data-support-close-ticket]', root)?.addEventListener('click', async () => {
            if (!ticketId || !confirm('Закрыть обращение?')) return;
            try {
                const payload = await deepworldApi('/api/support_chat.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Support-Token': guestToken },
                    body: JSON.stringify({ action: 'close', ticket_id: ticketId, guest_token: guestToken }),
                });
                renderTicket(payload.ticket);
            } catch (error) { window.showNotification(error.message, 'error'); }
        });

        qs('[data-support-new-chat]', root)?.addEventListener('click', () => {
            ticketId = 0; guestToken = '';
            localStorage.removeItem('dwSupportTicket');
            localStorage.removeItem('dwSupportToken');
            showStart();
        });

        if (localStorage.getItem('dwSupportOpen') === '1') setOpen(true);
        checkUnread();
        notificationTimer = setInterval(checkUnread, 20000);
        window.addEventListener('beforeunload', () => {
            if (pollTimer) clearInterval(pollTimer);
            if (notificationTimer) clearInterval(notificationTimer);
        }, { once: true });
    }

    function initSupportConsole() {
        const root = qs('[data-support-console]');
        if (!root) return;
        const list = qs('[data-support-inbox-list]', root);
        const summary = qs('[data-support-inbox-summary]', root);
        const view = qs('[data-support-ticket-view]', root);
        const empty = qs('[data-support-empty]', root);
        const search = qs('[data-support-search]', root);
        const statusFilter = qs('[data-support-status-filter]', root);
        let activeId = 0;
        let tickets = [];
        let refreshTimer = null;
        const requestedTicketId = Math.max(0, Number(new URLSearchParams(window.location.search).get('ticket') || 0));

        const showEmptyView = () => {
            root.classList.remove('has-active-ticket', 'is-loading-ticket');
            if (empty) empty.hidden = false;
            if (view) view.hidden = true;
        };

        const showTicketView = () => {
            root.classList.add('has-active-ticket');
            root.classList.remove('is-loading-ticket');
            if (empty) empty.hidden = true;
            if (view) view.hidden = false;
        };

        const renderList = () => {
            list.innerHTML = '';
            if (!tickets.length) {
                list.innerHTML = '<div class="dw-support-inbox-empty"><i class="fas fa-inbox"></i><span>Очередь пуста</span></div>';
                summary.textContent = 'Нет обращений по выбранному фильтру';
                return;
            }
            const unread = tickets.reduce((sum, item) => sum + Number(item.unread_agent || 0), 0);
            summary.textContent = `${tickets.length} обращений · ${unread} непрочитанных`;
            tickets.forEach((ticket) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `dw-support-inbox-item${Number(ticket.id) === activeId ? ' is-active' : ''}${Number(ticket.unread_agent) > 0 ? ' has-unread' : ''}`;
                button.innerHTML = '<div class="dw-support-inbox-item-head"><strong></strong><time></time></div><h3></h3><p></p><div class="dw-support-inbox-item-foot"><span></span><em></em></div>';
                qs('strong', button).textContent = ticket.number;
                qs('time', button).textContent = formatSupportTime(ticket.updated_at);
                qs('h3', button).textContent = ticket.requester || ticket.email;
                qs('p', button).textContent = ticket.last_message || ticket.subject;
                qs('.dw-support-inbox-item-foot span', button).textContent = ticket.subject;
                qs('em', button).textContent = ticket.status_label;
                button.addEventListener('click', () => loadTicket(Number(ticket.id)));
                list.appendChild(button);
            });
        };

        const loadList = async () => {
            try {
                const query = new URLSearchParams({ action: 'agent_list' });
                if (search?.value.trim()) query.set('search', search.value.trim());
                if (statusFilter?.value) query.set('status', statusFilter.value);
                const payload = await deepworldApi(`/api/support_chat.php?${query}`);
                tickets = payload.tickets || [];
                renderList();
                if (activeId && !tickets.some((item) => Number(item.id) === activeId)) {
                    activeId = 0;
                    showEmptyView();
                }
            } catch (error) { summary.textContent = error.message; }
        };

        const renderAgentTicket = (ticket) => {
            showTicketView();
            const requester = ticket.requester || ticket.email || 'Гость';
            const initials = requester.trim().split(/\s+/).slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase() || 'DW';
            qs('[data-support-ticket-number]', root).textContent = ticket.number;
            qs('[data-support-ticket-subject]', root).textContent = ticket.subject;
            qs('[data-support-ticket-meta]', root).textContent = `${ticket.category_label} · создан ${formatSupportTime(ticket.created_at)}`;
            const requesterName = qs('[data-support-requester-name]', root);
            const requesterEmail = qs('[data-support-requester-email]', root);
            const requesterAvatar = qs('[data-support-requester-avatar]', root);
            if (requesterName) requesterName.textContent = requester;
            if (requesterEmail) requesterEmail.textContent = ticket.email || 'Без email';
            if (requesterAvatar) requesterAvatar.textContent = initials;
            const status = qs('[data-support-ticket-status]', root);
            status.textContent = ticket.status_label;
            status.className = `dw-status-badge is-${ticket.status === 'closed' ? 'offline' : ticket.status === 'answered' ? 'online' : ticket.status === 'in_progress' ? 'maintenance' : 'development'}`;
            qs('[data-support-agent-status]', root).value = ticket.status;
            qs('[data-support-agent-priority]', root).value = ticket.priority;
            qs('[data-support-agent-assignee]', root).value = String(ticket.assigned_to || 0);
            const messages = qs('[data-support-agent-messages]', root);
            const messageItems = ticket.messages || [];
            messages.innerHTML = '';
            if (!messageItems.length) {
                messages.innerHTML = '<div class="dw-support-conversation-empty"><i class="fas fa-comment-slash"></i><span>В обращении пока нет сообщений</span></div>';
            } else {
                messageItems.forEach((item) => messages.appendChild(buildSupportMessage(item, false)));
            }
            const count = qs('[data-support-message-count]', root);
            if (count) count.textContent = `${messageItems.length} ${messageItems.length === 1 ? 'сообщение' : messageItems.length > 1 && messageItems.length < 5 ? 'сообщения' : 'сообщений'}`;
            requestAnimationFrame(() => { messages.scrollTop = messages.scrollHeight; });
            updateReplyControls();
        };

        const loadTicket = async (id) => {
            activeId = id;
            renderList();
            root.classList.add('is-loading-ticket');
            try {
                const payload = await deepworldApi(`/api/support_chat.php?action=agent_ticket&ticket_id=${id}`);
                if (!payload.ticket) throw new Error('Сервер не вернул данные обращения.');
                renderAgentTicket(payload.ticket);
                const url = new URL(window.location.href);
                url.searchParams.set('ticket', String(id));
                window.history.replaceState({}, '', url);
                await loadList();
            } catch (error) {
                activeId = 0;
                renderList();
                showEmptyView();
                window.showNotification(error.message, 'error');
            } finally {
                root.classList.remove('is-loading-ticket');
            }
        };

        const replyForm = qs('[data-support-agent-reply]', root);
        const replyTextarea = qs('[data-support-agent-message]', root);
        const replyButton = qs('[data-support-agent-send]', root);
        const replyCounter = qs('[data-support-reply-counter]', root);
        const replyState = qs('[data-support-reply-state]', root);
        let replyPending = false;

        const updateReplyControls = () => {
            const length = replyTextarea?.value.length || 0;
            if (replyCounter) replyCounter.textContent = `${length} / 5000`;
            if (replyButton) replyButton.disabled = replyPending || !activeId || !replyTextarea?.value.trim();
        };

        const setReplyPending = (pending) => {
            replyPending = pending;
            if (replyTextarea) replyTextarea.disabled = pending;
            if (replyButton) {
                replyButton.classList.toggle('is-loading', pending);
                const icon = qs('i', replyButton);
                const label = qs('span', replyButton);
                if (icon) icon.className = pending ? 'fas fa-spinner fa-spin' : 'fas fa-paper-plane';
                if (label) label.textContent = pending ? 'Отправляем…' : 'Отправить ответ';
            }
            if (replyState) replyState.textContent = pending ? 'Отправка сообщения…' : '';
            updateReplyControls();
        };

        replyTextarea?.addEventListener('input', updateReplyControls);
        replyTextarea?.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
                event.preventDefault();
                replyForm?.requestSubmit();
            }
        });

        qsa('[data-support-quick-reply]', root).forEach((button) => {
            button.addEventListener('click', () => {
                if (!replyTextarea) return;
                const template = button.dataset.supportQuickReply || '';
                replyTextarea.value = replyTextarea.value.trim()
                    ? `${replyTextarea.value.trim()}\n\n${template}`
                    : template;
                replyTextarea.focus();
                updateReplyControls();
            });
        });

        replyForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const message = replyTextarea?.value.trim() || '';
            if (!activeId) {
                window.showNotification('Сначала выберите обращение.', 'warning');
                return;
            }
            if (!message || replyPending) {
                replyTextarea?.focus();
                return;
            }
            setReplyPending(true);
            try {
                const payload = await deepworldApi('/api/support_chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'agent_reply', ticket_id: activeId, message })
                });
                if (replyTextarea) replyTextarea.value = '';
                renderAgentTicket(payload.ticket);
                await loadList();
                if (replyState) replyState.textContent = 'Ответ отправлен';
                window.showNotification(payload.message || 'Ответ отправлен игроку', 'success');
                setTimeout(() => { if (replyState) replyState.textContent = ''; }, 2500);
            } catch (error) {
                if (replyState) replyState.textContent = error.message;
                window.showNotification(error.message, 'error');
            } finally {
                setReplyPending(false);
                replyTextarea?.focus();
            }
        });
        updateReplyControls();
        qs('[data-support-save-ticket]', root)?.addEventListener('click', async () => {
            if (!activeId) return;
            try {
                const payload = await deepworldApi('/api/support_chat.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'agent_update', ticket_id: activeId, status: qs('[data-support-agent-status]', root).value, priority: qs('[data-support-agent-priority]', root).value, assigned_to: qs('[data-support-agent-assignee]', root).value }) });
                renderAgentTicket(payload.ticket); loadList(); window.showNotification('Обращение обновлено', 'success');
            } catch (error) { window.showNotification(error.message, 'error'); }
        });
        qs('[data-support-refresh]', root)?.addEventListener('click', loadList);
        let searchTimer;
        search?.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(loadList, 350); });
        statusFilter?.addEventListener('change', loadList);
        showEmptyView();
        loadList().then(() => {
            const preferred = requestedTicketId && tickets.some((item) => Number(item.id) === requestedTicketId)
                ? requestedTicketId
                : (tickets.length === 1 ? Number(tickets[0].id) : 0);
            if (preferred > 0) loadTicket(preferred);
        });
        refreshTimer = setInterval(async () => {
            await loadList();
            if (activeId) await loadTicket(activeId);
        }, 10000);
        window.addEventListener('beforeunload', () => clearInterval(refreshTimer), { once: true });
    }

    function initAvatarAjax() {
        qsa('form[data-avatar-upload]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const button = qs('button[type="submit"]', form);
                const data = new FormData(form);
                button && (button.disabled = true);
                try {
                    const payload = await deepworldApi(form.action, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    qsa('img.avatar, [data-current-avatar], #settingsAvatar, #avatarPreview').forEach((image) => { image.src = `${payload.avatar_url}?v=${Date.now()}`; });
                    window.showNotification(payload.message || 'Аватар обновлён', 'success');
                    form.reset();
                } catch (error) { window.showNotification(error.message, 'error'); }
                finally { button && (button.disabled = false); }
            });
        });
        qsa('[data-avatar-remove]').forEach((button) => button.addEventListener('click', async () => {
            if (!confirm('Вернуть стандартный аватар?')) return;
            button.disabled = true;
            try {
                const payload = await deepworldApi('/api/remove_avatar.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({}) });
                qsa('img.avatar, [data-current-avatar], #settingsAvatar, #avatarPreview').forEach((image) => { image.src = `${payload.avatar_url}?v=${Date.now()}`; });
                window.showNotification(payload.message || 'Аватар сброшен', 'success');
            } catch (error) { window.showNotification(error.message, 'error'); }
            finally { button.disabled = false; }
        }));
    }



    function initHomeExperience() {
        if (document.body.dataset.page !== 'index') return;
        const hero = qs('[data-home-hero]');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const parallaxLayers = hero ? qsa('[data-home-depth]', hero) : [];

        if (hero && !reduceMotion && window.matchMedia('(pointer: fine)').matches) {
            let frame = 0;
            const move = (event) => {
                const rect = hero.getBoundingClientRect();
                const x = Math.max(-1, Math.min(1, ((event.clientX - rect.left) / rect.width - .5) * 2));
                const y = Math.max(-1, Math.min(1, ((event.clientY - rect.top) / rect.height - .5) * 2));
                hero.style.setProperty('--home-pointer-x', `${50 + x * 12}%`);
                hero.style.setProperty('--home-pointer-y', `${42 + y * 10}%`);
                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(() => {
                    parallaxLayers.forEach((layer) => {
                        const depth = Number(layer.dataset.homeDepth || 0);
                        layer.style.transform = `translate3d(${x * depth * 46}px, ${y * depth * 34}px, 0)`;
                    });
                });
            };
            hero.addEventListener('pointermove', move, { passive: true });
            hero.addEventListener('pointerleave', () => {
                hero.style.setProperty('--home-pointer-x', '50%');
                hero.style.setProperty('--home-pointer-y', '42%');
                parallaxLayers.forEach((layer) => { layer.style.transform = ''; });
            });
        }

        const cards = qsa('.feature-card, .dw-modpack-card, .dw-news-card, .step');
        cards.forEach((card, index) => {
            card.style.setProperty('--dw-card-order', String(index % 6));
            if (reduceMotion || !window.matchMedia('(pointer: fine)').matches) return;
            card.addEventListener('pointermove', (event) => {
                const rect = card.getBoundingClientRect();
                const px = (event.clientX - rect.left) / rect.width;
                const py = (event.clientY - rect.top) / rect.height;
                card.style.setProperty('--card-spot-x', `${px * 100}%`);
                card.style.setProperty('--card-spot-y', `${py * 100}%`);
                card.style.setProperty('--card-tilt-x', `${(0.5 - py) * 4}deg`);
                card.style.setProperty('--card-tilt-y', `${(px - 0.5) * 5}deg`);
            });
            card.addEventListener('pointerleave', () => {
                card.style.setProperty('--card-tilt-x', '0deg');
                card.style.setProperty('--card-tilt-y', '0deg');
            });
        });
    }

    function pickPrimaryServer(servers) {
        if (!Array.isArray(servers) || !servers.length) return null;
        const featured = servers.find((s) => s.is_featured && s.status === 'online');
        const online = servers.find((s) => s.status === 'online');
        return featured || online || servers[0];
    }

    function applyLiveMonitorUi(server, totalOnline) {
        const online = server && server.status === 'online' && server.fresh !== false;
        const statusLabel = server ? (server.status_label || server.status || '—') : 'нет данных';
        const players = server ? Math.max(0, Number(server.players || 0)) : Number(totalOnline || 0);
        const maxPlayers = server ? Math.max(0, Number(server.max_players || 0)) : 0;
        const tps = server && server.tps != null ? Number(server.tps).toFixed(1) : '—';
        const mspt = server && server.mspt != null ? `${Number(server.mspt).toFixed(1)} ms` : '—';

        document.querySelectorAll('[data-header-monitor]').forEach((el) => {
            el.classList.toggle('is-online', !!online);
            el.classList.toggle('is-offline', !online);
            const label = qs('[data-header-monitor-label]', el);
            const playersEl = qs('[data-header-monitor-players]', el);
            const tpsEl = qs('[data-header-monitor-tps]', el);
            if (label) label.textContent = online ? (server.name || 'Онлайн') : 'Оффлайн';
            if (playersEl) playersEl.textContent = String(players);
            if (tpsEl) tpsEl.textContent = tps;
        });

        document.querySelectorAll('[data-home-monitor]').forEach((el) => {
            el.classList.toggle('is-online', !!online);
            el.classList.toggle('is-offline', !online);
            if (server && server.status) {
                el.classList.remove('is-online', 'is-offline', 'is-maintenance', 'is-starting');
                el.classList.add(`is-${server.status}`);
            }
            const status = qs('[data-home-monitor-status]', el);
            const name = qs('[data-home-monitor-name]', el);
            const playersEl = qs('[data-home-monitor-players]', el);
            const capacity = qs('[data-home-monitor-capacity]', el);
            const tpsEl = qs('[data-home-monitor-tps]', el);
            const msptEl = qs('[data-home-monitor-mspt]', el);
            const slotsEl = qs('[data-home-monitor-slots]', el);
            if (status) {
                status.textContent = statusLabel;
                status.className = `dw-status-badge is-${server ? (server.status || 'offline') : 'offline'}`;
            }
            if (name && server && server.name) name.textContent = server.name;
            if (playersEl) playersEl.textContent = String(players);
            if (capacity) capacity.textContent = maxPlayers ? ` / ${maxPlayers}` : '';
            if (tpsEl) tpsEl.textContent = tps;
            if (msptEl) msptEl.textContent = mspt;
            if (slotsEl) slotsEl.textContent = maxPlayers > 0 ? String(Math.max(0, maxPlayers - players)) : '—';
        });
    }

    function initSiteMonitoring() {
        const root = qs('[data-site-monitor]');
        if (!root) return;

        const toggle = qs('[data-site-monitor-toggle]', root);
        const dropdown = qs('[data-site-monitor-dropdown]', root);
        const list = qs('[data-site-monitor-list]', root);
        const total = qs('[data-site-monitor-total]', root);
        const label = qs('[data-site-monitor-label]', root);
        const updated = qs('[data-site-monitor-updated]', root);
        const dot = qs('[data-site-monitor-dot]', root);

        const setOpen = (open) => {
            root.classList.toggle('is-open', open);
            toggle?.setAttribute('aria-expanded', String(open));
            dropdown?.setAttribute('aria-hidden', String(!open));
        };

        toggle?.addEventListener('click', (event) => {
            event.stopPropagation();
            qsa('.dw-notification-menu.is-open, .user-dropdown.is-open').forEach((item) => item.classList.remove('is-open'));
            setOpen(!root.classList.contains('is-open'));
        });
        dropdown?.addEventListener('click', (event) => event.stopPropagation());
        document.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setOpen(false);
        });

        const statusTone = (status) => {
            if (status === 'online') return 'is-online';
            if (status === 'starting' || status === 'maintenance') return 'is-warn';
            return 'is-offline';
        };

        const load = async () => {
            try {
                const payload = await deepworldApi('/api/monitoring.php');
                const servers = (payload.servers || []).slice(0, 8);
                const totalOnline = Number(payload.total_online || 0);
                const onlineCount = servers.filter((server) => server.status === 'online').length;

                if (total) total.textContent = String(totalOnline);
                if (label) label.textContent = onlineCount > 0 ? 'Онлайн' : 'Серверы';
                if (updated) {
                    updated.textContent = new Intl.DateTimeFormat('ru-RU', {
                        hour: '2-digit',
                        minute: '2-digit',
                    }).format(new Date(payload.updated_at || Date.now()));
                }
                root.classList.toggle('is-live', totalOnline > 0 || onlineCount > 0);
                if (dot) dot.className = `dw-live-dot${onlineCount > 0 ? ' is-on' : ''}`;

                list.innerHTML = '';
                if (!servers.length) {
                    list.innerHTML = '<div class="dw-live-empty">Серверы пока не добавлены</div>';
                    return;
                }

                servers.forEach((server) => {
                    const players = Math.max(0, Number(server.players || 0));
                    const maxPlayers = Math.max(0, Number(server.max_players || 0));
                    const rawName = String(server.name || 'Сервер');
                    const shortName = rawName.replace(/^DeepWorld\s+/i, '').trim() || rawName;
                    const row = document.createElement('a');
                    row.href = server.monitoring_url || '/pages/monitoring.php';
                    row.className = `dw-live-row ${statusTone(server.status)}`;
                    row.innerHTML = `
                        <span class="dw-live-row-dot" aria-hidden="true"></span>
                        <span class="dw-live-row-main">
                            <strong></strong>
                            <small></small>
                        </span>
                        <span class="dw-live-row-count"></span>`;
                    qs('.dw-live-row-main strong', row).textContent = shortName;
                    qs('.dw-live-row-main small', row).textContent = server.status_label || server.status || '—';
                    qs('.dw-live-row-count', row).textContent = maxPlayers > 0 ? `${players}/${maxPlayers}` : String(players);
                    list.appendChild(row);
                });
            } catch (error) {
                console.warn('Site monitoring:', error);
                if (total) total.textContent = '0';
                if (label) label.textContent = 'Серверы';
                list.innerHTML = '<div class="dw-live-empty">Мониторинг временно недоступен</div>';
                root.classList.remove('is-live');
            }
        };

        load();
        const timer = setInterval(load, 60000);
        window.addEventListener('beforeunload', () => clearInterval(timer), { once: true });
    }

    function initHeaderMonitoring() {
        // Replaced by initSiteMonitoring() header dropdown.
    }

    function initHomeMonitoring() {
        if (!qs('[data-home-monitor]')) return;
        const load = async () => {
            try {
                const payload = await deepworldApi('/api/monitoring.php');
                applyLiveMonitorUi(pickPrimaryServer(payload.servers || []), payload.total_online);
            } catch (error) {
                console.warn('Home monitoring:', error);
                applyLiveMonitorUi(null, 0);
            }
        };
        load();
        const timer = setInterval(load, 60000);
        window.addEventListener('beforeunload', () => clearInterval(timer), { once: true });
    }

    function initMiniMonitoring() {
        // Legacy footer widget removed.
    }

    function initMonitoringPage() {
        const root = qs('[data-monitoring-page]');
        if (!root) return;
        const slug = root.dataset.monitoringSlug || '';
        let loading = false;
        const applyServer = (server) => {
            const card = qs(`[data-monitor-card][data-server-id="${CSS.escape(String(server.id))}"]`, root);
            if (!card) return;
            const status = qs('[data-monitor-status]', card);
            if (status) { status.textContent = server.status_label; status.className = `dw-status-badge is-${server.status}`; }
            const players = qs('[data-monitor-players]', card);
            if (players) players.innerHTML = slug ? `${server.players}/${server.max_players}` : `${server.players}<small>/${server.max_players}</small>`;
            const tps = qs('[data-monitor-tps]', card); if (tps) tps.textContent = server.tps == null ? '—' : Number(server.tps).toFixed(1);
            const mspt = qs('[data-monitor-mspt]', card); if (mspt) mspt.textContent = server.mspt == null ? '—' : `${Number(server.mspt).toFixed(1)} ms`;
            const latency = qs('[data-monitor-latency]', card); if (latency) latency.textContent = server.latency_ms == null ? '—' : `${server.latency_ms} ms`;
            const memory = qs('[data-monitor-memory]', card); if (memory) memory.textContent = server.memory_used_mb == null ? '—' : `${(server.memory_used_mb / 1024).toFixed(1)} / ${(Math.max(1, server.memory_max_mb) / 1024).toFixed(1)} ГБ`;
            const uptime = qs('[data-monitor-uptime]', card);
            if (uptime) {
                const seconds = Number(server.uptime_seconds || 0), days = Math.floor(seconds / 86400), hours = Math.floor(seconds % 86400 / 3600), minutes = Math.floor(seconds % 3600 / 60);
                uptime.textContent = days ? `${days} д ${hours} ч` : hours ? `${hours} ч ${minutes} мин` : minutes ? `${minutes} мин` : '—';
            }
            const motd = qs('[data-monitor-motd]', card); if (motd) motd.textContent = server.motd || server.message || '';
            const updated = qs('[data-monitor-updated]', card); if (updated) updated.textContent = server.last_heartbeat_at ? formatSupportTime(server.last_heartbeat_at) : 'ещё не поступали';
            const playerList = qs('[data-monitor-player-list]', root);
            if (slug && playerList) {
                playerList.innerHTML = '';
                (server.player_list || []).forEach((player) => { const item = document.createElement('span'); item.innerHTML = '<i class="fas fa-user"></i>'; item.append(document.createTextNode(player)); playerList.appendChild(item); });
                if (!(server.player_list || []).length) playerList.innerHTML = '<div class="dw-empty-state"><i class="fas fa-user-clock"></i><p>Список игроков пока недоступен.</p></div>';
                const count = qs('[data-monitor-player-count]', root); if (count) count.textContent = String((server.player_list || []).length);
            }
        };
        const refresh = async () => {
            if (loading) return; loading = true;
            qsa('[data-monitor-refresh]', root).forEach((button) => button.classList.add('is-loading'));
            try {
                const payload = await deepworldApi(`/api/monitoring.php${slug ? `?slug=${encodeURIComponent(slug)}` : ''}`);
                if (slug && payload.server) applyServer(payload.server);
                else {
                    const servers = payload.servers || [];
                    servers.forEach(applyServer);
                    const total = qs('[data-monitor-total]', root); if (total) total.textContent = String(payload.total_online || 0);
                    const onlineCount = qs('[data-monitor-online-count]', root);
                    if (onlineCount) onlineCount.textContent = String(servers.filter((s) => s.status === 'online').length);
                }
            } catch (error) { console.warn('Monitoring:', error); }
            finally { loading = false; qsa('[data-monitor-refresh]', root).forEach((button) => button.classList.remove('is-loading')); }
        };
        qsa('[data-monitor-refresh]', root).forEach((button) => button.addEventListener('click', refresh));
        refresh();
        const timer = setInterval(refresh, 60000);
        window.addEventListener('beforeunload', () => clearInterval(timer), { once: true });
    }


    function initNotifications() {
        const menu = qs('[data-notification-menu]');
        const page = qs('[data-notification-page]');
        if (!menu && !page) return;

        const badge = qs('[data-notification-badge]', menu || document);
        const dropdown = qs('[data-notification-dropdown]', menu || document);
        const toggle = qs('[data-notification-toggle]', menu || document);
        const dropdownList = qs('[data-notification-dropdown-list]', menu || document);
        const dropdownSummary = qs('[data-notification-dropdown-summary]', menu || document);
        let dropdownLoaded = false;
        let loading = false;

        const setCount = (count) => {
            const value = Math.max(0, Number(count || 0));
            if (badge) {
                badge.textContent = String(Math.min(99, value));
                badge.hidden = value < 1;
            }
            if (dropdownSummary) dropdownSummary.textContent = `${value} непрочитанных`;
            qsa('[data-notification-page-count]').forEach((node) => { node.textContent = String(value); });
            qsa('[data-notification-mark-all]').forEach((button) => { button.disabled = value < 1; });
        };

        const notificationItem = (item) => {
            const link = document.createElement('a');
            link.className = `dw-notification-dropdown-item ${item.is_read ? 'is-read' : 'is-unread'} is-${item.priority || 'normal'}`;
            link.href = item.url || '/pages/notifications.php';
            link.dataset.notificationId = String(item.id);

            const icon = document.createElement('span');
            icon.className = `dw-notification-icon is-${item.type || 'system'}`;
            const iconNode = document.createElement('i');
            const rawIcon = String(item.icon || 'fa-bell').replace(/^fa(s|r|b|solid|regular|brands)\s+/i, '');
            iconNode.className = `fa-solid ${rawIcon.startsWith('fa-') ? rawIcon : 'fa-bell'}`;
            icon.appendChild(iconNode);

            const copy = document.createElement('div');
            const head = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = item.title || 'Уведомление';
            const time = document.createElement('time');
            time.textContent = formatSupportTime(item.created_at);
            head.append(title, time);
            const text = document.createElement('p');
            text.textContent = item.message || '';
            copy.append(head, text);
            link.append(icon, copy);

            link.addEventListener('click', async (event) => {
                if (!item.is_read) {
                    event.preventDefault();
                    try { await markRead(item.id); } catch (error) { console.warn('Notification read:', error); }
                    window.location.href = link.href;
                }
            });
            return link;
        };

        const loadDropdown = async () => {
            if (!dropdownList || loading) return;
            loading = true;
            try {
                const payload = await deepworldApi('/api/notifications.php?action=list&limit=8');
                dropdownList.innerHTML = '';
                (payload.notifications || []).forEach((item) => dropdownList.appendChild(notificationItem(item)));
                if (!(payload.notifications || []).length) {
                    const empty = document.createElement('div');
                    empty.className = 'dw-notification-dropdown-empty';
                    empty.innerHTML = '<i class="fas fa-bell-slash"></i><strong>Новых событий нет</strong><span>Здесь появятся ответы и объявления.</span>';
                    dropdownList.appendChild(empty);
                }
                setCount(payload.unread_count || 0);
                dropdownLoaded = true;
            } catch (error) {
                dropdownList.innerHTML = '';
                const failure = document.createElement('div');
                failure.className = 'dw-notification-dropdown-empty';
                const icon = document.createElement('i'); icon.className = 'fas fa-circle-exclamation';
                const strong = document.createElement('strong'); strong.textContent = 'Центр недоступен';
                const span = document.createElement('span'); span.textContent = error.message || 'Обновите базу данных.';
                failure.append(icon, strong, span); dropdownList.appendChild(failure);
            } finally { loading = false; }
        };

        const markRead = async (id) => {
            const payload = await deepworldApi('/api/notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_read', notification_id: Number(id) }),
            });
            setCount(payload.unread_count || 0);
            qsa(`[data-notification-id="${CSS.escape(String(id))}"]`).forEach((node) => {
                node.classList.remove('is-unread'); node.classList.add('is-read');
                qs('[data-notification-read]', node)?.remove();
            });
            return payload;
        };

        const markAll = async () => {
            const payload = await deepworldApi('/api/notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_all' }),
            });
            setCount(payload.unread_count || 0);
            qsa('[data-notification-id]').forEach((node) => {
                node.classList.remove('is-unread'); node.classList.add('is-read');
                qs('[data-notification-read]', node)?.remove();
            });
            dropdownLoaded = false;
            if (dropdown && !dropdown.hidden) loadDropdown();
            window.showNotification(payload.message || 'Все уведомления прочитаны', 'success');
        };

        toggle?.addEventListener('click', (event) => {
            event.stopPropagation();
            qsa('.dw-live-menu.is-open').forEach((item) => item.classList.remove('is-open'));
            qsa('[data-site-monitor-toggle]').forEach((button) => button.setAttribute('aria-expanded', 'false'));
            qsa('[data-site-monitor-dropdown]').forEach((panel) => panel.setAttribute('aria-hidden', 'true'));
            const open = !menu.classList.contains('is-open');
            menu.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', String(open));
            dropdown?.setAttribute('aria-hidden', String(!open));
            if (open && !dropdownLoaded) loadDropdown();
        });
        dropdown?.addEventListener('click', (event) => event.stopPropagation());
        document.addEventListener('click', () => {
            menu?.classList.remove('is-open');
            toggle?.setAttribute('aria-expanded', 'false');
            dropdown?.setAttribute('aria-hidden', 'true');
        });

        qsa('[data-notification-mark-all]').forEach((button) => button.addEventListener('click', async () => {
            if (button.disabled) return;
            button.disabled = true;
            try { await markAll(); } catch (error) { window.showNotification(error.message, 'error'); }
        }));
        qsa('[data-notification-read]').forEach((button) => button.addEventListener('click', async () => {
            const item = button.closest('[data-notification-id]');
            if (!item) return;
            button.disabled = true;
            try { await markRead(item.dataset.notificationId); } catch (error) { window.showNotification(error.message, 'error'); button.disabled = false; }
        }));
        qsa('[data-notification-open]').forEach((link) => link.addEventListener('click', async (event) => {
            const item = link.closest('[data-notification-id]');
            if (!item || item.classList.contains('is-read')) return;
            event.preventDefault();
            try { await markRead(item.dataset.notificationId); } catch (error) { console.warn(error); }
            window.location.href = link.href;
        }));

        const updateCount = async () => {
            try {
                const payload = await deepworldApi('/api/notifications.php?action=count');
                setCount(payload.unread_count || 0);
                if (dropdownLoaded && menu?.classList.contains('is-open')) loadDropdown();
            } catch (error) { console.warn('Notification count:', error); }
        };
        const timer = window.setInterval(updateCount, 60000);
        window.addEventListener('beforeunload', () => window.clearInterval(timer), { once: true });
    }

    function initShopPage() {
        const root = qs('[data-shop-page]');
        if (!root) return;

        const search = qs('[data-shop-search]', root);
        const tiles = qsa('[data-shop-tile]', root);
        if (search && tiles.length) {
            search.addEventListener('input', () => {
                const q = search.value.trim().toLowerCase();
                tiles.forEach((tile) => {
                    const name = (tile.dataset.shopName || '').toLowerCase();
                    tile.classList.toggle('is-hidden', q !== '' && !name.includes(q));
                });
            });
        }

        const modal = qs('[data-shop-modal]', root);
        if (!modal) return;

        const dialog = qs('.dw-shop-modal-dialog', modal);
        const title = qs('[data-shop-modal-title]', modal);
        const blurb = qs('[data-shop-modal-blurb]', modal);
        const duration = qs('[data-shop-modal-duration]', modal);
        const price = qs('[data-shop-modal-price]', modal);
        const features = qs('[data-shop-modal-features]', modal);
        const visual = qs('[data-shop-modal-visual]', modal);
        const icon = qs('[data-shop-modal-icon]', modal);
        const rank = qs('[data-shop-modal-rank]', modal);
        const fieldTier = qs('[data-shop-field-tier]', modal);
        const fieldAmount = qs('[data-shop-field-amount]', modal);
        const payDeepliks = qs('[data-shop-pay-deepliks]', modal);
        const loginLink = qs('[data-shop-login]', modal);
        const balance = Number(root.dataset.shopBalance || 0);
        const server = root.dataset.shopServer || '';
        let lastFocus = null;

        const closeModal = () => {
            modal.hidden = true;
            document.body.classList.remove('dw-shop-modal-open');
            if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
        };

        const openModal = (button) => {
            lastFocus = button;
            const tier = button.dataset.tier || '';
            const name = button.dataset.name || tier;
            const amount = Number(button.dataset.price || 0);
            let featureList = [];
            try { featureList = JSON.parse(button.dataset.features || '[]'); } catch (_) { featureList = []; }

            if (title) title.textContent = `[${name}] аккаунт`;
            if (blurb) blurb.textContent = button.dataset.blurb || '';
            if (duration) duration.textContent = button.dataset.duration || '30 дней';
            if (price) price.textContent = String(amount);
            if (rank) rank.textContent = name;
            if (visual) visual.dataset.rank = tier;
            if (icon) icon.className = `fas ${button.dataset.icon || 'fa-crown'}`;
            if (features) {
                features.innerHTML = '';
                featureList.forEach((item) => {
                    const li = document.createElement('li');
                    li.textContent = item;
                    features.appendChild(li);
                });
            }
            if (fieldTier) fieldTier.value = tier;
            if (fieldAmount) fieldAmount.value = String(amount);
            if (payDeepliks) {
                const enough = balance >= amount;
                payDeepliks.disabled = !enough;
                const deepliksLabel = qs('[data-shop-pay-deepliks-label]', modal);
                if (deepliksLabel) deepliksLabel.textContent = enough ? 'Дипликами' : 'Дипликами (недостаточно)';
                if (!enough) {
                    const card = modal.querySelector('input[name="pay_method"][value="card"]');
                    if (card) card.checked = true;
                }
            }
            if (loginLink) {
                loginLink.href = `/api/login.php?redirect=${encodeURIComponent(`/pages/donate.php?cat=privileges&server=${server}#product-${tier}`)}`;
            }

            modal.hidden = false;
            document.body.classList.add('dw-shop-modal-open');
            (qs('[data-shop-close]', modal) || dialog)?.focus?.();
            qs('[data-shop-submit]', modal)?.focus?.();
        };

        qsa('[data-shop-open]', root).forEach((button) => {
            button.addEventListener('click', () => openModal(button));
        });
        qsa('[data-shop-close]', modal).forEach((node) => {
            node.addEventListener('click', closeModal);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) closeModal();
        });

        const hash = window.location.hash.replace(/^#/, '');
        if (hash.startsWith('product-')) {
            const key = hash.slice('product-'.length);
            const trigger = qs(`[data-shop-open][data-tier="${CSS.escape(key)}"]`, root);
            if (trigger) openModal(trigger);
        }
    }

    function initMinecraftSkinPreviews() {
        const canvases = qsa('[data-skin-preview]');
        if (!canvases.length) return;

        const allowed = new Set(['64x64', '64x32', '128x128', '128x64', '256x256', '256x128', '512x512', '512x256']);

        const drawPart = (ctx, img, sx, sy, sw, sh, dx, dy, dw, dh) => {
            ctx.imageSmoothingEnabled = false;
            ctx.drawImage(img, sx, sy, sw, sh, dx, dy, dw, dh);
        };

        const failCanvas = (canvas, text) => {
            const node = document.createElement('div');
            node.className = 'dw-cabinet-skin-empty';
            node.innerHTML = `<i class="fas fa-triangle-exclamation"></i><span>${text}</span>`;
            canvas.replaceWith(node);
        };

        canvases.forEach((canvas) => {
            const src = canvas.getAttribute('data-skin-preview');
            if (!src) return;
            const img = new Image();
            img.decoding = 'async';
            img.onload = () => {
                try {
                    const key = `${img.naturalWidth}x${img.naturalHeight}`;
                    if (!allowed.has(key)) {
                        failCanvas(canvas, 'Некорректный размер скина');
                        return;
                    }
                    const scale = 6;
                    const w = 16 * scale;
                    const h = 32 * scale;
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d', { alpha: true });
                    if (!ctx) return;
                    ctx.clearRect(0, 0, w, h);
                    ctx.imageSmoothingEnabled = false;

                    const unit = Math.max(1, Math.floor(img.naturalWidth / 64));
                    const u = (v) => v * unit;
                    const isLegacy = img.naturalHeight * 2 === img.naturalWidth;

                    drawPart(ctx, img, u(8), u(8), u(8), u(8), 4 * scale, 0 * scale, 8 * scale, 8 * scale);
                    drawPart(ctx, img, u(20), u(20), u(8), u(12), 4 * scale, 8 * scale, 8 * scale, 12 * scale);
                    drawPart(ctx, img, u(44), u(20), u(4), u(12), 0 * scale, 8 * scale, 4 * scale, 12 * scale);
                    if (isLegacy) {
                        ctx.save();
                        ctx.translate(16 * scale, 0);
                        ctx.scale(-1, 1);
                        drawPart(ctx, img, u(44), u(20), u(4), u(12), 0 * scale, 8 * scale, 4 * scale, 12 * scale);
                        drawPart(ctx, img, u(4), u(20), u(4), u(12), 4 * scale, 20 * scale, 4 * scale, 12 * scale);
                        ctx.restore();
                        drawPart(ctx, img, u(4), u(20), u(4), u(12), 4 * scale, 20 * scale, 4 * scale, 12 * scale);
                        drawPart(ctx, img, u(4), u(20), u(4), u(12), 8 * scale, 20 * scale, 4 * scale, 12 * scale);
                        drawPart(ctx, img, u(40), u(8), u(8), u(8), 4 * scale, 0 * scale, 8 * scale, 8 * scale);
                    } else {
                        drawPart(ctx, img, u(36), u(52), u(4), u(12), 12 * scale, 8 * scale, 4 * scale, 12 * scale);
                        drawPart(ctx, img, u(4), u(20), u(4), u(12), 4 * scale, 20 * scale, 4 * scale, 12 * scale);
                        drawPart(ctx, img, u(20), u(52), u(4), u(12), 8 * scale, 20 * scale, 4 * scale, 12 * scale);
                        drawPart(ctx, img, u(40), u(8), u(8), u(8), 4 * scale, 0 * scale, 8 * scale, 8 * scale);
                        drawPart(ctx, img, u(20), u(36), u(8), u(12), 4 * scale, 8 * scale, 8 * scale, 12 * scale);
                        drawPart(ctx, img, u(44), u(36), u(4), u(12), 0 * scale, 8 * scale, 4 * scale, 12 * scale);
                        drawPart(ctx, img, u(52), u(52), u(4), u(12), 12 * scale, 8 * scale, 4 * scale, 12 * scale);
                        drawPart(ctx, img, u(4), u(36), u(4), u(12), 4 * scale, 20 * scale, 4 * scale, 12 * scale);
                        drawPart(ctx, img, u(4), u(52), u(4), u(12), 8 * scale, 20 * scale, 4 * scale, 12 * scale);
                    }
                } catch (error) {
                    console.warn('DeepWorld skin preview:', error);
                    failCanvas(canvas, 'Не удалось отрисовать скин');
                }
            };
            img.onerror = () => failCanvas(canvas, 'Не удалось загрузить скин');
            img.src = src;
        });
    }

    async function readPngIhdrSize(file) {
        const header = new Uint8Array(await file.slice(0, 24).arrayBuffer());
        const png = [0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a];
        for (let i = 0; i < png.length; i += 1) {
            if (header[i] !== png[i]) throw new Error('Нужен PNG-файл Minecraft-скина.');
        }
        const width = ((header[16] << 24) | (header[17] << 16) | (header[18] << 8) | header[19]) >>> 0;
        const height = ((header[20] << 24) | (header[21] << 16) | (header[22] << 8) | header[23]) >>> 0;
        return { width, height };
    }

    function initSkinAjax() {
        const allowed = new Set(['64x64', '64x32', '128x128', '128x64', '256x256', '256x128', '512x512', '512x256']);
        qsa('form[data-skin-upload]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const button = qs('button[type="submit"]', form);
                const input = qs('input[type="file"][name="skin"]', form);
                const file = input?.files?.[0];
                if (!file) {
                    window.showNotification('Выберите PNG-файл скина.', 'error');
                    return;
                }
                if (file.size > 3 * 1024 * 1024) {
                    window.showNotification('Размер скина должен быть не более 3 МБ.', 'error');
                    return;
                }
                if (file.type && file.type !== 'image/png') {
                    window.showNotification('Скин должен быть PNG.', 'error');
                    return;
                }

                const originalHtml = button?.innerHTML;
                if (button) {
                    button.disabled = true;
                    button.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Обработка…';
                }

                const controller = new AbortController();
                const timer = window.setTimeout(() => controller.abort(), 30000);

                try {
                    const size = await readPngIhdrSize(file);
                    if (!allowed.has(`${size.width}x${size.height}`)) {
                        throw new Error('Поддерживаются 64×64, 64×32 и HD до 512×512.');
                    }

                    const payload = await deepworldApi(form.action || '/api/upload_skin.php', {
                        method: 'POST',
                        body: new FormData(form),
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal,
                    });
                    window.showNotification(payload.message || 'Скин обновлён', 'success');
                    window.setTimeout(() => {
                        if (window.location.hash !== '#settings-appearance') {
                            window.location.hash = 'settings-appearance';
                        }
                        window.location.reload();
                    }, 350);
                } catch (error) {
                    const message = error?.name === 'AbortError'
                        ? 'Загрузка скина превысила 30 секунд. Попробуйте другой PNG.'
                        : (error?.message || 'Не удалось загрузить скин');
                    window.showNotification(message, 'error');
                    if (button) {
                        button.disabled = false;
                        if (originalHtml) button.innerHTML = originalHtml;
                    }
                } finally {
                    window.clearTimeout(timer);
                }
            });
        });
    }

    function init() {
        initHeader();
        initScrollTop();
        initSmoothAnchors();
        initReveal();
        initCounters();
        initCopyButtons();
        initFaq();
        initTabs();
        initPasswordToggles();
        initFilePreviews();
        initImageFallbacks();
        initBioCounters();
        initSubmitStates();
        initServerStatuses();
        initServerCatalogFilters();
        initGuideFilters();
        initModFilters();
        initSupportWidget();
        initSupportConsole();
        initAvatarAjax();
        initSkinAjax();
        initMonitoringPage();
        initSiteMonitoring();
        initMiniMonitoring();
        initHeaderMonitoring();
        initHomeMonitoring();
        initHomeExperience();
        initNotifications();
        initShopPage();
        initMinecraftSkinPreviews();
    }

    initLoader();
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
    else init();
})();

// DeepWorld 1.2.0 — Bridge command form hints.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-bridge-command-form]');
    if (!form) return;
    const type = form.querySelector('[data-bridge-command-type]');
    const player = form.querySelector('[name="player_name"]');
    const argument = form.querySelector('[name="argument"]');
    const amount = form.querySelector('[name="amount"]')?.closest('.dw-field');
    const duration = form.querySelector('[name="duration"]')?.closest('.dw-field');
    const config = {
        broadcast: ['Сообщение для всех игроков', false, false, false],
        run_console: ['Команда без начального слеша', false, false, false],
        give_item: ['ID предмета, например minecraft:diamond', true, true, false],
        grant_permission: ['Право или название привилегии', true, false, true],
        kick_player: ['Причина отключения', true, false, false],
        sync_player: ['Дополнительные данные не требуются', true, false, false],
        reload_config: ['Дополнительные данные не требуются', false, false, false],
    };
    const update = () => {
        const current = config[type?.value] || config.broadcast;
        if (argument) {
            argument.placeholder = current[0];
            argument.required = !['sync_player', 'reload_config'].includes(type?.value || '');
        }
        if (player) {
            player.required = current[1];
            player.closest('.dw-field')?.classList.toggle('is-required', current[1]);
        }
        if (amount) amount.hidden = !current[2];
        if (duration) duration.hidden = !current[3];
    };
    type?.addEventListener('change', update);
    update();
});
