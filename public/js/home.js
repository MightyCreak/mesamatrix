/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2026 Andrew Gigena.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

"use strict";

  function renderAll() {
    const api = API_DATA[state.api];
    renderTabs();
    renderVersionBar(api);
    renderRanking(api);
    renderDriverBar(api);
    renderMatrix(api);
  }

  // Close the mobile API dropdown once, on any click outside the tabs container.
  document.addEventListener('click', (ev) => {
    const tabsContainer = document.getElementById('api-tabs');
    const menu = document.getElementById('api-dd-menu');
    const btn = document.getElementById('api-dd-btn');
    if (!tabsContainer || !menu || !btn || menu.classList.contains('hidden')) return;
    if (!tabsContainer.contains(ev.target)) {
      menu.classList.add('hidden');
      btn.setAttribute('aria-expanded', 'false');
    }
  });

  document.getElementById('api-tabs').addEventListener('keydown', (e) => {
    const tab = e.target.closest('.api-tab');
    if (!tab) return;
    const tabs = Array.from(document.querySelectorAll('.api-tab'));
    const idx = tabs.indexOf(tab);
    let next = null;
    if (e.key === 'ArrowRight') next = tabs[(idx + 1) % tabs.length];
    else if (e.key === 'ArrowLeft') next = tabs[(idx - 1 + tabs.length) % tabs.length];
    else if (e.key === 'Home') next = tabs[0];
    else if (e.key === 'End') next = tabs[tabs.length - 1];
    if (!next) return;
    e.preventDefault();
    next.focus();
  });

  document.addEventListener('click', (e) => {
    const tab = e.target.closest('.api-tab');
    if (!tab) return;
    state.api = tab.dataset.api;
    state.versionGroup = 'all';
    state.selectedDrivers = null;
    saveFilters();
    hidePopover(true);
    renderAll();
  });

  let searchTimer = null;
  document.getElementById('extension-search').addEventListener('input', (e) => {
    state.search = e.target.value;
    saveFilters();
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(API_DATA[state.api]), 150);
  });

  // Mobile-only: toggle the filters panel (desktop keeps it always visible).
  document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('filters-toggle');
    const modal = document.getElementById('filters-modal');
    const closeBtn = document.getElementById('filters-close');
    const backdrop = document.getElementById('filters-backdrop');
    if (!toggle || !modal) return;
    toggle.classList.remove('hidden');
    toggle.classList.add('inline-flex');
    const rememberEl = document.getElementById('remember-filters');
    if (rememberEl) {
      rememberEl.checked = rememberFilters;
      rememberEl.addEventListener('change', () => {
        rememberFilters = rememberEl.checked;
        try { localStorage.setItem(REMEMBER_KEY, rememberFilters ? '1' : '0'); } catch (e) { /* ignore */ }
        if (rememberFilters) { saveFilters(); saveSelectedDrivers(API_DATA[state.api]); }
        else { clearFilterStorage(); }
      });
    }
    function focusable() {
      return Array.from(modal.querySelectorAll('button, input, select, textarea, a[href]'))
        .filter(el => !el.disabled && el.offsetParent !== null);
    }
    function openModal() {
      modal.classList.remove('hidden');
      modal.setAttribute('aria-hidden','false');
      toggle.setAttribute('aria-expanded','true');
      if (closeBtn) closeBtn.focus();
    }
    function closeModal() {
      modal.classList.add('hidden');
      modal.setAttribute('aria-hidden','true');
      toggle.setAttribute('aria-expanded','false');
      toggle.focus();
    }
    toggle.addEventListener('click', () => { modal.classList.contains('hidden') ? openModal() : closeModal(); });
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e) => {
      if (modal.classList.contains('hidden')) return;
      if (e.key === 'Escape') { closeModal(); return; }
      if (e.key !== 'Tab') return;
      const items = focusable();
      if (items.length === 0) return;
      const first = items[0], last = items[items.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });
  });

  document.querySelectorAll('.status-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      state.status = btn.dataset.status;
      saveFilters();
      document.querySelectorAll('.status-btn').forEach((b, idx) => {
        const active = b === btn;
        b.setAttribute('aria-pressed', String(active));
        const border = idx > 0 ? ' border-l border-rule' : '';
        b.className = active
          ? `status-btn px-2.5 py-1.5 font-sans text-ui-xs text-center bg-ink text-sheet${border}`
          : `status-btn px-2.5 py-1.5 font-sans text-ui-xs text-center text-ink-muted hover:text-ink${border}`;
      });
      applyFilters(API_DATA[state.api]);
    });
  });



  // --- Popover triggers ---
  // Desktop: hover shows a transient popover, click pins it (cell stays selected).
  // Mobile: tap on a cell toggles the pinned popover.
  document.addEventListener('mouseover', (e) => {
    if (isMobile || popoverPinned) return;
    const cell = e.target.closest('.mm-cell[data-driver]');
    if (cell) {
      showPopover(cell, cellHintHTML(cell.dataset.hint || '', cell.dataset.driver, cell.dataset.date || cell.dataset.timestamp || '', cell.dataset.status || ''), false);
    }
  });

  document.addEventListener('mouseout', (e) => {
    if (popoverPinned || !popoverAnchor) return;
    const rt = e.relatedTarget;
    if (rt && popoverAnchor.contains(rt)) return;
    hidePopover(false);
  });

  document.addEventListener('click', (e) => {
    if (e.target.closest('#mm-popover')) return;

    const pin = (anchor, html) => {
      if (popoverPinned && popoverAnchor === anchor) { hidePopover(true); return; }
      document.querySelectorAll('.cell-selected').forEach(el => el.classList.remove('cell-selected'));
      anchor.classList.add('cell-selected');
      showPopover(anchor, html, true);
    };

    const cell = e.target.closest('.mm-cell[data-driver]');
    if (cell) {
      pin(cell, cellHintHTML(cell.dataset.hint || '', cell.dataset.driver, cell.dataset.date || cell.dataset.timestamp || '', cell.dataset.status || ''));
      return;
    }
    const rankRow = e.target.closest('.mm-rank-row[data-driver]');
    if (rankRow) {
      const next = rankRow.nextElementSibling;
      const wasOpen = next && next.classList.contains('mm-rank-detail');
      document.querySelectorAll('.mm-rank-detail').forEach(el => el.remove());
      document.querySelectorAll('.mm-rank-row .material-symbols-outlined').forEach(ic => { ic.textContent = 'expand_more'; });
      if (wasOpen) return;
      const d = findDriver(rankRow.dataset.driver);
      if (!d) return;
      const m = driverMeta(d);
      const total = API_DATA[state.api].totalExtensions;
      const detail = document.createElement('tr');
      detail.className = 'mm-rank-detail bg-subtle';
      let docLabel = 'Documentation';
      try { docLabel = new URL(m.doc).hostname; } catch (err) { /* keep fallback label */ }
      detail.innerHTML = `<td colspan="100" class="px-3 py-3">
        <div class="flex flex-wrap gap-x-4 gap-y-1 text-code-xs font-mono">
          <span><span class="text-ink-muted">Coverage:</span> <span class="text-done-ink font-medium">${esc(d.pct)}</span> <span class="text-ink-muted">(${d.count} / ${total})</span></span>
          <span><span class="text-ink-muted">Version:</span> <span class="text-ink">${esc(d.version || '—')}</span></span>
          ${m.hw ? `<span><span class="text-ink-muted">Hardware / scope:</span> <span class="text-ink">${esc(m.hw)}</span></span>` : ''}
          <span><span class="text-ink-muted">Documentation:</span> <a href="${esc(m.doc)}" target="_blank" rel="noopener noreferrer" class="text-link hover:underline">${esc(docLabel)}</a></span>
        </div>
      </td>`;
      rankRow.after(detail);
      const icon = rankRow.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = 'expand_less';
      return;
    }
    hidePopover(true);
  });

  mql.addEventListener('change', (e) => {
    isMobile = e.matches;
    hidePopover(true);
    renderAll();
  });

  // Sync static controls (search + status buttons) with the restored filter state.
  (function syncFilterControls() {
    const searchEl = document.getElementById('extension-search');
    if (searchEl) searchEl.value = state.search;
    const statusBtns = document.querySelectorAll('.status-btn');
    statusBtns.forEach((b, idx) => {
      const active = b.dataset.status === state.status;
      b.setAttribute('aria-pressed', String(active));
      const border = idx > 0 ? ' border-l border-rule' : '';
      b.className = active
        ? `status-btn px-2.5 py-1.5 font-sans text-ui-xs text-center bg-ink text-sheet${border}`
        : `status-btn px-2.5 py-1.5 font-sans text-ui-xs text-center text-ink-muted hover:text-ink${border}`;
    });
  })();

  try {
    renderCommits();
  } catch (err) {
    console.error(err);
  }
  try {
    renderAll();
  } catch (err) {
    const ms = document.getElementById('matrix-sections');
    if (ms) ms.innerHTML = '<p class=\"p-4 font-sans text-prose-sm text-red-600\">Error: ' + esc(err && err.message ? err.message : err) + '</p>';
    console.error(err);
  }

  // theme toggle handled in base
