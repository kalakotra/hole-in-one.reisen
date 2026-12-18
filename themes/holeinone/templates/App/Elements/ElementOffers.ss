<% if $OfferList %>
<div class="offers">
    <div class="section-head">
        <div>
            <% if $Eyebrow %><p class="eyebrow">$Eyebrow</p><% end_if %>
            <% include BlockHeading %>
            <% if $Intro %><p class="section-intro">$Intro</p><% end_if %>
        </div>
    </div>
    <ul class="offers__list list-unstyled">
        <% loop $OfferList %><li><% include OfferCard %></li><% end_loop %>
    </ul>
    <% if $AffiliateNote %><p class="affiliate-note">$AffiliateNote</p><% end_if %>
    <% include CtaButtons Class='mt-4' %>
</div>
<% end_if %>
