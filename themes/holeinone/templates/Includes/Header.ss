<header class="site-header" data-bs-theme="dark">
    <% include SkipLink %>
    <nav class="navbar navbar-expand-lg" aria-label="<%t App.MainNav 'Hauptnavigation' %>">
        <div class="container">
            <a class="navbar-brand" href="$BaseHref" rel="home">
                <img src="$resourceURL('themes/holeinone/images/logo-light.svg')" alt="$SiteConfig.Title.ATT – <%t App.Home 'Startseite' %>" width="217" height="53" class="site-header__logo">
            </a>
            <button class="btn btn-icon btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#site-nav" aria-controls="site-nav" aria-label="<%t App.OpenMenu 'Menü öffnen' %>">
                <% include Icon Name='menu' %>
            </button>
            <div class="offcanvas offcanvas-end" tabindex="-1" id="site-nav" aria-labelledby="site-nav-label">
                <div class="offcanvas-header">
                    <p class="offcanvas-title h5 mb-0" id="site-nav-label"><%t App.Menu 'Menü' %></p>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<%t App.CloseMenu 'Menü schließen' %>"></button>
                </div>
                <div class="offcanvas-body align-items-lg-center">
                    <ul class="navbar-nav ms-lg-5 gap-lg-3">
                        <% loop $Menu(1) %>
                        <li class="nav-item">
                            <a class="nav-link<% if $LinkOrSection == 'section' %> active<% end_if %>" href="$Link"<% if $isCurrent %> aria-current="page"<% else_if $isSection %> aria-current="true"<% end_if %>>$MenuTitle</a>
                        </li>
                        <% end_loop %>
                    </ul>
                    <div class="site-header__actions ms-lg-auto mt-4 mt-lg-0">
                        <% with $SectionPage('werben') %><a class="site-header__secondary" href="$Link"<% if $isCurrent %> aria-current="page"<% end_if %>>$MenuTitle</a><% end_with %>
                        <% with $DestinationHolder %><a href="$Link" class="btn btn-gold"><%t App.FindDestination 'Ziel finden' %></a><% end_with %>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</header>
