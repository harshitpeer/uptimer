<x-layouts.app title="Overview" page="overview" :data="$data" source="app/overview" :scripts="$update ? ['dashboard', 'update'] : ['dashboard']">
        <div class="page-head">
          <div class="page-head__title">
            <div class="page-head__eyebrow" id="todayLabel"></div>
            <h1 id="greeting">Overview</h1>
            <p>Here’s what’s happening across your stack right now.</p>
          </div>
          <div class="page-head__tools">
            <div class="segmented" id="rangeControl" role="group" aria-label="Time range">
              <button type="button" data-range="24h" aria-pressed="false">24h</button>
              <button type="button" data-range="7d" aria-pressed="false">7d</button>
              <button type="button" data-range="30d" aria-pressed="false">30d</button>
              <button type="button" data-range="90d" aria-pressed="false">90d</button>
            </div>
          </div>
        </div>

        <x-update-notice :update="$update" dismissible />
        <div id="dashBanner"></div>

        <!-- KPI row -->
        <div class="kpi-grid" id="kpiGrid" aria-label="Key metrics"></div>

        <!-- Chart + slowest monitors -->
        <div class="grid-12">
          <section class="card chart-card span-8" aria-labelledby="respTitle">
            <div class="card__head">
              <div>
                <h2 class="card__title" id="respTitle">Response time</h2>
                <p class="card__sub" id="respSub">Average across all active monitors</p>
              </div>
              <div class="card__head-tools">
                <button class="text-toggle" type="button" id="respToggle" aria-pressed="false">Table view</button>
              </div>
            </div>
            <div class="card__body">
              <div class="card__stat" id="respStat"></div>
              <div id="respChart"></div>
              <div class="chart-table" id="respTable" hidden></div>
            </div>
          </section>

          <section class="card bars-card span-4" aria-labelledby="slowestTitle">
            <div class="card__head">
              <div>
                <h2 class="card__title" id="slowestTitle">Slowest monitors</h2>
                <p class="card__sub" id="slowestSub">Average response time</p>
              </div>
            </div>
            <div class="card__body">
              <div id="slowestBars"></div>
            </div>
          </section>
        </div>

        <!-- Monitors -->
        <section class="card monitors-card" id="monitors" aria-labelledby="monitorsTitle">
          <div class="monitors-head">
            <div class="monitors-head__title">
              <h2 id="monitorsTitle">Monitors</h2>
              <span class="count-badge" id="monitorCount">0</span>
            </div>
            <div class="monitors-head__tools">
              <select class="select list-group" id="groupFilter" aria-label="Filter monitors by group" data-allow-refresh hidden></select>
              <label class="list-search">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <span class="sr-only">Search monitors</span>
                <input type="search" id="monitorSearch" placeholder="Filter by name or URL…" autocomplete="off">
              </label>
            </div>
          </div>
          <div class="filter-row" id="statusFilters" role="group" aria-label="Filter monitors by status"></div>
          <div class="monitor-table-head" aria-hidden="true">
            <span>Monitor</span>
            <span>Status</span>
            <span id="uptimeColLabel">Uptime · last 90 days</span>
            <span style="text-align:right">Avg response</span>
            <span></span>
          </div>
          <div id="monitorList"></div>
          <div class="monitors-foot" id="monitorsFoot"></div>
        </section>

        <!-- Recent incidents + certificates -->
        <div class="grid-12">
          <section class="card span-7" aria-labelledby="recentIncTitle">
            <div class="card__head">
              <div>
                <h2 class="card__title" id="recentIncTitle">Recent incidents</h2>
                <p class="card__sub">Latest activity across your monitors</p>
              </div>
              <a class="card__link" href="{{ route('incidents') }}">View all
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
              </a>
            </div>
            <div class="card__body" id="recentIncidents" style="padding-top:14px"></div>
          </section>

          <section class="card span-5" aria-labelledby="certsTitle">
            <div class="card__head">
              <div>
                <h2 class="card__title" id="certsTitle">SSL certificates</h2>
                <p class="card__sub">Soonest to expire first</p>
              </div>
            </div>
            <div class="card__body" id="certList" style="padding-top:14px"></div>
          </section>
        </div>
</x-layouts.app>
