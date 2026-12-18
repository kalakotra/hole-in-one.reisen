<%-- One ad placement. Scope: AdSlot (customised with Placement). The box keeps its size → no layout shift. --%>
<div class="ad ad--$Placement">
    <p class="ad__label"><%t App.Advertisement 'Anzeige' %></p>
    <% if $IsDirect %>
    <a class="ad__box" href="$URL" rel="sponsored noopener"<% if $Link.OpenInNew %> target="_blank"<% end_if %> style="--ad-w:{$DesktopWidth}px;--ad-h:{$DesktopHeight}px;--ad-mw:{$MobileWidth}px;--ad-mh:{$MobileHeight}px">
        <picture>
            <source media="(max-width: 767.98px)" srcset="$MobileSrcset" width="$MobileWidth" height="$MobileHeight">
            <img src="$DesktopSrc" srcset="$DesktopSrcset" width="$DesktopWidth" height="$DesktopHeight" alt="$ImageAlt.ATT" loading="lazy" decoding="async">
        </picture>
    </a>
    <% else_if $IsAdSense %>
    <div class="ad__box ad__box--adsense" style="--ad-w:{$DesktopWidth}px;--ad-h:{$DesktopHeight}px;--ad-mw:{$MobileWidth}px;--ad-mh:{$MobileHeight}px">
        <ins class="adsbygoogle" style="display:block;width:100%;height:100%" data-ad-client="$Publisher" data-ad-slot="$AdSenseSlot"></ins>
    </div>
    <% end_if %>
</div>
