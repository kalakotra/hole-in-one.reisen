<%-- Block heading: visible, or visually hidden when "show title" is off (keeps the heading order for the h3 cards). --%>
<% if $Title %><% if $ShowTitle %>$Heading('section-title')<% else %><h2 class="visually-hidden">$Title</h2><% end_if %><% end_if %>
