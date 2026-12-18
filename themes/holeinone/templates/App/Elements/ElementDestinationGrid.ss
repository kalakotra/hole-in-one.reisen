<div class="destination-grid destination-grid--$CardStyle">
    <div class="section-head<% if $SortedCTALinks.exists %> section-head--with-link<% end_if %>">
        <div>
            <% if $Eyebrow %><p class="eyebrow">$Eyebrow</p><% end_if %>
            <% include BlockHeading %>
            <% if $Intro %><p class="section-intro">$Intro</p><% end_if %>
        </div>
    </div>
    <% if $ShowFilter %>
    <div class="filter-bar">
        <nav class="filter-bar__regions" aria-label="<%t App.FilterRegion 'Nach Weltregion filtern' %>">
            <ul class="chip-list list-unstyled">
                <% loop $RegionFilters %><li><a class="chip<% if $Current %> is-active<% end_if %>" href="$Link"<% if $Current %> aria-current="true"<% end_if %>>$Title <span class="chip__count">($Count)</span></a></li><% end_loop %>
            </ul>
        </nav>
        <form class="filter-bar__month" method="get" action="$FilterAction" data-autosubmit>
            <% if $ActiveRegion %><input type="hidden" name="region" value="$ActiveRegion"><% end_if %>
            <label class="form-label mb-0" for="filter-month-$ID"><%t App.TravelMonth 'Reisemonat' %></label>
            <select class="form-select" id="filter-month-$ID" name="month">
                <option value=""><%t App.AnyMonth 'Beliebig' %></option>
                <% loop $MonthFilterOptions %><option value="$Value"<% if $Selected %> selected<% end_if %>>$Title</option><% end_loop %>
            </select>
            <button class="btn btn-outline-primary filter-bar__submit" type="submit"><%t App.Show 'Anzeigen' %></button>
        </form>
    </div>
    <p class="filter-status" role="status"><% if $ActiveMonth %><%t App.GoodInMonth '{count} Destinationen mit gutem Golfwetter im {month}' count=$Cards.Count month=$ActiveMonthName %><% else %><%t App.DestinationCount '{count} Destinationen' count=$Cards.Count %><% end_if %></p>
    <% end_if %>
    <% if $Cards %>
    <ul class="destination-grid__list list-unstyled">
        <% loop $Cards %>
        <li class="destination-grid__item"><% with $Destination %><% include DestinationCard %><% end_with %></li>
        <% if $AdAfter %><li class="destination-grid__ad"><% with $Top.Page.AdSlot('leaderboard') %><% include AdSlot %><% end_with %></li><% end_if %>
        <% end_loop %>
    </ul>
    <% else %>
    <p class="empty-note"><%t App.NoDestinations 'Für diese Auswahl gibt es noch keine Destination. Wählen Sie einen anderen Monat oder alle Regionen.' %></p>
    <% end_if %>
    <% include CtaButtons Class='mt-5 justify-content-center' %>
</div>
