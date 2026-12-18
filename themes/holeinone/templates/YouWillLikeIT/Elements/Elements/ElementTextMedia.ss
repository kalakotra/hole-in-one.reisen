<div class="text-media text-media--$ImagePosition<% if $Image.exists %> text-media--has-image<% end_if %>">
    <div class="row g-4 g-lg-5 align-items-center">
        <% if $Image.exists %>
        <figure class="col-lg-6 text-media__media mb-0<% if $ImagePosition == 'left' %> order-lg-first<% else %> order-lg-last<% end_if %>">
            <% with $Image.FitMax(1280,960) %>
            <img class="text-media__image" src="$URL" width="$Width" height="$Height" alt="$Up.ImageAltText.ATT"<% if $Up.IsFirstElement %> fetchpriority="high"<% else %> loading="lazy"<% end_if %> decoding="async">
            <% end_with %>
        </figure>
        <% end_if %>
        <div class="<% if $Image.exists %>col-lg-6<% else %>col-lg-9 col-xl-8<% end_if %> text-media__body">
            <% if $Eyebrow %><p class="eyebrow">$Eyebrow</p><% end_if %>
            $Heading('section-title text-media__title')
            <% if $Content %><div class="typography text-media__content">$Content</div><% end_if %>
            <% include CtaButtons Class='mt-4' %>
        </div>
    </div>
</div>
