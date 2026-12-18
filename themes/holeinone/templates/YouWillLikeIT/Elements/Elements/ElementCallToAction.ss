<div class="cta-box" data-bs-theme="dark">
    <div class="cta-box__body">
        <% if $Eyebrow %><p class="eyebrow cta-box__eyebrow">$Eyebrow</p><% end_if %>
        $Heading('cta-box__title')
        <% if $Content %><p class="cta-box__text">$Content</p><% end_if %>
    </div>
    <% include CtaButtons Tone='dark', Class='cta-box__actions' %>
</div>
