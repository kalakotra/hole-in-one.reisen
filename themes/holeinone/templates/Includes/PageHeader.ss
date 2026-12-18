<%-- Compact page header for pages without a hero block (same look as the compact hero). --%>
<header class="page-header" data-bs-theme="dark">
    <div class="container">
        $Breadcrumbs
        <% if $Eyebrow %><p class="eyebrow">$Eyebrow</p><% end_if %>
        <h1 class="page-header__title">$Title</h1>
        <% if $Lead %><p class="page-header__lead lead">$Lead</p><% end_if %>
    </div>
</header>
