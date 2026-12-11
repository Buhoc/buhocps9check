{*
 * Buhoc PrestaShop 9 Compatibility Checker
 *
 * @author    Buhoc <https://www.buhoc.com>
 * @copyright Buhoc
 * @license   MIT
 *}
<div class="buhoc-admin bpc">
  <header class="bs-header"><img src="{$bpc.logo|escape:'htmlall':'UTF-8'}" alt="Buhoc"><div><span class="bs-eyebrow">{l s='BUHOC · MIGRATION' mod='buhocps9check'} · v{$bpc.version|escape:'htmlall':'UTF-8'}</span><h1>{l s='PrestaShop 9 compatibility' mod='buhocps9check'}</h1></div><span class="bs-shop">{$bpc.shop|escape:'htmlall':'UTF-8'}</span></header>

  <form method="post" action="{$bpc.action|escape:'htmlall':'UTF-8'}" class="bpc-card bpc-intro" id="bpc-form">
    <div>
      <h2>{l s='What will break when you move to PrestaShop 9?' mod='buhocps9check'}</h2>
      <p>{l s='The analysis reads the code of every module, your theme, your overrides and the server. It changes nothing in the shop. On shops with many modules it can take a minute.' mod='buhocps9check'}</p>
    </div>
    <div class="bpc-buttons">
      <button type="submit" name="submitBuhocps9checkScan" value="1" class="btn btn-primary bpc-scan" data-busy="{l s='Analysing…' mod='buhocps9check'}">{if $bpc.report}{l s='Analyse again' mod='buhocps9check'}{else}{l s='Analyse my shop' mod='buhocps9check'}{/if}</button>
      {if $bpc.report}
        <button type="submit" name="submitBuhocps9checkXlsx" value="1" class="btn btn-default" title="{l s='Installed modules with problems: module, version, result and note. Ready to send to your client.' mod='buhocps9check'}">{l s='Excel: modules with problems' mod='buhocps9check'}</button>
        <button type="submit" name="submitBuhocps9checkCsv" value="1" class="btn btn-default" title="{l s='Every module in one row, with all its problems and where they are.' mod='buhocps9check'}">{l s='Full CSV' mod='buhocps9check'}</button>
      {/if}
    </div>
  </form>

  {if $bpc.mcp}
    <div class="bpc-card bpc-mcp">
      <h2>{l s='Ask Claude what will break' mod='buhocps9check'}</h2>
      <p>{l s='This module adds two tools to PrestaShop MCP Server, the official PrestaShop module that connects AI assistants such as Claude to your shop. Ask your assistant «What will break if I migrate to PrestaShop 9?» or use the «Plan my migration to PrestaShop 9» prompt.' mod='buhocps9check'}</p>
      <p class="bpc-muted">{if $bpc.mcp_installed}{l s='PrestaShop MCP Server is installed: the tools are available. If your assistant does not see them, run the tool discovery in its configuration.' mod='buhocps9check'}{else}{l s='PrestaShop MCP Server is not installed. It is available in the PrestaShop Marketplace for PrestaShop 8.2 and later.' mod='buhocps9check'}{/if}</p>
    </div>
  {/if}

  {if $bpc.report}
    {assign var=r value=$bpc.report}
    <div class="bpc-tabs" role="tablist">
      <button type="button" class="bpc-tab{if $bpc.tab == 'report'} active{/if}" data-bpc-tab="report">{l s='Technical report' mod='buhocps9check'}</button>
      <button type="button" class="bpc-tab{if $bpc.tab == 'note'} active{/if}" data-bpc-tab="note">{l s='Note for the client' mod='buhocps9check'}</button>
    </div>

    <div class="bpc-pane" data-bpc-pane="report"{if $bpc.tab == 'note'} hidden{/if}>
    <div class="bpc-summary">
      <div class="bpc-stat bpc-blocker"><strong>{$r.blockers|intval}</strong><span>{l s='Blocking problems' mod='buhocps9check'}</span></div>
      <div class="bpc-stat bpc-warning"><strong>{$r.counts.review|intval}</strong><span>{l s='Modules to review' mod='buhocps9check'}</span></div>
      <div class="bpc-stat bpc-retired"><strong>{$r.counts.retired|intval}</strong><span>{l s='Native modules not in PrestaShop 9' mod='buhocps9check'}</span></div>
      <div class="bpc-stat bpc-ok"><strong>{$r.ok_modules|intval}</strong><span>{l s='Modules without problems' mod='buhocps9check'}</span></div>
    </div>
    <p class="bpc-muted">{l s='Counts cover installed modules. Analysis of %1$s. Data: %2$s.' sprintf=[$r.date, $r.source] mod='buhocps9check'}</p>

    <div class="bpc-cols">
      <div class="bpc-card">
        <h2>{l s='Server and shop' mod='buhocps9check'}</h2>
        <table class="table bpc-table">
          <tbody>
            {foreach $r.env as $row}
              <tr>
                <th>{$row.label|escape:'htmlall':'UTF-8'}</th>
                <td><span class="bpc-dot bpc-dot-{$row.status|escape:'htmlall':'UTF-8'}"></span>{$row.value|escape:'htmlall':'UTF-8'}{if $row.note}<small>{$row.note|escape:'htmlall':'UTF-8'}</small>{/if}</td>
              </tr>
            {/foreach}
          </tbody>
        </table>
      </div>

      <div class="bpc-card">
        <h2>{l s='Theme' mod='buhocps9check'}</h2>
        <p><span class="bpc-badge bpc-badge-{$r.theme.status|escape:'htmlall':'UTF-8'}">{$r.theme.name|escape:'htmlall':'UTF-8'}</span></p>
        <p>{$r.theme.message|escape:'htmlall':'UTF-8'}</p>

        <h2 class="bpc-sub">{l s='Overrides' mod='buhocps9check'}</h2>
        {if $r.overrides}
          <ul class="bpc-list">
            {foreach $r.overrides as $override}
              <li><span class="bpc-badge bpc-badge-{$override.severity|escape:'htmlall':'UTF-8'}">{$override.class|escape:'htmlall':'UTF-8'}</span> {$override.message|escape:'htmlall':'UTF-8'}<code>{$override.file|escape:'htmlall':'UTF-8'}</code></li>
            {/foreach}
          </ul>
        {else}
          <p>{l s='No overrides: nothing to move.' mod='buhocps9check'}</p>
        {/if}
      </div>
    </div>

    <div class="bpc-card">
      <h2>{l s='Modules' mod='buhocps9check'}</h2>
      <div class="bpc-filters" role="group">
        <button type="button" class="btn btn-default active" data-bpc-filter="problems">{l s='With problems' mod='buhocps9check'}</button>
        <button type="button" class="btn btn-default" data-bpc-filter="installed">{l s='Installed' mod='buhocps9check'}</button>
        <button type="button" class="btn btn-default" data-bpc-filter="all">{l s='All, including not installed' mod='buhocps9check'}</button>
      </div>
      <table class="table bpc-table bpc-modules">
        <thead><tr><th>{l s='Module' mod='buhocps9check'}</th><th>{l s='Version' mod='buhocps9check'}</th><th>{l s='Result' mod='buhocps9check'}</th><th>{l s='Details' mod='buhocps9check'}</th></tr></thead>
        <tbody>
          {foreach $r.modules as $module}
            <tr data-installed="{if $module.installed}1{else}0{/if}" data-problem="{if $module.status == 'blocked' || $module.status == 'review' || $module.status == 'retired'}1{else}0{/if}">
              <td><strong>{$module.display_name|escape:'htmlall':'UTF-8'}</strong><br><code>{$module.name|escape:'htmlall':'UTF-8'}</code>{if $module.author} · {$module.author|escape:'htmlall':'UTF-8'}{/if}
                {if !$module.installed}<br><span class="bpc-tag">{l s='Not installed' mod='buhocps9check'}</span>{elseif !$module.active}<br><span class="bpc-tag">{l s='Disabled' mod='buhocps9check'}</span>{/if}
                {if $module.theme_module}<span class="bpc-tag">{l s='Theme module' mod='buhocps9check'}</span>{/if}
                {if $module.free_module}<span class="bpc-tag">{l s='Official free module' mod='buhocps9check'}</span>{/if}
              </td>
              <td>{$module.version|escape:'htmlall':'UTF-8'}</td>
              <td><span class="bpc-status bpc-status-{$module.status|escape:'htmlall':'UTF-8'}">{$module.status_label|escape:'htmlall':'UTF-8'}</span>{if $module.note}<small class="bpc-note">{$module.note|escape:'htmlall':'UTF-8'}</small>{/if}</td>
              <td>
                {if $module.issues}
                  <ul class="bpc-issues">
                    {foreach $module.issues as $issue}
                      <li class="bpc-sev-{$issue.severity|escape:'htmlall':'UTF-8'}">
                        {$issue.message|escape:'htmlall':'UTF-8'}{if $issue.count > 1} <span class="bpc-tag">×{$issue.count|intval}</span>{/if}
                        {if $issue.where}<details><summary>{l s='Where' mod='buhocps9check'}</summary><code>{foreach $issue.where as $where}{$where|escape:'htmlall':'UTF-8'}<br>{/foreach}</code></details>{/if}
                      </li>
                    {/foreach}
                  </ul>
                {elseif $module.status == 'retired'}
                  {l s='PrestaShop 9 no longer ships this native module. Look for an alternative if you use it.' mod='buhocps9check'}
                {elseif $module.status == 'native'}
                  {l s='PrestaShop 9 installs its own version.' mod='buhocps9check'}
                {elseif $module.status == 'ready'}
                  {l s='Declares compatibility with PrestaShop 9 and no problems were found in its code.' mod='buhocps9check'}
                {elseif $module.status == 'probable'}
                  {l s='No problems found in its code. Test it in a copy of the shop.' mod='buhocps9check'}
                {/if}
              </td>
            </tr>
          {/foreach}
        </tbody>
      </table>
      <p class="bpc-empty" hidden>{l s='No modules with problems.' mod='buhocps9check'}</p>
      <p class="bpc-muted">{l s='The analysis looks for known problems in the code: it cannot run the modules. A module without problems found should still be tested in a copy of the shop.' mod='buhocps9check'}</p>
    </div>
    </div>

    <div class="bpc-pane" data-bpc-pane="note"{if $bpc.tab != 'note'} hidden{/if}>
    <div class="bpc-card bpc-clientnote">
      <h2>{l s='Note for the client' mod='buhocps9check'}</h2>
      <p>{l s='A summary ready to paste in an email or in a SupportPal ticket note: current and proposed version, budget line to fill in, how we work, theme and modules with problems.' mod='buhocps9check'}</p>
      <div class="bpc-buttons">
        <button type="button" class="btn btn-primary" data-bpc-copy="rich" data-done="{l s='Copied' mod='buhocps9check'}" data-fail="{l s='Your browser did not allow copying. Select the note and copy it with Ctrl+C or Cmd+C.' mod='buhocps9check'}">{l s='Copy for email or ticket' mod='buhocps9check'}</button>
        <button type="button" class="btn btn-default" data-bpc-copy="code" data-done="{l s='Copied' mod='buhocps9check'}" data-fail="{l s='Your browser did not allow copying. Select the note and copy it with Ctrl+C or Cmd+C.' mod='buhocps9check'}">{l s='Copy HTML code' mod='buhocps9check'}</button>
        <button type="submit" form="bpc-form" name="submitBuhocps9checkHtml" value="1" class="btn btn-default">{l s='Download HTML' mod='buhocps9check'}</button>
      </div>
      <div class="bpc-note-preview">{$bpc.client_note nofilter}</div>
      <details><summary>{l s='HTML code' mod='buhocps9check'}</summary><textarea class="bpc-note-code" readonly rows="8">{$bpc.client_note|escape:'htmlall':'UTF-8'}</textarea></details>
    </div>

    <form method="post" action="{$bpc.action|escape:'htmlall':'UTF-8'}" class="bpc-card bpc-texts">
      <details{if $bpc.texts_saved} open{/if}>
        <summary><h2>{l s='Notes and client note texts' mod='buhocps9check'}</h2></summary>
        {if $bpc.texts_saved}<p class="alert alert-success">{$bpc.texts_saved|escape:'htmlall':'UTF-8'}</p>{/if}
        <p>{l s='Write them as you talk to your clients. They are saved for the language %s; leave a text as it is to keep the default one.' sprintf=[$bpc.lang_name] mod='buhocps9check'}</p>
        <p class="bpc-muted">{l s='You can use {current} for the installed PrestaShop version, {latest} for the latest version available, {theme} for the current theme and {count} for the number of modules.' mod='buhocps9check'}</p>
        {foreach $bpc.texts as $text}
          <div class="form-group">
            <label for="bpc_text_{$text.key|escape:'htmlall':'UTF-8'}">{$text.label|escape:'htmlall':'UTF-8'}{if $text.custom} <span class="bpc-tag">{l s='Edited' mod='buhocps9check'}</span>{/if}</label>
            <textarea class="form-control" id="bpc_text_{$text.key|escape:'htmlall':'UTF-8'}" name="bpc_text_{$text.key|escape:'htmlall':'UTF-8'}" rows="{if $text.multiline}5{else}2{/if}">{$text.value|escape:'htmlall':'UTF-8'}</textarea>
          </div>
        {/foreach}
        <div class="form-group">
          <label for="bpc_free_modules">{l s='Official free modules (technical name, one per line)' mod='buhocps9check'}{if $bpc.free_custom} <span class="bpc-tag">{l s='Edited' mod='buhocps9check'}</span>{/if}</label>
          <textarea class="form-control" id="bpc_free_modules" name="bpc_free_modules" rows="6">{$bpc.free_modules|escape:'htmlall':'UTF-8'}</textarea>
          <p class="bpc-muted">{l s='If one of these modules will not work or must be reviewed, it gets the note for official free modules and goes to its own list in the client note, instead of being asked from the client.' mod='buhocps9check'}</p>
        </div>
        <div class="bpc-buttons">
          <button type="submit" name="submitBuhocps9checkTexts" value="1" class="btn btn-primary">{l s='Save texts' mod='buhocps9check'}</button>
          <button type="submit" name="submitBuhocps9checkTextsReset" value="1" class="btn btn-default">{l s='Restore default texts' mod='buhocps9check'}</button>
        </div>
      </details>
    </form>
    </div>
  {/if}


  <div class="bpc-card bpc-cta">
    <div>
      <h2>{l s='Ready to migrate?' mod='buhocps9check'}</h2>
      <p>{l s='Our guide explains step by step how to move to PrestaShop 9 without losing products, customers or orders, and what to do with each problem in this report.' mod='buhocps9check'}</p>
      <p class="bpc-recommend"><strong>{l s='We recommend Factoría Digital.' mod='buhocps9check'}</strong> {l s='Hosting specialised in PrestaShop, with servers in Spain optimised for PrestaShop and automatic backups. It is the team we trust to migrate shops to PrestaShop 9.' mod='buhocps9check'}</p>
    </div>
    <div class="bpc-buttons">
      <a class="btn btn-primary" href="{$bpc.guide_url|escape:'htmlall':'UTF-8'}" target="_blank" rel="noopener">{l s='Read the migration guide' mod='buhocps9check'}</a>
      <a class="btn btn-default" href="{$bpc.partner_url|escape:'htmlall':'UTF-8'}" target="_blank" rel="sponsored noopener">{l s='Factoría Digital (affiliate link)' mod='buhocps9check'}</a>
    </div>
  </div>

  <footer class="bs-footer">{l s='Developed by' mod='buhocps9check'} <strong>Buhoc</strong> · {l s='PrestaShop 9 Compatibility Checker' mod='buhocps9check'} {$bpc.version|escape:'htmlall':'UTF-8'} · <a href="https://www.buhoc.com/" target="_blank" rel="noopener">buhoc.com</a></footer>
</div>
