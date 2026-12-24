<x-layouts.app title="Incidents" page="incidents" :data="$data" :scripts="['incidents']" content-class="inc-page">
        <div class="page-head">
          <div class="page-head__title">
            <div class="page-head__eyebrow">Operations</div>
            <h1>Incidents</h1>
            <p>Every blip, slowdown and outage across your monitors — with the full story of what happened.</p>
          </div>
        </div>
        <div class="kpi-grid kpi-grid--3" id="incStats" aria-label="Incident summary"></div>
        <div class="filter-row" id="incFilters" role="group" aria-label="Filter incidents" style="margin-bottom:18px"></div>
        <div id="incList"></div>
</x-layouts.app>
