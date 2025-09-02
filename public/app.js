/* global $, Intl */
(function () {
  'use strict';

  const coinFmt = new Intl.NumberFormat('en-US');

  function fmtCoins(copper) {
    const g = Math.floor(copper / 10000);
    const s = Math.floor((copper % 10000) / 100);
    const c = Math.floor(copper % 100);
    return (
      `<span class="coin-group">` +
        `<span class="coin"><span class="value">${coinFmt.format(g)}</span><span class="dot gold"></span></span>` +
        `<span class="coin"><span class="value">${s}</span><span class="dot silver"></span></span>` +
        `<span class="coin"><span class="value">${c}</span><span class="dot copper"></span></span>` +
      `</span>`
    );
  }

  function setError(message) {
    $('#errorBox').removeClass('d-none').text(message);
  }

  function clearError() {
    $('#errorBox').addClass('d-none').text('');
  }

  function renderResults(payload) {
    $('#results').removeClass('d-none');

    const item = payload.item;
    $('#itemSummary').html(`
      <div class="item-identity item-quality-${item.qualityName}">
        <div class="item-name">${item.name} <small class="muted">Level ${item.itemLevel}</small></div>
        <div class="item-sub">Class: ${item.className} (${item.class}) / Subclass: ${item.subclassName} (${item.subclass})</div>
        <div class="item-sub">Quality: ${item.qualityName} (${item.quality})</div>
        <div class="item-sub">Vendor sell price: <span class="price">${fmtCoins(item.sellPriceCopper)}</span></div>
      </div>
    `);

    const inputs = payload.inputs;
    $('#inputsUsed').html(`
      <table class="table mb-0">
        <tbody>
          <tr><th>Category</th><td>${inputs.category}</td></tr>
          <tr><th>Floor center</th><td class="price">${fmtCoins(inputs.floorCenterCopper)}</td></tr>
          <tr><th>Base center used</th><td class="price">${fmtCoins(inputs.baseCenterCopper)}</td></tr>
          <tr><th>Quality multiplier</th><td>${inputs.qualityMultiplier}</td></tr>
          <tr><th>Category multiplier</th><td>${inputs.categoryMultiplier}</td></tr>
          <tr><th>Item level multiplier</th><td>${inputs.itemLevelMultiplier}</td></tr>
        </tbody>
      </table>
    `);

    const out = payload.output;
    $('#computedPrices').html(`
      <table class="table mb-0">
        <tbody>
          <tr><th>Buyout min</th><td class="price kpi">${fmtCoins(out.buyout.minCopper)}</td></tr>
          <tr><th>Buyout max</th><td class="price kpi">${fmtCoins(out.buyout.maxCopper)}</td></tr>
          <tr><th>Safe min</th><td class="price">${fmtCoins(out.buyout.safeMinCopper)}</td></tr>
          <tr><th>Safe max</th><td class="price">${fmtCoins(out.buyout.safeMaxCopper)}</td></tr>
          <tr><th>Median</th><td class="price">${fmtCoins(out.buyout.medianCopper)}</td></tr>
        </tbody>
      </table>
    `);

    $('#modelIt').html(`
      <div class="row g-3">
        <div class="col-sm-3">
          <label class="form-label">Category multiplier</label>
          <input id="miCat" class="form-control" type="number" step="0.01" value="${inputs.categoryMultiplier}">
        </div>
        <div class="col-sm-3">
          <label class="form-label">Quality multiplier</label>
          <input id="miQual" class="form-control" type="number" step="0.01" value="${inputs.qualityMultiplier}">
        </div>
        <div class="col-sm-3">
          <label class="form-label">Item level multiplier</label>
          <input id="miIlvl" class="form-control" type="number" step="0.0001" value="${inputs.itemLevelMultiplier}">
        </div>
        <div class="col-sm-3">
          <label class="form-label">Floor center (copper)</label>
          <input id="miFloor" class="form-control" type="number" step="1" value="${inputs.floorCenterCopper}">
        </div>
        <div class="col-sm-3">
          <label class="form-label">Stack count</label>
          <input id="miStack" class="form-control" type="number" min="1" value="${payload.stackCount}">
        </div>
        <div class="col-12">
          <button id="miRecalc" class="btn btn-secondary">Recalculate</button>
        </div>
        <div class="col-12">
          <div id="miOutput"></div>
        </div>
      </div>
    `);

    $('#miRecalc').on('click', function () {
      const cat = parseFloat($('#miCat').val());
      const qual = parseFloat($('#miQual').val());
      const ilvlMult = parseFloat($('#miIlvl').val());
      const floorCenter = parseInt($('#miFloor').val(), 10) || 0;
      const stack = Math.max(1, parseInt($('#miStack').val(), 10) || 1);

      const sell = item.sellPriceCopper;
      const baseCenter = Math.max(sell, floorCenter);
      const priceCenter = Math.max(Math.floor(baseCenter * qual * cat * (item.itemLevel > 0 && ilvlMult > 0 ? item.itemLevel * ilvlMult : 1)), sell);

      // Heuristic safe band around priceCenter
      const buyoutSafeMin = Math.max(Math.floor(priceCenter * 0.80), sell);
      const buyoutMedian = Math.max(priceCenter, sell);
      const buyoutSafeMax = Math.max(Math.floor(priceCenter * 1.20), sell);

      // Full min/max using centering and variance bands
      const baseMin = Math.floor((sell < floorCenter ? floorCenter : sell) * 0.75);
      const baseMax = Math.floor((sell < floorCenter ? floorCenter : sell) * 1.25);
      let priceMin = Math.floor(baseMin * qual * cat);
      let priceMax = Math.floor(baseMax * qual * cat);
      if (item.itemLevel > 0 && ilvlMult > 0) {
        const f = item.itemLevel * ilvlMult;
        priceMin = Math.floor(priceMin * f);
        priceMax = Math.floor(priceMax * f);
      }
      priceMin = Math.max(priceMin, sell);
      priceMax = Math.max(priceMax, sell);
      let buyMin = Math.floor(priceMin * 0.70);
      let buyMax = Math.floor(priceMax * 1.30);
      if (buyMin < sell) {
        buyMin = sell;
        const altMax = Math.floor(sell * 1.25);
        if (altMax < buyMax) buyMax = altMax;
      }

      $('#miOutput').html(`
        <div><strong>Buyout (stack)</strong>: ${fmtCoins(buyMin * stack)} – ${fmtCoins(buyMax * stack)}</div>
        <div><strong>Safe</strong>: ${fmtCoins(buyoutSafeMin * stack)} – ${fmtCoins(buyoutSafeMax * stack)} | Median: ${fmtCoins(buyoutMedian * stack)}</div>
      `);
    });
  }

  $(function () {
    // Force dark theme by default; hide toggle for now
    const rootEl = document.documentElement;
    rootEl.classList.add('theme-dark');

    // Remember active tab between reloads
    (function persistTabs() {
      const TAB_KEY = 'lastTab';
      try {
        const saved = localStorage.getItem(TAB_KEY);
        if (saved) {
          const btn = document.querySelector(`[data-bs-target="${saved}"]`);
          if (btn && window.bootstrap && window.bootstrap.Tab) {
            const tab = new window.bootstrap.Tab(btn);
            tab.show();
          }
        }
      } catch {}
      $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        const target = e.target.getAttribute('data-bs-target');
        try { localStorage.setItem(TAB_KEY, target); } catch {}
      });
    })();
    $('#queryForm').on('submit', async function (e) {
      e.preventDefault();
      clearError();
      const itemId = parseInt($('#itemId').val(), 10);
      const stackCount = Math.max(1, parseInt($('#stackCount').val(), 10) || 1);
      try {
        const res = await fetch(`/api/price?itemId=${itemId}&stackCount=${stackCount}`);
        const text = await res.text();
        if (!res.ok) {
          let msg = `Request failed: ${res.status}`;
          try { const j = JSON.parse(text); if (j && j.error) msg += ` - ${j.error}`; } catch {}
          throw new Error(msg);
        }
        const payload = JSON.parse(text);
        renderResults(payload);
      } catch (err) {
        setError(err.message || String(err));
      }
    });

    $('#reloadConfigBtn').on('click', async function () {
      clearError();
      try {
        const res = await fetch('/api/reload', { method: 'POST' });
        if (!res.ok) throw new Error(`Reload failed: ${res.status}`);
      } catch (err) {
        setError(err.message || String(err));
      }
    });

    let lastResultsHtml = '';
    $('#searchForm').on('submit', async function (e) {
      e.preventDefault();
      clearError();
      const q = $('#searchName').val().toString().trim();
      if (q.length < 2) { setError('Enter at least 2 characters'); return; }
      try {
        $('#searchResults').removeClass('d-none').html('<div class="muted">Searching…</div>');
        const res = await fetch(`/api/search?q=${encodeURIComponent(q)}&limit=25`);
        const text = await res.text();
        if (!res.ok) {
          let msg = `Search failed: ${res.status}`;
          try { const j = JSON.parse(text); if (j && j.error) msg += ` - ${j.error}`; } catch {}
          throw new Error(msg);
        }
        const data = JSON.parse(text);
        const results = data.results || [];
        if (!results.length) { $('#searchResults').html('<div class="muted">No results</div>'); return; }
        const rows = results.map(r => {
          return `<tr data-id="${r.entry}" class="search-row" style="cursor:pointer"><td>${r.entry}</td><td>${r.name}</td><td>${r.Quality}</td><td>${r.ItemLevel}</td></tr>`;
        }).join('');
        lastResultsHtml = `
          <div class="table-responsive">
            <table class="table table-sm">
              <thead><tr><th>ID</th><th>Name</th><th>Q</th><th>iLvl</th></tr></thead>
              <tbody>${rows}</tbody>
            </table>
          </div>
          <div class="muted">Click a row to select</div>
        `;
        $('#searchResults').html(lastResultsHtml);
        $('#showResultsBtn').addClass('d-none');

        $('#searchResults .search-row').on('click', function () {
          const id = parseInt(this.getAttribute('data-id'), 10);
          $('#itemId').val(String(id));
          // Collapse and clear the results list
          $('#searchResults').addClass('d-none').empty();
          $('#showResultsBtn').removeClass('d-none');
          $('#queryForm').trigger('submit');
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      } catch (err) {
        setError(err.message || String(err));
      }
    });

    $('#showResultsBtn').on('click', function () {
      if (lastResultsHtml) {
        $('#searchResults').removeClass('d-none').html(lastResultsHtml);
        $('#showResultsBtn').addClass('d-none');
        // rebind row click events
        $('#searchResults .search-row').on('click', function () {
          const id = parseInt(this.getAttribute('data-id'), 10);
          $('#itemId').val(String(id));
          $('#searchResults').addClass('d-none').empty();
          $('#showResultsBtn').removeClass('d-none');
          $('#queryForm').trigger('submit');
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      }
    });

    // Character inventory
    // In-memory per-page cache for done rows (resets on reload)
    const _doneCache = new Map();
    function loadDoneEntries(charName) {
      const key = (charName || '').toLowerCase();
      return _doneCache.get(key) || new Set();
    }
    function saveDoneEntries(charName, set) {
      const key = (charName || '').toLowerCase();
      _doneCache.set(key, new Set(set));
    }

    function renderInv(items, charName) {
      const rows = items.map((r) => `
        <tr>
          <td>${r.entry}</td>
          <td class="inv-name ${r.class === 12 ? 'inv-quest' : ('inv-quality-' + r.quality)}">${r.name}</td>
          <td class="inv-q">${r.quality}</td>
          <td>${r.itemLevel}</td>
          <td>${r.stackCount}</td>
          <td class="price">${fmtCoins(r.min)}</td>
          <td class="price">${fmtCoins(r.safeMin)}</td>
          <td class="price">${fmtCoins(r.median)}</td>
          <td class="price">${fmtCoins(r.safeMax)}</td>
          <td class="price">${fmtCoins(r.max)}</td>
        </tr>`).join('');
      $('#invTable tbody').html(rows);
      // Apply persisted done states and wire click to persist
      const doneSet = loadDoneEntries(charName || '');
      $('#invTable tbody tr').each(function () {
        const e = $(this).children('td').first().text().trim();
        if (doneSet.has(e)) this.classList.add('row-done');
      });
      $('#invTable tbody tr').on('click', function () {
        const e = $(this).children('td').first().text().trim();
        if (this.classList.toggle('row-done')) {
          doneSet.add(e);
        } else {
          doneSet.delete(e);
        }
        saveDoneEntries(charName || '', doneSet);
      });
      // Wire filters
      const applyFilters = () => {
        const qVal = $('#invFilterQuality').val().toString();
        const nameVal = $('#invFilterName').val().toString().toLowerCase();
        $('#invTable tbody tr').each(function () {
          const $tr = $(this);
          const q = $tr.find('.inv-q').text().trim();
          const nm = $tr.find('.inv-name').text().toLowerCase();
          const okQ = !qVal || qVal === q;
          const okN = !nameVal || nm.includes(nameVal);
          $tr.toggle(okQ && okN);
        });
      };
      $('#invFilterQuality').off('change').on('change', applyFilters);
      $('#invFilterName').off('input').on('input', applyFilters);
      $('#invFilterClear').off('click').on('click', function () {
        $('#invFilterQuality').val('');
        $('#invFilterName').val('');
        applyFilters();
      });
      applyFilters();
      if ($.fn.tablesorter) {
        const $table = $('#invTable');
        if ($table.data('tsInit')) {
          $table.trigger('updateAll');
          // reapply default sort by Name (col 1)
          $table.trigger('sorton', [ [[1,0]] ]);
        } else {
          $table.tablesorter({
            theme: 'bootstrap',
            sortList: [[1,0]],
            headers: {
              5: { sorter: 'digit' },
              6: { sorter: 'digit' },
              7: { sorter: 'digit' },
              8: { sorter: 'digit' },
              9: { sorter: 'digit' }
            }
          });
          $table.data('tsInit', true);
        }
      }
    }

    // Prefill last character name from previous sessions
    (function prefillLastChar() {
      try {
        const last = localStorage.getItem('lastCharName');
        if (last) $('#charName').val(last);
      } catch {}
    })();

    $('#charForm').on('submit', async function (e) {
      e.preventDefault();
      $('#charError').addClass('d-none').text('');
      const name = $('#charName').val().toString().trim();
      if (!name) { $('#charError').removeClass('d-none').text('Enter a character name'); return; }
      try { localStorage.setItem('lastCharName', name); } catch {}
      try {
        const res = await fetch(`/api/character/inventory?name=${encodeURIComponent(name)}`);
        const text = await res.text();
        if (!res.ok) {
          let msg = `Inventory failed: ${res.status}`;
          try { const j = JSON.parse(text); if (j && j.error) msg += ` - ${j.error}`; } catch {}
          throw new Error(msg);
        }
        const data = JSON.parse(text);
        $('#filtersCard, #inventoryCard').removeClass('d-none');
        renderInv(data.items || [], name);
      } catch (err) {
        $('#charError').removeClass('d-none').text(err.message || String(err));
      }
    });

    $('#charRefetchBtn').on('click', function () {
      $('#charForm').trigger('submit');
    });
  });
})();


