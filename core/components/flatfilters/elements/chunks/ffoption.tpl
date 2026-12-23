{if $value != '0'}
    {switch $key}
    {case 'parent'}
    {set $caption = ($value | resource: 'pagetitle' | escape)}
    {case 'vendor'}
    {set $caption = ($value | vendor: 'name' | escape)}
    {default}
    {set $caption = $valueHtml}
    {/switch}
    <option value="{$valueHtml}" {$selected ? 'selected' : ''}>{$caption}</option>
{/if}