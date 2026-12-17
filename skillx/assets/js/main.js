/* ==========================================================
   SkillX client-side behaviour (vanilla JS, no libraries)
   ========================================================== */
(() => {
    const $  = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const APP = window.SKILLX || { base: '', csrf: '' };
    const api = (q) => `${APP.base}/api.php?${q}`;
    const esc = (s) => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const post = (url, data) => {
        const fd = new FormData();
        Object.entries({ csrf: APP.csrf, ...data }).forEach(([k, v]) => fd.append(k, v));
        return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } }).then(r => r.json());
    };
    const toast = (msg, type = 'success') => {
        let box = $('.toasts');
        const t = document.createElement('div');
        t.className = `toast toast-${type}`;
        t.innerHTML = `<span>${esc(msg)}</span>`;
        box.appendChild(t);
        setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, 3000);
    };

    /* ---- Theme toggle (saved per browser) ---- */
    const root = document.documentElement;
    const isDark = () => root.dataset.theme ? root.dataset.theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
    $$('[data-theme-toggle]').forEach(b => b.addEventListener('click', () => {
        const next = isDark() ? 'light' : 'dark';
        root.dataset.theme = next;
        try { localStorage.setItem('skillx-theme', next); } catch (e) {}
    }));

    /* ---- Sidebar on small screens ---- */
    const side = $('[data-sidebar]'), scrim = $('[data-scrim]');
    const closeSide = () => { side?.classList.remove('open'); scrim?.classList.remove('show'); };
    $('[data-open-sidebar]')?.addEventListener('click', () => { side.classList.add('open'); scrim.classList.add('show'); });
    scrim?.addEventListener('click', closeSide);

    /* ---- Toasts ---- */
    $$('[data-toast]').forEach(t => {
        const hide = () => { t.classList.add('out'); setTimeout(() => t.remove(), 300); };
        t.querySelector('button')?.addEventListener('click', hide);
        setTimeout(hide, 5000);
    });

    /* ---- Form validation ---- */
    $$('form[data-validate]').forEach(form => {
        form.setAttribute('novalidate', '');
        form.addEventListener('submit', e => {
            let ok = true;
            $$('.field-error', form).forEach(el => el.remove());
            $$('.invalid', form).forEach(el => el.classList.remove('invalid'));
            const seenRadio = new Set();
            $$('input, select, textarea', form).forEach(f => {
                if (f.disabled || f.type === 'hidden' || f.type === 'file' || f.closest('[hidden]')) return;
                const v = f.value.trim();
                let msg = '';
                if (f.type === 'radio') {
                    if (!f.required || seenRadio.has(f.name)) return;
                    seenRadio.add(f.name);
                    if (!form.querySelector(`input[name="${f.name}"]:checked`)) msg = 'Choose a rating.';
                } else if (f.required && !v) msg = 'Fill in this field.';
                else if (f.type === 'email' && v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = 'Enter an email like name@muj.edu.';
                else if (f.minLength > 0 && v && v.length < f.minLength) msg = `Use at least ${f.minLength} characters.`;
                else if (f.dataset.match) {
                    const other = form.querySelector(`[name="${f.dataset.match}"]`);
                    if (other && other.value !== f.value) msg = 'The two passwords do not match.';
                }
                if (msg) {
                    ok = false;
                    f.classList.add('invalid');
                    const err = Object.assign(document.createElement('span'), { className: 'field-error', textContent: msg });
                    const anchor = f.type === 'radio' ? f.closest('.star-input') : (f.closest('.pw-wrap') || f);
                    anchor.insertAdjacentElement('afterend', err);
                }
            });
            if (!ok) { e.preventDefault(); form.querySelector('.invalid')?.focus(); }
        });
        form.addEventListener('input', e => {
            e.target.classList.remove('invalid');
            const anchor = e.target.closest('.pw-wrap') || e.target;
            if (anchor.nextElementSibling?.classList.contains('field-error')) anchor.nextElementSibling.remove();
        });
    });

    /* ---- Show / hide password ---- */
    $$('[data-pw-toggle]').forEach(b => b.addEventListener('click', () => {
        const input = b.previousElementSibling;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    }));

    /* ---- Password strength ---- */
    const pw = $('[data-strength]'), bar = $('[data-strength-bar] span'), pwText = $('[data-strength-text]');
    if (pw && bar) pw.addEventListener('input', () => {
        const v = pw.value;
        let s = 0;
        if (v.length >= 6) s++;
        if (v.length >= 10) s++;
        if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++;
        if (/\d/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v)) s++;
        const levels = [['#CC3A3A', 'Too short'], ['#CC3A3A', 'Weak'], ['#F2A007', 'Fair'], ['#F2A007', 'Good'], ['#1D8A58', 'Strong'], ['#1D8A58', 'Very strong']];
        bar.style.width = `${s / 5 * 100}%`;
        bar.style.background = levels[s][0];
        if (pwText) pwText.textContent = v ? `Strength: ${levels[s][1]}` : 'Use 6 or more characters. Mixing in numbers and symbols makes it stronger.';
    });

    /* ---- Confirmations ---- */
    $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
    $$('[data-confirm-btn]').forEach(b => b.addEventListener('click', e => { if (!confirm(b.dataset.confirmBtn)) e.preventDefault(); }));

    /* ---- Auto-submit selects ---- */
    $$('[data-autosubmit]').forEach(s => s.addEventListener('change', () => s.form.submit()));

    /* ---- "My skill is not listed" ---- */
    const skillSel = $('[data-skill-select]'), newBox = $('[data-new-skill]');
    if (skillSel && newBox) skillSel.addEventListener('change', () => {
        const isNew = skillSel.value === 'new';
        newBox.hidden = !isNew;
        $('input', newBox).required = isNew;
        if (isNew) $('input', newBox).focus();
    });

    /* ---- Session location label ---- */
    const locLabel = $('[data-loc-label]'), locInput = $('[data-loc-input]');
    $$('[data-mode]').forEach(r => r.addEventListener('change', () => {
        const online = r.value === 'Online';
        locLabel.textContent = online ? 'Meeting link' : 'Place on campus';
        locInput.placeholder = online ? 'https://meet.google.com/...' : 'Library discussion room 2';
    }));

    /* ---- Character counter ---- */
    $$('[data-counter-for]').forEach(c => {
        const ta = document.getElementById(c.dataset.counterFor);
        const upd = () => { c.textContent = `${ta.value.length}/${ta.maxLength}`; };
        ta.addEventListener('input', upd); upd();
    });

    /* ---- Photo preview before upload ---- */
    const avInput = $('[data-avatar-input]'), avPrev = $('[data-avatar-preview]');
    if (avInput && avPrev) avInput.addEventListener('change', () => {
        const f = avInput.files[0];
        if (!f) return;
        if (f.size > 2 * 1024 * 1024) { toast('That photo is over 2 MB. Choose a smaller one.', 'error'); avInput.value = ''; return; }
        avPrev.innerHTML = `<img class="avatar lg" src="${URL.createObjectURL(f)}" alt="">`;
    });

    /* ---- Dialogs ---- */
    $$('[data-open-dialog]').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.openDialog)?.showModal()));
    $$('[data-close-dialog]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));

    /* ---- Save / unsave a student ---- */
    $$('[data-bookmark]').forEach(b => b.addEventListener('click', () => {
        post(api(''), { action: 'bookmark', target: b.dataset.bookmark }).then(r => {
            if (r.error) return toast(r.error, 'error');
            b.classList.toggle('saved', r.saved);
            b.setAttribute('aria-pressed', r.saved);
            toast(r.saved ? 'Saved. Find them under Saved.' : 'Removed from saved.');
            if (!r.saved) b.closest('[data-saved-card]')?.remove();
        });
    }));

    /* ---- Live search in the top bar ---- */
    const ls = $('[data-live-search]');
    if (ls) {
        const input = $('input', ls), pop = $('[data-search-results]', ls);
        let timer, last = '';
        const render = (d, q) => {
            if (!d.skills.length && !d.students.length) {
                pop.innerHTML = `<p class="empty">No skills or students match "${esc(q)}".</p>`;
            } else {
                pop.innerHTML =
                    (d.skills.length ? '<h4>Skills</h4>' + d.skills.map(s => `<a href="${s.url}">${esc(s.name)}<small>${s.teachers} teaching</small></a>`).join('') : '') +
                    (d.students.length ? '<h4>Students</h4>' + d.students.map(s => `<a href="${s.url}">${s.avatar}${esc(s.name)}<small>${esc(s.department || '')}</small></a>`).join('') : '');
            }
            pop.hidden = false;
        };
        input.addEventListener('input', () => {
            clearTimeout(timer);
            const q = input.value.trim();
            if (q.length < 2) { pop.hidden = true; return; }
            timer = setTimeout(() => {
                last = q;
                fetch(api('action=search&q=' + encodeURIComponent(q)), { headers: { 'X-Requested-With': 'fetch' } })
                    .then(r => r.json()).then(d => { if (q === last) render(d, q); });
            }, 200);
        });
        input.addEventListener('keydown', e => {
            const links = $$('a', pop);
            if (!links.length || pop.hidden) return;
            const i = links.findIndex(a => a.classList.contains('focus'));
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                links.forEach(a => a.classList.remove('focus'));
                const n = e.key === 'ArrowDown' ? (i + 1) % links.length : (i - 1 + links.length) % links.length;
                links[n].classList.add('focus');
            } else if (e.key === 'Enter' && i > -1) {
                e.preventDefault(); location.href = links[i].href;
            } else if (e.key === 'Escape') { pop.hidden = true; }
        });
        document.addEventListener('click', e => { if (!ls.contains(e.target)) pop.hidden = true; });
    }

    /* ---- Notification bell ---- */
    const nWrap = $('[data-notif]');
    if (nWrap) {
        const btn = $('[data-notif-toggle]', nWrap), pop = $('[data-notif-pop]', nWrap), list = $('[data-notif-list]', nWrap);
        btn.addEventListener('click', e => {
            e.stopPropagation();
            const open = pop.hidden;
            pop.hidden = !open;
            btn.setAttribute('aria-expanded', open);
            if (!open) return;
            fetch(api('action=notifications'), { headers: { 'X-Requested-With': 'fetch' } }).then(r => r.json()).then(items => {
                list.innerHTML = items.length
                    ? items.map(n => `<a href="${n.url}" class="${n.unread ? 'unread' : ''}"><span class="act-icon t-${esc(n.type)}">${n.icon}</span><span>${esc(n.message)}<time>${esc(n.time)}</time></span></a>`).join('')
                    : '<p class="empty">No notifications yet.</p>';
                if (items.some(n => n.unread)) post(api(''), { action: 'notifications_read' }).then(() => $('[data-notif-dot]')?.remove());
            });
        });
        document.addEventListener('click', e => { if (!nWrap.contains(e.target)) { pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); } });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') pop.hidden = true; });
    }

    /* ---- Chat: send without reload, poll for new messages ---- */
    const chatBody = $('[data-chat-body]'), chatForm = $('[data-chat-form]');
    if (chatBody) {
        chatBody.scrollTop = chatBody.scrollHeight;
        const render = msgs => {
            const nearBottom = chatBody.scrollHeight - chatBody.scrollTop - chatBody.clientHeight < 80;
            const lastId = Math.max(0, ...$$('.bubble', chatBody).map(b => +b.dataset.id));
            const fresh = msgs.filter(m => m.id > lastId);
            if (!fresh.length) return;
            $('.empty', chatBody)?.remove();
            fresh.forEach(m => {
                const days = $$('.chat-day', chatBody);
                if (!days.length || days[days.length - 1].dataset.day !== m.day) {
                    chatBody.insertAdjacentHTML('beforeend', `<div class="chat-day" data-day="${esc(m.day)}">Today</div>`);
                }
                chatBody.insertAdjacentHTML('beforeend', `<div class="bubble ${m.mine ? 'mine' : ''}" data-id="${m.id}">${esc(m.body).replace(/\n/g, '<br>')}<time>${esc(m.time)}</time></div>`);
            });
            if (nearBottom || fresh.some(m => m.mine)) chatBody.scrollTop = chatBody.scrollHeight;
        };
        const poll = () => fetch(chatBody.dataset.poll, { headers: { 'X-Requested-With': 'fetch' } }).then(r => r.json()).then(render).catch(() => {});
        setInterval(() => { if (!document.hidden) poll(); }, 4000);

        const ta = $('textarea', chatForm);
        const grow = () => { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 140) + 'px'; };
        ta.addEventListener('input', grow);
        ta.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); chatForm.requestSubmit(); } });
        chatForm.addEventListener('submit', e => {
            e.preventDefault();
            if (!ta.value.trim()) return;
            const fd = new FormData(chatForm);
            ta.value = ''; grow();
            fetch(location.pathname + location.search, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } }).then(poll);
        });
    }

    /* ---- SkillX Assistant ---- */
    const aiOpen = $('[data-ai-open]'), aiPanel = $('[data-ai-panel]');
    if (aiOpen && aiPanel) {
        const body = $('[data-ai-body]', aiPanel), form = $('[data-ai-form]', aiPanel), input = $('input', form);
        let history = [];
        try { history = JSON.parse(sessionStorage.getItem('skillx-ai') || '[]'); } catch (e) {}
        const save = () => { try { sessionStorage.setItem('skillx-ai', JSON.stringify(history.slice(-30))); } catch (e) {} };
        const scroll = () => { body.scrollTop = body.scrollHeight; };
        const addMsg = (m, store = true) => {
            const el = document.createElement('div');
            el.className = `ai-msg ${m.who}`;
            el.innerHTML = esc(m.text).replace(/\n/g, '<br>')
                + (m.links && m.links.length ? '<div class="ai-links">' + m.links.map(l => `<a href="${esc(l.url)}">${esc(l.label)}</a>`).join('') + '</div>' : '')
                + (m.source === 'gemini' ? '<span class="ai-src">Answered with Gemini AI</span>' : '');
            body.appendChild(el);
            $('.ai-chips', body)?.remove();
            if (m.chips && m.chips.length) {
                const c = document.createElement('div');
                c.className = 'ai-chips';
                m.chips.forEach(t => { const b = document.createElement('button'); b.type = 'button'; b.textContent = t; b.addEventListener('click', () => ask(t)); c.appendChild(b); });
                body.appendChild(c);
            }
            if (store) { history.push(m); save(); }
            scroll();
        };
        const ask = (text) => {
            text = text.trim();
            if (text) addMsg({ who: 'me', text });
            const typing = document.createElement('div');
            typing.className = 'ai-msg bot ai-typing'; typing.innerHTML = '<i></i><i></i><i></i>';
            body.appendChild(typing); scroll();
            const fd = new FormData();
            fd.append('csrf', APP.csrf); fd.append('message', text);
            fetch(`${APP.base}/assistant.php`, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } })
                .then(res => res.text().then(raw => {
                    let r;
                    try { r = JSON.parse(raw); } catch (e) {
                        // The server sent an error page instead of an answer
                        throw new Error(`The assistant hit a server error (HTTP ${res.status}). If you just added a Gemini key, check config/ai.php or open Admin → AI status.`);
                    }
                    return r;
                }))
                .then(r => { typing.remove(); addMsg(r.error ? { who: 'bot', text: r.error } : { who: 'bot', text: r.reply, links: r.links, chips: r.chips, source: r.source }); })
                .catch(err => { typing.remove(); addMsg({ who: 'bot', text: err && err.message && err.message.startsWith('The assistant') ? err.message : 'I could not reach the server. Check your connection and try again.' }, false); });
        };
        const toggle = (open) => {
            aiPanel.hidden = !open;
            aiOpen.setAttribute('aria-expanded', open);
            if (open) {
                if (!body.children.length) { history.length ? history.forEach(m => addMsg(m, false)) : ask(''); }
                setTimeout(() => input.focus(), 50);
            }
        };
        aiOpen.addEventListener('click', () => toggle(aiPanel.hidden));
        $('[data-ai-close]', aiPanel).addEventListener('click', () => toggle(false));
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !aiPanel.hidden) toggle(false); });
        form.addEventListener('submit', e => { e.preventDefault(); if (!input.value.trim()) return; const t = input.value; input.value = ''; ask(t); });
    }

    /* ---- Request form: swap or learn with credits ---- */
    const kindForm = $('[data-kind-form]');
    if (kindForm) {
        const offer = $('select[name="offer_skill_id"]', kindForm);
        const sync = () => {
            const kind = ($('input[name="kind"]:checked', kindForm) || {}).value || 'swap';
            $$('[data-kind-show]', kindForm).forEach(el => {
                // The swap ticket keeps the "You learn" select, so only hide its "You teach" half
                if (el.classList.contains('ticket')) { el.classList.toggle('credit-mode', kind === 'credit'); return; }
                el.hidden = el.dataset.kindShow !== kind;
            });
            if (offer) { offer.required = kind === 'swap'; offer.disabled = kind === 'credit'; }
        };
        $$('input[name="kind"]', kindForm).forEach(r => r.addEventListener('change', sync));
        sync();
    }

    /* ---- Booking: show what a credit lesson costs ---- */
    const swapSel = $('[data-session-swap]'), costBox = $('[data-credit-cost]');
    if (swapSel && costBox) {
        const len = $('select[name="duration_min"]', swapSel.form);
        const rate = +costBox.dataset.rate, bal = +costBox.dataset.balance;
        const show = () => {
            const who = swapSel.selectedOptions[0]?.dataset.credit || '';
            if (!who) { costBox.hidden = true; return; }
            const cost = Math.ceil(rate * (+len.value) / 60);
            costBox.hidden = false;
            costBox.classList.toggle('short', who === 'learner' && bal < cost);
            costBox.textContent = who === 'learner'
                ? (bal < cost ? `This lesson costs ${cost} credits and you have ${bal}. Choose a shorter lesson or earn more by teaching.` : `This lesson costs ${cost} credits. They are held now and paid to the tutor when you check in. You have ${bal}.`)
                : `You earn ${cost} credits when the learner checks in.`;
        };
        swapSel.addEventListener('change', show); len.addEventListener('change', show); show();
    }

    /* ---- Export a table as CSV (admin) ---- */
    $$('[data-export-table]').forEach(btn => btn.addEventListener('click', () => {
        const table = document.getElementById(btn.dataset.exportTable);
        const rows = $$('tr', table).map(tr => $$('th, td', tr).slice(0, -1).map(td => `"${td.innerText.trim().replace(/"/g, '""')}"`).join(','));
        const a = Object.assign(document.createElement('a'), {
            href: URL.createObjectURL(new Blob([rows.join('\n')], { type: 'text/csv' })),
            download: `skillx_exchanges_${new Date().toISOString().slice(0, 10)}.csv`,
        });
        a.click();
    }));
})();
