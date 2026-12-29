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

  const CELL_STATUS_COLORS = { 'isDone': '#A7E969', 'isInProgress': '#E99D4A', 'isNotStarted': '#D55E4F' };

  function renderMatrix(api) {
    const container = document.getElementById('matrix-sections');
    // Save scroll positions so filtering doesn't jump the view.
    const savedScrollY = window.scrollY;
    const savedScroll = {};
    container.querySelectorAll('section[id]').forEach(function (sec) {
      const wrap = sec.querySelector('.matrix-scroll');
      if (wrap) savedScroll[sec.id] = wrap.scrollLeft;
    });
    hidePopover(true);
    container.innerHTML = '';
    const frag = document.createDocumentFragment();
    // Order matrix columns by vendor (grouped), like the original layout.
    // Render every driver column; unselected ones are hidden by applyFilters().
    const activeDrivers = [...api.drivers].sort((a, b) => {
      if (a.id === 'mesa') return -1;
      if (b.id === 'mesa') return 1;
      const ra = vendorRank(a.vendor), rb = vendorRank(b.vendor);
      if (ra !== rb) return ra - rb;
      if (a.vendor !== b.vendor) return a.vendor.localeCompare(b.vendor);
      return a.id.localeCompare(b.id);
    });

    const extCacheKey = state.api + (isMobile ? ':m' : '');
    let extColWidth = WIDTH_CACHE.ext[extCacheKey];
    if (extColWidth === undefined) {
      // Measure the widest rendered label to keep the Extension column constant.
      // Sub-extensions add a tree connector ("├─ ") and an indent.
      const allExts = api.groups.flatMap(g => g.extensions);
      // Sub-extensions are indented under their parent (tree view); measure the
      // widest label and reserve room for that indent.
      const extLabel = (e) => (e.isSubext ? String(e.name).replace(/^\s*[-–]\s*/, '') : e.name);
      let longestText = '';
      allExts.forEach((e) => { const t = extLabel(e); if (t.length >= longestText.length) longestText = t; });
      const hasSubext = allExts.some((e) => e.isSubext);
      const measurer = document.createElement('span');
      measurer.style.font = '500 12px "IBM Plex Mono", monospace';
      measurer.style.visibility = 'hidden';
      measurer.style.position = 'absolute';
      measurer.style.whiteSpace = 'nowrap';
      measurer.textContent = longestText;
      document.body.appendChild(measurer);
      extColWidth = Math.max(280, Math.ceil(measurer.getBoundingClientRect().width) + 36 + (hasSubext ? 56 : 0));
      document.body.removeChild(measurer);
      if (isMobile) extColWidth = Math.round(Math.max(420, extColWidth) / 2);
      WIDTH_CACHE.ext[extCacheKey] = extColWidth;
    }

    const driverCacheKey = state.api;
    let driverColWidth = WIDTH_CACHE.driver[driverCacheKey];
    if (driverColWidth === undefined) {
      // Uniform width: max of date and driver name, plus cell padding/border.
      const mDate = document.createElement('span');
      mDate.style.font = '400 12px "IBM Plex Mono", monospace';
      mDate.style.visibility = 'hidden';
      mDate.style.position = 'absolute';
      mDate.style.whiteSpace = 'nowrap';
      mDate.textContent = '2025-01-03';
      document.body.appendChild(mDate);
      const dateW = Math.ceil(mDate.getBoundingClientRect().width);
      document.body.removeChild(mDate);
      const mDrv = document.createElement('span');
      mDrv.style.font = '500 12px "IBM Plex Mono", monospace';
      mDrv.style.visibility = 'hidden';
      mDrv.style.position = 'absolute';
      mDrv.style.whiteSpace = 'nowrap';
      mDrv.textContent = activeDrivers.reduce((a, d) => (d.id.length > a.length ? d.id : a), '');
      document.body.appendChild(mDrv);
      const drvW = Math.ceil(mDrv.getBoundingClientRect().width);
      document.body.removeChild(mDrv);
      driverColWidth = Math.max(dateW, drvW) + 18;
      WIDTH_CACHE.driver[driverCacheKey] = driverColWidth;
    }

    // Render all version groups; applyFilters() shows/hides them.
    const visibleGroups = api.groups;

    visibleGroups.forEach(group => {
      // All extensions are rendered; applyFilters() shows/hides rows.
      const filtered = group.extensions;

      const wrapper = document.createElement('section');
      wrapper.id = group.id;

      const header = document.createElement('div');
      header.className = 'px-3 py-2 bg-subtle border-b border-rule flex flex-wrap items-baseline justify-between gap-3';
      header.innerHTML = `
        <div class="flex flex-wrap items-baseline gap-2.5">
          <h3 class="font-sans text-sub-title text-ink">${esc(group.title)}</h3>
          ${group.note ? `<span class="font-sans text-ui-xs text-ink-muted">${esc(group.note)}</span>` : ''}
        </div>
        <span class="mm-count font-mono text-code-xs text-ink-muted tabular-nums">${group.extensions.length} extensions</span>
      `;


      wrapper.className = 'bg-sheet border border-rule rounded-sm';
      wrapper.appendChild(header);

      const tableWrap = document.createElement('div');
      tableWrap.className = 'matrix-scroll w-full';
      if (filtered.length === 0) {
        tableWrap.innerHTML = `<p class="p-4 font-sans text-prose-sm text-ink-muted">No extensions match the current filters.</p>`;
      } else {
        // Vendor groups (consecutive drivers sharing a vendor).
        const vendorGroups = [];
        activeDrivers.forEach(d => {
          const last = vendorGroups[vendorGroups.length - 1];
          if (last && last.vendor === d.vendor) {
            last.count++;
          } else {
            vendorGroups.push({ vendor: d.vendor, vendorClass: d.vendorClass, count: 1 });
          }
        });
        const vendorHeaderRow = vendorGroups.map(g => {
          const c = VENDOR_COLOR_MAP[g.vendorClass] || VENDOR_COLOR_MAP['default'];
          const display = String(g.vendor);
          const isPlatform = (display.toLowerCase() === 'platform');
          const extraStyle = isPlatform ? 'font-weight:700;' : '';
          return `<th scope="col" colspan="${g.count}" class="px-2.5 py-1 font-sans text-ui-xs text-ink-muted text-center border-l border-rule bg-subtle" style="border-bottom:6px solid ${c};${extraStyle}">${esc(display)}</th>`;
        }).join('');
        const cols = activeDrivers.map(d => `
          <th scope="col" data-driver="${esc(d.id)}" class="px-2.5 py-2 font-mono text-code-xs text-ink-muted text-center whitespace-nowrap border-l border-rule bg-subtle min-w-[4.1em]" style="width:${driverColWidth}px;min-width:${driverColWidth}px;border-top:2px solid ${driverColor(d)}">${esc(d.id)}</th>
        `).join('');

        // Score row(s). For 1.x with folded optional block: separate baseline/optional score rows.
        const hasOptionalBlockGroup = !!group.hasOptionalBlock;
        const isAllOptionalGroup = !!group.isOptionalGroup;
        const scoreLabel = hasOptionalBlockGroup ? 'Extensions (baseline)' : (isAllOptionalGroup ? 'Extensions (optional)' : 'Extensions');
        const mkScoreRow = (label, scores, extraClass = '') => {
          const cells = activeDrivers.map(d => {
            const score = (scores && scores[d.id]) ? scores[d.id] : 0;
            const pct = (score * 100).toFixed(1) + '%';
            let scoreCls = 'text-ink-muted';
            if (score === 1.0) scoreCls = 'text-green-700 dark:text-green-400';
            else if (score >= 0.75) scoreCls = 'text-amber-700 dark:text-amber-400';
            else scoreCls = 'text-red-700 dark:text-red-400';
            return `<td data-driver="${esc(d.id)}" class="bg-subtle px-2 py-1.5 text-center whitespace-nowrap border-l border-rule font-mono text-code-xs tabular-nums ${scoreCls}" style="width:${driverColWidth}px;min-width:${driverColWidth}px;font-weight:600">${pct}</td>`;
          });
          return `<tr class="bg-subtle mm-score-row ${extraClass}"><td class="bg-subtle px-3 py-1.5 font-sans text-ui-xs text-ink-muted border-r border-rule">${label}</td>${cells.join('')}</tr>`;
        };
        const baseScores = (group.scores && Object.keys(group.scores).length) ? group.scores : (() => {
          const s = {};
          activeDrivers.forEach(d => {
            const total = group.extensions.length;
            const done = group.extensions.filter(ext => (ext.classes && ext.classes[d.id]) === 'isDone').length;
            s[d.id] = total ? (done / total) : 0;
          });
          return s;
        })();
        const scoreTr = mkScoreRow(scoreLabel, baseScores);
        let optionalScoreTr = '';
        if (hasOptionalBlockGroup) {
          const optIdx = group.extensions.findIndex(e => e.isOptionalBlock);
          const marker = optIdx >= 0 ? group.extensions[optIdx] : null;
          const optExts = marker
            ? group.extensions.slice(optIdx).filter(e => e === marker || (e.isSubext && e.parent === marker.name))
            : [];
          const scoreExts = optExts.filter(e => e !== marker);
          const optScores = {};
          activeDrivers.forEach(d => {
            const total = scoreExts.length;
            const done = scoreExts.filter(ext => (ext.classes && ext.classes[d.id]) === 'isDone').length;
            optScores[d.id] = total ? (done / total) : 0;
          });
          optionalScoreTr = mkScoreRow('Extensions (optional)', optScores, 'mm-score-optional');
        }

        const rows = filtered.map((ext, idx) => {
          const cells = activeDrivers.map(d => {
            const date = ext.dates[d.id];
            const cls = (ext.classes && ext.classes[d.id]) ? ext.classes[d.id] : '';
            // Striped shading for cells that carry a footnote/hint (legacy .footnote.*).
            const bg = CELL_STATUS_COLORS[cls] || '';
            // All driver cells are selectable (popover hooks); hint is optional.
            const hint = (ext.hints && ext.hints[d.id]) ? ext.hints[d.id] : null;
            // Hinted cells get their striped shading from CSS (.footnote.isDone etc.).
            const bgStyle = hint ? '' : (bg ? `background-color:${bg};` : '');
            const textStyle = bg ? 'color:#000000;' : '';
            const ts = (ext.timestamps && ext.timestamps[d.id]) ? ext.timestamps[d.id] : null;
            const footnoteCls = hint ? 'footnote' : '';
            const cellCls = ' mm-cell' + (hint ? ' cursor-help' : '');
            const dataAttrs = ` data-driver="${esc(d.id)}" data-date="${esc(date || '')}" data-timestamp="${esc(ts !== null ? String(ts) : '')}" data-status="${esc(cls)}"${hint ? ` data-hint="${esc(hint)}"` : ''}`;
            if (date) {
              const span = (ts !== null) ? `<span data-timestamp="${ts}">${date}</span>` : date;
              return `<td class="px-2 py-1.5 text-center whitespace-nowrap border-l border-rule font-mono text-code-sm tabular-nums ${cls} ${footnoteCls}${cellCls}"${dataAttrs} style="width:${driverColWidth}px;min-width:${driverColWidth}px;height:1.3em;${bgStyle}${textStyle}">${span}</td>`;
            }
            return `<td class="px-2 py-1.5 text-center whitespace-nowrap border-l border-rule font-mono text-code-xs text-ink-muted ${cls} ${footnoteCls}${cellCls}"${dataAttrs} style="width:${driverColWidth}px;min-width:${driverColWidth}px;height:1.3em;${bgStyle}${textStyle}"></td>`;
          });
          const next = filtered[idx + 1];
          const hiddenMarkerParent = !!ext.isOptionalChild;
          const showAsTree = ext.isSubext && !hiddenMarkerParent;
          const isLastChild = showAsTree && !(next && next.isSubext && next.parent === ext.parent);
          const treeCls = showAsTree ? ' mm-tree align-middle' + (isLastChild ? ' mm-tree-last' : '') : '';
          const titleText = ext.titleText || ext.name;
          const mesaCls = (ext.classes && ext.classes.mesa) ? ext.classes.mesa : '';
          const nameHtml = showAsTree ? '<span class="mm-tree-label">' + extNameHtml(ext) + '</span>' : extNameHtml(ext);
          // Optional block boundary (folded into 1.0/1.1/1.2): insert optional score row.
          if (ext.isOptionalBlock) return optionalScoreTr;
          return `
            <tr class="hover:bg-[var(--c-rule)]" data-ext-name="${esc(ext.name)}" data-mesa-status="${esc(mesaCls)}" data-is-subext="${ext.isSubext ? '1' : '0'}" data-ext-parent="${esc(ext.parent || '')}" data-optional-child="${ext.isOptionalChild ? '1' : '0'}">
              <td class="bg-sheet px-3 py-1.5 font-mono text-code-xs text-ink border-r border-rule whitespace-normal break-words${treeCls}" style="width:${extColWidth}px;min-width:${extColWidth}px;max-width:${extColWidth}px" title="${esc(titleText)}">${nameHtml}</td>
              ${cells.join('')}
            </tr>
          `;
        }).join('');

        tableWrap.innerHTML = `
          <table class="w-full text-left border" style="min-width:${extColWidth + activeDrivers.length * driverColWidth}px">
            <thead class="bg-subtle">
              <tr>
                <th scope="col" rowspan="2" class="bg-subtle px-3 py-2 font-sans text-ui-xs text-ink border-r border-rule" style="width:${extColWidth}px;min-width:${extColWidth}px;max-width:${extColWidth}px"></th>
                ${vendorHeaderRow}
              </tr>
              <tr>
                ${cols}
              </tr>
            </thead>
            <tbody>
              ${scoreTr}
              ${rows}
              <tr class="mm-empty-row" style="display:none">
                <td colspan="${activeDrivers.length + 1}" class="p-4 font-sans text-prose-sm text-ink-muted">No extensions match the current filters.</td>
              </tr>
            </tbody>
          </table>
        `;
      }
      wrapper.appendChild(tableWrap);
      frag.appendChild(wrapper);
    });
    const noResults = document.createElement('div');
    noResults.className = 'mm-no-results hidden p-6 bg-sheet border border-rule rounded-sm text-center font-sans text-prose-sm text-ink-muted';
    noResults.textContent = 'No extensions match the current filters.';
    frag.appendChild(noResults);
    container.appendChild(frag);
    container.querySelectorAll('.matrix-scroll').forEach(function (wrap) {
      wrap.addEventListener('scroll', scheduleStickyOffsets, { passive: true });
    });
    // Apply the current filters without rebuilding the matrix again.
    applyFilters(api);

    // Restore scroll positions after layout.
    requestAnimationFrame(function () {
      container.querySelectorAll('section[id]').forEach(function (sec) {
        const wrap = sec.querySelector('.matrix-scroll');
        if (wrap && savedScroll[sec.id] !== undefined) {
          wrap.scrollLeft = savedScroll[sec.id];
        }
      });
      window.scrollTo(window.scrollX, savedScrollY);
      scheduleStickyOffsets();
    });
    if (typeof manageDates === 'function') manageDates();
    scheduleStickyOffsets();
  }

  function applyFilters(api) {
    const container = document.getElementById('matrix-sections');
    if (!container) return;
    const query = state.search.trim().toLowerCase();
    const selected = new Set(getSelectedDrivers(api));

    // Show only the selected version group.
    container.querySelectorAll(':scope > section').forEach(sec => {
      sec.style.display = (state.versionGroup === 'all' || sec.id === state.versionGroup) ? '' : 'none';
    });

    // Show/hide rows by search and status, keeping parents of matching sub-extensions.
    container.querySelectorAll(':scope > section').forEach(sec => {
      if (sec.style.display === 'none') return;
      const rows = Array.from(sec.querySelectorAll('tbody tr[data-ext-name]'));
      const matchSet = new Set();
      const contextSet = new Set();
      rows.forEach(tr => {
        const name = (tr.dataset.extName || '').toLowerCase();
        const mesaCls = tr.dataset.mesaStatus || '';
        let match = true;
        if (query && !name.includes(query)) match = false;
        if (state.status === 'implemented' && mesaCls !== 'isDone') match = false;
        if (state.status === 'inprogress' && mesaCls !== 'isInProgress') match = false;
        if (state.status === 'missing' && (mesaCls === 'isDone' || mesaCls === 'isInProgress')) match = false;
        if (match) {
          matchSet.add(tr);
          const parentName = tr.dataset.extParent;
          if (parentName) {
            const parent = rows.find(r => r.dataset.extName === parentName && r.dataset.isSubext === '0');
            if (parent) contextSet.add(parent);
          }
        }
      });
      const visibleCount = matchSet.size;
      let hasOptionalMatch = false;
      rows.forEach(tr => {
        const show = matchSet.has(tr) || contextSet.has(tr);
        tr.style.display = show ? '' : 'none';
        tr.classList.toggle('opacity-60', contextSet.has(tr) && !matchSet.has(tr));
        if (show && tr.dataset.optionalChild === '1') hasOptionalMatch = true;
      });
      sec.querySelectorAll('.mm-score-row').forEach(row => {
        const show = visibleCount > 0 && (!row.classList.contains('mm-score-optional') || hasOptionalMatch);
        row.style.display = show ? '' : 'none';
      });
      const emptyRow = sec.querySelector('.mm-empty-row');
      if (emptyRow) emptyRow.style.display = visibleCount > 0 ? 'none' : '';
      const countEl = sec.querySelector('.mm-count');
      if (countEl) countEl.textContent = visibleCount + (visibleCount === 1 ? ' extension' : ' extensions');
      // When browsing all versions, hide groups with no matches.
      if (state.versionGroup === 'all' && visibleCount === 0) sec.style.display = 'none';
    });

    if (state.versionGroup === 'all') {
      const anyMatches = Array.from(container.querySelectorAll(':scope > section'))
        .some(sec => sec.style.display !== 'none');
      const noResults = container.querySelector('.mm-no-results');
      if (noResults) noResults.classList.toggle('hidden', anyMatches);
    } else {
      const noResults = container.querySelector('.mm-no-results');
      if (noResults) noResults.classList.add('hidden');
    }

    // Show/hide driver columns according to the driver filter.
    api.drivers.forEach(d => {
      const show = selected.has(d.id) || d.id === 'mesa';
      container.querySelectorAll(`[data-driver="${d.id}"]`).forEach(el => {
        el.style.display = show ? '' : 'none';
      });
    });
    stickyHeaderDirty = true;
    scheduleStickyOffsets();
  }

  // Mirror the active table header in a fixed overlay. Native position:sticky
  // inside the horizontal .matrix-scroll wrapper does not follow vertical
  // scroll in Firefox mobile, and the sticky table head can paint over the
  // mobile API dropdown because both share a z-index.
  let stickyOffsetsRaf = null;
  let stickyOverlay = null;
  let stickyHeaderDirty = true;
  function scheduleStickyOffsets() {
    if (stickyOffsetsRaf !== null) return;
    stickyOffsetsRaf = requestAnimationFrame(function () {
      stickyOffsetsRaf = null;
      updateStickyOffsets();
    });
  }
  function updateStickyOffsets() {
    if (!stickyOverlay) {
      stickyOverlay = document.createElement('div');
      stickyOverlay.id = 'mm-sticky-header';
      stickyOverlay.setAttribute('aria-hidden', 'true');
      document.body.appendChild(stickyOverlay);
    }

    const bar = document.getElementById('api-sticky');
    const stickyTop = bar ? Math.max(0, Math.round(bar.getBoundingClientRect().bottom)) : 0;
    let activeWrap = null;
    let activeTable = null;
    let activeThead = null;
    let activeScoreRows = [];
    for (const sec of document.querySelectorAll('#matrix-sections > section')) {
      if (sec.style.display === 'none') continue;
      const wrap = sec.querySelector('.matrix-scroll');
      const table = wrap && wrap.querySelector('table');
      const thead = table && table.querySelector('thead');
      if (!wrap || !table || !thead) continue;
      const scoreRows = Array.from(table.querySelectorAll('tbody > tr.mm-score-row'))
        .filter(row => row.style.display !== 'none');
      const headerHeight = thead.offsetHeight + scoreRows.reduce((sum, row) => sum + row.offsetHeight, 0);
      const tableRect = table.getBoundingClientRect();
      if (tableRect.top <= stickyTop && tableRect.bottom > stickyTop + headerHeight) {
        activeWrap = wrap;
        activeTable = table;
        activeThead = thead;
        activeScoreRows = scoreRows;
        break;
      }
    }

    if (!activeWrap || !activeTable || !activeThead) {
      stickyOverlay.style.display = 'none';
      return;
    }

    if (stickyOverlay._source !== activeThead || stickyHeaderDirty) {
      stickyOverlay.innerHTML = '';
      const cloneTable = activeTable.cloneNode(false);
      cloneTable.removeAttribute('style');
      cloneTable.appendChild(activeThead.cloneNode(true));
      if (activeScoreRows.length) {
        const tbody = document.createElement('tbody');
        activeScoreRows.forEach(row => tbody.appendChild(row.cloneNode(true)));
        cloneTable.appendChild(tbody);
      }
      stickyOverlay.appendChild(cloneTable);
      stickyOverlay._source = activeThead;
      stickyHeaderDirty = false;
    }

    const wrapRect = activeWrap.getBoundingClientRect();
    const cloneTable = stickyOverlay.firstElementChild;
    const tableWidth = activeTable.offsetWidth + 'px';
    if (cloneTable.style.width !== tableWidth) {
      cloneTable.style.width = tableWidth;
      cloneTable.style.minWidth = tableWidth;
    }
    stickyOverlay.style.display = 'block';
    stickyOverlay.style.top = stickyTop + 'px';
    stickyOverlay.style.left = wrapRect.left + 'px';
    stickyOverlay.style.width = wrapRect.width + 'px';
    cloneTable.style.transform = 'translateX(' + (-activeWrap.scrollLeft) + 'px)';
  }
  window.addEventListener('scroll', scheduleStickyOffsets, { passive: true });
  window.addEventListener('resize', scheduleStickyOffsets);
  window.addEventListener('load', scheduleStickyOffsets);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(scheduleStickyOffsets);
