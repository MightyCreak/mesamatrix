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

  function renderDriverBar(api) {
    const bar = document.getElementById('driver-filter-bar');
    bar.innerHTML = '';
    const selected = getSelectedDrivers(api);
    // One button per driver, labeled "Vendor: driverId", in table order.
    // mesa is always shown in the matrix, so it is not a filter option.
    const ordered = [...api.drivers].sort(tableOrderComparator);
    ordered.forEach(d => {
      if (d.id === 'mesa') return;
      const active = selected.includes(d.id);
      const colorKey = String(d.vendor).toLowerCase().replace(/[\[\]]/g, '');
      const color = VENDOR_COLOR_MAP[colorKey] || VENDOR_COLOR_MAP['default'];
      const btn = document.createElement('button');
      btn.type = 'button';
      if (active) {
        btn.className = 'px-2 py-1 rounded-sm border font-sans text-code-xs text-left text-black';
        btn.style.backgroundColor = color;
        btn.style.borderColor = color;
        btn.innerHTML = `<span class="font-medium">${esc(d.vendor)}</span><span class="opacity-70">: ${esc(d.id)}</span>`;
      } else {
        btn.className = 'px-2 py-1 rounded-sm border border-rule font-sans text-code-xs text-left bg-sheet hover:border-rule-strong';
        btn.innerHTML = `<span class="font-medium text-ink">${esc(d.vendor)}</span><span class="text-ink-muted">: ${esc(d.id)}</span>`;
      }
      btn.style.borderLeft = '6px solid ' + color;
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      btn.addEventListener('click', () => {
        const cur = getSelectedDrivers(api);
        let next;
        if (cur.includes(d.id)) {
          if (cur.length <= 1) return; // keep at least one driver selected
          next = cur.filter(id => id !== d.id);
        } else {
          next = [...cur, d.id];
        }
        state.selectedDrivers = next;
        saveSelectedDrivers(api);
        renderDriverBar(api);
        applyFilters(api);
      });
      bar.appendChild(btn);
    });
  }

  function renderVersionBar(api) {
    const bar = document.getElementById('version-filter-bar');
    bar.innerHTML = '';
    const options = [{ id: 'all', label: 'All versions' }].concat(
      api.groups.map(g => ({ id: g.id, label: g.shortLabel || g.title }))
    );
    options.forEach(opt => {
      const active = state.versionGroup === opt.id;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.textContent = opt.label;
      btn.className = active
        ? 'px-2.5 py-1 rounded-sm bg-ink text-sheet font-sans text-ui-xs'
        : 'px-2.5 py-1 rounded-sm bg-sheet border border-rule text-ink-muted hover:text-ink hover:border-rule-strong font-sans text-ui-xs';
      btn.addEventListener('click', () => {
        state.versionGroup = opt.id;
        saveFilters();
        renderVersionBar(api);
        applyFilters(api);
      });
      bar.appendChild(btn);
    });
  }

  function renderTabs() {
    const tabsContainer = document.getElementById('api-tabs');
    if (isMobile) {
      tabsContainer.removeAttribute('role');
      tabsContainer.className = 'relative w-full';
      const current = API_DATA[state.api];
      const logo = API_LOGOS[state.api] || '';
      const label = current.tabLabel || current.name;
      const items = Object.keys(API_DATA).map(key => {
        const api = API_DATA[key];
        const l = api.tabLabel || api.name;
        const active = key === state.api;
        return `<button type="button" class="api-dd-item w-full px-3 py-2 grid grid-cols-[28px_minmax(0,1fr)_auto] items-center gap-2 text-left font-sans text-ui-xs ${active ? 'bg-subtle text-ink font-medium' : 'text-ink hover:bg-subtle'}" data-api="${esc(key)}">
          <span class="inline-flex items-center justify-center w-7 shrink-0">${API_LOGOS[key] || ''}</span>
          <span class="truncate">${esc(l)}</span>
          <span class="font-mono text-code-xs text-ink-muted tabular-nums text-right">(${api.totalExtensions})</span>
        </button>`;
      }).join('');
      tabsContainer.innerHTML = `
        <button type="button" id="api-dd-btn" aria-haspopup="listbox" aria-expanded="false" class="w-full px-3 py-2 rounded-sm border border-rule bg-sheet flex items-center gap-2 font-sans text-ui-xs text-ink hover:border-rule-strong">
          <span class="inline-flex items-center shrink-0">${logo}</span>
          <span class="truncate font-medium">${esc(label)}</span>
          <span class="font-mono text-code-xs text-ink-muted tabular-nums">(${current.totalExtensions})</span>
          <span class="material-symbols-outlined text-[18px] text-ink-muted ml-auto" aria-hidden="true">expand_more</span>
        </button>
        <div id="api-dd-menu" class="hidden absolute left-0 right-0 mt-1 bg-sheet border border-rule rounded-sm shadow-lg overflow-hidden z-40">
          ${items}
        </div>`;
      const btn = document.getElementById('api-dd-btn');
      const menu = document.getElementById('api-dd-menu');
      btn.addEventListener('click', () => {
        const open = menu.classList.toggle('hidden');
        btn.setAttribute('aria-expanded', String(!open));
      });
      tabsContainer.querySelectorAll('.api-dd-item').forEach(it => {
        it.addEventListener('click', () => {
          state.api = it.dataset.api;
          state.versionGroup = 'all';
          state.selectedDrivers = null;
          saveFilters();
          hidePopover(true);
          renderAll();
        });
      });
      return;
    }
    tabsContainer.setAttribute('role', 'tablist');
    tabsContainer.className = 'flex flex-wrap items-center gap-2';
    tabsContainer.innerHTML = '';
    Object.keys(API_DATA).forEach(key => {
      const api = API_DATA[key];
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.role = 'tab';
      btn.id = 'tab-' + key;
      btn.dataset.api = key;
      btn.className = 'api-tab';
      const logo = API_LOGOS[key] || '';
      const label = api.tabLabel || api.name;
      btn.innerHTML = `${logo}<span class="truncate">${esc(label)}</span><span class="font-mono text-code-xs opacity-70 ml-1 tabular-nums shrink-0">(${api.totalExtensions})</span>`;
      tabsContainer.appendChild(btn);
    });
    updateTabStyles();
  }

  function updateTabStyles() {
    document.querySelectorAll('.api-tab').forEach(t => {
      const active = t.dataset.api === state.api;
      t.setAttribute('aria-selected', String(active));
      t.tabIndex = active ? 0 : -1;
      const accent = apiBorderColor(t.dataset.api);
      t.className = active
        ? 'api-tab px-2.5 py-1.5 rounded-sm border bg-sheet font-sans text-ui-xs text-ink inline-flex items-center gap-1.5 shrink-0 whitespace-nowrap'
        : 'api-tab px-2.5 py-1.5 rounded-sm border border-rule bg-sheet font-sans text-ui-xs text-ink hover:border-rule-strong inline-flex items-center gap-1.5 shrink-0 whitespace-nowrap';
      t.style.borderColor = active ? accent : '';
    });
  }
