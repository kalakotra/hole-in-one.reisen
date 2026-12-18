<article class="article">
    <header class="article__header container">
        <div class="row">
            <div class="col-lg-9 col-xl-8 offset-xl-1">
                $Breadcrumbs
                <% if $PrimaryCategory %><p class="eyebrow"><a href="$PrimaryCategory.Link">$PrimaryCategory.Title</a></p><% end_if %>
                <h1 class="article__title">$Title</h1>
                <% if $Summary %><div class="article__lead">$Summary</div><% end_if %>
                <p class="article__meta">
                    <%t App.Editorial 'Redaktion {site}' site=$SiteConfig.Title %> ·
                    <time datetime="$PublishDate.Format('y-MM-dd')">$PublishDate.Format('d. MMMM y')</time> ·
                    <%t App.ReadingTime '{minutes} Min. Lesezeit' minutes=$ReadingMinutes %>
                </p>
            </div>
        </div>
    </header>
    <% if $FeaturedImage.exists %>
    <figure class="article__figure container">
        <% with $FeaturedImage.Fill(1320,566) %><img src="$URL" width="$Width" height="$Height" alt="$Up.FeaturedImageAltText.ATT" fetchpriority="high"><% end_with %>
        <% if $ImageCredit %><figcaption>$ImageCredit</figcaption><% end_if %>
    </figure>
    <% end_if %>
    <div class="container article__body">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-8 col-xl-7 offset-xl-1">
                <div class="typography article__content">$ContentPartOne</div>
                <% if $ContentPartTwo %>
                <% with $AdSlot('incontent') %><% include AdSlot %><% end_with %>
                <div class="typography article__content">$ContentPartTwo</div>
                <% end_if %>
                <% if $RelatedDestination.exists %><% with $RelatedDestination %>
                <aside class="dest-teaser">
                    <div class="dest-teaser__media">
                        <% if $Image.exists %><% with $Image.Fill(240,240) %><img src="$URL" width="120" height="120" alt="" loading="lazy"><% end_with %><% else %><span class="dest-card__placeholder dest-card__placeholder--$WorldRegion" aria-hidden="true"><% include Icon Name='mark', Class='dest-card__mark' %></span><% end_if %>
                    </div>
                    <div>
                        <p class="eyebrow mb-1"><%t App.Destination 'Destination' %></p>
                        <p class="dest-teaser__title"><%t App.GolfHolidayIn 'Golfurlaub: {title}' title=$MenuTitle %></p>
                        <a href="$Link"><%t App.CoursesAndTravelTime 'Plätze & Reisezeit ansehen' %><span class="visually-hidden"> – $MenuTitle</span></a>
                    </div>
                </aside>
                <% end_with %><% end_if %>
                <% include SourceList %>
            </div>
            <aside class="col-lg-4 col-xl-3 article__aside">
                <div class="article__sticky">
                    <% if $HasToc %>
                    <nav class="toc" aria-label="<%t App.Contents 'Inhalt' %>">
                        <p class="eyebrow toc__title"><%t App.Contents 'Inhalt' %></p>
                        <ol class="list-unstyled toc__list"><% loop $TocItems %><li><a href="#$ID">$Title</a></li><% end_loop %></ol>
                    </nav>
                    <% end_if %>
                    <% with $AdSlot('sidebar') %><% include AdSlot %><% end_with %>
                </div>
            </aside>
        </div>
    </div>
</article>
<% if $RelatedArticles %>
<section class="related bg-sand">
    <div class="container">
        <h2 class="section-title"><%t App.ReadMore 'Weiterlesen' %></h2>
        <ul class="article-teasers__grid list-unstyled">
            <% loop $RelatedArticles %><li><% include ArticleCard %></li><% end_loop %>
        </ul>
    </div>
</section>
<% end_if %>
