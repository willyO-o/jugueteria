<script setup>
/**
 * Iconos del admin fuera del sidebar — Material Design Icons (webfont), no
 * SVG inline. Con `AdminIcon.vue` (que sigue siendo el set del sidebar) cada
 * icono carga su `path` completo en el HTML; aquí un icono es sólo una clase
 * (`<i class="mdi mdi-pencil-outline">`), así que las tablas y toolbars —
 * llenas de iconos repetidos — no arrastran marcado de más.
 *
 * La fuente (`@mdi/font`) se carga una sola vez, perezosa, desde
 * `AdminLayout.vue`. El diccionario cubre Material Design Icons porque es,
 * de lejos, el banco más completo de los dos instalados (MDI ~7500 iconos
 * vs. Font Awesome Free ~2000); `@fortawesome/fontawesome-free` está
 * instalado y listo para el caso puntual en que un icono nuevo no exista en
 * MDI — añade esa entrada con `libreria: 'fa'` (ver `CLASES` abajo) en vez
 * de forzarlo en MDI. No se reparte a propósito entre ambos porque mezclar
 * el trazo fino de MDI con el relleno sólido de Font Awesome Free en la
 * misma barra de acciones (p. ej. imprimir + editar + enviar en Facturas)
 * se nota y desentona.
 */
import { computed } from 'vue';

const props = defineProps({
    name: { type: String, required: true },
    size: { type: [Number, String], default: 16 },
});

/** clave lógica (la misma que usaba AdminIcon) → clase del icono en MDI. */
const MDI = {
    x: 'close',
    plus: 'plus',
    trendingUp: 'trending-up',
    pencil: 'pencil-outline',
    search: 'magnify',
    chevronRight: 'chevron-right',
    chevronLeft: 'chevron-left',
    chevronDown: 'chevron-down',
    printer: 'printer-outline',
    moreHorizontal: 'dots-horizontal',
    mail: 'email-outline',
    download: 'download',
    check: 'check',
    alertTriangle: 'alert-outline',
    wallet: 'wallet-outline',
    user: 'account-outline',
    userPlus: 'account-plus-outline',
    checkSquare: 'checkbox-marked-outline',
    settings: 'cog-outline',
    send: 'send-outline',
    receipt: 'receipt-text-outline',
    phone: 'phone-outline',
    panelLeft: 'page-layout-sidebar-left',
    menu: 'menu',
    logOut: 'logout',
    image: 'image-outline',
    helpCircle: 'help-circle-outline',
    globe: 'web',
    externalLink: 'open-in-new',
    creditCard: 'credit-card-outline',
    giftCard: 'gift-outline',
    bell: 'bell-outline',
    arrowUp: 'arrow-up',
    arrowDown: 'arrow-down',
    activity: 'pulse',
    moon: 'weather-night',
    sun: 'weather-sunny',
    film: 'filmstrip',
    barChart: 'chart-bar',
    bag: 'shopping-outline',
    users: 'account-group-outline',
    tag: 'tag-outline',
    tags: 'tag-multiple-outline',
    award: 'medal-outline',
    package: 'package-variant-closed',
    calendarRange: 'calendar-range-outline',

    // --- Editor de texto enriquecido (AdminRichText) ---
    bold: 'format-bold',
    italic: 'format-italic',
    underline: 'format-underline',
    formatHeader: 'format-header-3',
    formatParagraph: 'format-paragraph',
    listBulleted: 'format-list-bulleted',
    listNumbered: 'format-list-numbered',
    link: 'link-variant',
    formatClear: 'format-clear',

    // --- Ficha y listado de producto ---
    trash: 'trash-can-outline',
    copy: 'content-copy',
    eye: 'eye-outline',
    eyeOff: 'eye-off-outline',
    drag: 'drag-horizontal-variant',
    star: 'star-outline',
    starFilled: 'star',
    refresh: 'refresh',
    magic: 'auto-fix',
    cloudCheck: 'cloud-check-outline',
    cloudAlert: 'cloud-alert',
    loading: 'loading',
    arrowLeft: 'arrow-left',
    save: 'content-save-outline',
    layers: 'layers-outline',
    sliders: 'tune-variant',
    boxes: 'warehouse',
    percent: 'percent-outline',
    barcode: 'barcode',
    restore: 'backup-restore',
    infoCircle: 'information-outline',

    // --- Atributos (ejes de variación) ---
    palette: 'palette-outline',
    chevronUp: 'chevron-up',
    dropdown: 'menu-down',
    buttonPointer: 'gesture-tap-button',

    lock: 'lock-outline',
    swap: 'swap-horizontal',

    // --- Sucursales ---
    store: 'storefront-outline',
    mapPin: 'map-marker-outline',
    crown: 'crown-outline',
    crosshairs: 'crosshairs-gps',
    clock: 'clock-outline',
    filter: 'filter-variant',

    // --- Compras ---
    truck: 'truck-outline',
    packageDown: 'package-down',
    ban: 'cancel',
    cash: 'cash',

    // --- Roles y permisos ---
    shield: 'shield-account-outline',

    // --- Seguimiento de envíos ---
    home: 'home-outline',
    route: 'map-marker-path',
    arrowRight: 'arrow-right',

    // --- Cotizaciones ---
    fileDocument: 'file-document-outline',
    whatsapp: 'whatsapp',
    calendar: 'calendar-outline',

    // --- POS: calculadora y salida al panel ---
    calculator: 'calculator-variant-outline',
    backspace: 'backspace-outline',
    viewDashboard: 'view-dashboard-outline',

    // --- POS: lector de código de barras ---
    barcodeScan: 'barcode-scan',
    camera: 'camera-outline',
    usb: 'usb',
    keyboard: 'keyboard-outline',
    volume: 'volume-high',

    // --- Recursos humanos: personal y planillas ---
    idCard: 'card-account-details-outline',
    briefcase: 'briefcase-outline',
    fileExcel: 'microsoft-excel',
    userMinus: 'account-remove-outline',
    clipboardCheck: 'clipboard-check-outline',
    lockOpen: 'lock-open-variant-outline',
    tableEdit: 'table-edit',
    cashMultiple: 'cash-multiple',
    scale: 'scale-balance',
    sync: 'sync',
    // --- Asistencia, horarios y ausencias ---
    login: 'login-variant',
    logout: 'logout-variant',
    clockAlert: 'clock-alert-outline',
    beach: 'beach',
    calendarCheck: 'calendar-check-outline',
    calendarRemove: 'calendar-remove-outline',
    sitemap: 'sitemap-outline',
    closeCircle: 'close-circle-outline',
    // Nota de venta y «Ventas recientes» del POS.
    receiptClock: 'receipt-text-clock-outline',
    receiptEdit: 'receipt-text-edit-outline',
    receiptCheck: 'receipt-text-check-outline',
    paperRoll: 'paper-roll-outline',
    fileOutline: 'file-outline',
    cashRefund: 'cash-refund',
    // Marcación de asistencia.
    monitor: 'monitor',
    cellphone: 'cellphone',
    monitorCellphone: 'monitor-cellphone',
    mapMarker: 'map-marker-outline',
    mapMarkerOff: 'map-marker-off-outline',
    cameraOff: 'camera-off-outline',
    faceRecognition: 'face-recognition',
    shieldCheck: 'shield-check-outline',
    accountOutline: 'account-outline',
};

const claseIcono = computed(() => {
    const clave = MDI[props.name];
    return clave ? `mdi mdi-${clave}` : 'mdi mdi-help-circle-outline';
});

/**
 * Tamaños realmente usados en el admin (ver llamadas a `:size=`). Clases fijas
 * en vez de `style` inline: nada de estilos calculados en el HTML y Tailwind
 * puede purgar/generar estas utilidades en build, no en runtime.
 */
const TAMANOS = {
    10: 'mp-admin-icon-10',
    12: 'mp-admin-icon-12',
    13: 'mp-admin-icon-13',
    14: 'mp-admin-icon-14',
    15: 'mp-admin-icon-15',
    16: 'mp-admin-icon-16',
    18: 'mp-admin-icon-18',
    20: 'mp-admin-icon-20',
    22: 'mp-admin-icon-22',
    28: 'mp-admin-icon-28',
    40: 'mp-admin-icon-40',
};

const claseTamano = computed(() => TAMANOS[Number(props.size)] ?? TAMANOS[16]);
</script>

<template>
    <i class="mp-admin-icon-font" :class="[claseIcono, claseTamano]" aria-hidden="true" />
</template>
