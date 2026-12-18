<% include PageHeader %>
<div class="container page-text py-6">
    <div class="container-narrow px-0 ms-0 typography legal-text">
        <% if $SafeLegalScriptURL %>
            <script src="$SafeLegalScriptURL.ATT"></script>
            <noscript>$Content</noscript>
        <% else %>
            $Content
        <% end_if %>
    </div>
</div>
