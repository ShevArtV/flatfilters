{if $value != '0'}
    <div class="form-check col-auto">
        <input class="form-check-input" type="checkbox" data-ff-filter="{$key}" name="{$key}[]" value="{$valueHtml}" id="{$key}-{$idx}" {$selected ? 'checked' : ''}>
        <label class="form-check-label" for="{$key}-{$idx}">
            {$valueHtml}
        </label>
    </div>
{/if}