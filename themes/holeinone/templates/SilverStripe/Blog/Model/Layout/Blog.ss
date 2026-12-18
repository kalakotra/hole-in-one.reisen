<header class="page-header" data-bs-theme="dark">
    <div class="container">
        $Breadcrumbs
        <p class="eyebrow"><% if $CurrentCategory %>$Title<% else %><%t App.MagazineEyebrow 'Golfreise-Magazin' %><% end_if %></p>
        <h1 class="page-header__title"><% if $CurrentCategory %>$CurrentCategory.Title<% else %>$Title<% end_if %></h1>
        <% if $Lead && not $CurrentCategory %><p class="page-header__lead lead">$Lead</p><% end_if %>
    </div>
</header>
<div class="container magazine">
    <nav class="filter-bar__regions" aria-label="<%t App.Categories 'Kategorien' %>">
        <ul class="chip-list list-unstyled">
            <% loop $CategoryFilters %><li><a class="chip<% if $Current %> is-active<% end_if %>" href="$Link"<% if $Current %> aria-current="true"<% end_if %>>$Title</a></li><% end_loop %>
        </ul>
    </nav>
    <% if $Content %><div class="typography magazine__intro">$Content</div><% end_if %>
    <% if $PaginatedList.Exists %>
    <h2 class="visually-hidden"><%t App.Articles 'Artikel' %></h2>
    <ul class="article-teasers__grid list-unstyled">
        <% loop $PaginatedList %>
        <li><% include ArticleCard %></li>
        <% if $Pos == 6 %><li class="article-teasers__grid-ad"><% with $Top.AdSlot('leaderboard') %><% include AdSlot %><% end_with %></li><% end_if %>
        <% end_loop %>
    </ul>
    <% with $PaginatedList %>
    <% if $MoreThanOnePage %>
    <nav class="pagination-nav" aria-label="<%t App.Pagination 'Seiten' %>">
        <% if $NotFirstPage %><a class="btn btn-outline-primary" href="$PrevLink"><%t App.Previous 'Neuere Artikel' %></a><% end_if %>
        <% if $NotLastPage %><a class="btn btn-outline-primary" href="$NextLink"><%t App.Next 'Ältere Artikel' %></a><% end_if %>
    </nav>
    <% end_if %>
    <% end_with %>
    <% else %>
    <p class="empty-note"><%t App.NoArticles 'Noch keine Artikel in dieser Kategorie.' %></p>
    <% end_if %>
</div>
