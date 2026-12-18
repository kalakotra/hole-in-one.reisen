<header class="dest-hero<% if $Image.exists %> dest-hero--has-image<% end_if %>" data-bs-theme="dark">
    <% if $Image.exists %>
    <picture class="dest-hero__bg">
        <% with $Image.Fill(800,900) %><source media="(max-width: 767.98px)" srcset="$URL"><% end_with %>
        <% with $Image.Fill(1920,800) %><img src="$URL" width="$Width" height="$Height" alt="$Up.ImageAltText.ATT" fetchpriority="high"><% end_with %>
    </picture>
    <% end_if %>
    <div class="dest-hero__shade">
        <div class="container">
            $Breadcrumbs
            <p class="eyebrow dest-hero__eyebrow">$EyebrowText</p>
            <h1 class="dest-hero__title">$Title</h1>
            <% if $Teaser %><p class="dest-hero__lead lead">$Teaser</p><% end_if %>
            <% if $ImageCredit %><p class="dest-hero__credit">$ImageCredit</p><% end_if %>
        </div>
    </div>
</header>

<% if $BestTime || $FlightInfo || $Climate || $Character %>
<div class="facts-bar">
    <div class="container"><dl class="facts-bar__list">
        <% if $BestTime %><div class="facts-bar__item"><dt><% include Icon Name='calendar', Class='icon-sm' %> <%t App.BestTime 'Beste Reisezeit' %></dt><dd>$BestTime</dd></div><% end_if %>
        <% if $FlightInfo %><div class="facts-bar__item"><dt><% include Icon Name='plane', Class='icon-sm' %> <%t App.Arrival 'Anreise' %></dt><dd>$FlightInfo</dd></div><% end_if %>
        <% if $Climate %><div class="facts-bar__item"><dt><% include Icon Name='sun', Class='icon-sm' %> <%t App.Climate 'Klima' %></dt><dd>$Climate</dd></div><% end_if %>
        <% if $Character %><div class="facts-bar__item"><dt><% include Icon Name='flag', Class='icon-sm' %> <%t App.Character 'Charakter' %></dt><dd>$Character</dd></div><% end_if %>
    </dl></div>
</div>
<% end_if %>

<nav class="page-nav" aria-label="<%t App.OnThisPage 'Auf dieser Seite' %>" data-page-nav>
    <div class="container">
        <ul class="page-nav__list list-unstyled">
            <li><a href="#ueberblick"><%t App.Overview 'Überblick' %></a></li>
            <% if $SortedCourses %><li><a href="#golfplaetze"><%t App.Courses 'Golfplätze' %></a></li><% end_if %>
            <% if $HasSeason %><li><a href="#reisezeit"><%t App.TravelTime 'Reisezeit' %></a></li><% end_if %>
            <% loop $ElementalArea.Elements %><% if $Title && $ShowTitle && $SimpleClassName != 'ElementAdSlot' %><li><a href="#$Anchor">$Title</a></li><% end_if %><% end_loop %>
            <% if $ActiveOffers %><li><a href="#angebote"><%t App.Offers 'Angebote' %></a></li><% end_if %>
        </ul>
    </div>
</nav>

<div class="container dest-body">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-8 dest-main">
            <section id="ueberblick" class="dest-section">
                <h2 class="section-title"><%t App.WhyDestination 'Warum {title}?' title=$Title %></h2>
                <div class="typography">$Intro</div>
            </section>

            <% with $AdSlot('incontent') %><% include AdSlot %><% end_with %>

            <% if $SortedCourses %>
            <section id="golfplaetze" class="dest-section">
                <h2 class="section-title"><%t App.BestCourses 'Die besten Golfplätze: {title}' title=$Title %></h2>
                <ol class="course-list list-unstyled">
                    <% loop $SortedCourses %>
                    <li class="course-list__item">
                        <span class="course-list__number" aria-hidden="true">$NumberLabel</span>
                        <div class="course-list__body">
                            <h3 class="course-list__name">$Name</h3>
                            <% if $MetaLine %><p class="course-list__meta">$MetaLine</p><% end_if %>
                            <% if $Text %><p class="course-list__text">$Text</p><% end_if %>
                        </div>
                        <div class="course-list__links">
                            <% if $ProfileLink %><a href="$ProfileLink"><%t App.Profile 'Profil' %><span class="visually-hidden"> $Name</span></a><% end_if %>
                            <% if $Website %><a href="$Website" rel="noopener" target="_blank"><%t App.Website 'Website' %><span class="visually-hidden"> $Name (<%t App.OpensNewWindow 'öffnet neues Fenster' %>)</span> <% include Icon Name='external', Class='icon-sm' %></a><% end_if %>
                        </div>
                    </li>
                    <% end_loop %>
                </ol>
                <% include SourceList %>
            </section>
            <% end_if %>

            <% if $HasSeason %>
            <section id="reisezeit" class="dest-section">
                <h2 class="section-title"><%t App.WhenToTravel 'Wann ist die beste Reisezeit?' %></h2>
                <div class="season" role="img" aria-label="<%t App.GolfWeatherByMonth 'Golfwetter nach Monat' %>: $SeasonSummary.ATT">
                    <% loop $SeasonMonths %><div class="season__month"><span class="season__bar season__bar--$Rating"></span><span class="season__label">$Short</span></div><% end_loop %>
                </div>
                <ul class="season-legend list-unstyled" aria-hidden="true">
                    <% loop $SeasonLegend %><li><span class="season-legend__swatch season__bar--$Rating"></span>$Label</li><% end_loop %>
                </ul>
            </section>
            <% end_if %>

            <div class="dest-blocks">$ElementalArea</div>

            <% if $Resorts %>
            <section class="dest-section">
                <h2 class="section-title"><%t App.ResortProfiles 'Resorts und Clubs im Porträt' %></h2>
                <ul class="resort-links list-unstyled">
                    <% loop $Resorts %><li><a href="$Link">$MenuTitle</a><% if $CardText %> – $CardText<% end_if %></li><% end_loop %>
                </ul>
            </section>
            <% end_if %>
        </div>
        <aside class="col-lg-4 dest-aside" id="angebote">
            <div class="dest-aside__sticky">
                <% if $ActiveOffers %>
                <div class="offer-box" data-bs-theme="dark">
                    <p class="eyebrow offer-box__title"><%t App.BookTrip 'Golfreise {title} buchen' title=$MenuTitle %></p>
                    <ul class="list-unstyled offer-box__list">
                        <% loop $ActiveOffers.Limit(3) %>
                        <li><a class="offer-box__item" href="$URL" rel="sponsored noopener" target="_blank">
                            <span class="ad-label"><%t App.Advertisement 'Anzeige' %> · $Provider</span>
                            <strong>$Title</strong>
                            <span><% if $HasPrice %><%t App.From 'ab' %> $PriceLabel $PriceSuffix<% else %>$LinkText<% end_if %>* <% include Icon Name='arrow', Class='icon-sm' %></span>
                        </a></li>
                        <% end_loop %>
                    </ul>
                    <% if $SiteConfig.AffiliateNote %><p class="offer-box__note">$SiteConfig.AffiliateNote</p><% end_if %>
                </div>
                <% end_if %>
                <% with $AdSlot('rectangle') %><% include AdSlot %><% end_with %>
            </div>
        </aside>
    </div>
</div>

<% if $RelatedDestinations %>
<section class="related bg-sand">
    <div class="container">
        <h2 class="section-title"><%t App.SimilarDestinations 'Ähnliche Destinationen' %></h2>
        <ul class="destination-grid__list destination-grid--landscape list-unstyled">
            <% loop $RelatedDestinations %><li class="destination-grid__item"><% include DestinationCard %></li><% end_loop %>
        </ul>
    </div>
</section>
<% end_if %>
