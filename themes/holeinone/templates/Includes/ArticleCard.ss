<%-- Scope: BlogPost. Variant via wrapper class. --%>
<article class="article-card">
    <div class="article-card__media">
        <% if $FeaturedImage.exists %>
        <% with $FeaturedImage.Fill(900,600) %><img src="$URL" width="$Width" height="$Height" alt="" loading="lazy" decoding="async"><% end_with %>
        <% else %>
        <span class="article-card__placeholder" aria-hidden="true"><% include Icon Name='mark', Class='article-card__mark' %></span>
        <% end_if %>
    </div>
    <% if $PrimaryCategory %><p class="eyebrow article-card__eyebrow">$PrimaryCategory.Title</p><% end_if %>
    <h3 class="article-card__title"><a class="stretched-link" href="$Link">$Title</a></h3>
    <% if $CardText %><p class="article-card__text">$CardText</p><% end_if %>
    <p class="article-card__meta"><%t App.ReadingTime '{minutes} Min. Lesezeit' minutes=$ReadingMinutes %></p>
</article>
