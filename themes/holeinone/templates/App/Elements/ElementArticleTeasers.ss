<div class="article-teasers article-teasers--$Layout<% if $ShowSidebarAd %> article-teasers--with-ad<% end_if %>">
    <div class="row g-4 g-xl-5">
        <div class="<% if $ShowSidebarAd %>col-lg-8 col-xl-9<% else %>col-12<% end_if %>">
            <div class="section-head section-head--with-link">
                <div>
                    <% if $Eyebrow %><p class="eyebrow">$Eyebrow</p><% end_if %>
                    <% include BlockHeading %>
                    <% if $Intro %><p class="section-intro">$Intro</p><% end_if %>
                </div>
                <% include CtaButtons Class='section-head__link' %>
            </div>
            <% if $Layout == 'feature' %>
                <% with $FirstArticle %><div class="article-teasers__feature"><% include ArticleCard %></div><% end_with %>
                <% if $FurtherArticles %>
                <ul class="article-teasers__list list-unstyled">
                    <% loop $FurtherArticles %><li><% include ArticleCard %></li><% end_loop %>
                </ul>
                <% end_if %>
            <% else %>
                <ul class="article-teasers__grid list-unstyled">
                    <% loop $Articles %><li><% include ArticleCard %></li><% end_loop %>
                </ul>
            <% end_if %>
        </div>
        <% if $ShowSidebarAd %>
        <div class="col-lg-4 col-xl-3 article-teasers__aside">
            <% with $Page.AdSlot('sidebar') %><% include AdSlot %><% end_with %>
        </div>
        <% end_if %>
    </div>
</div>
