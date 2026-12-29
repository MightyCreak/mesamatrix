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

  // --- Popover: floating panel driven by cell hints and driver data ---
  const popover = document.createElement('div');
  popover.id = 'mm-popover';
  popover.className = 'fixed z-50 max-w-[320px] bg-sheet border border-rule-strong rounded-sm shadow-lg p-2.5 flex flex-col gap-1.5 font-mono text-code-xs leading-5 whitespace-normal break-words';
  popover.style.display = 'none';
  popover.setAttribute('role', 'tooltip');
  document.body.appendChild(popover);
  let popoverAnchor = null;
  let popoverPinned = false;

  function positionPopover() {
    if (!popoverAnchor) return;
    const r = popoverAnchor.getBoundingClientRect();
    const pw = popover.offsetWidth;
    const ph = popover.offsetHeight;
    let left = Math.round(r.left + r.width / 2 - pw / 2);
    let top = Math.round(r.bottom + 6);
    left = Math.max(8, Math.min(left, window.innerWidth - pw - 8));
    if (top + ph > window.innerHeight - 8) top = Math.max(8, Math.round(r.top - ph - 6));
    popover.style.left = left + 'px';
    popover.style.top = top + 'px';
  }

  function showPopover(anchor, html, pinned) {
    popoverAnchor = anchor;
    popoverPinned = !!pinned;
    popover.innerHTML = html;
    popover.style.display = 'flex';
    positionPopover();
  }

  function hidePopover(force) {
    if (popoverPinned && !force) return;
    popoverPinned = false;
    popoverAnchor = null;
    popover.style.display = 'none';
    document.querySelectorAll('.cell-selected').forEach(el => el.classList.remove('cell-selected'));
  }

  function refreshPopoverPos() {
    if (!popoverAnchor) return;
    if (!popoverAnchor.isConnected) { hidePopover(true); return; }
    positionPopover();
  }
  window.addEventListener('scroll', refreshPopoverPos, true);
  window.addEventListener('resize', refreshPopoverPos);
