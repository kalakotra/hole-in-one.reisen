<%-- Scope: Offer. Always labelled as advertisement; link rel="sponsored". --%>
<article class="offer-card">
    <div class="offer-card__media">
        <% if $Image.exists %>
        <% with $Image.Fill(800,450) %><img src="$URL" width="$Width" height="$Height" alt="$Up.ImageAltText.ATT" loading="lazy" decoding="async"><% end_with %>
        <% else %>
        <span class="offer-card__placeholder" aria-hidden="true"><% include Icon Name='mark', Class='offer-card__mark' %></span>
        <% end_if %>
    </div>
    <div class="offer-card__body">
        <p class="ad-label"><%t App.Advertisement 'Anzeige' %> · $Provider</p>
        <h3 class="offer-card__title">$Title</h3>
        <% if $Text %><p class="offer-card__text">$Text</p><% end_if %>
        <div class="offer-card__foot">
            <% if $HasPrice %><p class="offer-card__price"><%t App.From 'ab' %> <strong>$PriceLabel</strong> $PriceSuffix</p><% end_if %>
            <a class="btn btn-primary offer-card__btn" href="$URL" rel="sponsored noopener" target="_blank">$LinkText*<span class="visually-hidden"> (<%t App.OpensNewWindow 'öffnet neues Fenster' %>)</span></a>
        </div>
    </div>
</article>
