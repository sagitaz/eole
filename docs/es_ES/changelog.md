# Registro de cambios de Eole

## 0.4.1 (beta)

- Criterios: velocidad media máxima del viento de 20 km/h y ráfagas máximas de 25 km/h por defecto, modificables o eliminables.
Se conservan los límites ya introducidos.
- Panel: indicación «dirección no evaluada» en las tarjetas de balizas sin una dirección favorable seleccionada.
- Jeedom 4.6 como mínimo

## 0.4.0 (beta)

- Nuevo **panel**: un mapa por baliza (dirección, viento medio, ráfagas, tendencia, curva de los últimos 3
horas), y a continuación los detalles con el historial del viento y la rosa de los vientos.
- Nueva pestaña **Criterios** en el equipamiento: orientaciones favorables, viento medio y racha máxima. Estos
indican el color de las tarjetas y el valor del nuevo comando **Condiciones**, que se puede utilizar en un escenario.
- Historial: el sistema de archivo de Jeedom ya no calcula la media de las direcciones (350° y 10° daban 180°) y
registra la ráfaga máxima y el viento mínimo de cada hora. Los datos históricos ya archivados no se corrigen.

## 0.3.2 (beta)

- Nueva página **Salud**: todos los sensores en una tabla, con su estado, la antigüedad de la última medición,
el viento y la tensión de la batería. Las balizas con problemas están arriba.
- Registros de depuración de OpenWindMap en una sola línea por lectura.

## 0.3.1 (beta)

- Nuevo widget de brújula (panel de control y móvil): dirección, viento medio, ráfagas, mínimo, estado de la baliza
y hora de la medición, además de la temperatura, la humedad y la presión en el caso de los balizas de la FFVL que miden estos parámetros.
La visualización estándar sigue estando disponible («Plantilla de widget» en la configuración avanzada).
- La humedad y la presión de la FFVL se muestran de forma predeterminada cuando aparecen.
- Búsqueda de etiquetas: columna «Información» reducida, botones y etiquetas en una sola línea.

## 0.3.0 (beta)

- Nueva red: balizas de la FFVL (archivos abiertos de data.gouv.fr, Licencia Abierta 2.0).
- Selección de la red en el dispositivo; puede existir un mismo número en ambas redes.
- Búsqueda de las 10 balizas más cercanas en ambas redes a la vez.
- FFVL: temperatura, humedad, presión, luminosidad y tensiones, que solo se registran si la baliza las mide.

## 0.2.0 (beta)

- Búsqueda de las 10 balizas más cercanas, en torno a la posición de Jeedom o a las coordenadas introducidas.

## 0.1.0 (beta)

- Equipamiento mediante balizas OpenWindMap, comandos que utilizan las claves de la API en tiempo real, comando JSON sin procesar.
- Una etiqueta por dispositivo: duplicación desactivada, no se admiten duplicados.
- Lectura a medida que se realizan las mediciones (cron por minutos con salto), sin demonio.
- Versión del complemento que aparece en la página de configuración.
- Requisitos previos: Jeedom 4.5 como mínimo, Debian 12 como mínimo.
