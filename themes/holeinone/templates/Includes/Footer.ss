<footer class="site-footer" data-bs-theme="dark">
    <div class="container">
        <div class="row g-4 g-lg-5 site-footer__main">
            <% with $SiteConfig %>
            <div class="col-md-6 col-lg-4">
                <img src="$resourceURL('themes/holeinone/images/logo-light.svg')" alt="$Title.ATT" width="217" height="53" class="site-footer__logo" loading="lazy">
                <% if $FooterText %><p class="mt-3 mb-0">$FooterText</p><% end_if %>
            </div>
            <% end_with %>
            <% if $DestinationHolder %>
            <div class="col-6 col-lg-2 offset-lg-1">
                <h2 class="site-footer__title"><a href="$DestinationHolder.Link">$DestinationHolder.MenuTitle</a></h2>
                <ul class="list-unstyled site-footer__links">
                    <% loop $DestinationRegions %><li><a href="$Up.DestinationHolder.Link?region=$Key">$Title</a></li><% end_loop %>
                </ul>
            </div>
            <% end_if %>
            <% if $Magazine %>
            <div class="col-6 col-lg-2">
                <h2 class="site-footer__title"><a href="$Magazine.Link">$Magazine.MenuTitle</a></h2>
                <ul class="list-unstyled site-footer__links">
                    <% loop $Magazine.Categories.Sort('Title') %><li><a href="$Link">$Title</a></li><% end_loop %>
                </ul>
            </div>
            <% end_if %>
            <div class="col-6 col-lg-2">
                <h2 class="site-footer__title">$SiteConfig.Title</h2>
                <ul class="list-unstyled site-footer__links">
                    <% with $SectionPage('ueber-uns') %><li><a href="$Link"<% if $isCurrent %> aria-current="page"<% end_if %>>$MenuTitle</a></li><% end_with %>
                    <% with $SectionPage('angebote') %><li><a href="$Link"<% if $isCurrent %> aria-current="page"<% end_if %>>$MenuTitle</a></li><% end_with %>
                    <% with $SectionPage('werben') %><li><a href="$Link"<% if $isCurrent %> aria-current="page"<% end_if %>>$MenuTitle</a></li><% end_with %>
                    <% with $ContactPage %><li><a href="$Link"<% if $isCurrent %> aria-current="page"<% end_if %>>$MenuTitle</a></li><% end_with %>
                </ul>
            </div>
        </div>
        <div class="site-footer__bottom d-flex flex-wrap justify-content-between gap-3">
            <p class="mb-0">&copy; $Now.Year $SiteConfig.Title<% if $SiteConfig.FooterName != $SiteConfig.Title %> · $SiteConfig.FooterName<% end_if %></p>
            <ul class="list-unstyled d-flex flex-wrap gap-3 mb-0">
                <% loop $LegalPages %><li><a href="$Link"<% if $isCurrent %> aria-current="page"<% end_if %>>$MenuTitle</a></li><% end_loop %>
                <% if $AdSenseClient %><li><button type="button" class="btn-link-footer" data-consent-settings><%t App.CookieSettings 'Cookie-Einstellungen' %></button></li><% end_if %>
            </ul>
        </div>
    </div>
</footer>
