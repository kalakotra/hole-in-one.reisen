<div class="hero hero--$Variant<% if $Image.exists %> hero--has-image<% end_if %>">
    <% if $ShowBreadcrumbs && $Variant != 'home' %>$Page.Breadcrumbs<% end_if %>
    <% if $Variant == 'home' %>
    <div class="row g-4 g-lg-5 align-items-center">
        <div class="col-lg-6 hero__body">
            <% if $Eyebrow %><p class="eyebrow hero__eyebrow">$Eyebrow</p><% end_if %>
            <% if $Title %><$HeadingTag class="hero__title">$TitleHTML.RAW</$HeadingTag><% end_if %>
            <% if $Lead %><p class="hero__lead lead">$Lead</p><% end_if %>
            <% if $ShowSearch && $SearchAction %>
            <form class="hero-search" method="get" action="$SearchAction" role="search" aria-label="<%t App.FindDestination 'Ziel finden' %>">
                <div class="hero-search__field">
                    <label class="hero-search__label" for="hero-region-$ID"><%t App.WorldRegion 'Weltregion' %></label>
                    <select class="hero-search__select" id="hero-region-$ID" name="region">
                        <option value=""><%t App.AllRegions 'Alle Regionen' %></option>
                        <% loop $Page.DestinationRegions %><option value="$Key">$Title</option><% end_loop %>
                    </select>
                </div>
                <div class="hero-search__field">
                    <label class="hero-search__label" for="hero-month-$ID"><%t App.TravelMonth 'Reisemonat' %></label>
                    <select class="hero-search__select" id="hero-month-$ID" name="month">
                        <option value=""><%t App.AnyMonth 'Beliebig' %></option>
                        <option value="1">Januar</option><option value="2">Februar</option><option value="3">März</option><option value="4">April</option>
                        <option value="5">Mai</option><option value="6">Juni</option><option value="7">Juli</option><option value="8">August</option>
                        <option value="9">September</option><option value="10">Oktober</option><option value="11">November</option><option value="12">Dezember</option>
                    </select>
                </div>
                <button class="btn btn-primary hero-search__btn" type="submit"><%t App.ShowDestinations 'Ziele zeigen' %></button>
            </form>
            <% end_if %>
            <% include CtaButtons Tone='dark', Class='mt-4' %>
        </div>
        <div class="col-lg-5 offset-lg-1 hero__media">
            <div class="hero__frame">
                <% if $Image.exists %>
                <% with $Image.Fill(720,900) %>
                <img class="hero__image" src="$URL" width="$Width" height="$Height" alt="$Up.ImageAltText.ATT"<% if $Up.IsFirstElement %> fetchpriority="high"<% else %> loading="lazy"<% end_if %> decoding="async">
                <% end_with %>
                <% else %>
                <img class="hero__image hero__image--art" src="$resourceURL('themes/holeinone/images/hero-illustration.svg')" width="720" height="900" alt="" fetchpriority="high">
                <% end_if %>
            </div>
            <% with $FeaturedDestination %>
            <a class="hero-feature" href="$Link">
                <span class="eyebrow hero-feature__eyebrow"><%t App.DestinationOfMonth 'Destination des Monats' %></span>
                <span class="hero-feature__title">$MenuTitle<% if $Country && $Country != $MenuTitle %>, $Country<% end_if %></span>
                <% if $Character %><span class="hero-feature__text">$Character</span><% end_if %>
            </a>
            <% end_with %>
        </div>
    </div>
    <% else %>
    <div class="row g-4 g-lg-5 align-items-end">
        <div class="col-lg-9 col-xl-8 hero__body">
            <% if $Eyebrow %><p class="eyebrow hero__eyebrow">$Eyebrow</p><% end_if %>
            <% if $Title %><$HeadingTag class="hero__title">$TitleHTML.RAW</$HeadingTag><% end_if %>
            <% if $Lead %><p class="hero__lead lead">$Lead</p><% end_if %>
            <% include CtaButtons Tone='dark', Class='mt-4' %>
        </div>
    </div>
    <% end_if %>
</div>
