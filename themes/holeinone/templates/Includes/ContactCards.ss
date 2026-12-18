<%-- Scope: SiteConfig --%>
<ul class="contact-cards list-unstyled">
    <% if $Email %><li><span class="contact-cards__label"><%t App.Email 'E-Mail' %></span><a href="mailto:$Email">$Email</a></li><% end_if %>
    <% if $Phone %><li><span class="contact-cards__label"><%t App.Phone 'Telefon' %></span><a href="$PhoneLink">$Phone</a></li><% end_if %>
    <% if $HasAddress %><li><span class="contact-cards__label"><%t App.Address 'Anschrift' %></span>$FooterName<br>$Street<br>$PostalCode $City</li><% end_if %>
</ul>
