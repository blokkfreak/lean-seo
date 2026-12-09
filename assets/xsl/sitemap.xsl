<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="2.0" 
	xmlns:html="http://www.w3.org/TR/REC-html40"
	xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
	xmlns:sitemap="http://www.sitemaps.org/schemas/sitemap/0.9"
	xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
	<xsl:output method="html" version="1.0" encoding="UTF-8" indent="yes"/>
	<xsl:template match="/">
		<html xmlns="http://www.w3.org/1999/xhtml" lang="de">
			<head>
				<title>XML Sitemap | Lean SEO</title>
				<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
				<style type="text/css">
					body {
						font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
						color: #2c3338;
						background-color: #f8faf9;
						margin: 0;
						padding: 40px 20px;
					}
					#sitemap-container {
						max-width: 1040px;
						margin: 0 auto;
						background: #ffffff;
						border-radius: 8px;
						box-shadow: 0 4px 15px rgba(11, 90, 52, 0.06);
						border: 1px solid #dbe7e1;
						overflow: hidden;
					}
					header {
						background: #0B5A34;
						color: #ffffff;
						padding: 24px 40px;
						border-bottom: 3px solid #914C3B;
					}
					header h1 {
						margin: 0;
						font-size: 26px;
						font-weight: 700;
						display: flex;
						align-items: baseline;
					}
					.brand-dot {
						width: 8px;
						height: 8px;
						background-color: #914C3B;
						border-radius: 50%;
						display: inline-block;
						margin-left: 5px;
					}
					header a {
						color: #ffffff;
						font-weight: 600;
						text-decoration: underline;
					}
					.intro-bar {
						background: #F2F6F4;
						padding: 16px 40px;
						border-bottom: 1px solid #dbe7e1;
						font-size: 13px;
						color: #5e6b65;
						display: flex;
						justify-content: space-between;
						align-items: center;
					}
					.count-badge {
						background: #0B5A34;
						color: #ffffff;
						font-size: 11px;
						font-weight: 700;
						padding: 3px 10px;
						border-radius: 12px;
					}
					table {
						width: 100%;
						border-collapse: collapse;
						text-align: left;
					}
					th {
						background-color: #ffffff;
						color: #0B5A34;
						font-size: 12px;
						font-weight: 700;
						text-transform: uppercase;
						letter-spacing: 0.5px;
						padding: 14px 20px;
						border-bottom: 2px solid #dbe7e1;
					}
					td {
						padding: 12px 20px;
						font-size: 13px;
						border-bottom: 1px solid #edf3f0;
						color: #3c434a;
						word-break: break-all;
					}
					tr:nth-child(even) td {
						background-color: #fafcfb;
					}
					tr:hover td {
						background-color: #F2F6F4;
					}
					a {
						color: #0B5A34;
						text-decoration: none;
						font-weight: 500;
					}
					a:hover {
						color: #914C3B;
						text-decoration: underline;
					}
					.img-count {
						display: inline-block;
						background: #edf3f0;
						color: #0B5A34;
						font-weight: 600;
						font-size: 11px;
						padding: 2px 8px;
						border-radius: 4px;
					}
					footer {
						padding: 20px 40px;
						font-size: 12px;
						color: #8c9892;
						text-align: center;
						background: #fafcfb;
						border-top: 1px solid #edf3f0;
					}
				</style>
			</head>
			<body>
				<div id="sitemap-container">
					<header>
						<h1>XML Sitemap<span class="brand-dot"></span></h1>
					</header>

					<xsl:choose>
						<!-- Case 1: Sitemap Index -->
						<xsl:when test="sitemap:sitemapindex">
							<div class="intro-bar">
								<span>Haupt-Sitemap Index</span>
								<span class="count-badge"><xsl:value-of select="count(sitemap:sitemapindex/sitemap:sitemap)"/> Teil-Sitemaps</span>
							</div>
							<table>
								<thead>
									<tr>
										<th width="75%">Sitemap URL</th>
										<th width="25%">Zuletzt geändert</th>
									</tr>
								</thead>
								<tbody>
									<xsl:for-each select="sitemap:sitemapindex/sitemap:sitemap">
										<tr>
											<td>
												<xsl:variable name="itemURL">
													<xsl:value-of select="sitemap:loc"/>
												</xsl:variable>
												<a href="{$itemURL}">
													<xsl:value-of select="sitemap:loc"/>
												</a>
											</td>
											<td>
												<xsl:value-of select="concat(substring(sitemap:lastmod,0,11),concat(' ', substring(sitemap:lastmod,12,5)))"/>
											</td>
										</tr>
									</xsl:for-each>
								</tbody>
							</table>
						</xsl:when>

						<!-- Case 2: Individual URL Set -->
						<xsl:otherwise>
							<div class="intro-bar">
								<span><a href="../sitemap_index.xml">← Zurück zum Sitemap-Index</a></span>
								<span class="count-badge"><xsl:value-of select="count(sitemap:urlset/sitemap:url)"/> URLs</span>
							</div>
							<table>
								<thead>
									<tr>
										<th width="65%">URL</th>
										<th width="15%" style="text-align:center;">Bilder</th>
										<th width="20%">Zuletzt geändert</th>
									</tr>
								</thead>
								<tbody>
									<xsl:for-each select="sitemap:urlset/sitemap:url">
										<tr>
											<td>
												<xsl:variable name="itemURL">
													<xsl:value-of select="sitemap:loc"/>
												</xsl:variable>
												<a href="{$itemURL}">
													<xsl:value-of select="sitemap:loc"/>
												</a>
											</td>
											<td style="text-align:center;">
												<xsl:choose>
													<xsl:when test="count(image:image) &gt; 0">
														<span class="img-count"><xsl:value-of select="count(image:image)"/></span>
													</xsl:when>
													<xsl:otherwise>
														<span style="color:#bbb;">0</span>
													</xsl:otherwise>
												</xsl:choose>
											</td>
											<td>
												<xsl:value-of select="concat(substring(sitemap:lastmod,0,11),concat(' ', substring(sitemap:lastmod,12,5)))"/>
											</td>
										</tr>
									</xsl:for-each>
								</tbody>
							</table>
						</xsl:otherwise>
					</xsl:choose>

					<footer>
						Lean SEO – Schnelle, ressourcenschonende Suchmaschinenoptimierung für WordPress.
					</footer>
				</div>
			</body>
		</html>
	</xsl:template>
</xsl:stylesheet>
