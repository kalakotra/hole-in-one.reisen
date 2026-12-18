<%-- Scope: DestinationPage. Card style comes from the grid wrapper (.destination-grid--portrait|landscape). --%>
<article class="dest-card">
    <div class="dest-card__media">
        <% if $Image.exists %>
        <% with $Image.Fill(720,900) %><img class="dest-card__img dest-card__img--portrait" src="$URL" width="$Width" height="$Height" alt="" loading="lazy" decoding="async"><% end_with %>
        <% with $Image.Fill(900,600) %><img class="dest-card__img dest-card__img--landscape" src="$URL" width="$Width" height="$Height" alt="" loading="lazy" decoding="async"><% end_with %>
        <% else %>
        <span class="dest-card__placeholder dest-card__placeholder--$WorldRegion" aria-hidden="true"><% include Icon Name='mark', Class='dest-card__mark' %></span>
        <% end_if %>
    </div>
    <p class="eyebrow dest-card__eyebrow">$CardEyebrow</p>
    <h3 class="dest-card__title"><a class="stretched-link" href="$Link">$MenuTitle</a></h3>
    <% if $BestTime %><p class="dest-card__meta"><% include Icon Name='calendar', Class='icon-sm' %><span class="visually-hidden"><%t App.BestTime 'Beste Reisezeit' %>:</span> $BestTime</p><% end_if %>
    <% if $CardText %><p class="dest-card__text">$CardText</p><% end_if %>
</article>
