# ViVi Homes — Plugin Guesty para WordPress

## Instalación

1. Copia la carpeta `vivi-guesty-plugin` dentro de `/wp-content/plugins/`
2. Activa el plugin en **WordPress → Plugins**
3. Ve a **Ajustes → ViVi Guesty**
4. Deja el modo en **Demo** hasta tener las credenciales de Guesty
5. Cuando tengas el Client ID y Client Secret, introdúcelos y cambia a **Producción**

---

## Shortcodes disponibles

### `[vivi_search]`
Muestra el buscador con filtros de destino, fechas y huéspedes.
Colócalo en cualquier página o widget de Elementor.

### `[vivi_listings]`
Muestra el grid de propiedades con los resultados.

Parámetros opcionales:
- `city="Marbella"` → filtra por ciudad
- `limit="6"` → número máximo de resultados

Ejemplo: `[vivi_listings city="Fuengirola"]`

### `[vivi_property]`
Muestra la ficha completa de una propiedad individual.

Parámetros:
- `id="demo-001"` → ID de la propiedad en Guesty

Ejemplo: `[vivi_property id="6a71f44ce37ac60013ec8466"]`

---

## Estructura recomendada en Elementor

**Página de listado (holiday-rentals):**
1. Sección → Widget HTML → `[vivi_search]`
2. Sección → Widget HTML → `[vivi_listings]`

**Página de ficha individual:**
1. Sección → Widget HTML → `[vivi_property]`
   (el ID se toma automáticamente de la URL `?property_id=XXX`)

---

## Cómo conectar con Guesty real

1. En el panel de Guesty, ve a **Integrations → Booking Engine API**
2. Crea una nueva aplicación y copia el **Client ID** y **Client Secret**
3. En WordPress → **Ajustes → ViVi Guesty**, introduce las credenciales
4. Cambia el modo a **Producción**
5. El token se renueva automáticamente cada 23 horas

---

## Archivos del plugin

```
vivi-guesty-plugin/
├── vivi-guesty.php              ← Archivo principal del plugin
├── includes/
│   ├── class-api.php            ← Conexión con la API de Guesty
│   └── class-shortcodes.php     ← Registro de shortcodes
├── templates/
│   ├── listing-card.php         ← Tarjeta de propiedad en el grid
│   └── listing-single.php      ← Ficha individual completa
└── assets/
    ├── css/vivi.css             ← Estilos del plugin
    └── js/vivi.js               ← JavaScript (búsqueda y reservas)
```
