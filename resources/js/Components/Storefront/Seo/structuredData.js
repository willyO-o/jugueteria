/**
 * Constructores de datos estructurados schema.org para el storefront.
 * Se pasan a <JsonLd :data="..." />.
 */

export function organizationSchema(nombre, baseUrl = '') {
    return {
        '@context': 'https://schema.org',
        '@type': 'Organization',
        name: nombre,
        url: baseUrl || undefined,
        logo: baseUrl ? `${baseUrl}/favicon.ico` : undefined,
    };
}

export function websiteSchema(nombre, baseUrl = '') {
    return {
        '@context': 'https://schema.org',
        '@type': 'WebSite',
        name: nombre,
        url: baseUrl || undefined,
    };
}

/**
 * @param {Array<{label: string, url: string}>} crumbs
 */
export function breadcrumbSchema(crumbs, baseUrl = '') {
    return {
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        itemListElement: crumbs.map((crumb, index) => ({
            '@type': 'ListItem',
            position: index + 1,
            name: crumb.label,
            item: `${baseUrl}${crumb.url}`,
        })),
    };
}

/**
 * @param {Array<{question: string, answer: string}>} items
 */
export function faqSchema(items) {
    return {
        '@context': 'https://schema.org',
        '@type': 'FAQPage',
        mainEntity: items.map((item) => ({
            '@type': 'Question',
            name: item.question,
            acceptedAnswer: { '@type': 'Answer', text: item.answer },
        })),
    };
}
