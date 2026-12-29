# Complemento Eole

Recupera los datos de viento medidos por una baliza de una de estas dos redes:

- [OpenWindMap](https://www.openwindmap.org), red cooperativa de balizas Windbird y Pioupiou;
- la [red de balizas de la FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre)
(Federación Francesa de Vuelo Libre), más de 600 balizas en los lugares de vuelo libre y kitesurf o en sus alrededores.

Widget de brújula integrado, sin demonios, sin dependencias.

## Requisitos previos

- Jeedom 4.5 o una versión más reciente.
- Debian 12 o una versión más reciente.

## Configuración

1. Añadir un dispositivo.
2. Seleccionar la etiqueta:
   - o bien mediante la **búsqueda**, que combina ambas redes: en torno a la posición de Jeedom (Ajustes > Sistema > Configuración >
Información) o datos de contacto introducidos manualmente, el complemento sugiere las **10 etiquetas más
seres queridos**, de más cercano a más lejano, con su distancia, su estado y su última
medida. Al hacer clic en **Seleccionar**, se rellenan los campos de red y número. Una etiqueta que ya esté siendo utilizada por otro dispositivo es
aparece marcada y no se puede seleccionar;
   - ya sea seleccionando la **red** e introduciendo el **número**: en el caso de OpenWindMap, es el número
en la dirección de la etiqueta, por ejemplo, `2057` para `openwindmap.org/windbird-2057`; para la FFVL,
es el identificador `idBalise`.
3. Guardar: se crean los comandos y se realiza una primera lectura.

Una etiqueta (red y número) solo puede asociarse a **un único dispositivo**: la grabación se rechaza si el número es
ya se utiliza, y la duplicación de equipos está desactivada.

## Controles

### Comunes a ambas redes

Las mediciones de viento tienen el mismo «logicalId» independientemente de la red, para que los escenarios y las aplicaciones
los tratan de la misma manera.

| Nombre | logicalId | OpenWindMap | FFVL | Tipo | Unidad |
|---|---|---|---|---|---|
| Viento medio | `wind_speed_avg` | `measurements.wind_speed_avg` | `vitesseVentMoy` | numérico, histórico, `WIND_SPEED` | km/h |
| Ráfaga | `wind_speed_max` | `measurements.wind_speed_max` | `vitesseVentMax` | numérico, histórico | km/h |
| Viento mínimo | `wind_speed_min` | `measurements.wind_speed_min` | `vitesseVentMin` | numérico, histórico | km/h |
| Dirección del viento | `wind_heading` | `measurements.wind_heading` | `directVentMoy` | numérico, histórico, `WIND_DIRECTION` | ° |
| Fecha de la medición | `measurements_date` | `measurements.date` | `date` | texto | |
| Condiciones | `condiciones` | calculada | calculada | texto: `favorable`, `límite`, `desfavorable` o `desconocido` | |
| Nombre de la etiqueta | `name` | `meta.name` | `nombre` | texto | |
| Latitud / Longitud | `latitude` / `longitude` | `location.latitude` / `.longitude` | `latitude` / `longitude` | numérico | ° |
| JSON | `json` | respuesta sin procesar de la API | lectura sin procesar de la baliza | texto | |
| Actualizar | `refresh` | | | acción | |

### Solo OpenWindMap

| Nombre | logicalId | Clave JSON | Tipo | Unidad |
|---|---|---|---|---|
| Etiqueta en línea | `state` | `status.state` (`on` = 1) | binario, con historial | |
| Calidad de la señal de radio | `snr` | `status.snr` | digital | dB |
| Fecha del estado | `status_date` | `status.date` | texto | |
| Posición GPS válida | `location_success` | `location.success` | binario | |
| Precisión del GPS (HDOP) | `hdop` | `location.hdop` | digital | |
| Fecha de la publicación | `location_date` | `location.date` | texto | |

El viento medio, el mínimo y las rachas se calculan mediante la baliza a partir de los 4 minutos anteriores a la medición.
`measurements.pressure` no se recoge: la API siempre lo devuelve vacío.

### Solo FFVL

Los logicalId recogen las claves de los archivos FFVL. Las mediciones marcadas como «si se ha medido» no se crean
solo en el primer registro que los contenga, ya que no todas las etiquetas los envían.

| Nombre | logicalId | Tipo | Unidad |
|---|---|---|---|
| Dirección instantánea | `directVentInst` | digital, con historial, si se mide | ° |
| Temperatura | `temperature` | numérico, con historial, `TEMPERATURE`, si se mide | °C |
| Humedad | `hidrometría` | digital, con historial, `HUMIDITY`, si se mide | % |
| Presión | `presión` | digital, con historial, `PRESSURE`, si se mide | hPa |
| Luminosidad | `luminosite` | digital, si se mide | desconocida |
| Luminosidad (0-100) | `LUM` | numérico, si se mide | % |
| Tensión del panel solar | `u_sol` | digital, si se mide | V |
| Tensión de la batería | `u_bat` | digital, con historial, si se mide | V |
| Altitud | `altitud` | numérica | m |
| Departamento | `departamento` | texto | |
| Tipo de estación | `station_type` | texto (ADISON, HOLFUY…) | |
| En mantenimiento | `en_maintenance` | binario, con historial | |

- Las tensiones se indican en milivoltios (p. ej., «12800»); el complemento las convierte a voltios (12,8 V).
- Los datos de contacto de los responsables de las balizas que figuran en `balises.json` (nombre, teléfono, correo electrónico) no
El complemento no las almacena ni las muestra.
- Las balizas FFVL del tipo OPENWINDMAP no tienen datos de la FFVL: la búsqueda las muestra en la red
OpenWindMap.

En ambas redes, la dirección indica **de dónde viene** el viento (0° = norte). Las fechas se convierten
en el entorno de Jeedom, y los datos se registran a la hora en que se realizan las mediciones, no a la hora en que se consultan.

## Widget

El complemento tiene su propio widget, tanto en el panel de control como en la versión móvil:

- una **brújula** cuya aguja indica en qué dirección sopla el viento: un viento del norte (0°) da una
flecha que parte del norte y apunta hacia el sur;
- el **viento medio** en términos generales, la dirección indicada claramente y en grados (p. ej., `NNE 22°`), la **ráfaga** y el
**viento mínimo**;
- para las balizas FFVL, la **temperatura**, la **humedad** y la **presión**, si la baliza las mide
y si el control está visible;
- el **estado** del baliza (conectado/desconectado para OpenWindMap, en servicio/en mantenimiento para la
FFVL) y la **hora de la medición**. Esta se vuelve de color naranja y la flecha se atenúa cuando la última
La medición se realizó hace más de 30 minutos.

Los valores se actualizan en tiempo real, sin necesidad de recargar la página. Para volver a la vista estándar de
Jeedom (un mosaico por comando), desmarca **Plantilla de widget** en la configuración avanzada de
el equipamiento.

## Criterios de venta

La pestaña **Criterios** del equipo indica el viento adecuado para esta baliza:

- las **direcciones favorables**, de dónde debe venir el viento;
- el **velocidad media máxima del viento**, 20 km/h por defecto;
- la **ráfaga máxima**, 25 km/h por defecto.

Los valores predeterminados son un punto de partida prudente para el parapente, que debes adaptar a tu nivel y a tu
práctica (el kitesurf suele requerir más viento) y del lugar. Las direcciones dependen
de cada emplazamiento: mientras no se elija ninguna, solo se evalúa la fuerza del viento y el panel lo indica.

Si se deja vacío un criterio, se ignora. El criterio con el valor más bajo determina el valor del comando **Condiciones**:

| Valor | Color | Significado |
|---|---|---|
| `favorable` | verde | Se cumplen todos los criterios |
| `límite` | naranja | Dirección en un sector adyacente, o viento superior al 80 % del valor máximo |
| `desfavorable` | rojo | No se cumple al menos un criterio |
| `desconocido` | gris | Sin criterios o medida demasiado antigua (véase la página «Salud») |

Estos valores nunca se traducen: por ejemplo, un escenario puede activarse cuando el comando pasa a
`favorable`. Se trata de una ayuda a la lectura, que no sustituye a tu propio criterio en cada caso concreto.

## Panel

El panel muestra la lectura de todos los sensores activos. Se abre con el botón **Panel** de la página del
. Para añadirlo al menú de inicio, marca la opción de mostrar el panel de escritorio en la configuración del
. Está disponible para todos los usuarios, en función de sus derechos sobre cada dispositivo.

- **Un mapa por baliza**: dirección, viento medio, ráfagas, curva de las últimas 3 horas y color según
los criterios. La tendencia compara los últimos 30 minutos con la hora anterior; se mantiene estable por debajo
una diferencia de 3 km/h.
- **Detalles**: al hacer clic en un mapa, para un periodo de 3 h, 12 h, 24 h o 7 días: viento medio, rango entre el mínimo y
ráfaga, dirección y rosa de los vientos (en verde, las direcciones favorables).

El panel utiliza el historial de Jeedom: los comandos de ventilación deben quedar registrados. Más allá de
Durante unas horas, Jeedom solo guarda un valor por hora para las velocidades.

## Página de salud

El botón **Salud** de la página del complemento muestra todas las etiquetas en una tabla, y las que presentan problemas en
parte superior: red, número, estado, antigüedad de la última medición, viento medio, ráfaga, dirección y, en el caso de las balizas
FFVL que la miden, tensión de la batería.

| Estado | Significado |
|---|---|
| OK | La última medición es reciente |
| Retrasado | Última medición de hace más de 15 minutos (OpenWindMap) o 30 minutos (FFVL) |
| Silenciosa | Última medición hace más de una hora, no se ha recibido ninguna medición o la baliza ha sido declarada fuera de línea por OpenWindMap |
| En mantenimiento | Mantenimiento notificado por la FFVL |
| No configurada | No hay ningún número de etiqueta en el equipo |
| Desactivada | Equipo desactivado en Jeedom |

El margen es mayor en el caso de la FFVL, ya que sus registros ya tienen entre 10 y 15 minutos de antigüedad cuando se publican.

- Si la última lectura ha fallado, aparece un triángulo junto al estado: al pasar el cursor por encima, se muestra el error.
- Al hacer clic en el nombre, se abre el dispositivo.
- El botón situado al final de la línea vuelve a leer la etiqueta, como máximo una vez por minuto en el caso de OpenWindMap.

Al abrir la página no se realizan llamadas a las API: simplemente se muestran los últimos valores conocidos de Jeedom.

## Actualización

- **OpenWindMap**: el cron del plugin se ejecuta cada minuto, pero solo llama a la API cuando hay una nueva
Se espera una medición (4 minutos después de la anterior). Se leen todas las mediciones, con un retraso de un
como máximo un minuto, y se respeta el límite de una llamada por minuto y por baliza solicitado por OpenWindMap.
Si la baliza deja de emitir, las llamadas se espacian (cada 5 minutos tras 15 minutos de silencio,
cada 15 minutos después de una hora).
- **FFVL**: el archivo `releves.json`, que se actualiza cada 5 minutos, se descarga una sola vez cada
5 minutos para todas las balizas de la FFVL. El archivo `balises.json` (nombres, posiciones) se mantiene en la caché durante un día.
- La lista de etiquetas de OpenWindMap, utilizada por la función de búsqueda, se almacena en caché durante una hora.

## Agradecimientos y plugin PiouPiou

Gracias a **theju**, creador del plugin **PiouPiou**, el primero en incorporar las etiquetas de viento de este
red en Jeedom.

Este complemento dejó de recibir actualizaciones en 2021 y ya no se puede instalar. Desde la quiebra de su fabricante, el
La red Pioupiou ha sido adquirida por la cooperativa OpenWindMap, que también ha lanzado las balizas Windbird. Eole
toma el relevo: utiliza la API actual de OpenWindMap y gestiona tanto las balizas antiguas
¡Vaya, qué Windbird!

## Licencia de datos

- Datos eólicos (c) colaboradores de la red eólica OpenWindMap <https://www.openwindmap.org>, bajo
[Licencia comunitaria](https://api.openwindmap.org/data-licensing).
  
- Datos de la FFVL: Federación Francesa de Vuelo Libre, conjunto de datos
[Red de balizas meteorológicas de la FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre),
bajo la [Licencia Abierta 2.0](https://www.etalab.gouv.fr/licence-ouverte-open-licence/).
