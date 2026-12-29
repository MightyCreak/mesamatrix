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

// Escape untrusted text before injecting into innerHTML.
function esc(s) {
  return String(s == null ? '' : s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

  // Driver accent = its vendor's color (same map as the filter bar and vendor headers).
  function driverColor(d) {
    const key = String((d && d.vendor) || '').toLowerCase().replace(/[\[\]]/g, '');
    return VENDOR_COLOR_MAP[key] || VENDOR_COLOR_MAP['default'];
  }

  // Shared driver ordering: mesa (Platform) first, then hardware vendors,
  // then Software, then Translation (same order as the matrix table).
  function vendorRank(v) {
    const low = String(v).toLowerCase();
    if (low === 'software') return 2;
    if (low === 'translation') return 3;
    return 1;
  }
  function tableOrderComparator(a, b) {
    if (a.id === 'mesa') return -1;
    if (b.id === 'mesa') return 1;
    const ra = vendorRank(a.vendor), rb = vendorRank(b.vendor);
    if (ra !== rb) return ra - rb;
    if (a.vendor !== b.vendor) return a.vendor.localeCompare(b.vendor);
    return a.id.localeCompare(b.id);
  }

  // Bottom-border/text accent per API tab — matches the SVG logo fill color.
  const API_TAB_BORDER = { vulkan: '#EF4444', opengl: '#0EA5E9', gles: '#14B8A6', rusticl: '#F59E0B', other: '#6366F1' };
  function apiBorderColor(apiId) { return API_TAB_BORDER[apiId] || 'var(--c-link)'; }

  const API_LOGOS = {
    vulkan: '<svg viewBox="0 0 24 24" class="inline-block w-5 h-5 align-text-bottom shrink-0" aria-hidden="true"><text x="12" y="17" text-anchor="middle" font-family="monospace" font-weight="700" font-size="16" fill="#EF4444">V</text></svg>',
    opengl: '<svg viewBox="0 0 24 24" class="inline-block w-5 h-5 align-text-bottom shrink-0" aria-hidden="true"><text x="12" y="17" text-anchor="middle" font-family="monospace" font-weight="700" font-size="12" fill="#0EA5E9">GL</text></svg>',
    gles: '<svg viewBox="0 0 32 24" class="inline-block w-7 h-5 align-text-bottom shrink-0" aria-hidden="true"><text x="16" y="17" text-anchor="middle" font-family="monospace" font-weight="700" font-size="11" fill="#14B8A6">GLES</text></svg>',
    other: '<svg viewBox="0 0 30 24" class="inline-block w-7 h-5 align-text-bottom shrink-0" aria-hidden="true"><text x="15" y="17" text-anchor="middle" font-family="monospace" font-weight="700" font-size="12" fill="#6366F1">GL+</text></svg>',
    rusticl: '<svg viewBox="0 0 24 24" class="inline-block w-5 h-5 align-text-bottom shrink-0" aria-hidden="true"><text x="12" y="17" text-anchor="middle" font-family="monospace" font-weight="700" font-size="13" fill="#F59E0B">CL</text></svg>'
  };

  // Mobile breakpoint drives the API dropdown and column sizing.
  const mql = window.matchMedia('(max-width: 767px)');
  let isMobile = mql.matches;

  let state = { api: Object.keys(API_DATA)[0], versionGroup: 'all', status: 'all', search: '', selectedDrivers: null };
  const WIDTH_CACHE = { ext: {}, driver: {} };

  function findDriver(id) {
    return API_DATA[state.api].drivers.find(d => d.id === id) || null;
  }

  const DRIVER_META = {
    mesa:      { hw: 'Mesa core implementation status (Platform, not a GPU driver).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/blob/main/docs/features.txt' },
    radv:      { hw: 'AMD GCN/RDNA GPUs (Vulkan).', doc: 'https://docs.mesa3d.org/drivers/radv.html' },
    radeonsi:  { hw: 'AMD Southern Islands+ (GCN/RDNA) GPUs (OpenGL).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/gallium/drivers/radeonsi' },
    r600:      { hw: 'AMD R600 through Northern Islands GPUs (OpenGL, legacy).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/gallium/drivers/r600' },
    anv:       { hw: 'Intel Gen9+ GPUs (Skylake and newer, Vulkan).', doc: 'https://docs.mesa3d.org/drivers/anv.html' },
    iris:      { hw: 'Intel Gen8+ GPUs (Broadwell and newer, OpenGL).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/gallium/drivers/iris' },
    crocus:    { hw: 'Intel Gen4–Gen7 GPUs (OpenGL).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/gallium/drivers/crocus' },
    hasvk:     { hw: 'Intel Gen7–Gen8 GPUs (Ivy Bridge–Broadwell, Vulkan, legacy).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/intel/vulkan_hasvk' },
    nvc0:      { hw: 'NVIDIA Fermi–Volta GPUs (OpenGL, Nouveau).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/gallium/drivers/nouveau/nvc0' },
    nv50:      { hw: 'NVIDIA Tesla (GeForce 8–200) GPUs (OpenGL, Nouveau).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/gallium/drivers/nouveau/nv50' },
    nvk:       { hw: 'NVIDIA Kepler and newer GPUs (Vulkan, NVK).', doc: 'https://docs.mesa3d.org/drivers/nvk.html' },
    zink:      { hw: 'OpenGL over Vulkan (generic).', doc: 'https://docs.mesa3d.org/drivers/zink.html' },
    llvmpipe:  { hw: 'CPU software rasterizer using LLVM (OpenGL).', doc: 'https://docs.mesa3d.org/drivers/llvmpipe.html' },
    softpipe:  { hw: 'CPU reference software rasterizer (OpenGL).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/gallium/drivers/softpipe' },
    lvp:       { hw: 'CPU software Vulkan implementation (Lavapipe).', doc: 'https://docs.mesa3d.org/drivers/llvmpipe.html' },
    virgl:     { hw: 'Virtio-GPU virtual 3D (OpenGL, QEMU).', doc: 'https://docs.mesa3d.org/drivers/virgl.html' },
    vn:        { hw: 'Virtio-GPU virtual 3D (Vulkan, Venus).', doc: 'https://docs.mesa3d.org/drivers/venus.html' },
    panfrost:  { hw: 'Arm Mali Midgard, Bifrost, Valhall and 5th Gen GPUs (OpenGL/OpenGL ES).', doc: 'https://docs.mesa3d.org/drivers/panfrost.html' },
    panvk:     { hw: 'Arm Mali Bifrost, Valhall and 5th Gen GPUs (Vulkan).', doc: 'https://docs.mesa3d.org/drivers/panfrost.html' },
    v3d:       { hw: 'Broadcom V3D 4.2 / 7.1 GPUs (Raspberry Pi 4/5, OpenGL ES).', doc: 'https://docs.mesa3d.org/drivers/v3d.html' },
    v3dv:      { hw: 'Broadcom V3D 4.2 / 7.1 GPUs (Raspberry Pi 4/5, Vulkan).', doc: 'https://docs.mesa3d.org/drivers/v3d.html' },
    vc4:       { hw: 'Broadcom VideoCore IV GPUs (Raspberry Pi 0–3, OpenGL/OpenGL ES).', doc: 'https://docs.mesa3d.org/drivers/vc4.html' },
    freedreno: { hw: 'Qualcomm Adreno 2xx–6xx GPUs (OpenGL/OpenGL ES).', doc: 'https://docs.mesa3d.org/drivers/freedreno.html' },
    tu:        { hw: 'Qualcomm Adreno 6xx and newer GPUs (Vulkan, Turnip).', doc: 'https://docs.mesa3d.org/drivers/freedreno.html' },
    lima:      { hw: 'Arm Mali 400/450 (Utgard) GPUs (OpenGL/OpenGL ES).', doc: 'https://docs.mesa3d.org/drivers/lima.html' },
    asahi:     { hw: 'Apple Silicon AGX GPUs (OpenGL).', doc: 'https://docs.mesa3d.org/drivers/asahi.html' },
    hk:        { hw: 'Apple Silicon AGX GPUs (Vulkan, Honeykrisp).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/asahi/vulkan' },
    d3d12:     { hw: 'OpenGL over Microsoft D3D12.', doc: 'https://docs.mesa3d.org/drivers/d3d12.html' },
    dzn:       { hw: 'Vulkan over Microsoft D3D12 (Dozen).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/microsoft/vulkan' },
    etnaviv:   { hw: 'Vivante GC-series GPUs (OpenGL/OpenGL ES).', doc: 'https://gitlab.freedesktop.org/mesa/mesa/-/tree/main/src/gallium/drivers/etnaviv' },
    pvr:       { hw: 'Imagination PowerVR Rogue GPUs (Vulkan).', doc: 'https://docs.mesa3d.org/drivers/powervr.html' },
    kk:        { hw: 'Apple Silicon GPUs via Metal (Vulkan, KosmicKrisp, macOS).', doc: 'https://docs.mesa3d.org/drivers/kosmickrisp.html' },
  };

  function driverMeta(d) {
    return DRIVER_META[d.id] || { hw: '', doc: 'https://docs.mesa3d.org/systems.html' };
  }

  function cellStatusText(cls) {
    if (cls === 'isDone') return 'Done';
    if (cls === 'isInProgress') return 'In progress';
    if (cls === 'isNotStarted') return 'Not started';
    return '';
  }

  function cellHintHTML(hint, driverId, dateStr, statusCls) {
    const status = cellStatusText(statusCls || '');
    // A timestamp stored in data-date/data-timestamp is turned into a date so
    // the popover can show dates that are faded out in the table itself.
    let displayDate = dateStr;
    if (/^\d{9,}$/.test(displayDate)) {
      const d = new Date(Number(displayDate) * 1000);
      displayDate = d.getUTCFullYear() + '-' +
        String(d.getUTCMonth() + 1).padStart(2, '0') + '-' +
        String(d.getUTCDate()).padStart(2, '0');
    }
    let html = `<div class="text-ink font-medium">${esc(driverId)}${status ? ' &middot; ' + status : ''}</div>`;
    // Always show the date here, even when the table fades it out by age.
    if (displayDate) {
      html += `<div class="text-ink-muted tabular-nums">${esc(displayDate)}</div>`;
    }
    if (hint) {
      html += `<div class="text-ink break-words">${esc(hint)}</div>`;
    }
    return html;
  }

  const VENDOR_COLOR_MAP = {
    'amd': '#f7b5b2', 'apple': '#a2a2a2', 'arm': '#7acde8', 'broadcom': '#ff8e8e',
    'intel': '#b9cee4', 'nvidia': '#d5f796', 'powervr': '#c48dd1', 'qualcomm': '#c7dce8',
    'software': '#d3d7cf', 'translation': '#ffd6fc', 'vivante': '#a6d87a', 'default': '#d3d7cf'
  };

  // Extension name HTML (links preserved). Name parts are pre-cleaned in PHP.
  function extNameHtml(ext) {
    const parts = ext.nameParts || [{ text: ext.name, href: null }];
    return parts.map(p => p.href
      ? `<a href="${esc(p.href)}" target="_blank" rel="noopener noreferrer" class="text-link hover:underline">${esc(p.text)}</a>`
      : esc(p.text)).join('');
  }
