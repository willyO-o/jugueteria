import { onMounted, onUnmounted, ref } from 'vue';

/**
 * Ubicación del navegador para marcar asistencia. Es OBLIGATORIA: sin ella la pantalla no deja marcar.
 *
 * Estados: `inicial` · `pidiendo` · `lista` · `denegada` (el usuario o el navegador la bloquearon) · `no-disponible`
 * (sin GPS ni Wi-Fi para ubicarse) · `inseguro` (la página no se abrió por HTTPS: el navegador ni siquiera la ofrece).
 *
 * Mientras la pantalla está abierta se sigue la posición (`watchPosition`) para que cada marca use una reciente;
 * {@see actual} pide una nueva si la última tiene más de 30 s. Con `automatico: false` sólo se pide al llamar
 * {@see pedir} (por ejemplo, al registrar un equipo en el panel).
 */
export function useUbicacionNavegador({ automatico = true } = {}) {
    const estado = ref('inicial');
    const posicion = ref(null);
    let vigilancia = null;

    const OPCIONES = { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 };
    const VIGENCIA_MS = 30000;

    function guardar(p) {
        posicion.value = {
            latitud: p.coords.latitude,
            longitud: p.coords.longitude,
            precision: Math.round(p.coords.accuracy ?? 0),
            en: Date.now(),
        };
        estado.value = 'lista';
    }

    function fallo(error) {
        estado.value = error?.code === 1 ? 'denegada' : 'no-disponible';
    }

    function vigilar() {
        if (vigilancia !== null || !navigator.geolocation) return;
        vigilancia = navigator.geolocation.watchPosition(guardar, () => {}, { ...OPCIONES, timeout: 60000 });
    }

    function pedir() {
        if (!window.isSecureContext) {
            estado.value = 'inseguro';
            return;
        }

        if (!navigator.geolocation) {
            estado.value = 'no-disponible';
            return;
        }

        estado.value = 'pidiendo';
        navigator.geolocation.getCurrentPosition((p) => {
            guardar(p);
            vigilar();
        }, fallo, OPCIONES);
    }

    /** Una posición reciente para enviar con la marca (o `null` si ya no se puede obtener). */
    function actual() {
        if (posicion.value && Date.now() - posicion.value.en < VIGENCIA_MS) {
            return Promise.resolve(posicion.value);
        }

        return new Promise((resolver) => {
            if (!navigator.geolocation) {
                resolver(null);
                return;
            }

            navigator.geolocation.getCurrentPosition((p) => {
                guardar(p);
                resolver(posicion.value);
            }, (error) => {
                fallo(error);
                resolver(null);
            }, OPCIONES);
        });
    }

    onMounted(() => {
        if (automatico) pedir();
    });

    onUnmounted(() => {
        if (vigilancia !== null) navigator.geolocation.clearWatch(vigilancia);
    });

    return { estado, posicion, pedir, actual };
}
