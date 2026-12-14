{* PS 8.x legacy ModuleAdminController templates are already rendered inside the admin layout.
   Do NOT extend layouts/layout.tpl here. *}

<div class="panel">
  <h3><i class="material-icons">delete</i> {l s='Order Cleanup Tool' mod='ordercleanuptool'}</h3>

  {if isset($errors) && $errors|count}
    <div class="alert alert-danger">
      <ul>
        {foreach $errors as $e}<li>{$e|escape:'html':'UTF-8'}</li>{/foreach}
      </ul>
    </div>
  {/if}

  {if isset($result) && $result}
    <div class="alert alert-info">
      {if $result.mode == 'dry'}
        <strong>{l s='Dry run:' mod='ordercleanuptool'}</strong>
        {l s='Matched orders:' mod='ordercleanuptool'} {$result.count|intval}
        {if isset($result.ids_preview) && $result.ids_preview|count}
          <br><small>{l s='Preview (first 20 ids):' mod='ordercleanuptool'}</small> {$result.ids_preview|@implode:', '}
        {/if}
      {else}
        <strong>{l s='Delete run completed.' mod='ordercleanuptool'}</strong><br>
        {l s='Matched:' mod='ordercleanuptool'} {$result.count|intval} —
        {l s='Deleted:' mod='ordercleanuptool'} {$result.deleted|intval} —
        {l s='Failed:' mod='ordercleanuptool'} {$result.failed|intval}
      {/if}
    </div>
  {/if}

  <form method="post" action="{$currentIndex|escape:'html':'UTF-8'}&token={$token|escape:'html':'UTF-8'}">
    <div class="form-group">
      <label>{l s='Date from (YYYY-MM-DD)' mod='ordercleanuptool'}</label>
      <input type="text" name="date_from" value="{$date_from|escape:'html':'UTF-8'}" class="form-control" placeholder="2026-01-01">
    </div>

    <div class="form-group">
      <label>{l s='Date to (YYYY-MM-DD)' mod='ordercleanuptool'}</label>
      <input type="text" name="date_to" value="{$date_to|escape:'html':'UTF-8'}" class="form-control" placeholder="2026-02-11">
    </div>

    <div class="form-group">
      <label>{l s='Order states (optional)' mod='ordercleanuptool'}</label>
      <select name="states[]" class="form-control" multiple size="10">
        {foreach $states as $st}
          <option value="{$st.id_order_state|intval}" {if is_array($selected_states) && in_array($st.id_order_state, $selected_states)}selected{/if}>
            {$st.name|escape:'html':'UTF-8'}
          </option>
        {/foreach}
      </select>
      <small class="text-muted">{l s='If empty, all states are included.' mod='ordercleanuptool'}</small>
    </div>

    <div class="form-group">
      <label>
        <input type="checkbox" name="dry_run" value="1" {if $dry_run}checked{/if}>
        {l s='Dry run (do not delete, only count)' mod='ordercleanuptool'}
      </label>
    </div>

    <div class="alert alert-warning">
      <strong>{l s='Safety:' mod='ordercleanuptool'}</strong>
      {l s='Deletion is limited to 2000 orders per run. Narrow your filters if you hit the limit.' mod='ordercleanuptool'}
    </div>

    <button type="submit" name="submitOrderCleanup" class="btn btn-primary">
      {l s='Run' mod='ordercleanuptool'}
    </button>
  </form>
</div>

{if isset($ms_promo)}{$ms_promo nofilter}{/if}
