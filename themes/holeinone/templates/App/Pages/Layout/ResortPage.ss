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
            <% if $EyebrowText %><p class="eyebrow dest-hero__eyebrow">$EyebrowText</p><% end_if %>
            <h1 class="dest-hero__title">$Title</h1>
            <% if $Teaser %><p class="dest-hero__lead lead">$Teaser</p><% end_if %>
            <% if $ImageCredit %><p class="dest-hero__credit">$ImageCredit</p><% end_if %>
        </div>
    </div>
</header>
<% if $Location || $StarsLabel || $Website %>
<div class="facts-bar">
    <div class="container"><dl class="facts-bar__list">
        <% if $Location %><div class="facts-bar__item"><dt><% include Icon Name='pin', Class='icon-sm' %> <%t App.Location 'Lage' %></dt><dd>$Location</dd></div><% end_if %>
        <% if $SortedCourses %><div class="facts-bar__item"><dt><% include Icon Name='flag', Class='icon-sm' %> <%t App.Courses 'Golfplätze' %></dt><dd>$SortedCourses.Count</dd></div><% end_if %>
        <% if $StarsLabel %><div class="facts-bar__item"><dt><% include Icon Name='sun', Class='icon-sm' %> <%t App.Hotel 'Hotel' %></dt><dd>$StarsLabel</dd></div><% end_if %>
        <% if $Website %><div class="facts-bar__item"><dt><% include Icon Name='external', Class='icon-sm' %> <%t App.Website 'Website' %></dt><dd><a href="$Website" rel="noopener" target="_blank"><%t App.OfficialSite 'Offizielle Seite' %></a></dd></div><% end_if %>
    </dl></div>
</div>
<% end_if %>
<div class="container dest-body">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-8 dest-main">
            <section class="dest-section">
                <div class="typography">$Intro</div>
                <% if $HighlightList %>
                <ul class="check-list list-unstyled">
                    <% loop $HighlightList %><li><% include Icon Name='check', Class='check-list__icon' %>$Text</li><% end_loop %>
                </ul>
                <% end_if %>
            </section>
            <% with $AdSlot('incontent') %><% include AdSlot %><% end_with %>
            <% if $SortedCourses %>
            <section class="dest-section">
                <h2 class="section-title"><%t App.CoursesAt 'Die Plätze' %></h2>
                <ol class="course-list list-unstyled">
                    <% loop $SortedCourses %>
                    <li class="course-list__item">
                        <span class="course-list__number" aria-hidden="true">$NumberLabel</span>
                        <div class="course-list__body">
                            <h3 class="course-list__name">$Name</h3>
                            <% if $MetaLine %><p class="course-list__meta">$MetaLine</p><% end_if %>
                            <% if $Text %><p class="course-list__text">$Text</p><% end_if %>
                        </div>
                    </li>
                    <% end_loop %>
                </ol>
                <% include SourceList %>
            </section>
            <% end_if %>
            <div class="dest-blocks">$ElementalArea</div>
            <% with $Destination %><p class="back-link"><a href="$Link"><%t App.BackTo 'Zur Destination {title}' title=$MenuTitle %></a></p><% end_with %>
        </div>
        <aside class="col-lg-4 dest-aside">
            <div class="dest-aside__sticky">
                <% if $ActiveOffers %>
                <div class="offer-box" data-bs-theme="dark">
                    <p class="eyebrow offer-box__title"><%t App.MatchingOffers 'Passende Angebote' %></p>
                    <ul class="list-unstyled offer-box__list">
                        <% loop $ActiveOffers.Limit(3) %>
                        <li><a class="offer-box__item" href="$URL" rel="sponsored noopener" target="_blank"><span class="ad-label"><%t App.Advertisement 'Anzeige' %> · $Provider</span><strong>$Title</strong><span><% if $HasPrice %><%t App.From 'ab' %> $PriceLabel $PriceSuffix<% else %>$LinkText<% end_if %>*</span></a></li>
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
