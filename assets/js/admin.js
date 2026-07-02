/* AuditPulse Admin JS */
(function () {
    'use strict';

    let currentPage  = 1;
    let totalPages   = 1;
    let filterTimer  = null;
    let liveTimer    = null;
    let lastLogId    = 0;   // track newest log for live-feed highlight

    // ── Helpers ───────────────────────────────────────────────
    function escHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function showMsg(el, text, type) {
        if (!el) return;
        el.textContent   = text;
        el.className     = 'auditpulse-msg ' + type;
        el.style.display = 'block';
    }

    function formatIP(ip) {
        if (!ip || ip === 'unknown' || ip === '') return '—';
        // Shorten IPv6 loopback for display
        if (ip === '::1')        return '::1 (local)';
        if (ip === '127.0.0.1') return '127.0.0.1 (local)';
        return ip;
    }

    // WP stores times in local timezone (per WP Settings → General → Timezone).
    // We use wp_time_now (server's current local time) as reference for timeAgo
    // so browser clock mismatch doesn't affect the display.
    function wpNow() {
        // auditpulse.wp_time_now = current_time('mysql') from server
        if (auditpulse && auditpulse.wp_time_now) {
            return new Date(auditpulse.wp_time_now.replace(' ', 'T'));
        }
        return new Date();
    }

    function parseWpDate(str) {
        if (!str) return null;
        // MySQL datetime "2026-06-12 09:56:31" → treat as WP local time
        return new Date(str.replace(' ', 'T'));
    }

    function formatDate(str) {
        if (!str) return '—';
        return str.replace('T', ' ').substring(0, 16);
    }

    function timeAgo(str) {
        if (!str) return '';
        const date = parseWpDate(str);
        if (!date) return '';
        const diff = Math.floor((wpNow() - date) / 1000);
        if (diff <  0)     return 'just now';
        if (diff <  60)    return diff + 's ago';
        if (diff <  3600)  return Math.floor(diff / 60) + 'm ago';
        if (diff <  86400) return Math.floor(diff / 3600) + 'h ago';
        if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
        return formatDate(str);
    }

    function severityLabel(sev) {
        return sev || 'info';
    }

    function typeLabel(t) {
        const map = { auth: 'Auth', content: 'Content', plugin: 'Plugin',
                      user: 'User', setting: 'Setting', woocommerce: 'WooCommerce',
                      comment: 'Comment', system: 'System' };
        return map[t] || (t || 'system');
    }

    function actionBadge(action) {
        const map = {
            opened:             { label: 'Opened',     bg: '#eff6ff', color: '#1d4ed8' },
            viewed:             { label: 'Viewed',     bg: '#f0fdf4', color: '#15803d' },
            published:          { label: 'Published',  bg: '#f0fdf4', color: '#15803d' },
            created_draft:      { label: 'Draft',      bg: '#f8fafc', color: '#475569' },
            modified:           { label: 'Edited',     bg: '#fefce8', color: '#854d0e' },
            trashed:            { label: 'Trashed',   bg: '#fff1f2', color: '#be123c' },
            permanently_deleted:{ label: 'Deleted',   bg: '#fef2f2', color: '#dc2626' },
            restored:           { label: 'Restored',  bg: '#f0fdf4', color: '#15803d' },
            taxonomy_changed:   { label: 'Tags',      bg: '#faf5ff', color: '#6d28d9' },
            login_success:      { label: 'Login',     bg: '#f0fdf4', color: '#15803d' },
            login_failed:       { label: 'Failed',    bg: '#fff1f2', color: '#be123c' },
            logged_out:         { label: 'Logout',    bg: '#f8fafc', color: '#475569' },
            // Phase 2 — Comments
            comment_added:      { label: 'Comment',   bg: '#eff6ff', color: '#1d4ed8' },
            comment_edited:     { label: 'Edited',     bg: '#fefce8', color: '#854d0e' },
            comment_deleted:    { label: 'Deleted',   bg: '#fff1f2', color: '#be123c' },
            comment_trashed:    { label: 'Trashed',   bg: '#fff1f2', color: '#be123c' },
            comment_restored:   { label: 'Restored',  bg: '#f0fdf4', color: '#15803d' },
            comment_spammed:    { label: 'Spam',      bg: '#fff7ed', color: '#c2410c' },
            comment_approved:   { label: 'Approved',  bg: '#f0fdf4', color: '#15803d' },
            comment_unapproved: { label: 'Pending',   bg: '#f8fafc', color: '#475569' },
            // Phase 2 — System
            theme_switched:     { label: 'Theme',     bg: '#fdf4ff', color: '#7e22ce' },
            core_updated:       { label: 'Core',      bg: '#eff6ff', color: '#1d4ed8' },
            widgets_changed:    { label: 'Widgets',   bg: '#fff7ed', color: '#c2410c' },
            menu_updated:       { label: 'Menu',      bg: '#f8fafc', color: '#475569' },
            menu_created:       { label: 'Menu',      bg: '#f0fdf4', color: '#15803d' },
            menu_deleted:       { label: 'Menu',      bg: '#fff1f2', color: '#be123c' },
            menu_item_added:    { label: 'Menu Item', bg: '#f0fdf4', color: '#15803d' },
            menu_item_deleted:  { label: 'Menu Item', bg: '#fff1f2', color: '#be123c' },
            // Phase 2 — Bulk + Media
            bulk_trashed:       { label: 'Bulk Trash',   bg: '#fff1f2', color: '#be123c' },
            bulk_restored:      { label: 'Bulk Restore', bg: '#f0fdf4', color: '#15803d' },
            bulk_deleted:       { label: 'Bulk Delete',  bg: '#fef2f2', color: '#dc2626' },
            bulk_published:     { label: 'Bulk Publish', bg: '#f0fdf4', color: '#15803d' },
            bulk_drafted:       { label: 'Bulk Draft',   bg: '#f8fafc', color: '#475569' },
            bulk_media_deleted: { label: 'Media Bulk',  bg: '#fef2f2', color: '#dc2626' },
            media_deleted:      { label: 'Deleted',     bg: '#fff1f2', color: '#be123c' },
        };
        const a = map[action];
        if (!a) return '';
        return `<span style="background:${a.bg};color:${a.color};font-size:11px;font-weight:600;padding:2px 7px;border-radius:99px;white-space:nowrap;">${a.label}</span>`;
    }

    // ── Log Viewer ────────────────────────────────────────────
    function loadLogs(page) {
        const body = document.getElementById('auditpulse-log-body');
        if (!body) return;

        currentPage = page || 1;
        body.innerHTML = '<tr><td colspan="7" class="ap-empty" style="padding:40px 0">Loading…</td></tr>';

        const data = new FormData();
        data.append('action',     'auditpulse_get_logs');
        data.append('nonce',      auditpulse.logs_nonce);
        data.append('page',       currentPage);
        data.append('per_page',   document.getElementById('ap-per-page')?.value || 20);
        data.append('event_type',    document.getElementById('auditpulse-filter-type')?.value     || '');
        data.append('severity',      document.getElementById('auditpulse-filter-severity')?.value || '');
        data.append('action_filter', document.getElementById('auditpulse-filter-action')?.value   || '');
        data.append('search',        document.getElementById('auditpulse-search')?.value          || '');
        data.append('date_from',     document.getElementById('auditpulse-date-from')?.value       || '');
        data.append('date_to',       document.getElementById('auditpulse-date-to')?.value         || '');

        fetch(auditpulse.ajax_url, { method: 'POST', body: data })
            .then(r => r.json())
            .then(res => {
                if (!res.success) {
                    body.innerHTML = '<tr><td colspan="7" class="ap-empty">Error loading logs. Check console.</td></tr>';
                    return;
                }
                const { logs, total, pages } = res.data;
                totalPages = pages || 1;

                const countEl = document.getElementById('ap-log-count');
                if (countEl) countEl.textContent = total.toLocaleString() + ' total';

                if (!logs || !logs.length) {
                    body.innerHTML = '<tr><td colspan="7" class="ap-empty">No log entries found.</td></tr>';
                } else {
                    body.innerHTML = logs.map(log => {
                        const sev   = escHtml(log.severity   || 'info');
                        const etype = escHtml(log.event_type || 'system');
                        const init  = log.user_name ? escHtml(log.user_name.charAt(0).toUpperCase()) : '?';
                        const ip    = formatIP(log.ip_address);

                        // Truncate long messages
                        const msg    = log.message || '';
                        const msgShort = msg.length > 90 ? msg.substring(0, 90) + '…' : msg;

                        const badge = actionBadge(log.action);
                        return `<tr data-id="${escHtml(log.id)}">
                            <td><span class="ap-sev ap-sev-${sev}">${sev}</span></td>
                            <td><span class="ap-type">${typeLabel(log.event_type)}</span>${badge ? '<br style="margin:2px 0">'+badge : ''}</td>
                            <td class="ap-msg-cell" title="${escHtml(msg)}">${escHtml(msgShort)}</td>
                            <td>
                                <div class="ap-user">
                                    <div class="ap-avatar">${init}</div>
                                    <div>
                                        <div class="ap-user-name">${escHtml(log.user_name || 'Guest')}</div>
                                        ${log.user_role ? `<div class="ap-user-role">${escHtml(log.user_role)}</div>` : ''}
                                    </div>
                                </div>
                            </td>
                            <td><span class="ap-ip">${escHtml(ip)}</span></td>
                            <td><span class="ap-date">${escHtml(formatDate(log.created_at))}</span></td>
                            <td>
                                <button class="ap-view-btn" data-id="${escHtml(log.id)}">View</button>
                            </td>
                        </tr>`;
                    }).join('');

                    // Highlight newly-appeared rows
                    if (lastLogId > 0) {
                        body.querySelectorAll('tr[data-id]').forEach(row => {
                            if (parseInt(row.dataset.id, 10) > lastLogId) {
                                row.classList.add('ap-row-new');
                                setTimeout(() => row.classList.remove('ap-row-new'), 3000);
                            }
                        });
                    }
                    if (logs.length) lastLogId = Math.max(lastLogId, ...logs.map(l => parseInt(l.id, 10) || 0));

                    // Bind view buttons
                    body.querySelectorAll('.ap-view-btn').forEach(btn => {
                        btn.addEventListener('click', () => openModal(btn.dataset.id));
                    });
                }

                const pageInfo = document.getElementById('auditpulse-page-info');
                if (pageInfo) pageInfo.textContent = `Page ${currentPage} of ${totalPages} · ${total.toLocaleString()} entries`;

                const prevBtn = document.getElementById('auditpulse-prev');
                const nextBtn = document.getElementById('auditpulse-next');
                if (prevBtn) prevBtn.disabled = currentPage <= 1;
                if (nextBtn) nextBtn.disabled = currentPage >= totalPages;
            })
            .catch(err => {
                console.error('AuditPulse error:', err);
                body.innerHTML = '<tr><td colspan="7" class="ap-empty">Connection error. Please refresh the page.</td></tr>';
            });
    }

    // ── Log Detail Modal ──────────────────────────────────────
    function openModal(logId) {
        const overlay = document.getElementById('ap-modal-overlay');
        const body    = document.getElementById('ap-modal-body');
        if (!overlay || !body) return;

        overlay.style.display = 'flex';
        body.innerHTML = '<div class="ap-modal-loading">Loading details…</div>';
        document.body.style.overflow = 'hidden';

        const data = new FormData();
        data.append('action', 'auditpulse_get_log');
        data.append('nonce',  auditpulse.logs_nonce);
        data.append('id',     logId);

        fetch(auditpulse.ajax_url, { method: 'POST', body: data })
            .then(r => r.json())
            .then(res => {
                if (!res.success) { body.innerHTML = '<p style="color:#dc2626">Failed to load log details.</p>'; return; }
                renderModal(res.data);
            })
            .catch(() => { body.innerHTML = '<p style="color:#dc2626">Connection error.</p>'; });
    }

    function closeModal() {
        const overlay = document.getElementById('ap-modal-overlay');
        if (overlay) overlay.style.display = 'none';
        document.body.style.overflow = '';
    }

    function renderModal(log) {
        const sevEl  = document.getElementById('ap-modal-sev');
        const typeEl = document.getElementById('ap-modal-type');
        const body   = document.getElementById('ap-modal-body');
        if (!body) return;

        const sev = log.severity || 'info';
        if (sevEl)  { sevEl.className = 'ap-sev ap-sev-' + sev; sevEl.textContent = sev; }
        if (typeEl) { typeEl.textContent = typeLabel(log.event_type); }

        // Parse meta_data if it's a JSON string
        let meta = {};
        if (log.meta_data) {
            try { meta = JSON.parse(log.meta_data); } catch(e) {}
        }

        // Separate main message from impact warning
        const msgParts  = (log.message || '').split(' | Impact: ');
        const mainMsg   = msgParts[0];
        const impactMsg = msgParts[1] || '';

        // Build impact HTML from meta or inline
        let impactHtml = '';
        if (meta.impacts && meta.impacts.length) {
            impactHtml = meta.impacts.map(i => `<li>${escHtml(i)}</li>`).join('');
        } else if (impactMsg) {
            impactHtml = `<li>${escHtml(impactMsg)}</li>`;
        }

        // Build changes list + diff viewer
        let changesHtml = '';
        if (meta.changes && meta.changes.length) {
            let diffHtml = '';
            if (meta.content_before !== undefined && meta.content_after !== undefined &&
                meta.content_before !== meta.content_after) {
                diffHtml = buildDiff(meta.content_before, meta.content_after);
            }
            changesHtml = `
                <div class="ap-modal-changes-wrap">
                    <div class="ap-modal-changes-head">What Changed</div>
                    <ul class="ap-modal-changes">
                        ${meta.changes.map(c => `<li>${escHtml(c)}</li>`).join('')}
                    </ul>
                    ${diffHtml ? `<div class="ap-diff-viewer">${diffHtml}</div>` : ''}
                </div>`;
        }

        // Object link
        const postUrl = meta.post_url || '';
        const objLink = postUrl
            ? `<a href="${escHtml(postUrl)}" target="_blank" class="ap-modal-link">${escHtml(log.object_name || log.object_id)}</a>`
            : escHtml(log.object_name || log.object_id || '—');

        // EditorLinkPost from meta (preferred) or construct fallback
        const isContent = log.event_type === 'content' && log.object_id;
        const editUrl   = meta.editor_url
            || (isContent ? `${window.location.origin}/wp-admin/post.php?post=${escHtml(String(log.object_id||''))}&action=edit` : '');
        const revisionsUrl = log.revisions_url || '';
        const actionBtns = (postUrl || editUrl)
            ? `<div class="ap-modal-actions">
                ${postUrl  ? `<a href="${escHtml(postUrl)}"  target="_blank" class="ap-modal-btn ap-modal-btn-primary">↗ View page</a>` : ''}
                ${editUrl  ? `<a href="${escHtml(editUrl)}"  target="_blank" class="ap-modal-btn ap-modal-btn-ghost">Edit in WP</a>` : ''}
                ${revisionsUrl ? `<a href="${escHtml(revisionsUrl)}" target="_blank" class="ap-modal-btn ap-modal-btn-ghost">↩ Revisions</a>` : ''}
               </div>`
            : '';

        // ── Edit History + Rollback ───────────────────────────
        let historyHtml = '';
        const hasHistory   = log.edit_history   && log.edit_history.length;
        const hasRollbacks = log.rollback_list  && log.rollback_list.length;

        if (hasHistory || hasRollbacks) {
            const sevDot = {'critical':'#ef4444','high':'#f97316','medium':'#eab308','low':'#3b82f6','info':'#94a3b8'};

            let timelineRows = '';
            if (hasHistory) {
                timelineRows = log.edit_history.map(h => `
                    <div class="ap-tl-row">
                        <div class="ap-tl-dot" style="background:${sevDot[h.severity]||'#94a3b8'}"></div>
                        <div class="ap-tl-body">
                            <span class="ap-tl-action">${escHtml(h.action || 'modified')}</span>
                            <span class="ap-tl-user">by ${escHtml(h.user_name || 'unknown')}</span>
                            <span class="ap-tl-time">${timeAgo(h.created_at)}</span>
                        </div>
                    </div>`).join('');
            }

            let rollbackRows = '';
            if (hasRollbacks) {
                rollbackRows = `
                <div class="ap-rollback-wrap">
                    <div class="ap-rollback-head">Restore a previous version</div>
                    ${log.rollback_list.map((r, i) => `
                    <div class="ap-rollback-row">
                        <div class="ap-rollback-info">
                            <span class="ap-rollback-num">v${log.rollback_list.length - i}</span>
                            <span class="ap-rollback-date">${escHtml(r.date ? r.date.substring(0,16) : '—')}</span>
                            <span class="ap-rollback-author">by ${escHtml(r.author)}</span>
                        </div>
                        <div class="ap-rollback-btns">
                            <a href="${escHtml(r.compare_url)}" target="_blank" class="ap-rb-btn ap-rb-compare" title="Compare this version">Compare</a>
                            <a href="${escHtml(r.restore_url)}" target="_blank" class="ap-rb-btn ap-rb-restore" title="Restore this version">Restore</a>
                        </div>
                    </div>`).join('')}
                </div>`;
            }

            historyHtml = `
            <div class="ap-modal-history">
                <div class="ap-modal-section-title" style="margin-bottom:10px">Edit history — ${escHtml(log.object_name || log.object_type || 'item')}</div>
                ${timelineRows ? `<div class="ap-timeline">${timelineRows}</div>` : ''}
                ${rollbackRows}
            </div>`;
        }

        // ── Related events / user session ────────────────────
        let sessionHtml = '';
        if (log.user_session && log.user_session.length) {
            sessionHtml = `
            <div class="ap-modal-session">
                <div class="ap-modal-section-title" style="margin-bottom:10px">Other actions by ${escHtml(log.user_name||'this user')} in last hour</div>
                <div class="ap-session-list">
                    ${log.user_session.map(s => `
                    <div class="ap-session-row">
                        <span class="ap-session-name">${escHtml(s.object_name || s.action || s.event_type)}</span>
                        <span class="ap-session-time">${timeAgo(s.created_at)}</span>
                    </div>`).join('')}
                </div>
            </div>`;
        }

        const ipRaw = log.ip_address || '';

        body.innerHTML = `
            <div class="ap-modal-section ap-modal-msg-box">
                <div class="ap-modal-section-title">What Happened</div>
                <p class="ap-modal-main-msg">${escHtml(mainMsg)}</p>
            </div>

            ${changesHtml}

            ${actionBtns}

            <div class="ap-modal-grid">
                <div class="ap-modal-grid-cell">
                    <div class="ap-modal-section-title">Who</div>
                    <div class="ap-modal-meta-row">
                        <div class="ap-avatar" style="width:34px;height:34px;font-size:13px;flex-shrink:0">
                            ${escHtml((log.user_name || 'G').charAt(0).toUpperCase())}
                        </div>
                        <div>
                            <div class="ap-modal-val">${escHtml(log.user_name || 'Guest')}</div>
                            <div class="ap-modal-sub">${escHtml(log.user_role || 'guest')}</div>
                        </div>
                    </div>
                </div>
                <div class="ap-modal-grid-cell">
                    <div class="ap-modal-section-title">When</div>
                    <div class="ap-modal-val">${escHtml(log.created_at ? log.created_at.replace('T',' ') : '—')}</div>
                    <div class="ap-modal-sub">${timeAgo(log.created_at)}</div>
                </div>
                <div class="ap-modal-grid-cell">
                    <div class="ap-modal-section-title">Object</div>
                    <div class="ap-modal-val">${objLink}</div>
                    <div class="ap-modal-sub">${escHtml(log.object_type || '')} · ID ${escHtml(String(log.object_id||'—'))}${meta.post_status ? ' · <strong>'+escHtml(meta.post_status)+'</strong>' : ''}</div>
                    ${meta.post_date ? `<div class="ap-modal-sub" style="margin-top:3px;">Published: ${escHtml(meta.post_date.replace('T',' ').substring(0,16))}</div>` : ''}
                </div>
                <div class="ap-modal-grid-cell">
                    <div class="ap-modal-section-title">IP Address</div>
                    <div class="ap-modal-val ap-ip">${escHtml(formatIP(ipRaw))}</div>
                </div>
            </div>

            ${impactHtml ? `
            <div class="ap-modal-impact">
                <div class="ap-modal-section-title">Potential Impact</div>
                <ul class="ap-modal-impact-list">${impactHtml}</ul>
            </div>` : ''}

            ${historyHtml}
            ${sessionHtml}

            <div class="ap-modal-footer">
                <div class="ap-modal-footer-left">
                    <span>Event ID: <code>${escHtml(String(log.event_id))}</code></span>
                    <span>Action: <code>${escHtml(log.action || '—')}</code></span>
                </div>
                <div style="display:flex;gap:6px;align-items:center;">
                    <button class="ap-modal-btn ap-modal-btn-ghost ap-alert-from-log-btn"
                        style="font-size:11px;padding:5px 10px;"
                        data-event_type="${escHtml(log.event_type||'')}"
                        data-severity="${escHtml(log.severity||'')}"
                        data-action="${escHtml(log.action||'')}"
                        data-label="Alert: ${escHtml(log.event_type||'')} ${escHtml(log.action||'')}">
                        Create alert
                    </button>
                    <button class="ap-modal-btn ap-modal-btn-ghost ap-copy-event-btn"
                        style="font-size:11px;padding:5px 10px;"
                        data-log='${JSON.stringify({id:log.id,event_id:log.event_id,severity:log.severity,message:mainMsg,user:log.user_name,time:log.created_at})}'>
                        Copy
                    </button>
                </div>
            </div>
        `;


        // ── Create alert from this log ────────────────────────
        body.querySelector('.ap-alert-from-log-btn')?.addEventListener('click', function() {
            const btn   = this;
            const fdata = new FormData();
            fdata.append('action',     'auditpulse_create_alert_from_log');
            fdata.append('nonce',      auditpulse.logs_nonce);
            fdata.append('event_type', btn.dataset.event_type);
            fdata.append('severity',   btn.dataset.severity);
            fdata.append('action',     btn.dataset.action);
            fdata.append('label',      btn.dataset.label);
            btn.disabled    = true;
            btn.textContent = 'Saving…';
            fetch(auditpulse.ajax_url, { method: 'POST', body: fdata })
                .then(r => r.json())
                .then(res => {
                    btn.textContent = res.success ? 'Alert created!' : 'Failed';
                    setTimeout(() => { btn.disabled = false; btn.textContent = 'Create alert'; }, 2500);
                })
                .catch(() => { btn.disabled = false; btn.textContent = 'Create alert'; });
        });

        // ── Copy event summary ────────────────────────────────
        body.querySelector('.ap-copy-event-btn')?.addEventListener('click', function() {
            const d    = JSON.parse(this.dataset.log || '{}');
            const text = `AuditPulse Event #${d.id}\nSeverity: ${d.severity}\nMessage: ${d.message}\nUser: ${d.user}\nTime: ${d.time}`;
            navigator.clipboard?.writeText(text).then(() => {
                this.textContent = 'Copied!';
                setTimeout(() => { this.textContent = 'Copy'; }, 2000);
            });
        });
    }

    // ── Content Diff Viewer ───────────────────────────────────
    function buildDiff(before, after) {
        const bWords = before.split(/\s+/).filter(Boolean);
        const aWords = after.split(/\s+/).filter(Boolean);
        const bSet   = new Set(bWords);
        const aSet   = new Set(aWords);

        const removed = bWords.filter(w => !aSet.has(w)).slice(0, 30);
        const added   = aWords.filter(w => !bSet.has(w)).slice(0, 30);

        if (!removed.length && !added.length) return '';

        return `<div class="ap-diff-wrap">
            <div class="ap-diff-label">Content Diff (excerpt)</div>
            <div class="ap-diff-cols">
                <div class="ap-diff-col ap-diff-before">
                    <div class="ap-diff-col-head">Before</div>
                    <div class="ap-diff-text">${escHtml(before.slice(0, 300))}${before.length > 300 ? '…' : ''}</div>
                    ${removed.length ? `<div class="ap-diff-removed">− Removed: ${removed.map(w => `<mark>${escHtml(w)}</mark>`).join(' ')}</div>` : ''}
                </div>
                <div class="ap-diff-col ap-diff-after">
                    <div class="ap-diff-col-head">After</div>
                    <div class="ap-diff-text">${escHtml(after.slice(0, 300))}${after.length > 300 ? '…' : ''}</div>
                    ${added.length ? `<div class="ap-diff-added">+ Added: ${added.map(w => `<mark>${escHtml(w)}</mark>`).join(' ')}</div>` : ''}
                </div>
            </div>
        </div>`;
    }

    // ── CSV Export ────────────────────────────────────────────
    function exportCSV() {
        const data = new FormData();
        data.append('action',     'auditpulse_export_csv');
        data.append('nonce',      auditpulse.logs_nonce);
        data.append('event_type',    document.getElementById('auditpulse-filter-type')?.value     || '');
        data.append('severity',      document.getElementById('auditpulse-filter-severity')?.value || '');
        data.append('action_filter', document.getElementById('auditpulse-filter-action')?.value   || '');
        data.append('search',        document.getElementById('auditpulse-search')?.value          || '');
        data.append('date_from',     document.getElementById('auditpulse-date-from')?.value       || '');
        data.append('date_to',       document.getElementById('auditpulse-date-to')?.value         || '');

        // POST form trick to trigger download
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = auditpulse.ajax_url;
        data.forEach((val, key) => {
            const inp = document.createElement('input');
            inp.type  = 'hidden';
            inp.name  = key;
            inp.value = val;
            form.appendChild(inp);
        });
        document.body.appendChild(form);
        form.submit();
        setTimeout(() => document.body.removeChild(form), 3000);
    }

    // ── DOM Ready ─────────────────────────────────────────────
    document.addEventListener('DOMContentLoaded', function () {

        // ── Log viewer init ───────────────────────────────────
        if (document.getElementById('auditpulse-log-body')) {
            loadLogs(1);

            // Auto-filter on dropdown change (immediate)
            ['auditpulse-filter-type', 'auditpulse-filter-severity', 'auditpulse-filter-action', 'ap-per-page'].forEach(id => {
                document.getElementById(id)?.addEventListener('change', () => loadLogs(1));
            });

            // Auto-filter on date change
            ['auditpulse-date-from', 'auditpulse-date-to'].forEach(id => {
                document.getElementById(id)?.addEventListener('change', () => loadLogs(1));
            });

            // Debounced search (400ms)
            document.getElementById('auditpulse-search')?.addEventListener('input', () => {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(() => loadLogs(1), 400);
            });

            // Reset
            document.getElementById('auditpulse-clear-btn')?.addEventListener('click', () => {
                ['auditpulse-search','auditpulse-filter-type','auditpulse-filter-severity','auditpulse-filter-action','auditpulse-date-from','auditpulse-date-to']
                    .forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
                loadLogs(1);
            });

            // Pagination
            document.getElementById('auditpulse-prev')?.addEventListener('click', () => { if (currentPage > 1) loadLogs(currentPage - 1); });
            document.getElementById('auditpulse-next')?.addEventListener('click', () => { if (currentPage < totalPages) loadLogs(currentPage + 1); });

            // CSV Export
            document.getElementById('ap-export-csv')?.addEventListener('click', () => exportCSV());

            // Live feed — auto-refresh every 30s (only on page 1 with no active filters)
            liveTimer = setInterval(() => {
                if (currentPage === 1) loadLogs(1);
            }, 30000);

            // Pulse the Live badge
            const liveBadge = document.getElementById('ap-live-badge');
            if (liveBadge) {
                setInterval(() => {
                    liveBadge.classList.add('ap-live-pulse');
                    setTimeout(() => liveBadge.classList.remove('ap-live-pulse'), 800);
                }, 30000);
            }
        }

        // ── AI Overview — skeleton → content reveal ───────────
        const aiSkeleton = document.getElementById('ap-ai-skeleton');
        const aiList     = document.getElementById('ap-ai-list');
        const aiFooter   = document.getElementById('ap-ai-footer');

        if (aiSkeleton && aiList) {
            // Simulate AI "computing" for 1.4s then reveal
            setTimeout(() => {
                aiSkeleton.style.transition = 'opacity .3s';
                aiSkeleton.style.opacity    = '0';
                setTimeout(() => {
                    aiSkeleton.style.display = 'none';
                    aiList.style.display     = 'block';
                    aiList.style.opacity     = '0';
                    aiList.style.transition  = 'opacity .4s';
                    requestAnimationFrame(() => { aiList.style.opacity = '1'; });
                    if (aiFooter) {
                        // only show footer if it exists in DOM (has_more = true)
                        aiFooter.style.display    = 'flex';
                        aiFooter.style.opacity    = '0';
                        aiFooter.style.transition = 'opacity .4s';
                        requestAnimationFrame(() => { aiFooter.style.opacity = '1'; });
                    }
                }, 300);
            }, 1400);
        }

        // See more / collapse
        document.getElementById('ap-ai-seemore')?.addEventListener('click', function () {
            const extras  = document.querySelectorAll('.ap-ai-extra');
            const isShown = this.dataset.expanded === '1';
            extras.forEach(el => { el.style.display = isShown ? 'none' : 'block'; });
            this.textContent      = isShown ? 'See more' : 'See less';
            this.dataset.expanded = isShown ? '0' : '1';
        });

        // Toggle collapse
        document.getElementById('ap-ai-toggle-btn')?.addEventListener('click', () => {
            const body    = document.getElementById('ap-ai-body');
            const chevron = document.getElementById('ap-ai-chevron');
            const footer  = document.getElementById('ap-ai-footer');
            if (!body) return;
            const isHidden = body.classList.toggle('hidden');
            if (chevron) chevron.textContent = isHidden ? '›' : '∨';
            if (footer)  footer.style.display = isHidden ? 'none' : 'flex';
        });

        // ── Modal close ───────────────────────────────────────
        document.getElementById('ap-modal-close')?.addEventListener('click', closeModal);
        document.getElementById('ap-modal-overlay')?.addEventListener('click', function (e) {
            if (e.target === this) closeModal();
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

        // ── Early Access Form ─────────────────────────────────
        const requestBtn = document.getElementById('auditpulse-request-btn');
        if (requestBtn) {
            requestBtn.addEventListener('click', function () {
                const name  = document.getElementById('auditpulse-fullname')?.value.trim();
                const email = document.getElementById('auditpulse-email')?.value.trim();
                const msg   = document.getElementById('auditpulse-form-msg');
                if (!name || !email) { showMsg(msg, 'Please enter your full name and email.', 'error'); return; }
                requestBtn.disabled = true; requestBtn.textContent = 'Sending…';
                const data = new FormData();
                data.append('action', 'auditpulse_request_access'); data.append('nonce', auditpulse.nonce);
                data.append('full_name', name); data.append('email', email);
                fetch(auditpulse.ajax_url, { method: 'POST', body: data }).then(r => r.json()).then(res => {
                    if (res.success) {
                        showMsg(msg, res.data.message, 'success');
                        document.getElementById('auditpulse-access-form').style.opacity = '0.5';
                        requestBtn.textContent = 'Registered successfully!';
                    } else {
                        showMsg(msg, res.data.message, 'error');
                        requestBtn.disabled = false; requestBtn.textContent = 'Subscribe — It\'s Free';
                    }
                }).catch(() => { showMsg(msg, 'Connection error.', 'error'); requestBtn.disabled = false; });
            });
        }

        // ── Report Settings ───────────────────────────────────
        document.getElementById('ap-save-report-settings')?.addEventListener('click', function () {
            const msg  = document.getElementById('ap-report-msg');
            const data = new FormData();
            data.append('action', 'auditpulse_save_report_settings'); data.append('nonce', auditpulse.logs_nonce);
            data.append('emails', document.getElementById('ap-report-emails')?.value || '');
            data.append('retention', document.getElementById('ap-retention')?.value || '90');
            fetch(auditpulse.ajax_url, { method: 'POST', body: data }).then(r => r.json())
                .then(res => showMsg(msg, res.success ? 'Settings saved!' : 'Error.', res.success ? 'success' : 'error'));
        });

        document.getElementById('ap-send-test-report')?.addEventListener('click', function () {
            const btn = this, msg = document.getElementById('ap-report-msg');
            btn.disabled = true; btn.textContent = 'Sending…';
            const data = new FormData();
            data.append('action', 'auditpulse_send_test_report'); data.append('nonce', auditpulse.logs_nonce);
            fetch(auditpulse.ajax_url, { method: 'POST', body: data }).then(r => r.json()).then(res => {
                showMsg(msg, res.success ? 'Test report sent!' : 'Failed.', res.success ? 'success' : 'error');
                btn.disabled = false; btn.textContent = 'Send Test Now';
            });
        });

    }); // end DOMContentLoaded

    // Init Lucide icons — run now and re-run after any dynamic content renders
    function apInitIcons() { if (typeof lucide !== 'undefined') lucide.createIcons(); }
    apInitIcons();

    // Re-init after modal opens (icons inside modal body)
    const _origModalBody = document.getElementById('ap-modal-body');
    if (_origModalBody) {
        new MutationObserver(() => apInitIcons()).observe(_origModalBody, { childList: true, subtree: true });
    }
    // Re-init after log table rows update
    const _logBody = document.getElementById('auditpulse-log-body');
    if (_logBody) {
        new MutationObserver(() => apInitIcons()).observe(_logBody, { childList: true });
    }

    // ── Enable/Disable Events page ───────────────────────────
    document.querySelectorAll('.ap-event-toggle').forEach(cb => {
        cb.addEventListener('change', function() {
            const row = this.closest('.ap-event-row');
            row.classList.toggle('enabled',  this.checked);
            row.classList.toggle('disabled', !this.checked);
        });
    });
    document.getElementById('ap-events-enable-all')?.addEventListener('click', () => {
        document.querySelectorAll('.ap-event-toggle').forEach(cb => {
            cb.checked = true;
            cb.dispatchEvent(new Event('change'));
        });
    });
    document.getElementById('ap-events-disable-all')?.addEventListener('click', () => {
        document.querySelectorAll('.ap-event-toggle').forEach(cb => {
            cb.checked = false;
            cb.dispatchEvent(new Event('change'));
        });
    });
    document.getElementById('ap-events-save')?.addEventListener('click', function() {
        const disabled = [];
        document.querySelectorAll('.ap-event-toggle').forEach(cb => {
            if (!cb.checked) disabled.push(cb.value);
        });
        const fd = new FormData();
        fd.append('action', 'auditpulse_save_event_prefs');
        fd.append('nonce',  auditpulse.logs_nonce);
        disabled.forEach(k => fd.append('disabled[]', k));
        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json()).then(d=>{
                const msg = document.getElementById('ap-events-msg');
                msg.textContent = d.success ? 'Event preferences saved.' : 'Failed to save.';
                msg.className = 'auditpulse-msg ' + (d.success ? 'success' : 'error');
                msg.style.display = 'block';
                setTimeout(()=>msg.style.display='none', 3500);
            });
    });

    // ── Settings page ─────────────────────────────────────────
    document.getElementById('ap-settings-save')?.addEventListener('click', function() {
        const fd = new FormData();
        fd.append('action', 'auditpulse_save_settings');
        fd.append('nonce',  auditpulse.logs_nonce);
        fd.append('retention_days', document.getElementById('ap-retention').value);
        fd.append('log_404',    document.getElementById('ap-log-404').checked    ? '1' : '0');
        fd.append('log_search', document.getElementById('ap-log-search').checked ? '1' : '0');

        document.querySelectorAll('[name="track_roles[]"]:checked').forEach(el => fd.append('track_roles[]', el.value));
        document.querySelectorAll('[name="exclude_post_types[]"]:checked').forEach(el => fd.append('exclude_post_types[]', el.value));

        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json()).then(d=>{
                const msg = document.getElementById('ap-settings-msg');
                msg.textContent = d.success ? 'Settings saved successfully.' : 'Failed to save.';
                msg.className = 'auditpulse-msg ' + (d.success ? 'success' : 'error');
                msg.style.display = 'block';
                setTimeout(()=>msg.style.display='none', 3500);
            });
    });

    // ── IP Rules page ─────────────────────────────────────────
    function apAddIpRow(ip='', label='', type='watch') {
        const empty = document.getElementById('ap-ip-empty');
        if (empty) empty.remove();
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" class="ap-input ap-input-sm ap-ip-val" value="${ip}" placeholder="e.g. 203.0.113.5"></td>
            <td><input type="text" class="ap-input ap-input-sm ap-ip-label" value="${label}" placeholder="Note (optional)"></td>
            <td>
                <select class="ap-input ap-input-sm ap-ip-type-sel">
                    <option value="watch"     ${type==='watch'     ?'selected':''}>Watch</option>
                    <option value="whitelist" ${type==='whitelist' ?'selected':''}>Whitelist</option>
                    <option value="block"     ${type==='block'     ?'selected':''}>Block</option>
                </select>
            </td>
            <td><button class="ap-btn-danger-sm ap-ip-delete">Remove</button></td>`;
        document.getElementById('ap-ip-body').appendChild(tr);
    }
    document.getElementById('ap-ip-add')?.addEventListener('click', () => apAddIpRow());
    document.getElementById('ap-ip-body')?.addEventListener('click', e => {
        if (e.target.classList.contains('ap-ip-delete')) {
            e.target.closest('tr').remove();
        }
    });
    document.getElementById('ap-ip-save')?.addEventListener('click', function() {
        const rows  = document.querySelectorAll('#ap-ip-body tr:not(#ap-ip-empty)');
        const rules = [];
        rows.forEach(row => {
            const ip    = row.querySelector('.ap-ip-val')?.value.trim();
            const label = row.querySelector('.ap-ip-label')?.value.trim() || '';
            const type  = row.querySelector('.ap-ip-type-sel')?.value || 'watch';
            if (ip) rules.push({ ip, label, type });
        });
        const fd = new FormData();
        fd.append('action', 'auditpulse_save_ip_rules');
        fd.append('nonce',  auditpulse.logs_nonce);
        rules.forEach((r,i) => {
            fd.append(`ip_rules[${i}][ip]`,    r.ip);
            fd.append(`ip_rules[${i}][label]`, r.label);
            fd.append(`ip_rules[${i}][type]`,  r.type);
        });
        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json()).then(d=>{
                const msg = document.getElementById('ap-ip-msg');
                msg.textContent = d.success ? `${d.data.count} IP rule(s) saved.` : 'Failed to save.';
                msg.className = 'auditpulse-msg ' + (d.success ? 'success' : 'error');
                msg.style.display = 'block';
                setTimeout(()=>msg.style.display='none', 3500);
            });
    });

    // ── Notifications page ───────────────────────────────────
    document.querySelectorAll('.ap-sev-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.ap-sev-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('ap-notif-severity').value = this.dataset.sev;
        });
    });
    document.getElementById('ap-notif-save')?.addEventListener('click', function() {
        const fd = new FormData();
        fd.append('action',          'auditpulse_save_notifications');
        fd.append('nonce',            auditpulse.logs_nonce);
        fd.append('notif_email',      document.getElementById('ap-notif-email').value);
        fd.append('notif_email_enabled', document.getElementById('ap-email-enabled').checked ? '1' : '0');
        fd.append('slack_webhook',    document.getElementById('ap-slack-url').value);
        fd.append('slack_enabled',    document.getElementById('ap-slack-enabled').checked ? '1' : '0');
        fd.append('notif_severity',   document.getElementById('ap-notif-severity').value);
        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json()).then(d=>{
                const msg = document.getElementById('ap-notif-msg');
                msg.textContent = d.success ? 'Notification settings saved.' : 'Failed to save.';
                msg.className = 'auditpulse-msg ' + (d.success ? 'success' : 'error');
                msg.style.display = 'block';
                setTimeout(()=>msg.style.display='none', 3500);
            });
    });
    document.getElementById('ap-test-email')?.addEventListener('click', function() {
        const fd = new FormData();
        fd.append('action', 'auditpulse_send_test_report');
        fd.append('nonce',   auditpulse.logs_nonce);
        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json()).then(d=>{
                alert(d.data?.message || (d.success ? 'Test email sent!' : 'Failed to send.'));
            });
    });
    document.getElementById('ap-test-slack')?.addEventListener('click', function() {
        const url = document.getElementById('ap-slack-url').value.trim();
        if (!url) { alert('Please enter a Slack Webhook URL first.'); return; }
        const btn = this;
        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Sending…';
        const fd = new FormData();
        fd.append('action',        'auditpulse_test_slack');
        fd.append('nonce',          auditpulse.logs_nonce);
        fd.append('slack_webhook',  url);
        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json()).then(d=>{
                alert(d.data?.message || (d.success ? 'Test message sent!' : 'Failed to send.'));
            })
            .finally(()=>{ btn.disabled = false; btn.textContent = originalText; });
    });

    // ── Alert Rules page ─────────────────────────────────────
    document.getElementById('ap-alerts-save')?.addEventListener('click', function() {
        const states = {};
        document.querySelectorAll('.ap-alert-toggle').forEach(t => states[t.dataset.id] = t.checked);
        const fd = new FormData();
        fd.append('action', 'auditpulse_save_alert_rules');
        fd.append('nonce',   auditpulse.logs_nonce);
        fd.append('states',  JSON.stringify(states));
        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json()).then(d=>{
                const msg = document.getElementById('ap-alerts-msg');
                msg.textContent = d.success ? 'Saved successfully.' : 'Save failed.';
                msg.className = 'auditpulse-msg ' + (d.success ? 'success' : 'error');
                msg.style.display = 'block';
                setTimeout(()=>msg.style.display='none', 3000);
            });
    });
    document.querySelectorAll('.ap-alert-delete').forEach(btn => {
        btn.addEventListener('click', function() {
            if (!confirm('Delete this alert rule?')) return;
            this.closest('tr').remove();
        });
    });
    document.getElementById('ap-alert-add')?.addEventListener('click', () => {
        document.getElementById('ap-add-rule-overlay').style.display = 'flex';
    });
    const apCloseAlertModal = () => {
        document.getElementById('ap-add-rule-overlay').style.display = 'none';
        document.getElementById('ap-add-rule-msg').style.display = 'none';
    };
    document.getElementById('ap-add-rule-close')?.addEventListener('click',  apCloseAlertModal);
    document.getElementById('ap-add-rule-cancel')?.addEventListener('click', apCloseAlertModal);
    document.getElementById('ap-add-rule-overlay')?.addEventListener('click', e => {
        if (e.target === e.currentTarget) apCloseAlertModal();
    });
    // NOTE: use 'rule_action' not 'action' to avoid overwriting the AJAX action key
    document.getElementById('ap-add-rule-save')?.addEventListener('click', function() {
        const label      = document.getElementById('ap-rule-label').value.trim();
        const event_type = document.getElementById('ap-rule-event-type').value;
        const severity    = document.getElementById('ap-rule-severity').value;
        const rule_action = document.getElementById('ap-rule-action-kw').value.trim();
        const msg = document.getElementById('ap-add-rule-msg');
        if (!label) {
            msg.textContent = 'Please enter a rule name.';
            msg.className   = 'auditpulse-msg error';
            msg.style.display = 'block';
            return;
        }
        this.disabled    = true;
        this.textContent = 'Saving…';
        const fd = new FormData();
        fd.append('action',       'auditpulse_create_alert_from_log');
        fd.append('nonce',         auditpulse.logs_nonce);
        fd.append('label',         label);
        fd.append('event_type',    event_type);
        fd.append('severity',      severity);
        fd.append('rule_action',   rule_action);
        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json())
            .then(d => {
                if (d.success) {
                    location.reload();
                } else {
                    msg.textContent   = 'Failed to save rule. Please try again.';
                    msg.className     = 'auditpulse-msg error';
                    msg.style.display = 'block';
                    this.disabled     = false;
                    this.textContent  = 'Save Rule';
                }
            })
            .catch(() => {
                msg.textContent   = 'Network error. Please try again.';
                msg.className     = 'auditpulse-msg error';
                msg.style.display = 'block';
                this.disabled     = false;
                this.textContent  = 'Save Rule';
            });
    });

    // ── Help & Contact page ──────────────────────────────────
    document.querySelectorAll('.ap-radio-option').forEach(opt => {
        opt.addEventListener('click', function() {
            document.querySelectorAll('.ap-radio-option').forEach(o => o.classList.remove('active'));
            this.classList.add('active');
        });
    });
    document.getElementById('ap-fb-screenshot')?.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) { alert('File is too large. Max 5MB allowed.'); this.value=''; return; }
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('ap-upload-img').src = e.target.result;
            document.getElementById('ap-upload-preview').style.display = 'block';
            document.getElementById('ap-upload-area').style.display    = 'none';
        };
        reader.readAsDataURL(file);
    });
    document.getElementById('ap-upload-remove')?.addEventListener('click', () => {
        document.getElementById('ap-fb-screenshot').value = '';
        document.getElementById('ap-upload-preview').style.display = 'none';
        document.getElementById('ap-upload-area').style.display    = 'block';
    });
    document.getElementById('ap-copy-sysinfo')?.addEventListener('click', function() {
        const rows = document.querySelectorAll('.ap-sysinfo-row');
        const text = Array.from(rows).map(r => r.querySelector('span').textContent + ': ' + r.querySelector('strong').textContent).join('\n');
        navigator.clipboard?.writeText(text).then(() => {
            this.textContent = 'Copied!';
            setTimeout(() => this.innerHTML = '<i data-lucide="clipboard" class="ap-btn-icon"></i>Copy All', 2000);
        });
    });
    document.getElementById('ap-c-submit')?.addEventListener('click', function() {
        const name    = document.getElementById('ap-c-name').value.trim();
        const email   = document.getElementById('ap-c-email').value.trim();
        const subject = document.getElementById('ap-c-subject').value.trim();
        const message = document.getElementById('ap-c-message').value.trim();
        const msg     = document.getElementById('ap-c-msg');
        if (!name || !email || !subject || !message) {
            msg.textContent = 'Please fill in all required fields.';
            msg.className = 'auditpulse-msg error'; msg.style.display = 'block'; return;
        }
        this.disabled = true; this.textContent = 'Sending…';
        const fd = new FormData();
        fd.append('action',  'auditpulse_send_contact');
        fd.append('nonce',    auditpulse.logs_nonce);
        fd.append('name',     name);
        fd.append('email',    email);
        fd.append('subject',  subject);
        fd.append('message',  message);
        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json()).then(d=>{
                msg.textContent   = d.success ? 'Message sent! We will get back to you soon.' : 'Failed to send. Please try again.';
                msg.className     = 'auditpulse-msg ' + (d.success ? 'success' : 'error');
                msg.style.display = 'block';
                this.disabled     = false;
                this.innerHTML    = '<i data-lucide="send" class="ap-btn-icon"></i>Send Message';
                if (d.success) { document.getElementById('ap-c-subject').value = ''; document.getElementById('ap-c-message').value = ''; }
            });
    });
    document.getElementById('ap-fb-submit')?.addEventListener('click', function() {
        const name  = document.getElementById('ap-fb-name').value.trim();
        const email = document.getElementById('ap-fb-email').value.trim();
        const type  = document.querySelector('[name="ap_fb_type"]:checked')?.value || 'bug';
        const desc  = document.getElementById('ap-fb-desc').value.trim();
        const steps = document.getElementById('ap-fb-steps').value.trim();
        const file  = document.getElementById('ap-fb-screenshot').files[0];
        const msg   = document.getElementById('ap-fb-msg');
        if (!name || !email || !desc) {
            msg.textContent = 'Please fill in name, email and description.';
            msg.className = 'auditpulse-msg error'; msg.style.display = 'block'; return;
        }
        this.disabled = true; this.textContent = 'Submitting…';
        const fd = new FormData();
        fd.append('action', 'auditpulse_send_feedback');
        fd.append('nonce',   auditpulse.logs_nonce);
        fd.append('name',    name);
        fd.append('email',   email);
        fd.append('type',    type);
        fd.append('desc',    desc);
        fd.append('steps',   steps);
        if (file) fd.append('screenshot', file);
        fetch(auditpulse.ajax_url, { method:'POST', body:fd })
            .then(r=>r.json()).then(d=>{
                msg.textContent   = d.success ? 'Thank you! Feedback submitted successfully.' : 'Failed to submit. Please try again.';
                msg.className     = 'auditpulse-msg ' + (d.success ? 'success' : 'error');
                msg.style.display = 'block';
                this.disabled     = false;
                this.innerHTML    = '<i data-lucide="check-circle" class="ap-btn-icon"></i>Submit Feedback';
                if (d.success) { document.getElementById('ap-fb-desc').value = ''; document.getElementById('ap-fb-steps').value = ''; }
            });
    });

    // ── About page tab switcher ──────────────────────────────
    document.querySelectorAll('.ap-help-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.ap-help-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.ap-help-panel').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('ap-tab-' + this.dataset.tab)?.classList.add('active');
        });
    });

})();
