<div class="feature-grid feature-grid--$Variant">
    <% if $Title || $Intro || $Eyebrow %>
    <div class="section-head">
        <div>
            <% if $Eyebrow %><p class="eyebrow">$Eyebrow</p><% end_if %>
            <% include BlockHeading %>
            <% if $Intro %><p class="section-intro">$Intro</p><% end_if %>
        </div>
    </div>
    <% end_if %>
    <% if $SortedItems.exists %>
    <ol class="row $ColumnClass g-4 list-unstyled feature-grid__items<% if $Variant != 'steps' %> feature-grid__items--plain<% end_if %>">
        <% loop $SortedItems %>
        <li class="col">
            <div class="feature-grid__item">
                <% if $Up.Variant == 'steps' %><span class="feature-grid__number" aria-hidden="true">$Pos</span><% end_if %>
                <% if $Up.Variant == 'checklist' %><% include Icon Name='check', Class='feature-grid__check' %><% end_if %>
                <% if $Image.exists %><% with $Image.Fill(800,500) %><img class="feature-grid__image" src="$URL" width="$Width" height="$Height" alt="$Up.ImageAltText.ATT" loading="lazy" decoding="async"><% end_with %><% end_if %>
                <h3 class="feature-grid__title">$Title</h3>
                <% if $Text %><p class="feature-grid__text">$Text</p><% end_if %>
                <% if $Link.exists %><a class="feature-grid__link" href="$Link.URL"<% if $Link.OpenInNew %> target="_blank" rel="noopener"<% end_if %>>$Link.Title <% include Icon Name='arrow', Class='icon-sm' %></a><% end_if %>
            </div>
        </li>
        <% end_loop %>
    </ol>
    <% end_if %>
    <% include CtaButtons Class='mt-4' %>
</div>
