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
