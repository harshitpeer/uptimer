<x-layouts.app title="Integrations" page="integrations" :data="$data" :live="false" :scripts="['integrations']">
        <div class="page-head">
          <div class="page-head__title">
            <div class="page-head__eyebrow">Workspace</div>
            <h1>Integrations</h1>
            <p>Choose where alerts go when something breaks.</p>
          </div>
        </div>

        <div class="filter-row" id="intFilters" role="group" aria-label="Filter integrations" style="padding:0;margin-bottom:14px"></div>
        <div class="int-grid" id="intGrid"></div>

        <div class="grid-12">
          <section class="card span-7" aria-labelledby="policyTitle">
            <div class="card__head">
              <div>
                <h2 class="card__title" id="policyTitle">Escalation policy</h2>
                <p class="card__sub">What happens while an outage goes unacknowledged</p>
              </div>
              <button class="btn btn-outline btn-sm" type="button" id="policyEdit">Edit policy</button>
            </div>
            <div class="card__body" id="policyList" style="padding-top:16px"></div>
          </section>

          <section class="card span-5" aria-labelledby="rulesTitle">
            <div class="card__head">
              <div>
                <h2 class="card__title" id="rulesTitle">Alert rules</h2>
                <p class="card__sub">When a check turns into an alert</p>
              </div>
            </div>
            <div class="card__body" id="rulesList" style="padding-top:16px"></div>
          </section>
        </div>

        <x-slot:dialogs>
          <dialog class="modal" id="intDialog" aria-labelledby="intTitle">
            <form class="modal__form" id="intForm" novalidate>
              <div class="modal__head">
                <div><h2 class="modal__title" id="intTitle"></h2><p class="modal__sub" id="intHelp"></p></div>
                <button class="icon-btn" type="button" data-close-dialog aria-label="Close dialog"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="M18 6 6 18"/></svg></button>
              </div>
              <div class="modal__body">
                <div id="intFields" class="dialog-fields"></div>
                <p class="form-error" id="intError" role="alert" hidden></p>
              </div>
              <div class="modal__foot">
                <button class="btn btn-danger-ghost" type="button" id="intRemove" style="margin-right:auto">Disconnect</button>
                <button class="btn btn-outline" type="button" id="intTest">Send test</button>
                <button class="btn btn-dark" type="submit" id="intSave"><span class="btn-label">Connect</span></button>
              </div>
            </form>
          </dialog>

          <dialog class="modal" id="policyDialog" aria-labelledby="policyDialogTitle">
            <form class="modal__form" id="policyForm" novalidate>
              <div class="modal__head">
                <div><h2 class="modal__title" id="policyDialogTitle">Escalation policy</h2><p class="modal__sub">Each step runs only if nobody has acknowledged the outage by then.</p></div>
                <button class="icon-btn" type="button" data-close-dialog aria-label="Close dialog"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="M18 6 6 18"/></svg></button>
              </div>
              <div class="modal__body">
                <div id="policySteps" class="dialog-fields"></div>
                <button class="btn btn-outline btn-sm" type="button" id="policyAdd">Add a step</button>
              </div>
              <div class="modal__foot">
                <button class="btn btn-ghost" type="button" data-close-dialog>Cancel</button>
                <button class="btn btn-dark" type="submit" id="policySave"><span class="btn-label">Save policy</span></button>
              </div>
            </form>
          </dialog>
        </x-slot:dialogs>
</x-layouts.app>
