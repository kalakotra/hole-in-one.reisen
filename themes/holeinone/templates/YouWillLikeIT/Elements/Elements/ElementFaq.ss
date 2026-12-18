<div class="faq">
    <div class="row g-4 g-lg-5">
        <% if $Title || $Intro || $Eyebrow %>
        <header class="col-lg-4 faq__head">
            <% if $Eyebrow %><p class="eyebrow">$Eyebrow</p><% end_if %>
            <% include BlockHeading %>
            <% if $Intro %><div class="typography faq__intro">$Intro</div><% end_if %>
            <% include CtaButtons Class='mt-4' %>
        </header>
        <% end_if %>
        <% if $SortedItems.exists %>
        <div class="<% if $Title || $Intro || $Eyebrow %>col-lg-8<% else %>col-12<% end_if %>">
            <div class="faq__items">
                <% loop $SortedItems %>
                <details class="faq__item"<% if $IsFirst %> open<% end_if %> id="faq-$Up.ID-$ID">
                    <summary class="faq__question"><span>$Question</span><% include Icon Name='plus', Class='faq__toggle' %></summary>
                    <div class="faq__answer typography">$Answer</div>
                </details>
                <% end_loop %>
            </div>
        </div>
        <% end_if %>
    </div>
</div>
