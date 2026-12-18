<% if $ElementalArea.Elements.Count %>
    $ElementalArea
<% else %>
<% include PageHeader %>
<div class="container page-text py-6">
    <div class="container-narrow px-0 ms-0">
        <div class="typography">$Content</div>
        $Form
    </div>
</div>
<% end_if %>
