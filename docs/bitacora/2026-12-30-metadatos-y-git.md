# Metadatos para compartir y control de versiones

| | |
|---|---|
| **Fecha** | 2026-12-30 |
| **Inicio / cierre** | 13:00 / 13:04 |
| **Rama** | `tienda-de-juguetes` |
| **Alcance** | SEO de la parte pública; primer commit de la tienda |
| **Estado al cerrar** | 119 pruebas pasan |

- Título, descripción, foto y `noindex` los arma `App\Support\MetaPublica` y salen en el HTML inicial, para que WhatsApp y
  Facebook muestren la foto del juguete. `SeoHead` usa los mismos datos y ya no recibe props.
- El panel y las cuentas salen con `noindex` desde el servidor.
- **Corrección:** la entrada `2026-12-30-tienda-de-juguetes.md` dice «sin repositorio git»; el usuario lo había creado a
  las 11:55 (`2b20e91`).
