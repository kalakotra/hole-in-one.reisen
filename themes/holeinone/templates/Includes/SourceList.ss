<%-- Scope: page with SourceList and optional FactsCheckedAt --%>
<% if $SourceList || $FactsCheckedAt %>
<p class="source-note">
    <% if $FactsCheckedAt %><%t App.FactsChecked 'Angaben geprüft am {date}' date=$FactsCheckedAt.Format('d. MMMM y') %><% end_if %><% if $FactsCheckedAt && $SourceList %> · <% end_if %>
    <% if $SourceList %><%t App.Sources 'Quellen:' %> <% loop $SourceList %><% if $URL %><a href="$URL" rel="noopener" target="_blank">$Title</a><% else %>$Title<% end_if %><% if not $IsLast %>, <% end_if %><% end_loop %><% end_if %>
</p>
<% end_if %>
