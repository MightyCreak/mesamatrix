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

  // Persist filters across reloads and navigation between pages.
  const FILTERS_KEY = 'mesamatrix-filters';
  const REMEMBER_KEY = 'mesamatrix-remember-filters';
  let rememberFilters = false;
  try { rememberFilters = localStorage.getItem(REMEMBER_KEY) === '1'; } catch (e) { /* default off */ }
  function clearFilterStorage() {
    try {
      localStorage.removeItem(FILTERS_KEY);
      Object.keys(localStorage).filter(k => k.startsWith('mesamatrix-drivers-')).forEach(k => localStorage.removeItem(k));
    } catch (e) { /* ignore */ }
  }
  (function loadFilters() {
    if (!rememberFilters) { clearFilterStorage(); return; }
    try {
      const raw = localStorage.getItem(FILTERS_KEY);
      if (!raw) return;
      const f = JSON.parse(raw);
      if (f && typeof f === 'object') {
        if (typeof f.api === 'string' && API_DATA[f.api]) state.api = f.api;
        if (typeof f.versionGroup === 'string' && API_DATA[state.api].groups.some(g => g.id === f.versionGroup)) state.versionGroup = f.versionGroup;
        if (typeof f.status === 'string') state.status = f.status;
        if (typeof f.search === 'string') state.search = f.search;
      }
    } catch (e) { /* ignore corrupt storage */ }
  })();
  function saveFilters() {
    try {
      if (!rememberFilters) { clearFilterStorage(); return; }
      localStorage.setItem(FILTERS_KEY, JSON.stringify({
        api: state.api,
        versionGroup: state.versionGroup,
        status: state.status,
        search: state.search,
      }));
    } catch (e) { /* storage full or blocked */ }
  }

  function driverStorageKey(apiId) {
    return 'mesamatrix-drivers-' + apiId;
  }

  function getSelectedDrivers(api) {
    if (state.selectedDrivers === null) {
      // Load from localStorage, or default to all drivers.
      let stored = null;
      if (rememberFilters) {
        try { stored = localStorage.getItem(driverStorageKey(state.api)); } catch (e) { /* storage blocked */ }
      }
      if (stored !== null) {
        try {
          const parsed = JSON.parse(stored);
          if (Array.isArray(parsed) && parsed.length > 0) {
            // Keep only drivers that still exist in this API.
            const valid = parsed.filter(id => api.drivers.some(d => d.id === id));
            if (valid.length > 0) {
              state.selectedDrivers = valid;
              return valid;
            }
          }
        } catch (e) { /* ignore */ }
      }
      // Default: all drivers.
      state.selectedDrivers = api.drivers.map(d => d.id);
    }
    return state.selectedDrivers;
  }

  function saveSelectedDrivers(api) {
    if (!rememberFilters) { clearFilterStorage(); return; }
    try { localStorage.setItem(driverStorageKey(state.api), JSON.stringify(getSelectedDrivers(api))); } catch (e) { /* storage blocked */ }
  }
