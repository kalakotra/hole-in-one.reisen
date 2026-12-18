<% if $CurrentCategory %>
<title>$CurrentCategory.Title – $Title – $SiteConfig.Title</title>
<% else %>
<title>$SeoTitle</title>
<% end_if %>
$MetaTags(false)
<link rel="canonical" href="<% if $CurrentCategory %>$CurrentCategory.AbsoluteLink<% else %>$CanonicalURL<% end_if %>">
<% if $NoIndex || $CurrentTag || $ArchiveYear %><meta name="robots" content="noindex, follow"><% end_if %>
<meta property="og:type" content="$OGType">
<meta property="og:site_name" content="$SiteConfig.Title.ATT">
<meta property="og:title" content="$SeoTitle.ATT">
<% if $SeoDescription %>
<meta property="og:description" content="$SeoDescription.ATT">
<meta name="twitter:description" content="$SeoDescription.ATT">
<% end_if %>
<meta property="og:url" content="$CanonicalURL">
<meta property="og:locale" content="$OGLocale">
<% if $SocialImage %>
<% with $SocialImage.Fill(1200,630) %>
<meta property="og:image" content="$AbsoluteURL">
<meta property="og:image:width" content="$Width">
<meta property="og:image:height" content="$Height">
<meta name="twitter:image" content="$AbsoluteURL">
<% end_with %>
<% end_if %>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="$SeoTitle.ATT">
<%-- JSON-LD (Organization, WebSite, WebPage, BreadcrumbList, TouristDestination, GolfCourse, BlogPosting, FAQPage) is injected
     by dorsetdigital/silverstripe-schema-manager (response middleware). Do not add it here. --%>
