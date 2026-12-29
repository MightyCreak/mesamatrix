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

  function renderCommits() {
    const tbody = document.getElementById('commits-tbody');
    tbody.innerHTML = COMMITS.map(c => {
      const utc = new Date(c.timestamp * 1000).toISOString().slice(0, 16).replace('T', ' ') + ' UTC';
      return `
      <tr class="hover:bg-subtle">
        <td class="px-3 py-1.5 font-mono text-code-xs text-ink-muted whitespace-nowrap tabular-nums" title="${esc(utc)}">${esc(getRelativeDate(new Date(c.timestamp * 1000).toISOString()))}</td>
        <td class="px-3 py-1.5 font-mono text-code-xs text-ink"><a href="${esc(c.url)}" target="_blank" rel="noopener noreferrer" class="text-link hover:underline">${esc(c.subject)}</a></td>
      </tr>`;
    }).join('');
  }

  function vendorFontStyle(vendor) {
    const display = String(vendor).toLowerCase();
    if (display === 'platform') return 'font-weight:700;';
    return '';
  }

  function renderRanking(api) {
    document.getElementById('ranking-desc').textContent = api.desc || `There are a total of ${api.totalExtensions} extensions to implement. Ranking is based on current extensions implemented per driver.`;
    hidePopover(true);

    const body = document.getElementById('ranking-body');


    body.innerHTML = `
      <div class="bg-sheet border border-rule rounded-sm overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead class="bg-subtle border-b border-rule">
            <tr>
              <th scope="col" class="hidden md:table-cell px-3 py-2 font-sans text-ui-xs text-ink-muted w-12">#</th>
              <th scope="col" class="hidden sm:table-cell px-3 py-2 font-sans text-ui-xs text-ink-muted">Vendor</th>
              <th scope="col" class="px-3 py-2 font-sans text-ui-xs text-ink-muted w-full">Driver</th>
              <th scope="col" class="px-3 py-2 font-sans text-ui-xs text-ink-muted text-right whitespace-nowrap">Coverage</th>
              <th scope="col" class="hidden lg:table-cell px-3 py-2 font-sans text-ui-xs text-ink-muted text-right">Version</th>
              <th scope="col" class="px-2 py-2 w-8"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-rule">
            ${(() => {
              const mesaDriver = api.drivers.find(d => d.id === 'mesa');
              const rankedDrivers = api.drivers.filter(d => d.id !== 'mesa');
              const rowHtml = (d, rank) => {
                const vStyle = vendorFontStyle(d.vendor);
                return `
                <tr class="mm-rank-row hover:bg-subtle cursor-pointer${rank === null ? ' bg-subtle' : ''}" data-driver="${esc(d.id)}">
                  <td class="hidden md:table-cell px-3 py-1.5 font-mono text-code-xs text-ink-muted tabular-nums">${rank === null ? '' : rank}</td>
                  <td class="hidden sm:table-cell px-3 py-1.5 font-sans text-prose-sm text-ink-muted" style="${vStyle}">${esc(d.vendor)}</td>
                  <td class="px-3 py-1.5 font-mono text-code-sm text-ink font-medium w-full"><span class="inline-block w-2 h-2 rounded-full mr-1.5 align-middle" style="background:${driverColor(d)}"></span>${esc(d.id)}</td>
                  <td class="px-3 py-1.5 font-mono text-code-xs text-ink text-right tabular-nums whitespace-nowrap"><span class="text-done-ink font-medium">${esc(d.pct)}</span> <span class="text-ink-muted">(${d.count} / ${api.totalExtensions})</span></td>
                  <td class="hidden lg:table-cell px-3 py-1.5 font-mono text-code-xs text-ink text-right tabular-nums">${esc(d.version)}</td>
                  <td class="px-2 py-1.5 text-ink-muted text-right"><span class="material-symbols-outlined text-[16px] align-middle" aria-hidden="true">expand_more</span></td>
                </tr>`;
              };
              // mesa is pinned at the top without a rank number; the rest keep the server-computed rank (ties share it).
              return (mesaDriver ? rowHtml(mesaDriver, null) : '') + rankedDrivers.map(d => rowHtml(d, d.rank)).join('');
            })()}
          </tbody>
        </table>
      </div>`;
  }
